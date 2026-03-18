<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\HoldStatus;
use App\Models\Hold;
use App\Models\Slot;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class SlotService
{
    private const string CACHE_KEY = 'slots:availability';
    private const int CACHE_TTL = 10;
    private const int HOLD_TTL_MINUTES = 5;

    public function getAvailableSlots(): Collection
    {
        $cached = Cache::get(self::CACHE_KEY);

        if ($cached !== null) {
            return collect($cached);
        }

        $lock = Cache::lock(self::CACHE_KEY . ':lock', 5);

        return $lock->block(5, function () {
            $cached = Cache::get(self::CACHE_KEY);
            if ($cached !== null) {
                return collect($cached);
            }

            $slots = Slot::where('remaining', '>', 0)
                ->select('id as slot_id', 'name', 'date', 'capacity', 'remaining')
                ->get();

            Cache::put(self::CACHE_KEY, $slots->toArray(), now()->addMinutes(self::CACHE_TTL));

            return $slots;
        });
    }

    public function createHold(Slot $slot, ?string $idempotencyKey): Hold
    {
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $existing = Hold::where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($slot, $idempotencyKey) {
            // Re-check idempotency inside transaction to prevent race condition
            if ($idempotencyKey !== null && $idempotencyKey !== '') {
                $existing = Hold::where('idempotency_key', $idempotencyKey)->first();
                if ($existing !== null) {
                    return $existing;
                }
            }

            $slot = Slot::lockForUpdate()->find($slot->id);

            if ($slot->remaining <= 0) {
                abort(409, 'No capacity available for this slot.');
            }

            $hold = Hold::create([
                'slot_id' => $slot->id,
                'idempotency_key' => $idempotencyKey,
                'status' => HoldStatus::Held,
                'expires_at' => now()->addMinutes(self::HOLD_TTL_MINUTES),
            ]);

            $affected = DB::table('slots')
                ->where('id', $slot->id)
                ->where('remaining', '>', 0)
                ->update(['remaining' => DB::raw('remaining - 1')]);

            if ($affected === 0) {
                abort(409, 'No capacity available for this slot.');
            }

            $this->invalidateCache();

            return $hold;
        });
    }

    public function confirmHold(Hold $hold): Hold
    {
        return DB::transaction(function () use ($hold) {
            $hold = Hold::lockForUpdate()->findOrFail($hold->id);

            if ($hold->status !== HoldStatus::Held) {
                abort(409, "Hold cannot be confirmed (current status: {$hold->status->value}).");
            }

            if ($hold->isExpired()) {
                $this->restoreSlotCapacity($hold->slot_id);

                $hold->update(['status' => HoldStatus::Cancelled]);
                $this->invalidateCache();

                abort(409, 'Hold has expired and was automatically cancelled.');
            }

            $hold->update(['status' => HoldStatus::Confirmed]);
            $this->invalidateCache();

            return $hold->fresh();
        });
    }

    public function cancelHold(Hold $hold): Hold
    {
        return DB::transaction(function () use ($hold) {
            $hold = Hold::lockForUpdate()->findOrFail($hold->id);

            if ($hold->status !== HoldStatus::Held) {
                abort(409, "Hold cannot be cancelled (current status: {$hold->status->value}).");
            }

            $this->restoreSlotCapacity($hold->slot_id);

            $hold->update(['status' => HoldStatus::Cancelled]);
            $this->invalidateCache();

            return $hold->fresh();
        });
    }

    private function restoreSlotCapacity(int $slotId): void
    {
        DB::table('slots')
            ->where('id', $slotId)
            ->whereColumn('remaining', '<', 'capacity')
            ->update(['remaining' => DB::raw('remaining + 1')]);
    }

    private function invalidateCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}

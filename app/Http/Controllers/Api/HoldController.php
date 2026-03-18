<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Hold;
use App\Models\Slot;
use App\Services\SlotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HoldController extends Controller
{
    public function __construct(
        private readonly SlotService $slotService,
    ) {}

    public function index(): JsonResponse
    {
        $holds = Hold::orderByDesc('created_at')->limit(50)->get();

        return response()->json([
            'data' => $holds->map(fn (Hold $hold) => [
                'hold_id' => $hold->id,
                'slot_id' => $hold->slot_id,
                'status' => $hold->status->value,
                'expires_at' => $hold->expires_at?->toIso8601String(),
            ]),
        ]);
    }

    public function store(Request $request, Slot $slot): JsonResponse
    {
        $idempotencyKey = $request->header('Idempotency-Key');

        $hold = $this->slotService->createHold($slot, $idempotencyKey);

        return response()->json([
            'data' => [
                'hold_id' => $hold->id,
                'slot_id' => $hold->slot_id,
                'status' => $hold->status->value,
                'expires_at' => $hold->expires_at->toDateTimeString(),
            ],
        ], Response::HTTP_CREATED);
    }

    public function confirm(Hold $hold): JsonResponse
    {
        $hold = $this->slotService->confirmHold($hold);

        return response()->json([
            'data' => [
                'hold_id' => $hold->id,
                'slot_id' => $hold->slot_id,
                'status' => $hold->status->value,
            ],
        ]);
    }

    public function destroy(Hold $hold): JsonResponse
    {
        $hold = $this->slotService->cancelHold($hold);

        return response()->json([
            'data' => [
                'hold_id' => $hold->id,
                'slot_id' => $hold->slot_id,
                'status' => $hold->status->value,
            ],
        ]);
    }
}

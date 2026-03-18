<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SlotService;
use Illuminate\Http\JsonResponse;

class AvailabilityController extends Controller
{
    public function __construct(
        private readonly SlotService $slotService,
    ) {}

    public function __invoke(): JsonResponse
    {
        $slots = $this->slotService->getAvailableSlots();

        return response()->json([
            'slots' => $slots,
        ]);
    }
}

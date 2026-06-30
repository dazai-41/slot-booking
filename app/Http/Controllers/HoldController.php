<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Hold;
use App\Models\Slot;
use App\Services\SlotService;

class HoldController extends Controller
{
    public function hold(Request $request, Slot $slot, SlotService $service)
    {
        $key = $request->header('Idempotency-Key');
        if (!$key) {
            return response()->json([
                'message' => 'Idempotency-Key header is required'
            ], 422);
        }
        $hold = $service->createHold($slot, $key);

        return response()->json($hold, 201);
    }

    public function confirm(Hold $hold, SlotService $service)
    {
        return response()->json($service->confirm($hold));
    }

    public function cancel(Hold $hold, SlotService $service)
    {
        return response()->json($service->cancel($hold));
    }
}

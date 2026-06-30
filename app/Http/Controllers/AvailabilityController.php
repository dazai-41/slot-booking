<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\SlotService;

class AvailabilityController extends Controller
{
    public function index(SlotService $service) {
        return response()->json($service->availability());
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessPositionBatch;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;

class PositionController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'vehicle_id' => 'required|integer',
            'lat' => 'required|numeric',
            'lng' => 'required|numeric',
        ]);

        $payload = [
            'vehicle_id' => $request->vehicle_id,
            'lat' => $request->lat,
            'lng' => $request->lng,
            'speed' => \rand(10, 80),
            'heading' => \rand(0, 360),
            'reported_at' => Carbon::now()->toIso8601String(),
        ];

        Redis::rpush('gps_ingest_queue', json_encode($payload));

        $queuelength = Redis::llen('gps_ingest_queue');

        if ($queuelength >= 5) {
            ProcessPositionBatch::dispatch();
        }

        return response()->json(['status' => 'buffered', 'queue_len' => $queuelength], 202);
    }
}

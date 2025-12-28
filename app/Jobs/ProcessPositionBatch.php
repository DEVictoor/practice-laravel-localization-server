<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class ProcessPositionBatch implements ShouldQueue
{
    use Queueable;
    use Dispatchable;
    use InteractsWithQueue;
    use SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $batchSize = 1000;
        $dataToInsert = [];

        for ($i = 0; $i < $batchSize; $i++) {
            $raw = Redis::lpop('gps_ingest_queue');
            if (!$raw) {
                break;
            }
            $dataToInsert[] = json_decode($raw, true);
        }

        if (empty($dataToInsert)) {
            return;
        }

        $dbRecords = [];

        $now = now();

        foreach ($dataToInsert as $item) {
            $dbRecords[] = [
                'vehicle_id'  => $item['vehicle_id'],
                'location'    => DB::raw("ST_GeomFromText('POINT({$item['lng']} {$item['lat']})', 4326)"),
                'speed'       => $item['speed'] ?? 0,
                'heading'     => $item['heading'] ?? 0,
                'reported_at' => $item['reported_at'],
                'created_at'  => $now,
                'updated_at'  => $now,
            ];
        }

        DB::table('positions')->insert($dbRecords);

        Log::info("Lote procesado: " . count($dbRecords) . " posiciones guardadas.");
    }
}

<?php

namespace App\Jobs;

use App\Models\Alert;
use App\Models\Dailyaggregates;
use App\Models\Devices;
use App\Models\Telemetry;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessAverageStats implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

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
        $devices = Devices::get(['id', 'device_uid'])->toArray();

        $data = [];

        foreach ($devices as $device) {

            $telemetry = Telemetry::where('device_id', $device['id'])
                ->whereBetween('recorded_at', [
                    Carbon::today()->startOfDay(),
                    Carbon::today()->endOfDay(),
                ])
                ->get();


            if ($telemetry->isEmpty()) {
                continue;
            }

            $voltages     = $telemetry->pluck('voltage');
            $temperature  = $telemetry->pluck('temperature');
            $power_output = $telemetry->pluck('power_output');
            $battery      = $telemetry->pluck('battery_level');

            $over_fifty      = $battery->filter(fn($item) => $item >= 50);
            $reading_count   = $over_fifty->count();

            $uptime_percentage = $reading_count > 0
                ? ($over_fifty->sum() / $reading_count) * 100
                : 0;

            $data[] = [
                'device_id'          => $device['id'],
                'date'               => Carbon::today()->toDateString(),
                'avg_voltage'        => $voltages->avg(),
                'min_voltage'        => $voltages->min(),
                'max_voltage'        => $voltages->max(),
                'current'            => 0.0,
                'avg_temperature'    => $temperature->avg(),
                'min_temperature'    => $temperature->min(),
                'max_temperature'    => $temperature->max(),
                'avg_power_output'   => $power_output->avg(),
                'total_power_output' => $power_output->sum(),
                'reading_count'      => $reading_count,
                'uptime_percentage'  => $uptime_percentage,
                'created_at'         => Carbon::now(),
                'updated_at'         => Carbon::now(),
            ];
        }

        // Guard against empty insert
        if (empty($data)) {
            Log::info('DailyAggregates: No telemetry data found for today. Nothing inserted.');
            return;
        }

        DB::table('dailyaggregates')->insert($data);
        Log::info('DailyAggregates: Inserted ' . count($data) . ' records.');
    }
}

<?php

namespace App\Jobs;

use App\Models\Alert;
use App\Models\Devices;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ProcessWebHookPayload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public $payloadKey;
    /**
     * Create a new job instance.
     */
    public function __construct($payloadKey)
    {
        $this->payloadKey = $payloadKey;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $payload = Cache::get($this->payloadKey);

        if (!$payload) {
            Log::warning('Webhook payload expired or missing', [
                'key' => $this->payloadKey
            ]);
            return;
        }

        $deviceUids = collect($payload["data"])->pluck('device_uid')->unique();
        $devices = Devices::whereIn('device_uid', $deviceUids)->get()->keyBy('device_uid');
        // enum('online','offline',

        $alerts = [];

        foreach ($payload["data"] as  $value) {

            $temperature = (float) $value['readings']['temperature'];
            $device = $devices->get($value['device_uid']);

            $battery_level = $value['readings']['battery_level'];

            if (!$device) {
                Log::warning('Device not found', ['device_uid' => $value['device_uid']]);
                continue;
            }

            if ($temperature >= 50.0) {
                $alerts[] = [
                    'device_id'       => $device->id,
                    'alert_type'      => 'high_temp',
                    'severity'        => 'critical',
                    'message'         => 'Temperature at ' . $temperature . '°C',
                    'acknowledged_at' => Carbon::now(),
                    'acknowledged_by' => 'app',
                    'created_at'      => Carbon::now(),
                    'updated_at'      => Carbon::now(),
                ];
            }


            if ($battery_level < 20) {
                $alerts[] = [
                    'device_id'       => $device->id,
                    'alert_type'      => 'low_battery',
                    'severity'        => 'warning',
                    'message'         => 'battery level less than ' . 20 . 'percent',
                    'acknowledged_at' => Carbon::now(),
                    'acknowledged_by' => 'app',
                    'created_at'      => Carbon::now(),
                    'updated_at'      => Carbon::now(),
                ];
            }
        }

        if (!empty($alerts)) {
            Alert::insert($alerts);
            Log::info('Alerts inserted', ['count' => count($alerts)]);
        }
        Devices::whereIn('device_uid', $deviceUids)->update([
            "status" => "online"
        ]);
        Cache::forget($this->payloadKey);
    }
}

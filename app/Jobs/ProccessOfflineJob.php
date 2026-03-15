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
use Illuminate\Support\Facades\DB;

class ProccessOfflineJob implements ShouldQueue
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
        $devices = Devices::get()->pluck("id");
        $arr_alert = [];
        foreach ($devices as  $value) {
            $since = Carbon::now()->subMinutes(30);
            $alert =  Alert::where('device_id', $value)->where('created_at', '>=', $since)->first();
            if (!$alert) {
                $arr_alert[] = [
                    'device_id'       => $value,
                    'alert_type'      => 'offline',
                    'severity'        => 'info',
                    'message'         => 'Device' . $value . 'is offline',
                    'acknowledged_at' => Carbon::now(),
                    'acknowledged_by' => 'app',
                    'created_at'      => Carbon::now(),
                    'updated_at'      => Carbon::now(),
                ];
            }
        }


        foreach (array_chunk($arr_alert, 500) as $chunk) {
            DB::table('alerts')->insert($chunk);
        }
        Devices::whereIn('id', $devices)->update([
            "status" => "offline"
        ]);
    }
}

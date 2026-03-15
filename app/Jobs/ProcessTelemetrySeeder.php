<?php

namespace App\Jobs;

use App\Models\Devices;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class ProcessTelemetrySeeder implements ShouldQueue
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



        $deviceId = Devices::pluck('id');
        $addnintydays = Carbon::now()->addDays(90);
        collect(range(1, 500000))
            ->chunk(1000)
            ->each(function ($chunk) use ($deviceId, $addnintydays) {
                DB::table('telemetries')->insert(
                    $chunk->map(fn() => [

                        'device_id' => $deviceId->random(),
                        'recorded_at' => fake()->dateTimeBetween('now', $addnintydays),
                        'voltage' => fake()->randomFloat(2, 210, 240),
                        'current' => fake()->randomFloat(3, 0.1, 15),
                        'temperature' => fake()->randomFloat(2, 20, 100),
                        'power_output' => fake()->randomFloat(2, 0, 5000),
                        'battery_level' => fake()->numberBetween(0, 100),
                        'raw_payload' => json_encode([
                            'firmware' => fake()->numerify('#.#.#'),
                            'signal_strength' => fake()->numberBetween(-100, -30),
                        ]),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])->toArray()
                );
            });
    }
}

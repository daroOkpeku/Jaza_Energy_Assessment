<?php

namespace App\Jobs;

use App\Models\Locations;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class ProcessDeviceSeeder implements ShouldQueue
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
        $locationIds = Locations::pluck('id');
        $nextThursday = Carbon::now()->next(Carbon::THURSDAY);

        collect(range(1, 10000))
            ->chunk(500)
            ->each(function ($chunk) use ($locationIds, $nextThursday) {
                DB::table('devices')->insert(
                    $chunk->map(fn() => [
                        'name' => fake()->city(),
                        'device_uid' => Uuid::uuid4()->toString(),
                        'location_id' => $locationIds->random(),
                        'device_type' => fake()->randomElement(['hub', 'sensor', 'meter']),
                        'status' => fake()->randomElement(['online', 'offline', 'maintenance']),
                        'last_seen_at' => fake()->dateTimeBetween('now', $nextThursday),
                        'metadata' => json_encode([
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

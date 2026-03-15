<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        DB::table('locations')->insert(
            collect(range(1, 500))->map(fn() => [
                'name' => fake()->city(),
                'region' => fake()->state(),
                'country' => fake()->country(),
                'timezone' => fake()->timezone(),
                'latitude' => fake()->latitude(),
                'longitude' => fake()->longitude(),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ])->toArray()
        );
    }
}

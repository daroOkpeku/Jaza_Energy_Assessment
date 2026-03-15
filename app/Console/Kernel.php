<?php

namespace App\Console;

use App\Jobs\ProccessOfflineJob;
use App\Jobs\ProcessAverageStats;
use App\Jobs\ProcessSendWebhookJob;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // $schedule->command('inspire')->hourly();
        $schedule->job(new ProcessSendWebhookJob())->everyFiveMinutes()
            ->onSuccess(function () {
                Log::info('Webhook job scheduled successfully');
            })
            ->onFailure(function () {
                Log::error('Webhook job scheduling failed');
            });
        $schedule->job(new ProccessOfflineJob())->everyFiveMinutes();
        $schedule->job(new ProcessAverageStats(), 'sync')->dailyAt('23:40')
            ->withoutOverlapping()
            ->runInBackground();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}

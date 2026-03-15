<?php

namespace App\Jobs;

use App\Models\Telemetry;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Http\Resources\TelemetryResource;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProcessSendWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [5, 10, 30]; // Retry after 5s, 10s, 30s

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



        $since = Carbon::now()->subMinutes(5);
        $failed = false;

        Telemetry::with('device')
            ->where('recorded_at', '<=', $since)
            ->chunk(50, function ($data) use (&$failed) {
                $convertedData = TelemetryResource::collection($data)->resolve();

                $payload = [
                    'data'    => $convertedData,
                    'sent_at' => now()->toIso8601String(),
                ];

                $secret    = config('services.webhook.secret');
                $signature = hash_hmac('sha256', json_encode($payload), $secret);

                try {
                    $response = Http::withHeaders([
                        'Content-Type' => 'application/json',
                        'X-Signature'  => $signature,
                    ])->timeout(30)->post(config('services.webhook.url'), $payload);
                } catch (\Illuminate\Http\Client\ConnectionException $e) {
                    Log::error('Webhook connection failed', ['error' => $e->getMessage()]);
                    $failed = true;
                    return false;
                }

                if ($response->failed()) {
                    Log::error('Webhook failed', [
                        'status'  => $response->status(),
                        'body'    => $response->body(),
                        'attempt' => $this->attempts(),
                    ]);

                    if ($response->status() >= 400 && $response->status() < 500) {
                        return false;
                    }

                    $failed = true;
                    return false;
                }

                Log::info('Webhook sent successfully', ['count' => $data->count()]);
            });

        if ($failed) {
            $this->release(30);
        }
    }
}

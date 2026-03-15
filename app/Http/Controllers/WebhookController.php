<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessWebHookPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{


    public function receive(Request $request)
    {
        $rawBody = $request->getContent();

        $payload = json_decode($rawBody, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return response()->json(['error' => 'Invalid JSON'], 400);
        }

        $receivedSignature = $request->header('X-Signature');
        $secret = config('services.webhook.secret');

        $expectedSignature = hash_hmac('sha256', $rawBody, $secret);

        if (!hash_equals($expectedSignature, $receivedSignature)) {
            abort(403, 'Invalid signature');
        }


        $dedupeKey = 'webhook:received:' . hash('sha256', $rawBody);

        if (Cache::has($dedupeKey)) {
            Log::warning('Duplicate webhook received, skipping', [
                'signature' => $receivedSignature,
            ]);
            return response()->json(['status' => 'duplicate'], 200);
        }

        Cache::put($dedupeKey, true, now()->addMinutes(5));
        $payloadKey = 'webhook:payload:' . now()->timestamp . ':' . str()->ulid();
        Cache::put($payloadKey, $payload, now()->addMinutes(30));
        ProcessWebHookPayload::dispatchSync($payloadKey);
        Log::info('Webhook received', $payload["data"]);

        return response()->json([
            'status' => 'received'
        ], 200);
    }
}

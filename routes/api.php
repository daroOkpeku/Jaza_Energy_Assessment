<?php

use App\Http\Controllers\DataController;
use App\Http\Controllers\WebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/webhook/receive', [WebhookController::class, 'receive']);


Route::controller(DataController::class)->group(function () {
    Route::get('/deviceInformation', 'deviceInformation');
    Route::get('/latestTelemetry', 'latestTelemetry');
    Route::get('/telemetryHistory', 'telemetryHistory');
    Route::get('daily_aggregated', 'daily_aggregated');
});

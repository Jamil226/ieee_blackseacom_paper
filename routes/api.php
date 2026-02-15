<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\DeviceController;

Route::prefix('v1')->group(function () {
    Route::post('/device/register', [DeviceController::class, 'register'])
        ->middleware(['throttle:30,1']); // rate limit

    Route::post('/device/authenticate', [DeviceController::class, 'authenticate'])
        ->middleware(['throttle:60,1']);

    Route::post('/device/telemetry', [DeviceController::class, 'telemetry'])
        ->middleware(['throttle:120,1', 'v2x.session']); // custom session middleware

    Route::post('/device/emergency', [DeviceController::class, 'emergency'])
        ->middleware(['throttle:60,1', 'v2x.session']); // prioritized endpoint

    Route::get('/monitor/data', [DeviceController::class, 'getMonitorData']);
});

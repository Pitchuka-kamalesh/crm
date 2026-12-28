<?php

use Illuminate\Support\Facades\Route;
use Modules\Crm\Http\Controllers\CrmController;
use Modules\Crm\Http\Controllers\TelephonyWorkerController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('crms', CrmController::class)->names('crm');
});

// Asterisk worker: polls every second and reports call events, all from one address
Route::middleware('throttle:600,1')->group(function () {
    Route::get('/telephony/next', [TelephonyWorkerController::class, 'next']);
    Route::post('/telephony/ack', [TelephonyWorkerController::class, 'ack']);
    Route::post('/telephony/event', [TelephonyWorkerController::class, 'event']);
    Route::post('/telephony/recording', [TelephonyWorkerController::class, 'recording']);
});

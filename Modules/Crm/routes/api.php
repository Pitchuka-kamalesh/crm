<?php

use Illuminate\Support\Facades\Route;
use Modules\Crm\Http\Controllers\CrmController;
use Modules\Crm\Http\Controllers\TelephonyWorkerController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('crms', CrmController::class)->names('crm');
});

Route::get('/telephony/next', [TelephonyWorkerController::class, 'next'])
    ->middleware('throttle:120,1');
Route::post('/telephony/ack', [TelephonyWorkerController::class, 'ack'])
    ->middleware('throttle:120,1');

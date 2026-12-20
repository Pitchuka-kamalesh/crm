<?php

use Illuminate\Support\Facades\Route;
use Modules\Leads\Http\Controllers\LeadsController;

Route::middleware(['auth', 'role:1,2,3,4,7'])->group(function () {
    Route::get('/leads', [LeadsController::class, 'index'])->name('leads.overview');
    Route::get('/leads/index', [LeadsController::class, 'index'])->name('leads.index');
    Route::get('/leads/allottedleads', [LeadsController::class, 'index'])->name('leads.allotted');
        Route::get('/leads/leadsallocation', [LeadsController::class, 'index'])->name('leads.allocation');
     Route::get('/leads/leadsdetails', [LeadsController::class, 'leadsDetails'])->name('leads.details');
    Route::get('/leads/leadsdetails/export', [LeadsController::class, 'exportLeadsDetails'])->name('leads.details.export');
    Route::get('/leads/leadsdetails/{empcode}/items', [LeadsController::class, 'leadsDetailsItems'])->name('leads.details.items');

  Route::get('/leads/leadsdetails/{empcode}/items/export', [LeadsController::class, 'exportLeadsDetailsItems'])->name('leads.details.items.export');


    Route::get('/leads/leadsupload', [LeadsController::class, 'index'])->name('leads.upload');
    Route::post('/leads/upload-excel', [LeadsController::class, 'uploadExcel'])->name('leads.uploadExcel');
    Route::get('/leads/download-sample', [LeadsController::class, 'downloadSample'])->name('leads.downloadSample');
    Route::get('/leads/download', [LeadsController::class, 'downloadReport'])->name('leads.downloadReport');


    
    Route::get('/leads/leads input', [LeadsController::class, 'index'])->name('leads.input');
    Route::get('/leads/leadsinput', [LeadsController::class, 'index']);
    Route::get('/leads/leads-input', [LeadsController::class, 'index']);
    
    // 1-12-2026 new change as requiremnt 
    Route::post('/leads/store-input', [LeadsController::class, 'storeLeadInput'])->name('leads.storeInput');

    Route::post('/leads/allocate', [LeadsController::class, 'allocate'])->name('leads.allocate');
    Route::post('/leads/auto-allocate', [LeadsController::class, 'autoAllocate'])->name('leads.autoAllocate');
    Route::post('/leads/auto-allocate-queue', [LeadsController::class, 'autoAllocateQueue'])->name('leads.autoAllocateQueue');
    Route::post('/leads/log-task', [LeadsController::class, 'logTask'])->name('leads.logTask');
    Route::post('/leads/{applinano}/update-stage', [LeadsController::class, 'updateStage'])->name('leads.updateStage');
    Route::post('/leads/{applinano}/update-status', [LeadsController::class, 'updateStatus'])->name('leads.updateStatus');
    Route::post('/leads/{applinano}/apply-counseller-coupon', [LeadsController::class, 'applyCounsellerCoupon'])->name('leads.applyCounsellerCoupon');
    Route::post('/leads/{applinano}/remove-counseller-coupon', [LeadsController::class, 'removeCounsellerCoupon'])->name('leads.removeCounsellerCoupon');
    Route::get('/leads/{applinano}/history', [LeadsController::class, 'taskHistory'])->name('leads.taskHistory');
});


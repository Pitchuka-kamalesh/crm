<?php

use Illuminate\Support\Facades\Route;
use Modules\Leads\Http\Controllers\LeadsController;

Route::middleware(['auth', 'role:1,2,3,4,7'])->group(function () {
    

    Route::get('/leads', [LeadsController::class, 'index'])->name('leads.overview');
    Route::get('/leads/index', [LeadsController::class, 'index'])->name('leads.index');
    Route::get('/leads/allottedleads', [LeadsController::class, 'index'])->name('leads.allotted');
    Route::get('/leads/followups', [LeadsController::class, 'followupsHistory'])->name('leads.followups');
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

// Bulk Leads & Bulk Counsellor (role_id = 8) Routes — reads/writes crm.bulkleads
Route::middleware(['auth', 'role:1,2,3,7,8'])->group(function () {
    

    Route::get('/bulkleads', [LeadsController::class, 'index'])->name('bulkleads.overview');
    Route::get('/bulkleads/index', [LeadsController::class, 'index'])->name('bulkleads.index');
    Route::get('/bulkleads/allottedleads', [LeadsController::class, 'index'])->name('bulkleads.allotted');
    Route::get('/bulkleads/followups', [LeadsController::class, 'followupsHistory'])->name('bulkleads.followups');
    Route::get('/bulkleads/leadsallocation', [LeadsController::class, 'index'])->name('bulkleads.allocation');
    Route::get('/bulkleads/leadsdetails', [LeadsController::class, 'leadsDetails'])->name('bulkleads.details');
    Route::get('/bulkleads/leadsdetails/export', [LeadsController::class, 'exportLeadsDetails'])->name('bulkleads.details.export');

   
   
    Route::get('/bulkleads/leadsdetails/{empcode}/items', [LeadsController::class, 'leadsDetailsItems'])->name('bulkleads.details.items');
    Route::get('/bulkleads/leadsdetails/{empcode}/items/export', [LeadsController::class, 'exportLeadsDetailsItems'])->name('bulkleads.details.items.export');
    Route::get('/bulkleads/leadsupload', [LeadsController::class, 'index'])->name('bulkleads.upload');
    Route::post('/bulkleads/upload-excel', [LeadsController::class, 'uploadExcel'])->name('bulkleads.uploadExcel');
    Route::get('/bulkleads/download-sample', [LeadsController::class, 'downloadSample'])->name('bulkleads.downloadSample');
    Route::get('/bulkleads/download', [LeadsController::class, 'downloadReport'])->name('bulkleads.downloadReport');
    Route::post('/bulkleads/allocate', [LeadsController::class, 'allocate'])->name('bulkleads.allocate');
    Route::post('/bulkleads/auto-allocate', [LeadsController::class, 'autoAllocate'])->name('bulkleads.autoAllocate');
    Route::post('/bulkleads/auto-allocate-queue', [LeadsController::class, 'autoAllocateQueue'])->name('bulkleads.autoAllocateQueue');
    Route::post('/bulkleads/log-task', [LeadsController::class, 'logTask'])->name('bulkleads.logTask');
    Route::post('/bulkleads/{applinano}/update-stage', [LeadsController::class, 'updateStage'])->name('bulkleads.updateStage');
    Route::post('/bulkleads/{applinano}/update-status', [LeadsController::class, 'updateStatus'])->name('bulkleads.updateStatus');
    Route::post('/bulkleads/{applinano}/apply-counseller-coupon', [LeadsController::class, 'applyCounsellerCoupon'])->name('bulkleads.applyCounsellerCoupon');
    Route::post('/bulkleads/{applinano}/remove-counseller-coupon', [LeadsController::class, 'removeCounsellerCoupon'])->name('bulkleads.removeCounsellerCoupon');
    Route::get('/bulkleads/{applinano}/history', [LeadsController::class, 'taskHistory'])->name('bulkleads.taskHistory');
});

// Bulk Counsellor Attendance (DEO role_id = 6 only)
Route::middleware(['auth', 'role:6'])->group(function () {
    Route::get('/bulkleads/attendance', [LeadsController::class, 'bulkAttendance'])->name('bulkleads.attendance');
    Route::post('/bulkleads/attendance/save', [LeadsController::class, 'saveBulkAttendance'])->name('bulkleads.attendance.save');
});


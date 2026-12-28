<?php

use Illuminate\Support\Facades\Route;
use Modules\Crm\Http\Controllers\CrmController;
use Modules\Crm\Http\Controllers\CallController;
use Modules\Crm\Http\Controllers\CallKpiController;
use Modules\Crm\Http\Controllers\CallWebhookController;
use Modules\Crm\Http\Controllers\StudentKpiController;
use Modules\Crm\Http\Controllers\TelecallerKpiController;
use Modules\Crm\Http\Controllers\LeadsKpiController;
use Modules\Crm\Http\Controllers\DiscountCouponController;
use Modules\Crm\Http\Controllers\ErrorKpiController;
use Modules\Crm\Http\Controllers\ExamSlotsController;
use Modules\Crm\Http\Controllers\DeanDashboardController;
use Modules\Crm\Http\Controllers\RoleUploadController;
use Modules\Crm\Http\Controllers\ClickToCallController;

Route::middleware(['auth', 'role:4,2,3,6,7,8'])->group(function () {
    // CRM Navigation & Enquiries
    Route::get('/crm', [CrmController::class, 'index'])->name('crm.alias');
    Route::get('/crms', [CrmController::class, 'index'])->name('crm.index');
    Route::get('/crm/index', [CrmController::class, 'index']);
    Route::get('/crm/stddata', [CrmController::class, 'index'])->name('crm.stddata');
    Route::get('/crm/enquiry-list', [CrmController::class, 'index'])->name('crm.enquirylist');
    Route::get('/crm/stdsearch', [CrmController::class, 'index'])->name('crm.stdsearch');
    Route::get('/crm/register-list', [CrmController::class, 'index'])->name('crm.registerlist');
    Route::get('/crm/crmdatatracking', [CrmController::class, 'index'])->name('crm.crmdatatracking');
    Route::get('/crm/datatracking', [CrmController::class, 'index']);
    Route::get('/crm/employee-list', [CrmController::class, 'index'])->name('crm.employeelist');
    Route::get('/crm/employeelist', [CrmController::class, 'index']);
    Route::post('/crm/allot-leads', [CrmController::class, 'allotLeads'])->name('crm.allot');

    // Coupon Navigation in CRM
    Route::get('/crm/coupon-info', [CrmController::class, 'index'])->name('crm.couponinfo');
    Route::get('/crm/couponinfo', [CrmController::class, 'index']);
    Route::get('/coupoungenration', [CrmController::class, 'index'])->name('crm.coupoungenration');
    Route::get('/crm/coupoungenration', [CrmController::class, 'index']);
    Route::get('/crm/percoupongen', [CrmController::class, 'index'])->name('crm.percoupongen');
    Route::get('/percoupongen', [CrmController::class, 'index']);
    Route::get('/discountcoupon', [DiscountCouponController::class, 'index'])->name('crm.discountcoupon');
    Route::get('/crm/discountcoupon', [DiscountCouponController::class, 'index']);
    Route::post('/crm/discountcoupon/store', [DiscountCouponController::class, 'store'])->name('crm.discountcoupon.store');
    Route::post('/crm/discountcoupon/stop/{id}', [DiscountCouponController::class, 'stop'])->name('crm.discountcoupon.stop');
    Route::post('/crm/discountcoupon/activate/{id}', [DiscountCouponController::class, 'activate'])->name('crm.discountcoupon.activate');

    // KPI & Analytics Dashboards
    Route::get('/kpi', [StudentKpiController::class, 'index'])->name('kpi.index');
    Route::get('/kpi/index', [StudentKpiController::class, 'index']);
    
    
    Route::get('/kpi/studentkpi', [StudentKpiController::class, 'index'])->name('kpi.studentkpi');
    Route::get('/kpi/studentkpi/export', [StudentKpiController::class, 'export'])->name('kpi.studentkpi.export');
    Route::get('/kpi/telecallerkpi', [TelecallerKpiController::class, 'index'])->name('kpi.telecallerkpi');
    Route::get('/kpi/leadskpi', [LeadsKpiController::class, 'index'])->name('kpi.leadskpi');



   Route::get('/kpi/errors', [ErrorKpiController::class, 'index'])->name('kpi.errors');
    Route::get('/kpi/errors/export', [ErrorKpiController::class, 'export'])->name('kpi.errors.export');
      Route::post('/kpi/errors/clear', [ErrorKpiController::class, 'clearLogs'])->name('kpi.errors.clear');
});

// Call dashboard: telecallers see their own calls, the CRM incharge sees everyone
Route::middleware(['auth', 'role:2,4'])->group(function () {
    Route::get('/kpi/callkpi', [CallKpiController::class, 'index'])->name('kpi.callkpi');
});

// Exam Slots Calendar View (/exam/Emp-slots)
Route::middleware(['auth', 'role:4,6'])->group(function () {
    Route::get('/exam/Emp-slots', [ExamSlotsController::class, 'index'])->name('exam.empslots');
    Route::get('/exam/emp-slots', [ExamSlotsController::class, 'index']);
    Route::post('/exam/Emp-slots/save', [ExamSlotsController::class, 'saveSlot'])->name('exam.empslots.save');
    Route::post('/exam/Emp-slots/send-sms', [ExamSlotsController::class, 'sendTomorrowSms'])->name('exam.empslots.sendSms');
});

// No Exam Day Lock Calendar (DEO role_id = 6)
Route::middleware(['auth', 'role:6'])->group(function () {
    Route::get('/exam/no-exam-day', [ExamSlotsController::class, 'noExamDay'])->name('exam.noExamDay');
    Route::post('/exam/no-exam-day/lock', [ExamSlotsController::class, 'lockNoExamDay'])->name('exam.noExamDay.lock');
    Route::get('/exam/no-exam-day/students', [ExamSlotsController::class, 'noExamDayStudents'])->name('exam.noExamDay.students');
});

Route::middleware(['auth', 'role:1,2'])->group(function () {
    Route::get('/crm/role-upload', [RoleUploadController::class, 'index'])->name('crm.roleUpload');
    Route::post('/crm/role-upload/create', [RoleUploadController::class, 'storeSingle'])->name('crm.roleUpload.create');
    Route::post('/crm/role-upload/bulk', [RoleUploadController::class, 'storeBulk'])->name('crm.roleUpload.bulk');
    Route::get('/crm/role-upload/sample', [RoleUploadController::class, 'downloadSample'])->name('crm.roleUpload.sample');
});

// Route::middleware(['auth', 'role:1,2,3,4,7,8'])->group(function () {
//     Route::post('/crm/calls/initiate', [CallController::class, 'initiate'])->name('calls.initiate');
//     Route::get('/crm/calls/{call}', [CallController::class, 'show'])->name('calls.show');
//     Route::get('/crm/calls/{call}/recording', [CallController::class, 'recording'])->name('calls.recording');
// });
Route::middleware('auth','role:4,8')->group(function () {
    Route::post('/telephony/call', [ClickToCallController::class, 'call']);
    Route::get('/telephony/active', [ClickToCallController::class, 'active']);
    Route::get('/telephony/call/{ref}', [ClickToCallController::class, 'status'])->whereUuid('ref');
    Route::post('/telephony/hangup/{ref}', [ClickToCallController::class, 'hangup'])->whereUuid('ref');
});

// Telephony Provider Webhook (stateless, CSRF-exempt)
Route::post('/webhooks/call-status', CallWebhookController::class)
    ->withoutMiddleware('web')
    ->name('webhooks.call-status');

Route::get('/webhooks/pbx-pending', [CallWebhookController::class, 'pending'])
    ->withoutMiddleware('web')
    ->name('webhooks.pbx-pending');

Route::post('/webhooks/call-recording', [CallWebhookController::class, 'recording'])
    ->withoutMiddleware('web')
    ->name('webhooks.call-recording');
// Dean Executive Dashboard (role_id = 3)
Route::middleware(['auth', 'role:1,2,3'])->group(function () {
    Route::get('/dean/dashboard', [DeanDashboardController::class, 'deanDashboard'])->name('dean.dashboard');
    Route::get('/Dashoard/Dashoard', [DeanDashboardController::class, 'deanDashboard']);
    Route::get('/Dashoard/dashoard', [DeanDashboardController::class, 'deanDashboard']);
    Route::get('/Dashboard/Dashoard', [DeanDashboardController::class, 'deanDashboard']);
});

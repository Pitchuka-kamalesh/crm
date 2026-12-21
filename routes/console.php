<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Modules\Leads\Models\Lead;
use Modules\Leads\Services\TelecallerService;
use Illuminate\Support\Facades\Schedule;


Artisan::command('leads:auto-allocate {--count=100 : Fixed number of leads to allocate per run (0 for all unallocated)} {--wait-minutes=120 : Minimum waiting period in minutes before a lead can be auto-allocated (0 for no wait)}', function () {
    $this->info('Starting round-robin lead allocation...');
    $requestedCount = (int) $this->option('count');
    $waitMinutes = max(0, (int) $this->option('wait-minutes'));
    $cutoff = $waitMinutes > 0 ? now()->subMinutes($waitMinutes) : null;

    $unallocatedQuery = \Modules\Leads\Models\Lead::where(function ($q) {
        $q->whereNull('empcode')->orWhere('empcode', '0');
    });
    if ($cutoff !== null) {
        $unallocatedQuery->where('log_timestamp', '<=', $cutoff);
    }
    $unallocatedCount = $unallocatedQuery->count();

    if ($unallocatedCount <= 0) {
        $this->comment('No eligible unallocated leads found in queue.');
        return 0;
    }

    $count = $requestedCount > 0 ? min($requestedCount, $unallocatedCount) : $unallocatedCount;

    $res = \Modules\Leads\Services\TelecallerService::autoAllocateRoundRobin(
        $count,
        'CLI_SCHEDULER',
        '127.0.0.1',
        $waitMinutes > 0 ? $waitMinutes : null
    );
    if ($res['success']) {
        $this->info($res['message']);
        return 0;
    } else {
        $this->error($res['message']);
        return 1;
    }
})->purpose('Auto-allocate a fixed batch of unallocated leads across telecallers in ASC round-robin sequence');

Schedule::command('leads:auto-allocate --count=100 --wait-minutes=120')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

/**
 * Send Exam Slot Reminder SMS (DLT Template 1777179610498632681) to students
 * whose exam is scheduled for tomorrow, using contact numbers, examcode, and
 * resumecode entered in /exam/Emp-slots (crm.emp_exam_slots).
 *
 * Usage:
 *   php artisan exam:send-tomorrow-slot-sms              # Sends for tomorrow
 *   php artisan exam:send-tomorrow-slot-sms --dry-run    # Preview without sending
 *   php artisan exam:send-tomorrow-slot-sms --date=2026-12-14 --force
 */
Artisan::command('exam:send-tomorrow-slot-sms {--date= : Target exam date YYYY-MM-DD (defaults to tomorrow)} {--dry-run : Preview SMS messages without sending} {--force : Re-send even if already sent today}', function () {
    $dateOpt = trim((string) $this->option('date'));
    $dryRun = (bool) $this->option('dry-run');
    $force = (bool) $this->option('force');

    $this->info('Checking exam slot SMS reminders' . ($dateOpt !== '' ? " for {$dateOpt}" : ' for tomorrow') . ($dryRun ? ' [DRY RUN]' : '') . '...');

    $res = \Modules\Crm\Http\Controllers\ExamSlotsController::dispatchExamSlotReminderSms(
        targetDate: $dateOpt !== '' ? $dateOpt : null,
        dryRun: $dryRun,
        force: $force,
    );

    foreach ($res['logs'] as $log) {
        $level = $log['level'];
        $this->{$level}($log['text']);
    }
    foreach ($res['previews'] as $preview) {
        $this->line($preview);
    }

    $this->info($res['message']);
    return 0;
})->purpose('Send tomorrow exam slot reminder SMS (DLT 1777179610498632681) to scheduled students');

Schedule::command('exam:send-tomorrow-slot-sms')
    ->dailyAt('16:18')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();


    Schedule::call(function () {
    \Modules\Crm\Models\CallLog::where('status', 'initiated')
        ->where('created_at', '<', now()->subMinutes(2))
        ->update(['status' => 'failed', 'error' => 'Agent did not answer', 'updated_at' => now()]);

    \Modules\Crm\Models\CallLog::whereIn('status', ['ringing', 'answered'])
        ->where('updated_at', '<', now()->subHours(2))
        ->update(['status' => 'completed', 'updated_at' => now()]);
})->name('calls:close-stale')->everyMinute()->withoutOverlapping();
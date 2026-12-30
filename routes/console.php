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
    \Modules\Crm\Services\TelephonyQueue::closeStale();

    \Modules\Crm\Models\CallLog::where('status', 'initiated')
        ->where('created_at', '<', now()->subMinutes(2))
        ->update(['status' => 'failed', 'error' => 'Agent did not answer', 'updated_at' => now()]);

    \Modules\Crm\Models\CallLog::whereIn('status', ['ringing', 'answered'])
        ->where('updated_at', '<', now()->subHours(2))
        ->update(['status' => 'completed', 'updated_at' => now()]);
})->name('calls:close-stale')->everyMinute()->withoutOverlapping();

/**
 * Which desk phone rings when a telecaller clicks "Call to student".
 *
 * Usage:
 *   php artisan telephony:extension                  # List
 *   php artisan telephony:extension 03434 1009       # Employee 03434 uses extension 1009
 *   php artisan telephony:extension 03434 --remove
 */
Artisan::command('telephony:extension {emp_code? : Employee code (login usercode)} {extension? : Asterisk extension, 3-6 digits} {--remove : Remove the extension of this employee}', function () {
    $table = \Illuminate\Support\Facades\DB::table('crm.telecaller_extensions');
    $empCode = trim((string) $this->argument('emp_code'));
    $extension = trim((string) $this->argument('extension'));

    if ($empCode === '') {
        $this->table(['Employee', 'Extension'], $table->orderBy('extension')->get(['emp_code', 'extension'])->map(fn ($row) => [$row->emp_code, $row->extension])->all());
        return 0;
    }
    if ($this->option('remove')) {
        $this->info($table->where('emp_code', $empCode)->delete() ? "Extension of {$empCode} removed." : "{$empCode} has no extension.");
        return 0;
    }
    if (!preg_match('/^\d{3,6}$/', $extension)) {
        $this->error('Extension must have 3 to 6 digits.');
        return 1;
    }
    if (!\Modules\Auth\Models\User::where('usercode', $empCode)->exists()) {
        $this->error("No CRM login has the employee code {$empCode}.");
        return 1;
    }
    $owner = (clone $table)->where('extension', $extension)->where('emp_code', '!=', $empCode)->value('emp_code');
    if ($owner !== null) {
        $this->error("Extension {$extension} belongs to {$owner}. Remove it there first: php artisan telephony:extension {$owner} --remove");
        return 1;
    }
    $table->updateOrInsert(['emp_code' => $empCode], ['extension' => $extension, 'updated_at' => now()]);
    $this->info("{$empCode} now uses extension {$extension}.");
    return 0;
})->purpose('List or set the Asterisk extension of a telecaller');

/**
 * Ask PayU about payments that never came back to the CRM (student paid and closed the browser).
 *
 * Usage:
 *   php artisan payu:check-payments                         # Payments of the last 2 hours
 *   php artisan payu:check-payments --hours=720 --dry-run   # Last 30 days, only show what PayU says
 */
Artisan::command('payu:check-payments {--hours=2 : How far back to look} {--dry-run : Show the answers of PayU without saving them}', function () {
    $payments = \App\Models\PayDetail::whereIn('txnstatus', ['initiated', 'failed'])
        ->whereNotNull('txncrmid')
        ->where('txndatetime', '>=', now()->subHours(max(1, (int) $this->option('hours'))))
        ->orderBy('feeid')
        ->get();
    $dryRun = (bool) $this->option('dry-run');
    try {
        $results = app(\Modules\Finance\Services\PaymentRecorder::class)->checkWithPayU($payments, !$dryRun);
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error('[PayU] Payment check failed', ['error' => $e->getMessage()]);
        $this->error('PayU could not be asked: ' . $e->getMessage());
        return 1;
    }

    $paid = array_keys(array_filter($results, fn ($r) => $r['result'] === 'success'));
    $rows = $payments->whereIn('txncrmid', $paid)->map(fn ($p) => [$p->txncrmid, $p->applino, $p->txndatetime]);
    if ($rows->isNotEmpty()) {
        $this->table(['Transaction', 'Application', 'Started'], $rows->all());
    }
    $this->info(count($results) . ' payments checked, ' . count($paid) . ($dryRun ? ' are paid at PayU (nothing saved).' : ' found paid and saved.'));
    return 0;
})->purpose('Save PayU payments whose result never reached the CRM');

Schedule::command('payu:check-payments --hours=2')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('payu:check-payments --hours=168')->hourlyAt(17)->withoutOverlapping();

<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Modules\Leads\Services\TelecallerService;

Artisan::command('leads:auto-allocate
    {--count=100 : Fixed number of leads to allocate per run (0 for all unallocated)}
    {--wait-minutes=120 : Minimum waiting period in minutes before a lead can be auto-allocated (0 for no wait)}',
    function () {
        $requested   = max(0, (int) $this->option('count'));
        $waitMinutes = max(0, (int) $this->option('wait-minutes'));

        $this->info('[' . now()->format('Y-m-d H:i:s') . '] Starting round-robin lead allocation...');

        // Clock check (PostgreSQL): wall-clock time in PHP vs in the DB session.
        // If they differ, the 2-hour wait is off by the same amount.
        $clock  = DB::selectOne("SELECT to_char(LOCALTIMESTAMP, 'YYYY-MM-DD HH24:MI:SS') AS db_now, current_setting('TimeZone') AS db_tz");
        $phpNow = now()->format('Y-m-d H:i:s');
        $diffMin = (int) round(abs(strtotime($phpNow) - strtotime($clock->db_now)) / 60);
        if ($diffMin > 1) {
            $this->warn("Clock mismatch: PHP {$phpNow} (" . config('app.timezone') . ") vs DB {$clock->db_now} ({$clock->db_tz}), {$diffMin} min apart. "
                . "Set APP_TIMEZONE=Asia/Kolkata (or align the DB TimeZone) so both agree.");
        }

        $unallocated = TelecallerService::eligibleLeadsQuery(null)->count();
        $eligible    = TelecallerService::eligibleLeadsQuery($waitMinutes ?: null)->count();
        $this->line("Unallocated leads: {$unallocated} | older than {$waitMinutes} min: {$eligible}");

        if ($eligible === 0) {
            $this->comment('No eligible unallocated leads found in queue.');
            return 0;
        }

        $count = $requested > 0 ? min($requested, $eligible) : $eligible;   // --count=0 means "all eligible"

        $res = TelecallerService::autoAllocateRoundRobin(
            $count,
            'CLI_SCHEDULER',
            '127.0.0.1',
            $waitMinutes ?: null
        );

        foreach (($res['summary'] ?? []) as $name => $s) {
            $this->line(sprintf('  %-10s %-30s +%d  (bucket %s / 10,000)',
                $s['empcode'], $name, $s['allocated_now'], number_format($s['total_in_bucket'])));
        }

        if ($res['success']) {
            $this->info($res['message'] . (isset($res['last_empcode']) ? " Next run starts after {$res['last_empcode']}." : ''));
            return 0;
        }

        $this->error($res['message']);
        return 1;
    }
)->purpose('Auto-allocate a fixed batch of unallocated leads across telecallers in ASC round-robin sequence');

Schedule::command('leads:auto-allocate --count=100 --wait-minutes=120')
    ->everyFifteenMinutes()
    // Lock expires after 10 min (default is 24 h, so one crashed run blocked a whole day).
    ->withoutOverlapping(10)
    ->appendOutputTo(storage_path('logs/leads-auto-allocate.log'));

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
})->purpose('Send tomorrow exam slot reminder SMS to scheduled students');

Schedule::command('exam:send-tomorrow-slot-sms')
    ->dailyAt('17:01')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();

Schedule::command('mail:send-daily-report')
    ->dailyAt((string) config('mail.daily_report.time', '17:00'))
    ->timezone((string) config('mail.daily_report.timezone', 'Asia/Kolkata'))
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/daily-crm-report.log'));

    
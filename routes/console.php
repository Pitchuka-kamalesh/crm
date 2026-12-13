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
    $tz = 'Asia/Kolkata';
    $dateOpt = trim((string) $this->option('date'));
    $targetDate = $dateOpt !== ''
        ? \Carbon\Carbon::parse($dateOpt, $tz)->format('Y-m-d')
        : \Carbon\Carbon::tomorrow($tz)->format('Y-m-d');
    $dryRun = (bool) $this->option('dry-run');
    $force = (bool) $this->option('force');

    $this->info("Checking exam slot SMS reminders for {$targetDate}" . ($dryRun ? ' [DRY RUN]' : '') . '...');

    $slotRows = \Modules\Crm\Models\EmpExamSlot::whereDate('date', $targetDate)
        ->get()
        ->keyBy('slot');

    if ($slotRows->isEmpty()) {
        $this->warn("No EmpExamSlot entries found in crm.emp_exam_slots for {$targetDate}.");
        return 0;
    }

    $schedules = \App\Models\ExamSchedule::with('student')
        ->whereDate('examdate', $targetDate)
        ->get();

    if ($schedules->isEmpty()) {
        $this->comment("No student exam schedules found in finance.exam_schedule for {$targetDate}.");
        return 0;
    }

    $smsService = app(\Modules\Sms\Services\SmsService::class);
    $templateId = config('services.jiocx_sms.template_exam_slot', '1777179610498632681');
    $todayStart = \Carbon\Carbon::today($tz);

    $sent = 0;
    $skipped = 0;

    foreach ($schedules as $schedule) {
        $slotUpper = strtoupper((string) $schedule->exam_slot);
        if (str_contains($slotUpper, 'SLOT 1') || str_contains($slotUpper, 'S1') || str_contains($slotUpper, '11')) {
            $slotKey = 'Slot 1';
        } elseif (str_contains($slotUpper, 'SLOT 2') || str_contains($slotUpper, 'S2') || str_contains($slotUpper, '2:00') || str_contains($slotUpper, '2 PM')) {
            $slotKey = 'Slot 2';
        } else {
            $this->warn("Skipping applino {$schedule->applino}: unrecognized slot '{$schedule->exam_slot}'.");
            $skipped++;
            continue;
        }

        $slotInfo = $slotRows->get($slotKey);
        if (!$slotInfo) {
            $this->warn("Skipping applino {$schedule->applino}: {$slotKey} not configured in crm.emp_exam_slots for {$targetDate}.");
            $skipped++;
            continue;
        }

        $contactPhones = implode(', ', array_filter([
            trim((string) ($slotInfo->ph1 ?? '')),
            trim((string) ($slotInfo->ph2 ?? '')),
            trim((string) ($slotInfo->ph3 ?? '')),
            trim((string) ($slotInfo->ph4 ?? '')),
        ], fn ($p) => $p !== ''));

        $examCode = trim((string) ($slotInfo->examcode ?? ''));
        $resumeCode = trim((string) ($slotInfo->resumecode ?? ''));
        $validFor = trim((string) ($slotInfo->d1 ?? ''))
            ?: (\Carbon\Carbon::parse($targetDate)->format('d-m-Y') . ($slotKey === 'Slot 1' ? ' between 11AM and 1 PM' : ' between 2:00PM and 4:00 PM'));

        if ($contactPhones === '' || $examCode === '' || $resumeCode === '') {
            $this->warn("Skipping applino {$schedule->applino} ({$slotKey}): missing contact phone(s), examcode, or resumecode in crm.emp_exam_slots.");
            $skipped++;
            continue;
        }

        $studentPhone = trim((string) ($schedule->phoneno ?: ($schedule->student?->phoneno ?? '')));
        if ($studentPhone === '') {
            $this->warn("Skipping applino {$schedule->applino}: student phone number is empty.");
            $skipped++;
            continue;
        }

        $studentName = trim((string) ($schedule->student?->name ?? '')) ?: 'Student';

        // TODO: Replace this temporary fallback with the real Hall Ticket Number column
        // once added (e.g. $schedule->hall_ticket_no ?? $schedule->student?->hall_ticket_no).
        $hallTicketNo = trim((string) ($schedule->crmid ?: $schedule->applino));

        $cleanPhone = substr(preg_replace('/[^0-9]/', '', $studentPhone), -10);
        if (!$force && $cleanPhone !== '') {
            $alreadySent = \Modules\Sms\Models\SmsLog::where('var2', $templateId)
                ->where('smstophone', $cleanPhone)
                ->where('datetime', '>=', $todayStart)
                ->exists();
            if ($alreadySent) {
                $this->comment("Already sent today to {$cleanPhone} (applino {$schedule->applino}); skipping.");
                $skipped++;
                continue;
            }
        }

        if ($dryRun) {
            $preview = $smsService->buildExamSlotReminderBody(
                studentName: $studentName,
                hallTicketNo: $hallTicketNo,
                examCode: $examCode,
                resumeCode: $resumeCode,
                contactPhones: $contactPhones,
                validFor: $validFor,
            );
            $this->line("---- DRY RUN TO {$cleanPhone} ({$slotKey}) ----\n{$preview}\n");
            $sent++;
            continue;
        }

        $res = $smsService->sendExamSlotReminderSms(
            phone: $studentPhone,
            studentName: $studentName,
            hallTicketNo: $hallTicketNo,
            examCode: $examCode,
            resumeCode: $resumeCode,
            contactPhones: $contactPhones,
            validFor: $validFor,
            registerNo: (string) $schedule->applino,
        );

        if (!empty($res['success'])) {
            $this->info("Sent {$slotKey} SMS to {$cleanPhone} (applino {$schedule->applino}).");
            $sent++;
        } else {
            $this->error("Failed {$slotKey} SMS to {$cleanPhone} (applino {$schedule->applino}): " . json_encode($res['data'] ?? $res['status']));
            $skipped++;
        }
    }

    $this->info("Done. Processed/Sent: {$sent}, Skipped: {$skipped}.");
    return 0;
})->purpose('Send tomorrow exam slot reminder SMS (DLT 1777179610498632681) to scheduled students');

Schedule::command('exam:send-tomorrow-slot-sms')
    ->dailyAt('17:01')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();

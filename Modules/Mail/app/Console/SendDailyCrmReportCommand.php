<?php

namespace Modules\Mail\Console;

use Illuminate\Console\Command;
use Modules\Mail\Services\DailyReportService;
use Modules\Mail\Services\MailService;

class SendDailyCrmReportCommand extends Command
{
    protected $signature = 'mail:send-daily-report
        {--date= : Report date in YYYY-MM-DD format (defaults to today)}
        {--to= : Comma-separated recipient email(s) overriding MAIL_DAILY_REPORT_TO}
        {--dry-run : Display report summary without sending email}';

    protected $description = 'Send the daily 5:00 PM VFSTR CRM & Bulk Counsellor summary email report';

    public function handle(DailyReportService $reportService, MailService $mailService): int
    {
        if (!config('mail.daily_report.enabled', true) && !$this->option('to') && !$this->option('dry-run')) {
            $this->comment('Daily CRM report email is disabled (MAIL_DAILY_REPORT_ENABLED=false).');
            return self::SUCCESS;
        }

        $dateOpt = trim((string) $this->option('date'));
        $toOpt = trim((string) $this->option('to'));
        $dryRun = (bool) $this->option('dry-run');

        $report = $reportService->buildReport($dateOpt !== '' ? $dateOpt : null);

        $this->info("VFSTR CRM Daily Report — {$report['date_label']}");
        $this->line(sprintf(
            '  Bulk Counsellors Present: %d / %d (Absent: %d, Not Marked: %d)',
            $report['attendance']['present'],
            $report['attendance']['total_counsellors'],
            $report['attendance']['absent'],
            $report['attendance']['not_marked']
        ));
        $this->line(sprintf(
            '  Bulk Leads Allotted Today: %d (Attendance: %d | Unallocated Queue: %d)',
            $report['attendance']['bulk_allocated_today'],
            $report['attendance']['attendance_leads_allocated'],
            $report['leads']['bulk']['unallocated']
        ));
        $this->line(sprintf(
            '  Fees Paid Today: %d (INR %s) | Total Paid: %d (INR %s)',
            $report['admissions']['payments_today_count'],
            number_format($report['admissions']['payments_today_amount'], 2),
            $report['admissions']['payments_total_count'],
            number_format($report['admissions']['payments_total_amount'], 2)
        ));
        $this->line(sprintf(
            '  Registrations Today: %d | Exam Slots Today: %d | Calls Today: %d | Follow-ups Due: %d',
            $report['admissions']['registrations_today'],
            $report['admissions']['exam_booked_today'],
            $report['calling']['total_calls_today'],
            $report['calling']['followups_due_today']
        ));

        if ($dryRun) {
            $this->comment('[DRY RUN] Email was NOT sent.');
            return self::SUCCESS;
        }

        $recipients = null;
        if ($toOpt !== '') {
            $recipients = array_values(array_filter(array_map('trim', explode(',', $toOpt))));
        }

        $result = $mailService->sendDailyReport($dateOpt !== '' ? $dateOpt : null, $recipients);

        if (!empty($result['success'])) {
            $this->info($result['message']);
            return self::SUCCESS;
        }

        $this->error($result['message'] ?? 'Failed to send daily report email.');
        return self::FAILURE;
    }
}

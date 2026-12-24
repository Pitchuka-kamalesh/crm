# Daily 5:00 PM CRM & Bulk Counsellor Report Mail Guide (24 Dec 2026)

> **What this adds:**
> - Automated daily email sent at **5:00 PM (`Asia/Kolkata`)** via `Modules/Mail`.
> - Includes **Bulk Counsellor Attendance** (Present / Absent / Not Marked + per-counsellor leads allotted today, bucket total, calls today, follow-ups set today), **Bulk & Regular Lead Queues**, **New Registrations**, **Fee Payments & Revenue (₹)**, **Exam Slots Booked / Tomorrow's Exams**, **Coupons Used**, **Calling Activity & Dispositions**, **Latest 15 Fee-Paid Students Today**, and **Upcoming Locked No-Exam Days**.
> - Supports multiple recipients (comma-separated) via `MAIL_DAILY_REPORT_TO`, plus `--date=`, `--to=`, and `--dry-run` options.
> - **No database schema changes / SQL required** (uses existing tables; optional tables `crm.no_exam_days`, `crm.bulk_counsellor_attendance`, and `crm.telecaller_leads_tasks.followup_date` are safely wrapped in `try/catch`).

---
## 1. `.env` Configuration

Update your `.env` (keep your existing `MAIL_USERNAME`, `MAIL_PASSWORD`, and `MAIL_FROM_ADDRESS` SMTP sender credentials):

**OLD CODE (find in `.env`):**
```env
MAIL_MAILER=log
MAIL_SCHEME=null
MAIL_HOST=smtp.office365.com
MAIL_PORT=587
MAIL_USERNAME=<YOUR_OFFICE365_SENDER_EMAIL>
MAIL_PASSWORD='<YOUR_SMTP_PASSWORD>'
MAIL_FROM_ADDRESS=<YOUR_OFFICE365_SENDER_EMAIL>
MAIL_FROM_NAME="Vignan CRM"
```

**NEW CODE (replace / add below mail block):**
```env
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.office365.com
MAIL_PORT=587
MAIL_USERNAME=<YOUR_OFFICE365_SENDER_EMAIL>
MAIL_PASSWORD='<YOUR_SMTP_PASSWORD>'
MAIL_FROM_ADDRESS=<YOUR_OFFICE365_SENDER_EMAIL>
MAIL_FROM_NAME="Vignan CRM"
# Daily 5 PM CRM Report Email (comma-separate for multiple recipients)
MAIL_DAILY_REPORT_ENABLED=true
MAIL_DAILY_REPORT_TO=hemanthvucha1@gmail.com
MAIL_DAILY_REPORT_TIME=17:00
MAIL_DAILY_REPORT_TIMEZONE=Asia/Kolkata
```

> **Production tip:** Replace `MAIL_DAILY_REPORT_TO` with the official recipient email(s), e.g. `director@vignan.ac.in,admissions@vignan.ac.in`.

---
## 2. New Files Created

### `Modules/Mail/app/Services/DailyReportService.php`
```php
<?php

namespace Modules\Mail\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Models\Employee;
use Modules\Auth\Services\RoleService;
use Modules\Crm\Models\CrmStudentRegistration;
use Modules\Crm\Models\NoExamDay;
use Modules\Leads\Models\BulkCounsellorAttendance;
use Modules\Leads\Models\BulkLead;
use Modules\Leads\Models\Lead;
use Modules\Leads\Models\TelecallerLeadTask;
use Modules\Leads\Services\BulkTelecallerService;

class DailyReportService
{
    /**
     * Build a comprehensive daily CRM & Bulk Counsellor report payload for the given date (YYYY-MM-DD).
     */
    public function buildReport(?string $date = null): array
    {
        $reportDate = $date
            ? Carbon::parse($date, config('app.timezone', 'Asia/Kolkata'))->toDateString()
            : now()->toDateString();

        $dateLabel = Carbon::parse($reportDate)->format('d M Y (l)');
        $tomorrowDate = Carbon::parse($reportDate)->addDay()->toDateString();

        $bulkCounsellors = BulkTelecallerService::getTelecallers()
            ->sortBy('emp_code', SORT_NATURAL)
            ->values();

        $attendanceToday = collect();
        try {
            $attendanceToday = BulkCounsellorAttendance::whereDate('attendance_date', $reportDate)
                ->get()
                ->keyBy(fn ($r) => trim((string) $r->emp_code));
        } catch (\Throwable $e) {}

        $bulkAllocatedTodayByEmp = [];
        $bulkTotalBucketByEmp = [];
        try {
            $empCodes = $bulkCounsellors->pluck('emp_code')->map(fn ($c) => trim((string) $c))->filter()->values()->all();
            if (!empty($empCodes)) {
                $bulkAllocatedTodayByEmp = BulkLead::whereIn('empcode', $empCodes)
                    ->whereDate('allocated_at', $reportDate)
                    ->selectRaw('empcode, count(*) as total')
                    ->groupBy('empcode')
                    ->pluck('total', 'empcode')
                    ->all();

                $bulkTotalBucketByEmp = BulkLead::whereIn('empcode', $empCodes)
                    ->selectRaw('empcode, count(*) as total')
                    ->groupBy('empcode')
                    ->pluck('total', 'empcode')
                    ->all();
            }
        } catch (\Throwable $e) {}

        $tasksTodayByEmp = [];
        $followupsCreatedTodayByEmp = [];
        $dispositionsToday = [
            'Interested' => 0,
            'Not Interested' => 0,
            'Call Me Later' => 0,
            'Not Answered' => 0,
            'Not Reachable / Switch Off' => 0,
            'Other / Stage Update' => 0,
        ];
        $totalCallsToday = 0;
        $uniqueStudentsContactedToday = 0;
        $followupsDueToday = 0;
        $upcomingFollowups = 0;
        $followupsScheduledToday = 0;

        try {
            $todayTasks = TelecallerLeadTask::whereDate('log_timestamp', $reportDate)
                ->get(['empcode', 'phoneno', 'stage_name', 'stage_remark', 'followup_date']);

            $totalCallsToday = $todayTasks->count();
            $uniqueStudentsContactedToday = $todayTasks->pluck('phoneno')->filter()->unique()->count();

            foreach ($todayTasks as $task) {
                $emp = trim((string) ($task->empcode ?? ''));
                if ($emp !== '') {
                    $tasksTodayByEmp[$emp] = ($tasksTodayByEmp[$emp] ?? 0) + 1;
                }
                if (!empty($task->followup_date)) {
                    $followupsScheduledToday++;
                    if ($emp !== '') {
                        $followupsCreatedTodayByEmp[$emp] = ($followupsCreatedTodayByEmp[$emp] ?? 0) + 1;
                    }
                }

                $remark = strtolower(trim((string) ($task->stage_remark ?? '')));
                if (str_starts_with($remark, 'interested')) {
                    $dispositionsToday['Interested']++;
                } elseif (str_starts_with($remark, 'not interested')) {
                    $dispositionsToday['Not Interested']++;
                } elseif (str_starts_with($remark, 'call me later') || str_starts_with($remark, 'call back')) {
                    $dispositionsToday['Call Me Later']++;
                } elseif (str_starts_with($remark, 'not answered')) {
                    $dispositionsToday['Not Answered']++;
                } elseif (str_starts_with($remark, 'not reachable') || str_contains($remark, 'switch off')) {
                    $dispositionsToday['Not Reachable / Switch Off']++;
                } else {
                    $dispositionsToday['Other / Stage Update']++;
                }
            }

            $followupsDueToday = TelecallerLeadTask::whereDate('followup_date', $reportDate)->count();
            $upcomingFollowups = TelecallerLeadTask::whereDate('followup_date', '>', $reportDate)->count();
        } catch (\Throwable $e) {}

        $bulkCounsellorRows = [];
        $presentCount = 0;
        $absentCount = 0;
        $notMarkedCount = 0;
        $attendanceLeadsAllocatedTotal = 0;
        $bulkAllocatedTodayTotal = 0;

        foreach ($bulkCounsellors as $c) {
            $code = trim((string) $c->emp_code);
            $att = $attendanceToday->get($code);

            if ($att) {
                if ((bool) $att->is_present) {
                    $status = 'Present';
                    $presentCount++;
                } else {
                    $status = 'Absent';
                    $absentCount++;
                }
                $attLeads = (int) ($att->leads_allocated_count ?? 0);
                $markedAt = $att->marked_at ? Carbon::parse($att->marked_at)->format('h:i A') : '-';
            } else {
                $status = 'Not Marked';
                $notMarkedCount++;
                $attLeads = 0;
                $markedAt = '-';
            }

            $allocatedToday = (int) ($bulkAllocatedTodayByEmp[$code] ?? 0);
            $bucketTotal = (int) ($bulkTotalBucketByEmp[$code] ?? 0);
            $callsToday = (int) ($tasksTodayByEmp[$code] ?? 0);
            $followupsToday = (int) ($followupsCreatedTodayByEmp[$code] ?? 0);

            $attendanceLeadsAllocatedTotal += $attLeads;
            $bulkAllocatedTodayTotal += $allocatedToday;

            $bulkCounsellorRows[] = [
                'emp_code' => $code,
                'full_name' => (string) ($c->full_name ?? $code),
                'status' => $status,
                'marked_at' => $markedAt,
                'att_leads_allocated' => $attLeads,
                'allocated_today' => $allocatedToday,
                'bucket_total' => $bucketTotal,
                'calls_today' => $callsToday,
                'followups_today' => $followupsToday,
            ];
        }

        // Queue & leads summary (Bulk + Regular)
        $regularLeads = $this->leadStats(Lead::class, $reportDate);
        $bulkLeads = $this->leadStats(BulkLead::class, $reportDate);

        // Regular telecaller calling summary (Role 4)
        $regularTelecallerCount = 0;
        try {
            $regularTelecallerCount = Employee::where(function ($q) {
                $q->where('role_id', RoleService::telecallerRoleId())
                    ->orWhereHas('roleAssigned', fn ($rq) => $rq->where('roles_role_id', RoleService::telecallerRoleId()));
            })->count();
        } catch (\Throwable $e) {}

        // Registrations & Funnel
        $registrationsToday = 0;
        $registrationsTotal = 0;
        $stageTotals = [
            'fee_paid_stage' => 0,
            'exam_slot_stage' => 0,
        ];
        try {
            $registrationsTotal = CrmStudentRegistration::count();
            $registrationsToday = CrmStudentRegistration::whereDate('log_timestamp', $reportDate)->count();
            $stageTotals['fee_paid_stage'] = CrmStudentRegistration::whereIn(DB::raw('LOWER(stage1)'), ['paid', 'completed'])->count();
            $stageTotals['exam_slot_stage'] = CrmStudentRegistration::where(DB::raw('LOWER(stage5)'), 'completed')->count();
        } catch (\Throwable $e) {}

        // Fee Payments (finance.paydetails)
        $paymentsTodayCount = 0;
        $paymentsTodayAmount = 0.0;
        $paymentsTotalCount = 0;
        $paymentsTotalAmount = 0.0;
        $paymentsFailedToday = 0;
        $paymentsInitiatedToday = 0;
        $recentPaidStudents = [];

        try {
            $paidTodayQuery = DB::table('finance.paydetails')
                ->whereRaw("LOWER(txnstatus) = 'success'")
                ->whereDate(DB::raw('COALESCE(txndatetime, log_timestamp)'), $reportDate);

            $paymentsTodayCount = (clone $paidTodayQuery)->count();
            $paymentsTodayAmount = (float) ((clone $paidTodayQuery)->sum('paidamount') ?? 0);

            $paidTotalQuery = DB::table('finance.paydetails')
                ->whereRaw("LOWER(txnstatus) = 'success'");
            $paymentsTotalCount = (clone $paidTotalQuery)->count();
            $paymentsTotalAmount = (float) ((clone $paidTotalQuery)->sum('paidamount') ?? 0);

            $paymentsFailedToday = DB::table('finance.paydetails')
                ->whereRaw("LOWER(txnstatus) = 'failed'")
                ->whereDate(DB::raw('COALESCE(txndatetime, log_timestamp)'), $reportDate)
                ->count();

            $paymentsInitiatedToday = DB::table('finance.paydetails')
                ->whereRaw("LOWER(txnstatus) = 'initiated'")
                ->whereDate(DB::raw('COALESCE(txndatetime, log_timestamp)'), $reportDate)
                ->count();

            $recentPaidRows = DB::table('finance.paydetails as p')
                ->leftJoin('crm.student_registration as s', 's.applinano', '=', 'p.applino')
                ->whereRaw("LOWER(p.txnstatus) = 'success'")
                ->whereDate(DB::raw('COALESCE(p.txndatetime, p.log_timestamp)'), $reportDate)
                ->orderByDesc(DB::raw('COALESCE(p.txndatetime, p.log_timestamp)'))
                ->limit(15)
                ->get([
                    'p.applino',
                    's.name as student_name',
                    's.phoneno',
                    's.programlevel',
                    'p.paidamount',
                    'p.txnpayuid',
                    'p.defcoupon',
                    'p.percoupon',
                    DB::raw('COALESCE(p.txndatetime, p.log_timestamp) as paid_at'),
                ]);

            foreach ($recentPaidRows as $row) {
                $coupons = array_filter([trim((string) ($row->defcoupon ?? '')), trim((string) ($row->percoupon ?? ''))]);
                $recentPaidStudents[] = [
                    'applino' => (string) ($row->applino ?? '-'),
                    'name' => (string) ($row->student_name ?? '-'),
                    'phoneno' => (string) ($row->phoneno ?? '-'),
                    'program' => (string) ($row->programlevel ?? '-'),
                    'amount' => (float) ($row->paidamount ?? 0),
                    'txn_id' => (string) ($row->txnpayuid ?? '-'),
                    'coupon' => !empty($coupons) ? implode(' + ', $coupons) : '-',
                    'paid_at' => $row->paid_at ? Carbon::parse($row->paid_at)->format('h:i A') : '-',
                ];
            }
        } catch (\Throwable $e) {}

        // Exam slots
        $examBookedToday = 0;
        $examBookedTotal = 0;
        $examTomorrowCount = 0;
        try {
            $examBookedToday = DB::table('finance.exam_schedule')->whereDate('logdatetime', $reportDate)->count();
            $examBookedTotal = DB::table('finance.exam_schedule')->count();
            $examTomorrowCount = DB::table('finance.exam_schedule')->whereDate('examdate', $tomorrowDate)->count();
        } catch (\Throwable $e) {}

        // Coupons used
        $couponsUsedToday = 0;
        $couponsUsedTotal = 0;
        try {
            $couponsUsedTotal = DB::table('finance.couponinfo_personal')
                ->whereRaw("UPPER(coupstatus) = 'USED'")
                ->count();
            $couponsUsedToday = DB::table('finance.couponinfo_personal')
                ->whereRaw("UPPER(coupstatus) = 'USED'")
                ->whereDate('log_timestamp', $reportDate)
                ->count();
        } catch (\Throwable $e) {}

        // Locked No Exam Days
        $upcomingLockedDays = [];
        try {
            $upcomingLockedDays = NoExamDay::whereDate('exam_date', '>=', $reportDate)
                ->orderBy('exam_date')
                ->limit(10)
                ->pluck('exam_date')
                ->map(fn ($d) => Carbon::parse($d)->format('d M Y'))
                ->values()
                ->all();
        } catch (\Throwable $e) {}

        return [
            'report_date' => $reportDate,
            'date_label' => $dateLabel,
            'tomorrow_label' => Carbon::parse($tomorrowDate)->format('d M Y'),
            'generated_at' => now()->format('d M Y, h:i A T'),
            'app_name' => (string) config('app.name', 'VFSTR Admissions CRM'),
            'app_url' => (string) config('app.url', 'http://127.0.0.1:8000'),
            'attendance' => [
                'total_counsellors' => $bulkCounsellors->count(),
                'present' => $presentCount,
                'absent' => $absentCount,
                'not_marked' => $notMarkedCount,
                'attendance_leads_allocated' => $attendanceLeadsAllocatedTotal,
                'bulk_allocated_today' => $bulkAllocatedTodayTotal,
                'rows' => $bulkCounsellorRows,
            ],
            'leads' => [
                'bulk' => $bulkLeads,
                'regular' => $regularLeads,
                'regular_telecallers' => $regularTelecallerCount,
            ],
            'calling' => [
                'total_calls_today' => $totalCallsToday,
                'unique_students_today' => $uniqueStudentsContactedToday,
                'followups_scheduled_today' => $followupsScheduledToday,
                'followups_due_today' => $followupsDueToday,
                'upcoming_followups' => $upcomingFollowups,
                'dispositions' => $dispositionsToday,
            ],
            'admissions' => [
                'registrations_today' => $registrationsToday,
                'registrations_total' => $registrationsTotal,
                'payments_today_count' => $paymentsTodayCount,
                'payments_today_amount' => $paymentsTodayAmount,
                'payments_total_count' => $paymentsTotalCount,
                'payments_total_amount' => $paymentsTotalAmount,
                'payments_failed_today' => $paymentsFailedToday,
                'payments_initiated_today' => $paymentsInitiatedToday,
                'recent_paid_students' => $recentPaidStudents,
                'exam_booked_today' => $examBookedToday,
                'exam_booked_total' => $examBookedTotal,
                'exam_tomorrow_count' => $examTomorrowCount,
                'coupons_used_today' => $couponsUsedToday,
                'coupons_used_total' => $couponsUsedTotal,
                'stage_totals' => $stageTotals,
                'upcoming_locked_days' => $upcomingLockedDays,
            ],
        ];
    }

    /**
     * Collect added-today, allocated-today, unallocated, and total stats for a lead model.
     */
    private function leadStats(string $modelClass, string $reportDate): array
    {
        try {
            $total = $modelClass::count();
            $unallocated = $modelClass::where(function ($q) {
                $q->whereNull('empcode')->orWhere('empcode', '')->orWhere('empcode', '0');
            })->count();
            $allocatedTotal = max(0, $total - $unallocated);
            $addedToday = $modelClass::whereDate('log_timestamp', $reportDate)->count();
            $allocatedToday = $modelClass::whereDate('allocated_at', $reportDate)
                ->whereNotNull('empcode')
                ->where('empcode', '!=', '')
                ->where('empcode', '!=', '0')
                ->count();

            return [
                'total' => $total,
                'allocated_total' => $allocatedTotal,
                'unallocated' => $unallocated,
                'added_today' => $addedToday,
                'allocated_today' => $allocatedToday,
            ];
        } catch (\Throwable $e) {
            return [
                'total' => 0,
                'allocated_total' => 0,
                'unallocated' => 0,
                'added_today' => 0,
                'allocated_today' => 0,
            ];
        }
    }
}
```

### `Modules/Mail/app/Mail/DailyCrmReportMail.php`
```php
<?php

namespace Modules\Mail\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DailyCrmReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $report;

    public function __construct(array $report)
    {
        $this->report = $report;
    }

    public function envelope(): Envelope
    {
        $dateLabel = $this->report['date_label'] ?? now()->format('d M Y');
        $present = $this->report['attendance']['present'] ?? 0;
        $paid = $this->report['admissions']['payments_today_count'] ?? 0;

        return new Envelope(
            subject: "VFSTR CRM Daily Report — {$dateLabel} | Present: {$present}, Fee Paid: {$paid}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail::emails.daily_crm_report',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
```

### `Modules/Mail/app/Console/SendDailyCrmReportCommand.php`
```php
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
```

### `Modules/Mail/resources/views/emails/daily_crm_report.blade.php`
```blade
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VFSTR CRM Daily Report</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:Arial, Helvetica, sans-serif; color:#1e293b;">
@php
    $att = $report['attendance'];
    $bulk = $report['leads']['bulk'];
    $reg = $report['leads']['regular'];
    $call = $report['calling'];
    $adm = $report['admissions'];
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f1f5f9; padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:720px; background-color:#ffffff; border-radius:10px; overflow:hidden; border:1px solid #e2e8f0;">
                <!-- Header -->
                <tr>
                    <td style="background-color:#7f1d1d; padding:20px 24px; color:#ffffff;">
                        <div style="font-size:11px; letter-spacing:1px; text-transform:uppercase; color:#fecaca; font-weight:bold;">
                            VFSTR Admissions CRM &bull; Automated Daily Summary
                        </div>
                        <div style="font-size:21px; font-weight:bold; margin-top:4px;">
                            Daily Operations &amp; Bulk Counsellor Report
                        </div>
                        <div style="font-size:13px; color:#fee2e2; margin-top:6px;">
                            Report Date: <strong>{{ $report['date_label'] }}</strong> &nbsp;|&nbsp; Generated: {{ $report['generated_at'] }}
                        </div>
                    </td>
                </tr>

                <!-- Executive KPI Strip -->
                <tr>
                    <td style="padding:18px 24px 8px 24px;">
                        <div style="font-size:13px; font-weight:bold; text-transform:uppercase; color:#0f2847; margin-bottom:10px; letter-spacing:0.4px;">
                            1. Key Highlights (Today)
                        </div>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td width="25%" style="padding:4px;">
                                    <div style="background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:10px; text-align:center;">
                                        <div style="font-size:10px; font-weight:bold; color:#991b1b; text-transform:uppercase;">Bulk Present</div>
                                        <div style="font-size:20px; font-weight:bold; color:#7f1d1d; margin-top:3px;">{{ $att['present'] }} / {{ $att['total_counsellors'] }}</div>
                                    </div>
                                </td>
                                <td width="25%" style="padding:4px;">
                                    <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:10px; text-align:center;">
                                        <div style="font-size:10px; font-weight:bold; color:#1e40af; text-transform:uppercase;">Bulk Leads Allotted</div>
                                        <div style="font-size:20px; font-weight:bold; color:#1d4ed8; margin-top:3px;">{{ number_format($att['bulk_allocated_today']) }}</div>
                                    </div>
                                </td>
                                <td width="25%" style="padding:4px;">
                                    <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:10px; text-align:center;">
                                        <div style="font-size:10px; font-weight:bold; color:#166534; text-transform:uppercase;">Fees Paid Today</div>
                                        <div style="font-size:20px; font-weight:bold; color:#15803d; margin-top:3px;">{{ number_format($adm['payments_today_count']) }}</div>
                                    </div>
                                </td>
                                <td width="25%" style="padding:4px;">
                                    <div style="background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:10px; text-align:center;">
                                        <div style="font-size:10px; font-weight:bold; color:#92400e; text-transform:uppercase;">Fee Revenue Today</div>
                                        <div style="font-size:18px; font-weight:bold; color:#b45309; margin-top:4px;">&#8377;{{ number_format($adm['payments_today_amount'], 0) }}</div>
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- Section 2: Attendance Summary -->
                <tr>
                    <td style="padding:14px 24px 6px 24px;">
                        <div style="font-size:13px; font-weight:bold; text-transform:uppercase; color:#0f2847; margin-bottom:8px; letter-spacing:0.4px;">
                            2. Bulk Counsellor Attendance &amp; Lead Allocation
                        </div>
                        <div style="font-size:12px; color:#475569; margin-bottom:10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:8px 12px;">
                            Present: <strong style="color:#15803d;">{{ $att['present'] }}</strong> &nbsp;|&nbsp;
                            Absent: <strong style="color:#b91c1c;">{{ $att['absent'] }}</strong> &nbsp;|&nbsp;
                            Not Marked: <strong style="color:#64748b;">{{ $att['not_marked'] }}</strong> &nbsp;|&nbsp;
                            Allocated via Attendance: <strong>{{ number_format($att['attendance_leads_allocated']) }}</strong> &nbsp;|&nbsp;
                            Unallocated Queue Left: <strong style="color:#1d4ed8;">{{ number_format($bulk['unallocated']) }}</strong>
                        </div>
                        <table role="presentation" width="100%" cellpadding="6" cellspacing="0" border="0" style="border-collapse:collapse; font-size:11.5px; border:1px solid #e2e8f0;">
                            <thead>
                                <tr style="background-color:#0f2847; color:#ffffff;">
                                    <th align="left" style="padding:7px 8px; border-bottom:1px solid #cbd5e1;">Emp Code</th>
                                    <th align="left" style="padding:7px 8px; border-bottom:1px solid #cbd5e1;">Name</th>
                                    <th align="center" style="padding:7px 8px; border-bottom:1px solid #cbd5e1;">Status</th>
                                    <th align="center" style="padding:7px 8px; border-bottom:1px solid #cbd5e1;">Allotted Today</th>
                                    <th align="center" style="padding:7px 8px; border-bottom:1px solid #cbd5e1;">Total Bucket</th>
                                    <th align="center" style="padding:7px 8px; border-bottom:1px solid #cbd5e1;">Calls Today</th>
                                    <th align="center" style="padding:7px 8px; border-bottom:1px solid #cbd5e1;">Follow-ups Set</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($att['rows'] as $row)
                                    @php
                                        $stBg = match ($row['status']) {
                                            'Present' => '#dcfce7',
                                            'Absent' => '#fee2e2',
                                            default => '#f1f5f9',
                                        };
                                        $stColor = match ($row['status']) {
                                            'Present' => '#166534',
                                            'Absent' => '#991b1b',
                                            default => '#475569',
                                        };
                                    @endphp
                                    <tr style="border-bottom:1px solid #f1f5f9;">
                                        <td style="padding:6px 8px; font-weight:bold;">{{ $row['emp_code'] }}</td>
                                        <td style="padding:6px 8px;">{{ $row['full_name'] }}</td>
                                        <td align="center" style="padding:6px 8px;">
                                            <span style="display:inline-block; padding:2px 7px; border-radius:999px; background:{{ $stBg }}; color:{{ $stColor }}; font-size:10px; font-weight:bold;">
                                                {{ $row['status'] }}
                                            </span>
                                        </td>
                                        <td align="center" style="padding:6px 8px; font-weight:bold; color:#1d4ed8;">{{ number_format($row['allocated_today']) }}</td>
                                        <td align="center" style="padding:6px 8px;">{{ number_format($row['bucket_total']) }}</td>
                                        <td align="center" style="padding:6px 8px;">{{ number_format($row['calls_today']) }}</td>
                                        <td align="center" style="padding:6px 8px;">{{ number_format($row['followups_today']) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" align="center" style="padding:12px; color:#64748b;">No active Bulk Counsellors found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </td>
                </tr>

                <!-- Section 3: Admissions & Fee Summary -->
                <tr>
                    <td style="padding:18px 24px 6px 24px;">
                        <div style="font-size:13px; font-weight:bold; text-transform:uppercase; color:#0f2847; margin-bottom:8px; letter-spacing:0.4px;">
                            3. Admissions, Fee Payments &amp; Exam Slots
                        </div>
                        <table role="presentation" width="100%" cellpadding="7" cellspacing="0" border="0" style="border-collapse:collapse; font-size:12px; border:1px solid #e2e8f0;">
                            <thead>
                                <tr style="background-color:#f8fafc; color:#334155;">
                                    <th align="left" style="padding:7px 10px; border-bottom:1px solid #e2e8f0;">Metric</th>
                                    <th align="right" style="padding:7px 10px; border-bottom:1px solid #e2e8f0;">Today</th>
                                    <th align="right" style="padding:7px 10px; border-bottom:1px solid #e2e8f0;">Cumulative Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:6px 10px;">New Student Registrations</td>
                                    <td align="right" style="padding:6px 10px; font-weight:bold;">{{ number_format($adm['registrations_today']) }}</td>
                                    <td align="right" style="padding:6px 10px;">{{ number_format($adm['registrations_total']) }}</td>
                                </tr>
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:6px 10px;">Fee Payments (Success)</td>
                                    <td align="right" style="padding:6px 10px; font-weight:bold; color:#15803d;">{{ number_format($adm['payments_today_count']) }}</td>
                                    <td align="right" style="padding:6px 10px;">{{ number_format($adm['payments_total_count']) }}</td>
                                </tr>
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:6px 10px;">Fee Revenue Collected</td>
                                    <td align="right" style="padding:6px 10px; font-weight:bold; color:#15803d;">&#8377;{{ number_format($adm['payments_today_amount'], 2) }}</td>
                                    <td align="right" style="padding:6px 10px;">&#8377;{{ number_format($adm['payments_total_amount'], 2) }}</td>
                                </tr>
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:6px 10px;">Payment Attempts (Initiated / Failed Today)</td>
                                    <td align="right" style="padding:6px 10px; color:#b45309;">{{ number_format($adm['payments_initiated_today']) }} / {{ number_format($adm['payments_failed_today']) }}</td>
                                    <td align="right" style="padding:6px 10px; color:#94a3b8;">&mdash;</td>
                                </tr>
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:6px 10px;">Exam Slots Booked</td>
                                    <td align="right" style="padding:6px 10px; font-weight:bold;">{{ number_format($adm['exam_booked_today']) }}</td>
                                    <td align="right" style="padding:6px 10px;">{{ number_format($adm['exam_booked_total']) }}</td>
                                </tr>
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:6px 10px;">Exams Scheduled for Tomorrow ({{ $report['tomorrow_label'] }})</td>
                                    <td align="right" style="padding:6px 10px; font-weight:bold; color:#4338ca;">{{ number_format($adm['exam_tomorrow_count']) }}</td>
                                    <td align="right" style="padding:6px 10px; color:#94a3b8;">&mdash;</td>
                                </tr>
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:6px 10px;">Coupons Used</td>
                                    <td align="right" style="padding:6px 10px; font-weight:bold;">{{ number_format($adm['coupons_used_today']) }}</td>
                                    <td align="right" style="padding:6px 10px;">{{ number_format($adm['coupons_used_total']) }}</td>
                                </tr>
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:6px 10px;">Bulk Leads (Added / Allocated / Unallocated)</td>
                                    <td align="right" style="padding:6px 10px;">+{{ number_format($bulk['added_today']) }} / {{ number_format($bulk['allocated_today']) }}</td>
                                    <td align="right" style="padding:6px 10px;">{{ number_format($bulk['total']) }} (Unalloc: {{ number_format($bulk['unallocated']) }})</td>
                                </tr>
                                <tr>
                                    <td style="padding:6px 10px;">Regular Leads (Added / Allocated / Unallocated)</td>
                                    <td align="right" style="padding:6px 10px;">+{{ number_format($reg['added_today']) }} / {{ number_format($reg['allocated_today']) }}</td>
                                    <td align="right" style="padding:6px 10px;">{{ number_format($reg['total']) }} (Unalloc: {{ number_format($reg['unallocated']) }})</td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>

                <!-- Section 4: Calling Activity & Follow-ups -->
                <tr>
                    <td style="padding:18px 24px 6px 24px;">
                        <div style="font-size:13px; font-weight:bold; text-transform:uppercase; color:#0f2847; margin-bottom:8px; letter-spacing:0.4px;">
                            4. Calling Activity &amp; Follow-up Summary (Today)
                        </div>
                        <div style="font-size:12px; color:#334155; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:9px 12px; margin-bottom:8px;">
                            Total Call Logs: <strong>{{ number_format($call['total_calls_today']) }}</strong> &nbsp;|&nbsp;
                            Unique Students: <strong>{{ number_format($call['unique_students_today']) }}</strong> &nbsp;|&nbsp;
                            Follow-ups Set Today: <strong>{{ number_format($call['followups_scheduled_today']) }}</strong> &nbsp;|&nbsp;
                            Due Today: <strong style="color:#d97706;">{{ number_format($call['followups_due_today']) }}</strong> &nbsp;|&nbsp;
                            Upcoming: <strong style="color:#15803d;">{{ number_format($call['upcoming_followups']) }}</strong>
                        </div>
                        <table role="presentation" width="100%" cellpadding="6" cellspacing="0" border="0" style="border-collapse:collapse; font-size:11.5px; border:1px solid #e2e8f0;">
                            <tbody>
                                @foreach($call['dispositions'] as $label => $cnt)
                                    <tr style="border-bottom:1px solid #f1f5f9;">
                                        <td style="padding:5px 10px;">{{ $label }}</td>
                                        <td align="right" style="padding:5px 10px; font-weight:bold;">{{ number_format($cnt) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </td>
                </tr>

                <!-- Section 5: Paid Students Today -->
                <tr>
                    <td style="padding:18px 24px 12px 24px;">
                        <div style="font-size:13px; font-weight:bold; text-transform:uppercase; color:#0f2847; margin-bottom:8px; letter-spacing:0.4px;">
                            5. Fee-Paid Students Today (Latest 15)
                        </div>
                        <table role="presentation" width="100%" cellpadding="6" cellspacing="0" border="0" style="border-collapse:collapse; font-size:11.5px; border:1px solid #e2e8f0;">
                            <thead>
                                <tr style="background-color:#f8fafc; color:#334155;">
                                    <th align="left" style="padding:6px 8px; border-bottom:1px solid #e2e8f0;">App No</th>
                                    <th align="left" style="padding:6px 8px; border-bottom:1px solid #e2e8f0;">Student</th>
                                    <th align="left" style="padding:6px 8px; border-bottom:1px solid #e2e8f0;">Phone</th>
                                    <th align="left" style="padding:6px 8px; border-bottom:1px solid #e2e8f0;">Program</th>
                                    <th align="right" style="padding:6px 8px; border-bottom:1px solid #e2e8f0;">Amount</th>
                                    <th align="center" style="padding:6px 8px; border-bottom:1px solid #e2e8f0;">Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($adm['recent_paid_students'] as $stu)
                                    <tr style="border-bottom:1px solid #f1f5f9;">
                                        <td style="padding:6px 8px; font-weight:bold;">{{ $stu['applino'] }}</td>
                                        <td style="padding:6px 8px;">{{ $stu['name'] }}</td>
                                        <td style="padding:6px 8px;">{{ $stu['phoneno'] }}</td>
                                        <td style="padding:6px 8px;">{{ $stu['program'] }}</td>
                                        <td align="right" style="padding:6px 8px; font-weight:bold; color:#15803d;">&#8377;{{ number_format($stu['amount'], 2) }}</td>
                                        <td align="center" style="padding:6px 8px;">{{ $stu['paid_at'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" align="center" style="padding:12px; color:#64748b;">No successful fee payments recorded today.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </td>
                </tr>

                @if(!empty($adm['upcoming_locked_days']))
                <tr>
                    <td style="padding:6px 24px 16px 24px;">
                        <div style="font-size:12px; color:#991b1b; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:8px 12px;">
                            <strong>Upcoming Locked No-Exam Days:</strong> {{ implode(', ', $adm['upcoming_locked_days']) }}
                        </div>
                    </td>
                </tr>
                @endif

                <!-- Footer -->
                <tr>
                    <td style="background-color:#f8fafc; padding:14px 24px; border-top:1px solid #e2e8f0; font-size:11px; color:#64748b; text-align:center;">
                        This is an automated daily summary sent by <strong>{{ $report['app_name'] }}</strong>.<br>
                        Please do not reply to this email.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
```

### `Modules/Mail/resources/views/emails/generic_notification.blade.php`
```blade
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $mailSubject }}</title>
</head>
<body style="margin:0; padding:24px; background:#f1f5f9; font-family:Arial, Helvetica, sans-serif; color:#1e293b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px; margin:0 auto; background:#ffffff; border-radius:10px; border:1px solid #e2e8f0; overflow:hidden;">
        <tr>
            <td style="background:#7f1d1d; color:#ffffff; padding:18px 24px;">
                <div style="font-size:18px; font-weight:bold;">{{ $mailSubject }}</div>
            </td>
        </tr>
        <tr>
            <td style="padding:20px 24px; font-size:14px; line-height:1.5;">
                <p style="margin-top:0;">Dear <strong>{{ $studentName }}</strong>,</p>
                <p>{{ $mailTitle }}</p>
                @if(!empty($mailData))
                    <table role="presentation" width="100%" cellpadding="8" cellspacing="0" border="0" style="border-collapse:collapse; border:1px solid #e2e8f0; margin-top:14px; font-size:13px;">
                        @foreach($mailData as $key => $val)
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td style="background:#f8fafc; font-weight:bold; width:40%;">{{ $key }}</td>
                                <td>{{ $val }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
```

---
## 3. `Modules/Mail/app/Services/MailService.php`

### Change 3.1 (~Line `5`)

**OLD CODE:**
```php
use Modules\Mail\Mail\GenericNotificationMail; // Ensure this matches the namespace in File 1
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
```

**NEW CODE:**
```php
use Modules\Mail\Mail\DailyCrmReportMail;
use Modules\Mail\Mail\GenericNotificationMail; // Ensure this matches the namespace in File 1
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
```

### Change 3.2 (~Line `46`)

**OLD CODE:**
```php
                'Phone Number'   => $details['phone'] ?? 'N/A',
            ]
        );
    }
}
```

**NEW CODE:**
```php
                'Phone Number'   => $details['phone'] ?? 'N/A',
            ]
        );
    }

    /**
     * Build and send the daily CRM & Bulk Counsellor operations report email.
     *
     * @param string|null $date YYYY-MM-DD (defaults to today)
     * @param array<int, string>|null $recipients Optional override list of email addresses
     * @return array{success: bool, message: string, recipients?: array<int, string>, report_date?: string}
     */
    public function sendDailyReport(?string $date = null, ?array $recipients = null): array
    {
        $configured = $recipients;
        if ($configured === null) {
            $rawTo = (string) config('mail.daily_report.to', env('MAIL_DAILY_REPORT_TO', ''));
            $configured = array_values(array_filter(array_map('trim', explode(',', $rawTo))));
        }

        $validRecipients = array_values(array_filter(
            $configured,
            fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false
        ));

        if (empty($validRecipients)) {
            Log::warning('[MailService] Daily CRM report skipped: no valid MAIL_DAILY_REPORT_TO recipient configured.');
            return ['success' => false, 'message' => 'No valid recipient email configured (MAIL_DAILY_REPORT_TO).'];
        }

        try {
            $report = app(DailyReportService::class)->buildReport($date);

            Mail::to($validRecipients)->send(new DailyCrmReportMail($report));

            $joined = implode(', ', $validRecipients);
            Log::info("[MailService] Daily CRM report for {$report['report_date']} sent to: {$joined}");

            return [
                'success' => true,
                'message' => "Daily CRM report for {$report['report_date']} sent successfully to {$joined}.",
                'recipients' => $validRecipients,
                'report_date' => $report['report_date'],
            ];
        } catch (\Throwable $e) {
            Log::error('[MailService] Failed to send daily CRM report.', [
                'recipients' => $validRecipients,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Failed to send daily CRM report: ' . $e->getMessage(),
            ];
        }
    }
}
```

---
## 4. `Modules/Mail/app/Providers/MailServiceProvider.php`

### Change 4.1 (~Line `25`)

**OLD CODE:**
```php
    // protected array $commands = [];
```

**NEW CODE:**
```php
    protected array $commands = [
        \Modules\Mail\Console\SendDailyCrmReportCommand::class,
    ];
```

---
## 5. `config/mail.php`

### Change 5.1 (~Line `113`)

**OLD CODE:**
```php
    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Laravel')),
    ],

];
```

**NEW CODE:**
```php
    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Laravel')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Automated Daily CRM Report Settings
    |--------------------------------------------------------------------------
    */

    'daily_report' => [
        'enabled' => filter_var(env('MAIL_DAILY_REPORT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'to' => env('MAIL_DAILY_REPORT_TO', 'hemanthvucha1@gmail.com'),
        'time' => env('MAIL_DAILY_REPORT_TIME', '17:00'),
        'timezone' => env('MAIL_DAILY_REPORT_TIMEZONE', 'Asia/Kolkata'),
    ],

];
```

---
## 6. `modules_statuses.json`

### Change 6.1 (~Line `8`)

**OLD CODE:**
```json
    "Mail": false
```

**NEW CODE:**
```json
    "Mail": true
```

---
## 7. `routes/console.php`

### Change 7.1 (~Line `91`)

**OLD CODE:**
```php
Schedule::command('exam:send-tomorrow-slot-sms')
    ->dailyAt('17:01')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();
```

**NEW CODE:**
```php
Schedule::command('exam:send-tomorrow-slot-sms')
    ->dailyAt('17:01')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();

Schedule::command('mail:send-daily-report')
    ->dailyAt((string) config('mail.daily_report.time', '17:00'))
    ->timezone((string) config('mail.daily_report.timezone', 'Asia/Kolkata'))
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/daily-crm-report.log'));
```

---
## 8. Post-Deployment Verification & Production Cron Setup

Run these commands after applying the changes above:

```bash
# 1. Clear cached config, routes, views, and module manifest
php artisan optimize:clear

# 2. Verify daily 5:00 PM schedule is registered
php artisan schedule:list

# 3. Preview today's report numbers without sending email
php artisan mail:send-daily-report --dry-run

# 4. Trigger a live test email to a specific recipient
php artisan mail:send-daily-report --to=hemanthvucha1@gmail.com

# 5. Optional: send report for a specific past date
php artisan mail:send-daily-report --date=2026-12-24 --to=hemanthvucha1@gmail.com
```

### Ensure Automatic 5:00 PM Execution on Production
- **Linux (`crontab -e`):**
  ```cron
  * * * * * cd /path/to/crm && php artisan schedule:run >> /dev/null 2>&1
  ```
- **Windows (Task Scheduler):** Run `php artisan schedule:run` every 1 minute from the project root directory.
- **Output log:** `storage/logs/daily-crm-report.log`

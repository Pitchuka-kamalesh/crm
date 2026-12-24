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

<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Finance\Models\ExamSchedule;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Auth\Services\RoleService;
use Modules\Crm\Models\EmpExamSlot;
use Modules\Crm\Models\NoExamDay;

class ExamSlotsController extends Controller
{
    /**
     * Display the Exam Slots Calendar view (/exam/Emp-slots) with per-day Slot 1 & Slot 2 student counts.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $roleId = $user ? (int) $user->getActiveRoleId() : 2;
        $roleName = $user ? $user->role_label : 'CRM Official';

        $schedules = collect();
        try {
            $schedules = ExamSchedule::forRole($roleId)
                ->whereNotNull('examdate')
                ->get(['examdate', 'exam_slot']);
        } catch (\Throwable $e) {
            if (!RoleService::isPhdIncharge($roleId)) {
                try {
                    $schedules = ExamSchedule::whereNotNull('examdate')->get(['examdate', 'exam_slot']);
                } catch (\Throwable $e2) {}
            }
        }

        // Group counts by Y-m-d date
        $dailyCounts = [];
        foreach ($schedules as $s) {
            try {
                $dateKey = Carbon::parse($s->examdate)->format('Y-m-d');
            } catch (\Throwable $e) {
                continue;
            }

            if (!isset($dailyCounts[$dateKey])) {
                $dailyCounts[$dateKey] = [
                    'total' => 0,
                    'slot1' => 0,
                    'slot2' => 0,
                    'other' => 0,
                ];
            }

            $dailyCounts[$dateKey]['total']++;

            $slotUpper = strtoupper((string) $s->exam_slot);
            if (str_contains($slotUpper, 'SLOT 1') || str_contains($slotUpper, 'S1') || str_contains($slotUpper, '11')) {
                $dailyCounts[$dateKey]['slot1']++;
            } elseif (str_contains($slotUpper, 'SLOT 2') || str_contains($slotUpper, 'S2') || str_contains($slotUpper, '2:00') || str_contains($slotUpper, '2 PM')) {
                $dailyCounts[$dateKey]['slot2']++;
            } else {
                $dailyCounts[$dateKey]['other']++;
            }
        }

        // Determine selected month (YYYY-MM)
        $requestedMonth = trim((string) $request->query('month', ''));
        if (preg_match('/^\d{4}-\d{2}$/', $requestedMonth)) {
            $currentMonth = Carbon::createFromFormat('Y-m', $requestedMonth)->startOfMonth();
        } else {
            // Default to current month, or latest month with bookings if current month has none
            $currentMonth = Carbon::now()->startOfMonth();
            $currentPrefix = $currentMonth->format('Y-m');
            $hasCurrentMonth = collect(array_keys($dailyCounts))->contains(fn($d) => str_starts_with($d, $currentPrefix));
            if (!$hasCurrentMonth && !empty($dailyCounts)) {
                $dates = array_keys($dailyCounts);
                sort($dates);
                $latestDate = end($dates);
                if ($latestDate) {
                    $currentMonth = Carbon::parse($latestDate)->startOfMonth();
                }
            }
        }

        $prevMonth = $currentMonth->copy()->subMonth()->format('Y-m');
        $nextMonth = $currentMonth->copy()->addMonth()->format('Y-m');
        $monthPrefix = $currentMonth->format('Y-m');

        // Summary metrics for the displayed month
        $monthTotal = 0;
        $monthSlot1 = 0;
        $monthSlot2 = 0;
        $monthExamDays = 0;
        foreach ($dailyCounts as $dateKey => $counts) {
            if (str_starts_with($dateKey, $monthPrefix)) {
                $monthTotal += $counts['total'];
                $monthSlot1 += $counts['slot1'];
                $monthSlot2 += $counts['slot2'];
                $monthExamDays++;
            }
        }

        // Build calendar grid starting Sunday
        $gridStart = $currentMonth->copy()->startOfWeek(Carbon::SUNDAY);
        $gridEnd = $currentMonth->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY);
        $calendarDays = [];
        $cursor = $gridStart->copy();
        while ($cursor->lte($gridEnd)) {
            $dateKey = $cursor->format('Y-m-d');
            $calendarDays[] = [
                'date' => $dateKey,
                'day' => $cursor->day,
                'inMonth' => $cursor->month === $currentMonth->month,
                'isToday' => $cursor->isToday(),
                'counts' => $dailyCounts[$dateKey] ?? null,
            ];
            $cursor->addDay();
        }

        // Load saved EmpExamSlot phone numbers keyed by "YYYY-MM-DD|Slot 1" or "YYYY-MM-DD|Slot 2"
        $savedSlots = [];
        try {
            $this->ensureEmpExamSlotsTable();
            $slotRows = EmpExamSlot::all();
            foreach ($slotRows as $row) {
                $dKey = Carbon::parse($row->date)->format('Y-m-d');
                $savedSlots[$dKey . '|' . $row->slot] = [
                    'sno' => $row->sno,
                    'date' => $dKey,
                    'slot' => $row->slot,
                    'ph1' => $row->ph1 ?? '',
                    'ph2' => $row->ph2 ?? '',
                    'ph3' => $row->ph3 ?? '',
                    'ph4' => $row->ph4 ?? '',
                    'ph5' => $row->ph5 ?? '',
                    'd1' => $row->d1 ?? '',
                    'd2' => $row->d2 ?? '',
                    'examcode' => $row->examcode ?? '',
                    'resumecode' => $row->resumecode ?? '',
                ];
            }
        } catch (\Throwable $e) {
            // Table may not exist yet before SQL is run
        }

        // Build 2-day advance pending list (present & future only: today through today + 2 days)
        $pendingAdvanceSlots = [];
        $today = Carbon::today();
        for ($offset = 0; $offset <= 2; $offset++) {
            $checkDate = $today->copy()->addDays($offset);
            $dateKey = $checkDate->format('Y-m-d');
            $dayCounts = $dailyCounts[$dateKey] ?? null;
            if (!$dayCounts) {
                continue;
            }

            foreach (['Slot 1' => 'slot1', 'Slot 2' => 'slot2'] as $slotLabel => $countKey) {
                $booked = (int) ($dayCounts[$countKey] ?? 0);
                if ($booked <= 0) {
                    continue;
                }
                $saved = $savedSlots[$dateKey . '|' . $slotLabel] ?? null;
                $hasPhone = $saved && (
                    trim((string) ($saved['ph1'] ?? '')) !== '' ||
                    trim((string) ($saved['ph2'] ?? '')) !== '' ||
                    trim((string) ($saved['ph3'] ?? '')) !== '' ||
                    trim((string) ($saved['ph4'] ?? '')) !== ''
                );
                if (!$hasPhone) {
                    $pendingAdvanceSlots[] = [
                        'date' => $dateKey,
                        'displayDate' => $checkDate->format('d-m-Y'),
                        'dayLabel' => $offset === 0 ? 'Today' : ($offset === 1 ? 'Tomorrow' : 'In 2 Days'),
                        'slot' => $slotLabel,
                        'timeLabel' => $slotLabel === 'Slot 1' ? '11AM to 1PM' : '2:00PM to 4:00 PM',
                        'bookedCount' => $booked,
                    ];
                }
            }
        }

        return view('crm::empslots', compact(
            'user',
            'roleId',
            'roleName',
            'currentMonth',
            'prevMonth',
            'nextMonth',
            'monthTotal',
            'monthSlot1',
            'monthSlot2',
            'monthExamDays',
            'calendarDays',
            'savedSlots',
            'pendingAdvanceSlots'
        ));
    }

    private function ensureEmpExamSlotsTable(): void
    {
        DB::statement("
            CREATE TABLE IF NOT EXISTS crm.emp_exam_slots (
                sno SERIAL PRIMARY KEY,
                date DATE NOT NULL,
                slot VARCHAR(20) NOT NULL,
                ph1 VARCHAR(20),
                ph2 VARCHAR(20),
                ph3 VARCHAR(20),
                ph4 VARCHAR(20),
                ph5 VARCHAR(20),
                d1 VARCHAR(100),
                d2 VARCHAR(100),
                examcode VARCHAR,
                resumecode VARCHAR,
                loguserid VARCHAR,
                logdatetime TIMESTAMP,
                ipaddress VARCHAR(50),
                CONSTRAINT uq_emp_exam_slots_date_slot UNIQUE (date, slot)
            )
        ");
    }

    /**
     * Save or update phone numbers for a given date & slot in crm.emp_exam_slots.
     */
    public function saveSlot(Request $request): JsonResponse
    {
        $this->ensureEmpExamSlotsTable();

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'slot' => ['required', 'in:Slot 1,Slot 2'],
            'ph1' => ['nullable', 'regex:/^\d{10}$/'],
            'ph2' => ['nullable', 'regex:/^\d{10}$/'],
            'ph3' => ['nullable', 'regex:/^\d{10}$/'],
            'ph4' => ['nullable', 'regex:/^\d{10}$/'],
            'examcode' => ['nullable', 'string', 'max:255'],
            'resumecode' => ['nullable', 'string', 'max:255'],
        ], [
            'ph1.regex' => 'Phone Number 1 must be a valid 10-digit number.',
            'ph2.regex' => 'Phone Number 2 must be a valid 10-digit number.',
            'ph3.regex' => 'Phone Number 3 must be a valid 10-digit number.',
            'ph4.regex' => 'Phone Number 4 must be a valid 10-digit number.',
        ]);

        $phones = array_filter([
            trim((string) ($validated['ph1'] ?? '')),
            trim((string) ($validated['ph2'] ?? '')),
            trim((string) ($validated['ph3'] ?? '')),
            trim((string) ($validated['ph4'] ?? '')),
        ], fn($v) => $v !== '');

        if (empty($phones)) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter at least one valid 10-digit phone number.',
            ], 422);
        }

        $carbonDate = Carbon::parse($validated['date']);
        $dateDb = $carbonDate->format('Y-m-d');
        $dateDisplay = $carbonDate->format('d-m-Y');
        $slot = $validated['slot'];

        $existing = EmpExamSlot::where('date', $dateDb)->where('slot', $slot)->first();
        if ($existing && (
            trim((string) $existing->ph1) !== '' ||
            trim((string) $existing->ph2) !== '' ||
            trim((string) $existing->ph3) !== '' ||
            trim((string) $existing->ph4) !== ''
        )) {
            return response()->json([
                'success' => false,
                'message' => "{$slot} for {$dateDisplay} is already filled and locked.",
            ], 422);
        }

        if ($slot === 'Slot 1') {
            $d1 = "{$dateDisplay} between 11AM and 1 PM";
            $d2 = "{$dateDisplay}, 11AM to 1PM";
        } else {
            $d1 = "{$dateDisplay} between 2:00PM and 4:00 PM";
            $d2 = "{$dateDisplay}, 2:00PM to 4:00 PM";
        }

        $record = EmpExamSlot::updateOrCreate(
            [
                'date' => $dateDb,
                'slot' => $slot,
            ],
            [
                'ph1' => trim((string) ($validated['ph1'] ?? '')) ?: null,
                'ph2' => trim((string) ($validated['ph2'] ?? '')) ?: null,
                'ph3' => trim((string) ($validated['ph3'] ?? '')) ?: null,
                'ph4' => trim((string) ($validated['ph4'] ?? '')) ?: null,
                'd1' => $d1,
                'd2' => $d2,
                'examcode' => trim((string) ($validated['examcode'] ?? '')) ?: null,
                'resumecode' => trim((string) ($validated['resumecode'] ?? '')) ?: null,
                'loguserid' => Auth::id() ? (string) Auth::id() : null,
                'logdatetime' => Carbon::now(),
                'ipaddress' => $request->ip(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "{$slot} saved for {$dateDisplay}.",
            'key' => "{$dateDb}|{$slot}",
            'record' => [
                'sno' => $record->sno,
                'date' => $dateDb,
                'slot' => $record->slot,
                'ph1' => $record->ph1 ?? '',
                'ph2' => $record->ph2 ?? '',
                'ph3' => $record->ph3 ?? '',
                'ph4' => $record->ph4 ?? '',
                'd1' => $record->d1 ?? '',
                'd2' => $record->d2 ?? '',
                'examcode' => $record->examcode ?? '',
                'resumecode' => $record->resumecode ?? '',
            ],
        ]);
    }

    /**
     * Manual trigger endpoint from /exam/Emp-slots UI button.
     */
    public function sendTomorrowSms(Request $request): JsonResponse
    {
        $res = self::dispatchExamSlotReminderSms(
            targetDate: null,
            dryRun: false,
            force: (bool) $request->boolean('force')
        );

        return response()->json([
            'success' => $res['failed'] === 0,
            'message' => $res['message'],
            'target_date' => $res['target_date'],
            'sent' => $res['sent'],
            'skipped' => $res['skipped'],
            'failed' => $res['failed'],
        ]);
    }

    /**
     * Dispatch exam slot reminder SMS (DLT 1777179610498632681) for a target exam date (defaults to tomorrow).
     * Shared by both the daily 17:01 scheduler command and the manual /exam/Emp-slots button.
     */
    public static function dispatchExamSlotReminderSms(?string $targetDate = null, bool $dryRun = false, bool $force = false): array
    {
        $tz = 'Asia/Kolkata';
        $isTomorrowDefault = ($targetDate === null || trim($targetDate) === '');
        $resolvedDate = $isTomorrowDefault
            ? Carbon::tomorrow($tz)->format('Y-m-d')
            : Carbon::parse($targetDate, $tz)->format('Y-m-d');

        $logs = [];
        $previews = [];
        $sent = 0;
        $skipped = 0;
        $failed = 0;

        // Default tomorrow run reads directly from the PostgreSQL view crm.vw_tomorrow_exam_slot_sms
        if ($isTomorrowDefault) {
            $viewRows = DB::table('crm.vw_tomorrow_exam_slot_sms')->get();
        } else {
            $baseHt = (int) (DB::table('master.exam_sms_logs')
                ->whereRaw("hall_ticket_no ~ '^[0-9]+$'")
                ->selectRaw('COALESCE(MAX(hall_ticket_no::bigint), 200000) as max_ht')
                ->value('max_ht') ?? 200000);

            $slotRows = EmpExamSlot::whereDate('date', $resolvedDate)->get()->keyBy('slot');
            $schedules = ExamSchedule::with('student')
                ->whereDate('examdate', $resolvedDate)
                ->orderBy('applino')
                ->get();

            $viewRows = collect();
            foreach ($schedules as $idx => $schedule) {
                $slotUpper = strtoupper((string) $schedule->exam_slot);
                $slotKey = (str_contains($slotUpper, 'SLOT 1') || str_contains($slotUpper, 'S1') || str_contains($slotUpper, '11'))
                    ? 'Slot 1'
                    : ((str_contains($slotUpper, 'SLOT 2') || str_contains($slotUpper, 'S2') || str_contains($slotUpper, '2:00') || str_contains($slotUpper, '2 PM'))
                        ? 'Slot 2'
                        : trim((string) $schedule->exam_slot));

                $slotInfo = $slotRows->get($slotKey);
                $contactPhones = $slotInfo ? implode(', ', array_filter([
                    trim((string) ($slotInfo->ph1 ?? '')),
                    trim((string) ($slotInfo->ph2 ?? '')),
                    trim((string) ($slotInfo->ph3 ?? '')),
                    trim((string) ($slotInfo->ph4 ?? '')),
                ], fn ($p) => $p !== '')) : '';

                $viewRows->push((object) [
                    'applino' => $schedule->applino,
                    'crmid' => trim((string) ($schedule->crmid ?: ($schedule->student?->crmid ?? ''))),
                    'hall_ticket_no' => (string) ($baseHt + $idx + 1),
                    'student_name' => trim((string) ($schedule->student?->name ?? '')) ?: 'Student',
                    'student_phone' => trim((string) ($schedule->phoneno ?: ($schedule->student?->phoneno ?? ''))),
                    'examdate' => $resolvedDate,
                    'exam_slot' => $slotKey,
                    'ph1' => trim((string) ($slotInfo->ph1 ?? '')),
                    'ph2' => trim((string) ($slotInfo->ph2 ?? '')),
                    'ph3' => trim((string) ($slotInfo->ph3 ?? '')),
                    'ph4' => trim((string) ($slotInfo->ph4 ?? '')),
                    'contact_phones' => $contactPhones,
                    'examcode' => trim((string) ($slotInfo->examcode ?? '')),
                    'resumecode' => trim((string) ($slotInfo->resumecode ?? '')),
                    'valid_for' => trim((string) ($slotInfo->d1 ?? ''))
                        ?: (Carbon::parse($resolvedDate)->format('d-m-Y') . ($slotKey === 'Slot 1' ? ' between 11AM and 1 PM' : ' between 2:00PM and 4:00 PM')),
                ]);
            }
        }

        if ($viewRows->isEmpty()) {
            $msg = "No student exam schedules found for {$resolvedDate}.";
            $logs[] = ['level' => 'comment', 'text' => $msg];
            return [
                'target_date' => $resolvedDate,
                'sent' => 0,
                'skipped' => 0,
                'failed' => 0,
                'logs' => $logs,
                'previews' => $previews,
                'message' => $msg,
            ];
        }

        $smsService = app(\Modules\Sms\Services\SmsService::class);
        $templateId = config('services.jiocx_sms.template_exam_slot', '1777179610498632681');

        foreach ($viewRows as $row) {
            $applino = trim((string) ($row->applino ?? ''));
            $slotKey = trim((string) ($row->exam_slot ?? ''));
            $topPhones = implode(', ', array_filter([
                trim((string) ($row->ph1 ?? '')),
                trim((string) ($row->ph2 ?? '')),
            ], fn ($p) => $p !== ''));
            $bottomPhones = implode(', ', array_filter([
                trim((string) ($row->ph3 ?? '')),
                trim((string) ($row->ph4 ?? '')),
            ], fn ($p) => $p !== ''));
            $contactPhones = $topPhones !== '' ? $topPhones : $bottomPhones;
            $branchPhones = $bottomPhones !== '' ? $bottomPhones : $contactPhones;
            $examCode = trim((string) ($row->examcode ?? ''));
            $resumeCode = trim((string) ($row->resumecode ?? ''));
            $validFor = trim((string) ($row->valid_for ?? ''));
            $studentPhone = trim((string) ($row->student_phone ?? ''));
            $studentName = trim((string) ($row->student_name ?? '')) ?: 'Student';
            $hallTicketNo = trim((string) ($row->hall_ticket_no ?? ''));

            if ($contactPhones === '' || $examCode === '' || $resumeCode === '') {
                $logs[] = ['level' => 'warn', 'text' => "Skipping applino {$applino} ({$slotKey}): missing contact phone(s), examcode, or resumecode in crm.emp_exam_slots."];
                $skipped++;
                continue;
            }

            if ($studentPhone === '') {
                $logs[] = ['level' => 'warn', 'text' => "Skipping applino {$applino}: student phone number is empty."];
                $skipped++;
                continue;
            }

            $cleanPhone = substr(preg_replace('/[^0-9]/', '', $studentPhone), -10);
            if (!$force && $cleanPhone !== '') {
                $alreadySent = DB::table('master.exam_sms_logs')
                    ->where('smstophone', $cleanPhone)
                    ->whereDate('examdate', $resolvedDate)
                    ->where('status', 'SUBMITTED')
                    ->exists();
                if ($alreadySent) {
                    $logs[] = ['level' => 'comment', 'text' => "Already sent to {$cleanPhone} for {$resolvedDate} (applino {$applino}); skipping."];
                    $skipped++;
                    continue;
                }
            }

            $smsText = $smsService->buildExamSlotReminderBody(
                studentName: $studentName,
                hallTicketNo: $hallTicketNo,
                examCode: $examCode,
                resumeCode: $resumeCode,
                contactPhones: $contactPhones,
                validFor: $validFor,
                branchContactPhones: $branchPhones,
            );

            if ($dryRun) {
                $previews[] = "---- DRY RUN TO {$cleanPhone} ({$slotKey} | HT: {$hallTicketNo}) ----\n{$smsText}\n";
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
                registerNo: $applino,
                branchContactPhones: $branchPhones,
            );

            try {
                DB::table('master.exam_sms_logs')->insert([
                    'applino' => $applino,
                    'crmid' => $row->crmid ?? null,
                    'hall_ticket_no' => $hallTicketNo,
                    'student_name' => $studentName,
                    'smstophone' => $cleanPhone,
                    'examdate' => $resolvedDate,
                    'exam_slot' => $slotKey,
                    'examcode' => $examCode,
                    'resumecode' => $resumeCode,
                    'contact_phones' => $contactPhones . ($branchPhones !== $contactPhones ? " | {$branchPhones}" : ''),
                    'valid_for' => $validFor,
                    'popup_hint' => 'settings)',
                    'dlt_template_id' => $templateId,
                    'smstext' => $smsText,
                    'status' => (string) ($res['status'] ?? 'UNKNOWN'),
                    'jiotraceid' => (string) ($res['trace_id'] ?? ''),
                    'response_payload' => json_encode($res['data'] ?? []),
                    'ipaddr' => request()?->ip() ?? '127.0.0.1',
                    'sent_at' => Carbon::now($tz),
                ]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Failed inserting into master.exam_sms_logs: ' . $e->getMessage());
            }

            if (!empty($res['success'])) {
                $logs[] = ['level' => 'info', 'text' => "Sent {$slotKey} SMS to {$cleanPhone} (applino {$applino}, HT {$hallTicketNo})."];
                $sent++;
            } else {
                $logs[] = ['level' => 'error', 'text' => "Failed {$slotKey} SMS to {$cleanPhone} (applino {$applino}): " . json_encode($res['data'] ?? $res['status'])];
                $failed++;
            }
        }

        $summary = "Exam SMS ({$resolvedDate}): Sent {$sent}, Skipped {$skipped}, Failed {$failed}.";
        return [
            'target_date' => $resolvedDate,
            'sent' => $sent,
            'skipped' => $skipped,
            'failed' => $failed,
            'logs' => $logs,
            'previews' => $previews,
            'message' => $summary,
        ];
    }

    /**
     * Display the No Exam Day calendar (/exam/no-exam-day) for DEO.
     */
    public function noExamDay(Request $request): View
    {
        $user = Auth::user();
        $roleId = $user ? (int) $user->getActiveRoleId() : 6;
        $roleName = $user ? $user->role_label : 'DEO';

        $monthParam = trim((string) $request->query('month', now()->format('Y-m')));
        try {
            $monthStart = Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        } catch (\Throwable $e) {
            $monthStart = now()->startOfMonth();
        }
        $monthEnd = $monthStart->copy()->endOfMonth();

        $bookedCounts = [];
        try {
            $bookedCounts = ExamSchedule::forRole($roleId)
                ->whereBetween('examdate', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->pluck('examdate')
                ->map(fn ($d) => Carbon::parse($d)->toDateString())
                ->countBy()
                ->all();
        } catch (\Throwable $e) {}

        $lockedRows = NoExamDay::whereBetween('exam_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get()
            ->keyBy(fn ($r) => Carbon::parse($r->exam_date)->toDateString());

        $totalLockedCount = NoExamDay::count();
        $monthBookedTotal = array_sum($bookedCounts);
        $monthLockedCount = $lockedRows->count();

        $userAssigned = $user ? RoleService::getAssignedRoles($user->usercode) : [];
        $availableRoles = !empty($userAssigned)
            ? collect($userAssigned)->map(fn ($r) => (object) ['role_id' => (int) $r['role_id'], 'role_name' => $r['role_name']])
            : \Modules\Auth\Models\Role::where('role_id', $roleId)->get();
        $roleMenus = \Modules\Auth\Models\MenuAccessRole::forRole($roleId);

        return view('crm::no-exam-day', compact(
            'user',
            'roleId',
            'roleName',
            'availableRoles',
            'roleMenus',
            'monthStart',
            'monthEnd',
            'bookedCounts',
            'lockedRows',
            'totalLockedCount',
            'monthBookedTotal',
            'monthLockedCount'
        ));
    }

    /**
     * Permanently lock a date as a No Exam Day (once locked, cannot be unlocked).
     */
    public function lockNoExamDay(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'exam_date' => ['required', 'date'],
        ]);

        $dateStr = Carbon::parse($validated['exam_date'])->toDateString();

        if (NoExamDay::whereDate('exam_date', $dateStr)->exists()) {
            return response()->json([
                'success' => false,
                'message' => Carbon::parse($dateStr)->format('d M Y') . ' is already permanently locked and cannot be unlocked.',
            ], 422);
        }

        $user = Auth::user();
        NoExamDay::create([
            'exam_date' => $dateStr,
            'locked_by' => $user?->usercode ?? 'SYSTEM',
            'locked_ip' => $request->ip() ?: '127.0.0.1',
            'locked_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'exam_date' => $dateStr,
            'message' => Carbon::parse($dateStr)->format('d M Y') . ' is now permanently locked as a No Exam Day.',
        ]);
    }

    /**
     * Return booked students for a given exam date (for the DEO modal).
     */
    public function noExamDayStudents(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date'],
        ]);

        $dateStr = Carbon::parse($validated['date'])->toDateString();

        $rows = ExamSchedule::with(['student.program', 'student.branch', 'student.personalInfo'])
            ->whereDate('examdate', $dateStr)
            ->orderBy('exam_slot')
            ->orderBy('applino')
            ->get()
            ->map(function ($s) {
                return [
                    'applino' => (string) ($s->applino ?? '-'),
                    'crmid' => (string) ($s->crmid ?: ($s->student?->personalInfo?->crmid ?? '-')),
                    'name' => (string) ($s->student?->name ?? '-'),
                    'phoneno' => (string) ($s->phoneno ?? '-'),
                    'exam_slot' => (string) ($s->exam_slot ?? '-'),
                    'program' => (string) ($s->student?->program?->program_short_name ?? $s->student?->programlevel ?? '-'),
                    'branch' => (string) ($s->student?->branch?->branch_short_name ?? '-'),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'date' => $dateStr,
            'count' => $rows->count(),
            'students' => $rows,
        ]);
    }
}

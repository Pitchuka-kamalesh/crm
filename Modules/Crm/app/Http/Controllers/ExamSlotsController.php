<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ExamSchedule;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Auth\Services\RoleService;
use Modules\Crm\Models\EmpExamSlot;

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
}

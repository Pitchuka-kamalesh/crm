# CRM Changes Summary (`v2` Branch)

This document lists **all changes** made across the CRM codebase:
1. **Part 1 — Unpushed Changes** (Manual "Send Tomorrow SMS" Button + Shared SMS Dispatcher)
2. **Part 2 — Pushed Changes** (Commits `3d4befa` & `a5a7165` on `origin/v2` + Database `ALTER TABLE` queries)
3. **Part 3 — Production Server (Linux) Cron Setup** (How to run `exam:send-tomorrow-slot-sms` automatically at `17:01`)

---

## Part 1: Unpushed Changes (Manual "Send Tomorrow SMS" Button & Shared Dispatcher)

> **Goal:** Allow staff to click **📩 Send Tomorrow SMS** directly on `/exam/Emp-slots` (beside `← Prev`), while keeping the automatic **5:01 PM (`17:01` `Asia/Kolkata`)** schedule using one shared `ExamSlotsController::dispatchExamSlotReminderSms()` helper.

### 1.1 `crm/Modules/Crm/app/Http/Controllers/ExamSlotsController.php` (Lines 333–511)
- **What:** Added `sendTomorrowSms(Request $request)` (manual JSON endpoint) and `public static function dispatchExamSlotReminderSms(?string $targetDate = null, bool $dryRun = false, bool $force = false): array` (shared by both the UI button and `routes/console.php`).

**Old:**
*(No `sendTomorrowSms()` or `dispatchExamSlotReminderSms()` methods existed; SMS loop lived inline inside `routes/console.php`.)*

**New:**
```php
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

    public static function dispatchExamSlotReminderSms(?string $targetDate = null, bool $dryRun = false, bool $force = false): array
    {
        // Loads crm.emp_exam_slots & finance.exam_schedule for tomorrow (or $targetDate),
        // skips duplicates in master.smslogs unless $force, and dispatches via SmsService::sendExamSlotReminderSms().
    }
```

---

### 1.2 `crm/Modules/Crm/routes/web.php` (Line 62)
- **What:** Added `POST /exam/Emp-slots/send-sms` route (`exam.empslots.sendSms`).

**Old:**
```php
    Route::post('/exam/Emp-slots/save', [ExamSlotsController::class, 'saveSlot'])->name('exam.empslots.save');
});
```

**New:**
```php
    Route::post('/exam/Emp-slots/save', [ExamSlotsController::class, 'saveSlot'])->name('exam.empslots.save');
    Route::post('/exam/Emp-slots/send-sms', [ExamSlotsController::class, 'sendTomorrowSms'])->name('exam.empslots.sendSms');
});
```

---

### 1.3 `crm/Modules/Crm/resources/views/empslots.blade.php` (Lines 409–413 & JS)
- **What:** Added **📩 Send Tomorrow SMS** button (`#btnSendTomorrowSms`) beside `← Prev` and `sendTomorrowSlotSms()` JS handler.

**Old:**
```html
                    <div class="calendar-nav">
                        <a href="{{ route('exam.empslots', ['month' => $prevMonth]) }}" class="cal-btn">&larr; Prev</a>
```

**New:**
```html
                    <div class="calendar-nav">
                        <button type="button" id="btnSendTomorrowSms" onclick="sendTomorrowSlotSms()" class="cal-btn" style="background: #7f1d1d; color: #ffffff; border-color: #7f1d1d;" title="Send Exam Slot Reminder SMS to all students scheduled for tomorrow">
                            &#128233; Send Tomorrow SMS
                        </button>
                        <a href="{{ route('exam.empslots', ['month' => $prevMonth]) }}" class="cal-btn">&larr; Prev</a>
```

---

### 1.4 `crm/routes/console.php` (Lines 60–89)
- **Where:** `crm/routes/console.php` (at the bottom of the file, right after `Schedule::command('leads:auto-allocate ...')`).
- **What:** Replaced the inline SMS loop in `exam:send-tomorrow-slot-sms` with a call to `ExamSlotsController::dispatchExamSlotReminderSms()`, and kept `->dailyAt('17:01')->timezone('Asia/Kolkata')->withoutOverlapping()`.

**Old:**
```php
Schedule::command('leads:auto-allocate --count=100 --wait-minutes=120')
    ->everyFifteenMinutes()
    ->withoutOverlapping();
```

**New:**
```php
Schedule::command('leads:auto-allocate --count=100 --wait-minutes=120')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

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
    ->dailyAt('17:01')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();
```

---

## Part 2: Pushed Changes (Commits `3d4befa` & `a5a7165` on `v2`)

### 2.0 Exam Slot Daily 5:01 PM SMS Reminder (Commit `3d4befa`)

#### `crm/config/services.php` (Line 57)
- **What:** Added `template_exam_slot` under `jiocx_sms`.

**Old:**
```php
        'template_admission' => env('JIOCX_DLT_TEMPLATE_ID_ADMISSION', '1777179354065677511'),
    ],
```

**New:**
```php
        'template_admission' => env('JIOCX_DLT_TEMPLATE_ID_ADMISSION', '1777179354065677511'),
        'template_exam_slot' => env('JIOCX_DLT_TEMPLATE_ID_EXAM_SLOT', '1777179610498632681'),
    ],
```

---

### 1.2 `crm/.env` (Line 111 — untracked/ignored by Git)
- **What:** Added the DLT template ID for Exam Slot Reminder SMS.

**Old:**
```dotenv
JIOCX_DLT_TEMPLATE_ID_ADMISSION=1777179354065677511
```

**New:**
```dotenv
JIOCX_DLT_TEMPLATE_ID_ADMISSION=1777179354065677511
JIOCX_DLT_TEMPLATE_ID_EXAM_SLOT=1777179610498632681
```

---

### 1.3 `crm/Modules/Sms/app/Services/SmsService.php` (Lines 185–256)
- **What:** Added `buildExamSlotReminderBody()` and `sendExamSlotReminderSms()` for DLT template `1777179610498632681`, with inline comments documenting `{#var#} 1..8`.

**Old:**
*(No exam slot reminder methods existed after `sendAdmissionSms()`.)*

**New:**
```php
    public function buildExamSlotReminderBody(
        string $studentName,
        string $hallTicketNo,
        string $examCode,
        string $resumeCode,
        string $contactPhones,
        string $validFor,
        string $popupHint = 'settings)'
    ): string {
        return "Dear Mr./Ms. {$studentName},\n"
             . "Hall Ticket Number: {$hallTicketNo}, and \n"
             . "Exam code is: {$examCode}, \n"
             . "Resume code: {$resumeCode},\n"
             . "Please click the below link for the 2026: https://vsat.vumoodle.in/center/\n"
             . "In case of any help required please contact: {$contactPhones} .\n"
             . "Follow the steps:\n"
             . "1) The above given link is valid for {$validFor} only.\n"
             . "2) Go to register for exam, Enter your hall ticket no, check all the data along with branch and then click register, if any problem with branch please contact {$contactPhones}.\n"
             . "3) Go to start exam, Enter your hall ticket no and enter exam code and click start exam (Allow pop up option in browser {$popupHint}.\n"
             . "4) In case of any issue occurred, while writing the exam, go to resume exam tab. Enter your hall ticket no and enter resume code and click resume exam.\n"
             . "5) Do Not switch the browser tabs while writing the exam.\n"
             . "--VFSTR";
    }

    public function sendExamSlotReminderSms(
        string $phone,
        string $studentName,
        string $hallTicketNo,
        string $examCode,
        string $resumeCode,
        string $contactPhones,
        string $validFor,
        ?string $registerNo = null,
        string $popupHint = 'settings)'
    ): array {
        $templateId = config('services.jiocx_sms.template_exam_slot', '1777179610498632681');
        $msg = $this->buildExamSlotReminderBody(
            studentName: $studentName,
            hallTicketNo: $hallTicketNo,
            examCode: $examCode,
            resumeCode: $resumeCode,
            contactPhones: $contactPhones,
            validFor: $validFor,
            popupHint: $popupHint,
        );

        return $this->send(
            to: $phone,
            body: $msg,
            templateId: $templateId,
            user: $studentName,
            registerNo: $registerNo ?? $hallTicketNo
        );
    }
```

---

### 1.4 `crm/routes/console.php` (Lines 59–199)
- **What:** Added Artisan command `exam:send-tomorrow-slot-sms` (`--date=`, `--dry-run`, `--force`), duplicate-send check against `master.smslogs`, temporary Hall Ticket fallback (`$schedule->crmid ?: $schedule->applino` with `// TODO`), and daily `17:01` (`Asia/Kolkata`) schedule.

**Old:**
```php
Schedule::command('leads:auto-allocate --count=100 --wait-minutes=120')
    ->everyFifteenMinutes()
    ->withoutOverlapping();
```

**New:**
```php
Schedule::command('leads:auto-allocate --count=100 --wait-minutes=120')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

Artisan::command('exam:send-tomorrow-slot-sms {--date= : Target exam date YYYY-MM-DD (defaults to tomorrow)} {--dry-run : Preview SMS messages without sending} {--force : Re-send even if already sent today}', function () {
    // Loads crm.emp_exam_slots & finance.exam_schedule for tomorrow (or --date),
    // skips duplicates in master.smslogs unless --force, and dispatches via SmsService::sendExamSlotReminderSms().
    // Note: $hallTicketNo = trim((string) ($schedule->crmid ?: $schedule->applino)); // TODO: replace with real hall ticket column
})->purpose('Send tomorrow exam slot reminder SMS (DLT 1777179610498632681) to scheduled students');

Schedule::command('exam:send-tomorrow-slot-sms')
    ->dailyAt('17:01')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();
```

---

## Part 2: Pushed Changes (Commit `a5a7165` on `v2`)

### 2.1 Database Schema (`crm.emp_exam_slots`)
Executed directly on PostgreSQL (`vu_crm`):
```sql
ALTER TABLE crm.emp_exam_slots ADD examcode varchar NULL;
ALTER TABLE crm.emp_exam_slots ADD resumecode varchar NULL;
ALTER TABLE crm.emp_exam_slots ADD loguserid varchar NULL;
ALTER TABLE crm.emp_exam_slots ADD logdatetime timestamp NULL;
ALTER TABLE crm.emp_exam_slots ADD ipaddress varchar(50) NULL;
```

---

### 2.2 Exam Slots Modal (`examcode` & `resumecode` Inputs)

#### `crm/Modules/Crm/app/Models/EmpExamSlot.php`
- **What:** Added `examcode`, `resumecode`, `loguserid`, `logdatetime`, `ipaddress` to `$fillable`.

**Old:**
```php
    protected $fillable = [
        'date', 'slot', 'ph1', 'ph2', 'ph3', 'ph4', 'ph5', 'd1', 'd2',
    ];
```
**New:**
```php
    protected $fillable = [
        'date', 'slot', 'ph1', 'ph2', 'ph3', 'ph4', 'ph5', 'd1', 'd2',
        'examcode', 'resumecode', 'loguserid', 'logdatetime', 'ipaddress',
    ];
```

#### `crm/Modules/Crm/app/Http/Controllers/ExamSlotsController.php`
- **What:** Loaded/saved `examcode` & `resumecode`, updated `ensureEmpExamSlotsTable()`, and saved `loguserid`, `logdatetime`, `ipaddress`.

**Old:**
```php
            'ph3' => ['nullable', 'regex:/^\d{10}$/'],
            'ph4' => ['nullable', 'regex:/^\d{10}$/'],
        ], [
...
                'd1' => $d1,
                'd2' => $d2,
            ]
        );
```
**New:**
```php
            'ph3' => ['nullable', 'regex:/^\d{10}$/'],
            'ph4' => ['nullable', 'regex:/^\d{10}$/'],
            'examcode' => ['nullable', 'string', 'max:255'],
            'resumecode' => ['nullable', 'string', 'max:255'],
        ], [
...
                'd1' => $d1,
                'd2' => $d2,
                'examcode' => trim((string) ($validated['examcode'] ?? '')) ?: null,
                'resumecode' => trim((string) ($validated['resumecode'] ?? '')) ?: null,
                'loguserid' => Auth::id() ? (string) Auth::id() : null,
                'logdatetime' => Carbon::now(),
                'ipaddress' => $request->ip(),
            ]
        );
```

#### `crm/Modules/Crm/resources/views/empslots.blade.php`
- **What:** Added **Exam Code** (`#slotExamCode`) and **Resume Code** (`#slotResumeCode`) above **Phone Number 1–4** with a bottom divider, and wired `switchModalSlot()` & `saveEmpSlot()`.

**Old:**
```html
<!-- Only Phone Number 1..4 inputs -->
```
**New:**
```html
<div class="slot-input-group">
    <label class="slot-input-label" for="slotExamCode">Exam Code</label>
    <input type="text" id="slotExamCode" class="slot-input" maxlength="255" placeholder="Enter Exam Code">
</div>
<div class="slot-input-group" style="margin-bottom: 1.25rem; padding-bottom: 1rem; border-bottom: 1px solid #e2e8f0;">
    <label class="slot-input-label" for="slotResumeCode">Resume Code</label>
    <input type="text" id="slotResumeCode" class="slot-input" maxlength="255" placeholder="Enter Resume Code">
</div>
<!-- Followed by Phone Number 1..4 -->
```

---

### 2.3 Auto Allocate Modal (`/leads/leadsallocation`)
- **Where:** `crm/Modules/Leads/resources/views/index.blade.php` (Lines 3419–3505 and 4250–4276)
- **What:**
  1. Added vertical scrollbar to `#autoAllocateModal` (`max-height: 90vh`, `overflow-y: auto`).
  2. Removed hardcoded `Max Bucket (10,000 Per Employee)`, `Bucket Slots (239,499 Available)`, `Quick Bucket Size Presets`, and `#autoAllocatePreviewBox`.
  3. Changed `$maxAllocatable` from `min($unallocatedCount, $totalRemainingBucketCapacity)` to `$unallocatedCount ?? 0`.

**Old:**
```html
<div class="wizard-modal-box" style="max-width: 580px; border-radius: 14px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);">
    <div class="wizard-modal-header" style="background: linear-gradient(135deg, #1e1b4b 0%, #312e81 100%); ...">
        <div class="candidate-header-name">Auto Allocate Leads (10K Bucket Engine)</div>
        <div class="candidate-header-sub">Sequential Round-Robin Distribution with 10,000 Capacity Limit per Employee</div>
    </div>
    <form id="autoAllocateForm" ... style="padding: 1.4rem 1.6rem; background: #ffffff;">
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.65rem; margin-bottom: 1.15rem;">
            <!-- Telecallers, Max Bucket (10,000), Bucket Slots (239,499), In Queue -->
        </div>
        @php
            $maxAllocatable = min($unallocatedCount ?? 0, $totalRemainingBucketCapacity ?? 0);
        @endphp
        <!-- Quick Bucket Size Presets (+500, +1,000, +2,500, +5,000, +10,000 (10K), Fill Buckets) -->
        <!-- #autoAllocatePreviewBox (10K Bucket Engine description) -->
```

**New:**
```html
<div class="wizard-modal-box" style="max-width: 580px; max-height: 90vh; display: flex; flex-direction: column; border-radius: 14px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);">
    <div class="wizard-modal-header" style="flex-shrink: 0; background: linear-gradient(135deg, #1e1b4b 0%, #312e81 100%); ...">
        <div class="candidate-header-name">Auto Allocate Leads</div>
        <div class="candidate-header-sub">Sequential Round-Robin Distribution across Active Telecallers</div>
    </div>
    <form id="autoAllocateForm" ... style="padding: 1.4rem 1.6rem; background: #ffffff; overflow-y: auto; flex: 1 1 auto;">
        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.65rem; margin-bottom: 1.15rem;">
            <!-- Telecallers (Active) & In Queue (Unallocated) -->
        </div>
        @php
            $maxAllocatable = $unallocatedCount ?? 0;
        @endphp
        <!-- Quick Bucket Size Presets and #autoAllocatePreviewBox removed -->
```

---

### 2.4 Student Information Table (`/crm/stddata`)
- **File:** `crm/Modules/Crm/resources/views/index.blade.php`
- **What:** Fixed wide gap after `Email ID` and clipping of `Enquiry Date` by setting fixed percentage column widths (`table-layout: fixed; min-width: 780px;`), `overflow-wrap: anywhere` on Email ID, and `max-height: calc(100vh - 270px); overflow: auto;` with sticky `<thead>`.

**Old:**
```html
<div class="table-responsive">
    <table class="crm-table" id="enquiriesTable">
        <thead>...</thead>
```
**New:**
```html
<div class="table-responsive" style="max-height: calc(100vh - 270px); overflow: auto;">
    <table class="crm-table" id="enquiriesTable" style="width: 100%; min-width: 780px; table-layout: fixed;">
        <thead style="position: sticky; top: 0; z-index: 2;">...</thead>
```

---

### 2.5 Counsellor Leads Details (`/leads/leadsdetails`)
- **Where:** `crm/Modules/Leads/resources/views/leadsdetails.blade.php` (Lines 17–148 and 440–491)
- **What:**
  1. Compacted `.ld-kpi-card` (`display: flex; justify-content: space-between; padding: 0.45rem 0.75rem`) and `.ld-toolbar` (`flex-wrap: nowrap; padding: 0.55rem 0.9rem`) into single-line rows.
  2. Removed the `a | b` subtitle / badge.
  3. Updated stage headings to two-line `<br>` labels with `✅ | ⏳` (`&#9989; | &#9203;`) underneath.

**Old:**
```html
<div class="ld-toolbar-left">
    <div class="ld-toolbar-title">Counsellor-Wise Lead &amp; Application Stage Completion</div>
    <div class="ld-toolbar-sub">For Registration–Exam Slot: <strong>a | b</strong> = <strong>a</strong> (Step Completed) | <strong>b</strong> (Counsellor Contacted). Click either number to inspect &amp; download.</div>
</div>
...
<th>Leads Allocated</th>
<th>Registration</th>
<th>Pers</th>
<th>Acad</th>
<th>Docs</th>
<th>Fee</th>
<th>Exam Slot</th>
<th>Coupons Used</th>
```

**New:**
```html
<div class="ld-toolbar-left">
    <div class="ld-toolbar-title" title="Counsellor-Wise Lead & Application Stage Completion">Counsellor-Wise Lead &amp; Stage Completion</div>
</div>
...
<th>Leads <br> Allocated</th>
@foreach([
    ['Registration', 'details'],
    ['Personal', 'details'],
    ['Acadamic', 'details'],
    ['Documention', 'details'],
    ['Fee', 'details'],
    ['Exam Slot', 'details'],
] as [$stageTop, $stageBottom])
    <th>
        <div>{{ $stageTop }} <br> {{ $stageBottom }}</div>
        <div style="font-size: 0.72rem; margin-top: 2px; font-weight: 600; letter-spacing: 0.05em;">&#9989; | &#9203;</div>
    </th>
@endforeach
<th>Coupons <br>Used</th>
```

---

### 2.6 Total Details (`/exam/TotalDetails`)
- **Where:** `crm/Modules/Dashboards/resources/views/exam/totaldetails.blade.php` (Lines 447–488 and 631)
- **What:** Added `.sticky-action-col` (`position: sticky; right: 0;`) on the **Action (`View Details`)** `<th>` and `<td>` so it never hides inside the horizontal scrollbar.

**Old:**
```html
<th style="text-align:center;">Action</th>
...
<td style="text-align:center; white-space:nowrap;">
```

**New:**
```css
#totalDetailsTable th.sticky-action-col {
    position: sticky; right: 0; top: 0; z-index: 30;
    background: #f8fafc; border-left: 1px solid #e2e8f0;
    box-shadow: -2px 0 6px rgba(15, 23, 42, 0.06);
}
#totalDetailsTable td.sticky-action-col {
    position: sticky; right: 0; z-index: 10;
    background: #ffffff; border-left: 1px solid #e2e8f0;
    box-shadow: -2px 0 6px rgba(15, 23, 42, 0.04);
}
#totalDetailsTable tbody tr:hover td.sticky-action-col { background: #f8fafc; }
```
```html
<th class="sticky-action-col" style="text-align:center;">Action</th>
...
<td class="sticky-action-col" style="text-align:center; white-space:nowrap;">
```

---

### 2.7 Sidebar Active Menu Highlight Fix
- **Where:** `crm/Modules/Auth/app/Services/MenuService.php` (`isSubActive()`, Lines 259–261)
- **What:** Removed the duplicate `'exam/examslotdata', 'exam/index'` match arm so **Exams Booked Data** does not stay highlighted on `/exam/TotalDetails` or `/exam/Emp-slots`.

**Old:**
```php
            'exam/examslotdata', 'exam/index' => request()->routeIs('exam.*') || str_contains($currentPath, 'exam'),
            'exam/totaldetails', 'exam/TotalDetails', 'totaldetails' => request()->routeIs('exam.totaldetails*') || str_contains(strtolower($currentPath), 'totaldetails'),
            'exam/Emp-slots', 'exam/emp-slots', 'emp-slots' => request()->routeIs('exam.empslots*') || str_contains(strtolower($currentPath), 'emp-slots'),
            'exam/examslotdata', 'exam/index' => (request()->routeIs('exam.*') && !request()->routeIs('exam.totaldetails*') && !request()->routeIs('exam.empslots*')) || (str_contains($currentPath, 'exam') && !str_contains(strtolower($currentPath), 'totaldetails') && !str_contains(strtolower($currentPath), 'emp-slots')),
```

**New:**
```php
            'exam/totaldetails', 'exam/TotalDetails', 'totaldetails' => request()->routeIs('exam.totaldetails*') || str_contains(strtolower($currentPath), 'totaldetails'),
            'exam/Emp-slots', 'exam/emp-slots', 'emp-slots' => request()->routeIs('exam.empslots*') || str_contains(strtolower($currentPath), 'emp-slots'),
            'exam/examslotdata', 'exam/index' => (request()->routeIs('exam.*') && !request()->routeIs('exam.totaldetails*') && !request()->routeIs('exam.empslots*')) || (str_contains($currentPath, 'exam') && !str_contains(strtolower($currentPath), 'totaldetails') && !str_contains(strtolower($currentPath), 'emp-slots')),
```

---

### 2.8 Exams Booked Data (`/exam/examslotdata`)
- **Where:** `crm/Modules/Dashboards/resources/views/exam/examslotdata.blade.php` (Lines 312–420)
- **What:** Replaced the 4th KPI card (**Confirmed Status**) in the top row with the **Download** button, and removed the duplicate **Total** badge and **Download** button from the filter bar below.

**Old:**
```html
<!-- Row 1, Card 4 -->
<div style="background: #ffffff; border: 1px solid #e2e8f0; ... height: 38px;">
    <span>Confirmed Status</span>
    <span>{{ $confirmedCount }}</span>
</div>
...
<!-- Row 3, Right Actions -->
<span class="filter-count-badge" id="examCountDisplay">Total: {{ $totalBookings }}</span>
<button type="button" onclick="downloadExamSlotCsv()" class="btn-print-action">Download</button>
```

**New:**
```html
<!-- Row 1, Card 4 -->
<button type="button" onclick="downloadExamSlotCsv()" class="btn-print-action" style="height: 38px; width: 100%; border-radius: 8px; padding: 0 0.85rem; font-size: 0.8rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; gap: 6px; white-space: nowrap; cursor: pointer;">
    <span>Download</span>
</button>
<!-- Row 3: Total badge and Download button removed -->
```

---

### 2.9 Telecaller KPI (`/kpi/telecallerkpi`)
- **Where:** `crm/Modules/Crm/resources/views/kpi/telecallerkpi.blade.php` (Lines 228–278)
- **What:** Kept **Telecaller KPI & Outreach Performance**, the **Telecallers** dropdown (`min-width: 170px`), and **Export CSV** on one line (`flex-wrap: nowrap`).

**Old:**
```html
<div class="card-header-bar" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; padding: 1.15rem 1.5rem; ...">
    <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
        <div class="card-title" style="font-size: 1.15rem; ...">Telecaller KPI &amp; Outreach Performance</div>
        ...
        <select id="telecallerDropdownFilter" ... style="height: 38px; min-width: 250px; padding: 0 36px 0 13px; ...">
```

**New:**
```html
<div class="card-header-bar" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: nowrap; gap: 0.75rem; padding: 0.85rem 1.25rem; ...">
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: nowrap; width: 100%; min-width: 0;">
        <div class="card-title" style="font-size: 1.05rem; ...">Telecaller KPI &amp; Outreach Performance</div>
        <div style="display: flex; align-items: center; gap: 0.65rem; flex-shrink: 0;">
            ...
            <select id="telecallerDropdownFilter" ... style="height: 36px; min-width: 170px; padding: 0 30px 0 10px; ...">
            <!-- Export CSV button stays inside this flex-shrink: 0 group -->
```

---

## Part 3: Production Server (Linux) Cron Setup

### Where to add it
Log in to your Linux production server via SSH and open the crontab for the web/app user (e.g., `ubuntu` or `www-data`):
```bash
crontab -e
```

### What to add
Add this single line at the bottom of the crontab (replace `/var/www/crm` with your actual Laravel project folder path where `artisan` is located):
```cron
* * * * * cd /var/www/crm && php artisan schedule:run >> /dev/null 2>&1
```

### How it works & how to verify
1. **How it works:** Linux `cron` runs `php artisan schedule:run` every minute (`* * * * *`). Laravel checks `routes/console.php` and automatically triggers:
   - `leads:auto-allocate` every 15 minutes
   - `exam:send-tomorrow-slot-sms` every day at **`17:01` (`Asia/Kolkata`)**
2. **How to verify on the server:**
   ```bash
   crontab -l                                   # Confirm the cron line is saved
   cd /var/www/crm && php artisan schedule:list # Confirm 17:01 schedule is listed
   cd /var/www/crm && php artisan exam:send-tomorrow-slot-sms --dry-run
   ```
3. **Locally on Windows (for testing only):**
   ```powershell
   & "$env:USERPROFILE\.config\herd\bin\php84.bat" crm/artisan schedule:work
   ```
4. **Note on JioCX SMS (`HTTP_403`):** JioCX (`smsapi.jiocx.com`) restricts API access by whitelisted IP address. Make sure your production server's public IP is whitelisted on JioCX.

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
- **What:** Refactored `exam:send-tomorrow-slot-sms` to call `ExamSlotsController::dispatchExamSlotReminderSms()` (eliminating duplicate logic) and kept `->dailyAt('17:01')->timezone('Asia/Kolkata')->withoutOverlapping()`.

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
- **File:** `crm/Modules/Leads/resources/views/index.blade.php`
- **What:**
  1. Added vertical scrollbar to `#autoAllocateModal` (`max-height: 90vh; display: flex; flex-direction: column;` on `.wizard-modal-box`, `overflow-y: auto; flex: 1 1 auto;` on `#autoAllocateForm`).
  2. Removed hardcoded `Max Bucket (10,000 Per Employee)`, `Bucket Slots (239,499 Available)`, `Quick Bucket Size Presets` (`+500..+10K`), and the `10K Bucket Engine` preview box (`#autoAllocatePreviewBox`).
  3. Changed `$maxAllocatable = min($unallocatedCount ?? 0, $totalRemainingBucketCapacity ?? 0);` to `$maxAllocatable = $unallocatedCount ?? 0;`.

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
- **File:** `crm/Modules/Leads/resources/views/leadsdetails.blade.php`
- **What:**
  1. Compacted `.ld-kpi-card` and `.ld-toolbar` into single-line rows.
  2. Removed the `a | b ?` badge.
  3. Updated stage column headings to two-line `<br>` labels (`Registration details`, `Personal details`, `Acadamic details`, `Documention details`, `Fee details`, `Exam Slot details`) with `✅ | ⏳` underneath, plus `Leads <br> Allocated` and `Coupons <br>Used`.

---

### 2.6 Total Details (`/exam/TotalDetails`)
- **File:** `crm/Modules/Dashboards/resources/views/exam/totaldetails.blade.php`
- **What:** Added `.sticky-action-col` (`position: sticky; right: 0;`) on the **Action (`View Details`)** `<th>` and `<td>` so it never hides inside the horizontal scrollbar.

---

### 2.7 Sidebar Active Menu Highlight Fix
- **File:** `crm/Modules/Auth/app/Services/MenuService.php` (`isSubActive()`)
- **What:** Removed duplicate `'exam/examslotdata', 'exam/index' => request()->routeIs('exam.*') || str_contains($currentPath, 'exam')` match arm so **Exams Booked Data** does not stay highlighted on `/exam/TotalDetails` or `/exam/Emp-slots`.

---

### 2.8 Exams Booked Data (`/exam/examslotdata`)
- **File:** `crm/Modules/Dashboards/resources/views/exam/examslotdata.blade.php`
- **What:** Replaced the 4th KPI card (**Confirmed Status**) in the top row with the **Download** button, and removed the duplicate **Total** badge and **Download** button from the filter bar below.

---

### 2.9 Telecaller KPI (`/kpi/telecallerkpi`)
- **File:** `crm/Modules/Crm/resources/views/kpi/telecallerkpi.blade.php`
- **What:** Adjusted `.card-header-bar`, dropdown `min-width` (`250px` -> `170px`), and `flex-wrap: nowrap` so **Telecaller KPI & Outreach Performance**, the **Telecallers** dropdown, and **Export CSV** stay on one line.

---

## Part 3: Production Server (Linux) Cron Setup

`Schedule::command(...)` in `crm/routes/console.php` only executes when Laravel's scheduler is invoked.

- **On a production server (Linux):** Ensure a system cron job runs every minute (`crontab -e`):
  ```cron
  * * * * * cd /path/to/crm && php artisan schedule:run >> /dev/null 2>&1
  ```
  Every minute, `schedule:run` checks `routes/console.php` and automatically runs `exam:send-tomorrow-slot-sms` at **`17:01` (`Asia/Kolkata`)** — the exact same way your existing `leads:auto-allocate` command runs every 15 minutes.
- **Locally on Windows (for testing):** There is no Linux cron daemon, so run:
  ```powershell
  & "$env:USERPROFILE\.config\herd\bin\php84.bat" crm/artisan schedule:work
  ```
  Or trigger immediately via `php artisan exam:send-tomorrow-slot-sms` or the **📩 Send Tomorrow SMS** button on `/exam/Emp-slots`.
- **Note on JioCX SMS (`HTTP_403`):** JioCX (`smsapi.jiocx.com`) restricts API access by whitelisted IP address. Make sure the server/machine running the command has its public IP whitelisted on JioCX.

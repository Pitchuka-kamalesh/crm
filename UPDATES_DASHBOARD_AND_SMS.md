# Dashboard & Exam SMS Updates (`v2` Branch)

This guide lists every change made since commit `d354cbf` for **Exam SMS (View, Hall Ticket Sequence, Contact Split, Manual Button)** and **Dean Dashboard (Trend 6M/1Y, Branch Polar Chart, All Telecallers, Geo Maps)** with exact **Where**, **What**, **Old Code**, and **New Code**.

---

## Part A: Exam Slot SMS Updates

### A.1 Database SQL (PostgreSQL `vu_crm`)
Run these statements on your target PostgreSQL database to create the dedicated log table (`master.exam_sms_logs`) and the tomorrow-exam view (`crm.vw_tomorrow_exam_slot_sms` with `200001` auto-incrementing Hall Ticket Number):

```sql
CREATE TABLE IF NOT EXISTS master.exam_sms_logs (
    id SERIAL PRIMARY KEY,
    applino VARCHAR(30) NOT NULL,
    crmid VARCHAR(50),
    hall_ticket_no VARCHAR(30) NOT NULL,
    student_name VARCHAR(150),
    smstophone VARCHAR(20) NOT NULL,
    examdate DATE NOT NULL,
    exam_slot VARCHAR(20) NOT NULL,
    examcode VARCHAR(100),
    resumecode VARCHAR(100),
    contact_phones VARCHAR(255),
    valid_for VARCHAR(150),
    popup_hint VARCHAR(50) DEFAULT 'settings)',
    dlt_template_id VARCHAR(50) NOT NULL,
    smstext TEXT,
    status VARCHAR(40),
    jiotraceid VARCHAR(120),
    response_payload JSONB,
    ipaddr VARCHAR(50),
    sent_at TIMESTAMP DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_exam_sms_logs_applino ON master.exam_sms_logs (applino);
CREATE INDEX IF NOT EXISTS idx_exam_sms_logs_phone_date ON master.exam_sms_logs (smstophone, examdate);

CREATE OR REPLACE VIEW crm.vw_tomorrow_exam_slot_sms AS
WITH max_ht AS (
    SELECT COALESCE(MAX(hall_ticket_no::bigint), 200000) AS base_ht
    FROM master.exam_sms_logs
    WHERE hall_ticket_no ~ '^[0-9]+$'
),
base_rows AS (
    SELECT
        e.applino,
        COALESCE(NULLIF(TRIM(e.crmid), ''), NULLIF(TRIM(r.crmid), '')) AS crmid,
        COALESCE(NULLIF(TRIM(r.name), ''), 'Student') AS student_name,
        COALESCE(NULLIF(TRIM(e.phoneno), ''), NULLIF(TRIM(r.phoneno), '')) AS student_phone,
        e.examdate::date AS examdate,
        CASE
            WHEN UPPER(COALESCE(e.exam_slot, '')) LIKE '%SLOT 1%' OR UPPER(COALESCE(e.exam_slot, '')) LIKE '%S1%' OR COALESCE(e.exam_slot, '') LIKE '%11%' THEN 'Slot 1'
            WHEN UPPER(COALESCE(e.exam_slot, '')) LIKE '%SLOT 2%' OR UPPER(COALESCE(e.exam_slot, '')) LIKE '%S2%' OR COALESCE(e.exam_slot, '') LIKE '%2:00%' OR UPPER(COALESCE(e.exam_slot, '')) LIKE '%2 PM%' THEN 'Slot 2'
            ELSE TRIM(COALESCE(e.exam_slot, ''))
        END AS normalized_slot,
        e.exam_slot AS raw_exam_slot
    FROM finance.exam_schedule e
    LEFT JOIN crm.student_registration r ON r.applinano = e.applino
    WHERE e.examdate::date = (CURRENT_DATE + 1)
)
SELECT
    b.applino,
    b.crmid,
    ((SELECT base_ht FROM max_ht) + ROW_NUMBER() OVER (ORDER BY b.applino))::varchar AS hall_ticket_no,
    b.student_name,
    b.student_phone,
    b.examdate,
    b.normalized_slot AS exam_slot,
    b.raw_exam_slot,
    es.ph1,
    es.ph2,
    es.ph3,
    es.ph4,
    CONCAT_WS(', ', NULLIF(TRIM(es.ph1), ''), NULLIF(TRIM(es.ph2), ''), NULLIF(TRIM(es.ph3), ''), NULLIF(TRIM(es.ph4), '')) AS contact_phones,
    TRIM(COALESCE(es.examcode, '')) AS examcode,
    TRIM(COALESCE(es.resumecode, '')) AS resumecode,
    COALESCE(
        NULLIF(TRIM(es.d1), ''),
        TO_CHAR(b.examdate, 'DD-MM-YYYY') || CASE WHEN b.normalized_slot = 'Slot 1' THEN ' between 11AM and 1 PM' ELSE ' between 2:00PM and 4:00 PM' END
    ) AS valid_for
FROM base_rows b
LEFT JOIN crm.emp_exam_slots es
    ON es.date = b.examdate
   AND es.slot = b.normalized_slot;
```

---

### A.2 `crm/Modules/Sms/app/Services/SmsService.php` (Lines 193–261)
- **Where:** `buildExamSlotReminderBody()` and `sendExamSlotReminderSms()`.
- **What:** Separated top helpdesk contacts (`$contactPhones` = `ph1, ph2`) from step-2 branch issue contacts (`$branchContactPhones` = `ph3, ph4`).

**Old:**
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
        ...
             . "In case of any help required please contact: {$contactPhones} .\n"
        ...
             . "2) Go to register for exam, Enter your hall ticket no, check all the data along with branch and then click register, if any problem with branch please contact {$contactPhones}.\n"
        ...
    }
```

**New:**
```php
    public function buildExamSlotReminderBody(
        string $studentName,
        string $hallTicketNo,
        string $examCode,
        string $resumeCode,
        string $contactPhones,
        string $validFor,
        string $popupHint = 'settings)',
        ?string $branchContactPhones = null
    ): string {
        $bottomPhones = ($branchContactPhones !== null && trim($branchContactPhones) !== '')
            ? trim($branchContactPhones)
            : $contactPhones;

        return "Dear Mr./Ms. {$studentName},\n"
             . "Hall Ticket Number: {$hallTicketNo}, and \n"
             . "Exam code is: {$examCode}, \n"
             . "Resume code: {$resumeCode},\n"
             . "Please click the below link for the 2026: https://vsat.vumoodle.in/center/\n"
             . "In case of any help required please contact: {$contactPhones} .\n"
             . "Follow the steps:\n"
             . "1) The above given link is valid for {$validFor} only.\n"
             . "2) Go to register for exam, Enter your hall ticket no, check all the data along with branch and then click register, if any problem with branch please contact {$bottomPhones}.\n"
             . "3) Go to start exam, Enter your hall ticket no and enter exam code and click start exam (Allow pop up option in browser {$popupHint}.\n"
             . "4) In case of any issue occurred, while writing the exam, go to resume exam tab. Enter your hall ticket no and enter resume code and click resume exam.\n"
             . "5) Do Not switch the browser tabs while writing the exam.\n"
             . "--VFSTR";
    }
```
*(And `sendExamSlotReminderSms()` accepts `?string $branchContactPhones = null` and forwards it to `buildExamSlotReminderBody()`.)*

---

### A.3 `crm/Modules/Crm/app/Http/Controllers/ExamSlotsController.php` (Lines 355–545)
- **Where:** `dispatchExamSlotReminderSms()`.
- **What:**
  1. Reads tomorrow's records directly from `DB::table('crm.vw_tomorrow_exam_slot_sms')->get()`.
  2. Splits `ph1, ph2` for top contact (`$contactPhones`) and `ph3, ph4` for step-2 branch contact (`$branchPhones`).
  3. Checks `master.exam_sms_logs` for prior `SUBMITTED` sends (unless `$force = true`).
  4. Inserts every dispatch + JioCX response into `master.exam_sms_logs`.

**Old:**
```php
        $slotRows = EmpExamSlot::whereDate('date', $resolvedDate)->get()->keyBy('slot');
        $schedules = ExamSchedule::with('student')->whereDate('examdate', $resolvedDate)->get();
        ...
        $hallTicketNo = trim((string) ($schedule->crmid ?: $schedule->applino));
        // Duplicate check against master.smslogs; no insert into master.exam_sms_logs
```

**New:**
```php
        if ($isTomorrowDefault) {
            $viewRows = DB::table('crm.vw_tomorrow_exam_slot_sms')->get();
        } else {
            // Custom --date fallback using MAX(hall_ticket_no) from master.exam_sms_logs
        }
        ...
        $topPhones = implode(', ', array_filter([trim((string) ($row->ph1 ?? '')), trim((string) ($row->ph2 ?? ''))], fn ($p) => $p !== ''));
        $bottomPhones = implode(', ', array_filter([trim((string) ($row->ph3 ?? '')), trim((string) ($row->ph4 ?? ''))], fn ($p) => $p !== ''));
        $contactPhones = $topPhones !== '' ? $topPhones : $bottomPhones;
        $branchPhones = $bottomPhones !== '' ? $bottomPhones : $contactPhones;
        $hallTicketNo = trim((string) ($row->hall_ticket_no ?? ''));
        ...
        DB::table('master.exam_sms_logs')->insert([...]);
```

---

### A.4 `crm/Modules/Crm/resources/views/empslots.blade.php` (Lines 409–411)
- **Where:** `.calendar-nav` toolbar beside `← Prev`.
- **What:** Uncommented the **📩 Send Tomorrow SMS** button.

**Old:**
```html
                         <!-- <button type="button" id="btnSendTomorrowSms" onclick="sendTomorrowSlotSms()" class="cal-btn" style="background: #7f1d1d; color: #ffffff; border-color: #7f1d1d;" title="Send Exam Slot Reminder SMS to all students scheduled for tomorrow">
                            &#128233; Send Tomorrow SMS
                        </button>-->
```

**New:**
```html
                        <button type="button" id="btnSendTomorrowSms" onclick="sendTomorrowSlotSms()" class="cal-btn" style="background: #7f1d1d; color: #ffffff; border-color: #7f1d1d;" title="Send Exam Slot Reminder SMS to all students scheduled for tomorrow">
                            &#128233; Send Tomorrow SMS
                        </button>
```

---

## Part B: Dean Dashboard Updates

### B.1 `crm/Modules/Dashboards/app/Http/Controllers/DashboardsController.php` (Lines 2149–2195)
- **Where:** `deanDashboard()`.
- **What:**
  1. Removed `->take(10)` on `$topTelecallers` so **all** telecallers/counsellors (`24`) are returned.
  2. Added `$branchStats` (top 8 branches from `crm.student_registration` + `master.branches`) to replace the duplicate Stage Polar chart.
  3. Fixed `$dailyTrend` by using `\Carbon\Carbon::now()` / `\Carbon\Carbon::parse()` and grouping timestamps in PHP (previously `Carbon` wasn't imported, returning `[]`).

**Old:**
```php
        $topTelecallers = collect($summary['rows'] ?? [])
            ->sortByDesc('registration')
            ->take(10)
            ->values();
        ...
        $sinceDate = Carbon::now()->subYear()->startOfDay()->format('Y-m-d H:i:s');
        // TO_CHAR(...) GROUP BY log_timestamp::date (failed silently)
```

**New:**
```php
        $topTelecallers = collect($summary['rows'] ?? [])
            ->sortByDesc('registration')
            ->values();

        $branchStats = \App\Models\CrmStudentRegistration::with('branch')
            ->get(['applinano', 'branchid'])
            ->groupBy(fn ($r) => $r->branch?->branch_short_name ?: ($r->branch?->branch_long_name ?: 'Other'))
            ->map(fn ($items, $name) => ['branch' => $name, 'total' => $items->count()])
            ->sortByDesc('total')
            ->take(8)
            ->values();
        ...
        $sinceDate = \Carbon\Carbon::now()->subYear()->startOfDay()->format('Y-m-d H:i:s');
        $timestamps = DB::table('crm.student_registration')
            ->whereNotNull('log_timestamp')
            ->where('log_timestamp', '>=', $sinceDate)
            ->orderBy('log_timestamp', 'asc')
            ->pluck('log_timestamp');
        // Grouped in PHP via \Carbon\Carbon::parse($ts)
```

---

### B.2 `crm/Modules/Dashboards/resources/views/dean-dashboard.blade.php`
- **Where & What:**
  1. **Moved all 3 Geo Heat Maps** (`#mapIndia`, `#mapAP`, `#mapTS`) to the **bottom** of the dashboard.
  2. **Fixed `setTrendRange()` (`15D` / `1M` / `6M` / `1Y`)**:
     - `15D` and `1M` generate all 15 / 30 calendar days (`0` for empty days).
     - `6M` generates all 6 calendar months and `1Y` generates all 12 calendar months (`0` for empty months), eliminating the 2-point straight line and making `6M` vs `1Y` distinct.
  3. **Replaced `Stage Completion Radar`** with **Top Branches Distribution** (`#deanBranchPolarChart`, Polar Area chart using `branchStats`).
  4. **All Telecallers Chart (`#deanTelecallerChart`)**: Dynamically sized (`height: {{ max(320, count($topTelecallers ?? []) * 28) }}px`) inside a scrollable container (`max-height: 460px; overflow-y: auto;`) so all 24 telecallers display cleanly.

**Old:**
```javascript
    if (range === '6m' || range === '1y') {
        const byMonth = {};
        filtered.forEach(d => { /* only months with data -> 2 points straight line */ });
    }
    // #deanStagePolarChart duplicating Admissions Funnel
    // #deanTelecallerChart fixed height 310px for top 10 only
```

**New:**
```javascript
    if (range === '6m' || range === '1y') {
        const totalMonths = range === '6m' ? 6 : 12;
        for (let i = totalMonths - 1; i >= 0; i--) {
            const d = new Date(now.getFullYear(), now.getMonth() - i, 1);
            const ym = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
            labels.push(monthNames[d.getMonth()] + ' ' + d.getFullYear());
            values.push(countByMonth[ym] || 0);
        }
    } else {
        const totalDays = range === '15d' ? 15 : 30;
        for (let i = totalDays - 1; i >= 0; i--) {
            const d = new Date(now.getFullYear(), now.getMonth(), now.getDate() - i);
            const iso = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
            labels.push(String(d.getDate()).padStart(2, '0') + ' ' + monthNames[d.getMonth()]);
            values.push(countByDate[iso] || 0);
        }
    }
    // #deanBranchPolarChart showing Top Branches Distribution
    // #deanTelecallerChart showing all 24 telecallers in scrollable panel
```

---

### B.3 Latest Dean Dashboard Enhancements (Funnel Toggle, Count Labels & 7-Stage Telecaller Chart)

#### 1. `crm/Modules/Dashboards/app/Http/Controllers/DashboardsController.php` (Lines 2115–2143)
- **Where:** `deanDashboard()` — right after `$feePaidCount` / `$examBookedCount`.
- **What:** Added `$phdFunnel` counts (`registered`, `personal`, `academic`, `docs`, `fee_paid`, `exam_booked`) filtered by `CrmStudentRegistration::PHD_PROGRAM_IDS` / `programlevel = 'PHD'` and passed `'phdFunnel'` to the view.

**Old:**
*(Only overall `$totalRegistered`, `$personalCompleted`, ..., `$examBookedCount` were passed.)*

**New:**
```php
        $phdFunnel = [
            'registered' => 0, 'personal' => 0, 'academic' => 0,
            'docs' => 0, 'fee_paid' => 0, 'exam_booked' => 0,
        ];
        $phdIds = \Modules\Crm\Models\CrmStudentRegistration::PHD_PROGRAM_IDS;
        $phdApplinos = \App\Models\CrmStudentRegistration::where(function ($q) use ($phdIds) {
            $q->whereIn('programid', $phdIds)
                ->orWhereRaw("UPPER(COALESCE(programlevel, '')) = 'PHD'");
        })->pluck('applinano')->filter()->unique()->values();
        // Computes per-stage counts for Ph.D only and passes 'phdFunnel' to compact(...)
```

#### 2. `crm/Modules/Dashboards/resources/views/dean-dashboard.blade.php`
- **What:**
  1. **Admissions Conversion Funnel (`All` | `Ph.D Only` toggle):** Added toggle buttons (`setFunnelScope('all' | 'phd')`) to switch the ECharts funnel between all students and Ph.D-only students.
  2. **Count Labels on Program, Branch & Campus Charts:** Appended `(${count})` to labels on `#deanProgramChart`, `#deanBranchPolarChart`, and `#deanCampusChart`.
  3. **All Telecallers Chart (`#deanTelecallerChart`):** Included **Personal Details** (`pers`), **Academic Details** (`acad`), and **Document Upload** (`docs`) alongside `Allocated`, `Registered`, `Fee Paid`, and `Exam Slot` with distinct high-contrast colors.

**Old:**
```javascript
labels: programStats.map(p => p.program),
labels: branchStats.map(b => b.branch),
labels: campusStats.map(c => c.campus),

datasets: [
    { label: 'Allocated', ... },
    { label: 'Registered', ... },
    { label: 'Fee Paid', ... },
    { label: 'Exam Slot', ... }
]
```

**New:**
```javascript
labels: programStats.map(p => `${p.program} (${p.registered})`),
labels: branchStats.map(b => `${b.branch} (${b.total})`),
labels: campusStats.map(c => `${c.campus} (${c.total})`),

datasets: [
    { label: 'Allocated',        data: topTelecallers.map(t => t.leads_allocated || 0), backgroundColor: '#94a3b8', borderRadius: 3 },
    { label: 'Registered',       data: topTelecallers.map(t => t.registration || 0),    backgroundColor: '#2563eb', borderRadius: 3 },
    { label: 'Personal Details', data: topTelecallers.map(t => t.pers || 0),            backgroundColor: '#f59e0b', borderRadius: 3 },
    { label: 'Academic Details', data: topTelecallers.map(t => t.acad || 0),            backgroundColor: '#ec4899', borderRadius: 3 },
    { label: 'Document Upload',  data: topTelecallers.map(t => t.docs || 0),            backgroundColor: '#06b6d4', borderRadius: 3 },
    { label: 'Fee Paid',         data: topTelecallers.map(t => t.fee || 0),             backgroundColor: '#16a34a', borderRadius: 3 },
    { label: 'Exam Slot',        data: topTelecallers.map(t => t.exam_slot || 0),       backgroundColor: '#7c3aed', borderRadius: 3 }
]
```

---

### B.4 All / UG / PG / Ph.D Funnel Toggle & Leads Details Column Order

#### 1. `crm/Modules/Dashboards/app/Http/Controllers/DashboardsController.php` (Lines 2115–2147)
- **Where:** `deanDashboard()`.
- **What:** Replaced `$phdFunnel` with `$funnelByScope` (`all`, `ug`, `pg`, `phd`) using `$computeLevelFunnel()` helper across `programlevel` (`UG`, `PG`, `PHD`, `DOCTORAL`) and `PHD_PROGRAM_IDS`.

**Old:**
```php
$phdFunnel = [...];
// Passed 'phdFunnel' to compact(...)
```

**New:**
```php
$funnelByScope = [
    'all' => [...],
    'ug'  => $computeLevelFunnel($ugApplinos),
    'pg'  => $computeLevelFunnel($pgApplinos),
    'phd' => $computeLevelFunnel($phdApplinos),
];
// Passed 'funnelByScope' to compact(...)
```

#### 2. `crm/Modules/Dashboards/resources/views/dean-dashboard.blade.php` (Lines 201–206, 307–330)
- **Where:** Admissions Conversion Funnel header & `setFunnelScope()`.
- **What:** Replaced `All` / `Ph.D Only` buttons with **`All` | `UG` | `PG` | `Ph.D`**.

**Old:**
```html
<button type="button" class="trend-btn funnel-btn active" data-scope="all" onclick="setFunnelScope('all')">All</button>
<button type="button" class="trend-btn funnel-btn" data-scope="phd" onclick="setFunnelScope('phd')">Ph.D Only</button>
```

**New:**
```html
<button type="button" class="trend-btn funnel-btn active" data-scope="all" onclick="setFunnelScope('all')">All</button>
<button type="button" class="trend-btn funnel-btn" data-scope="ug" onclick="setFunnelScope('ug')">UG</button>
<button type="button" class="trend-btn funnel-btn" data-scope="pg" onclick="setFunnelScope('pg')">PG</button>
<button type="button" class="trend-btn funnel-btn" data-scope="phd" onclick="setFunnelScope('phd')">Ph.D</button>
```

#### 3. `crm/Modules/Leads/resources/views/leadsdetails.blade.php` (Lines 475–580)
- **Where:** `#leadsDetailsTable` (`<thead>`, `<tbody>`, `<tfoot>`).
- **What:** Moved **Allocated Time** (`latest_allocated_at`) from after `Emp Code` to the rightmost column (after **Coupons Used**).

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Slots Calendar - V-SAT Examination Schedule | VFSTR Vignan University</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="/images/vignan-logo.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/crm-dashboard.css">

    <style>
        .calendar-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        .calendar-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.9rem 1.25rem;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        .calendar-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
        }
        .calendar-nav {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .cal-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 34px;
            padding: 0 0.85rem;
            border-radius: 7px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
            font-size: 0.8rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .cal-btn:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
        }
        .cal-btn-primary {
            background: #0f2a4a;
            border-color: #0f2a4a;
            color: #ffffff;
        }
        .cal-btn-primary:hover {
            background: #1e3a5f;
            border-color: #1e3a5f;
        }
        .cal-month-input {
            height: 34px;
            padding: 0 0.65rem;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #1e293b;
            font-family: inherit;
        }
        .calendar-weekdays {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            background: #0f2a4a;
            color: #ffffff;
        }
        .calendar-weekday {
            padding: 0.6rem 0.5rem;
            text-align: center;
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            background: #e2e8f0;
            gap: 1px;
        }
        .calendar-cell {
            background: #ffffff;
            min-height: 112px;
            padding: 0.55rem 0.6rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: background 0.15s ease;
            cursor: pointer;
        }
        .calendar-cell:hover {
            background: #f8fafc;
        }
        .calendar-cell.outside-month {
            background: #f8fafc;
            color: #94a3b8;
        }
        .calendar-cell.is-today {
            background: #f0f9ff;
            box-shadow: inset 0 0 0 2px #2563eb;
        }
        .calendar-cell.has-bookings {
            background: #fcfdff;
        }
        .cell-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.4rem;
        }
        .cell-day {
            font-size: 0.85rem;
            font-weight: 800;
            color: #0f172a;
            font-family: 'JetBrains Mono', monospace;
        }
        .outside-month .cell-day {
            color: #94a3b8;
            font-weight: 600;
        }
        .cell-total-badge {
            font-size: 0.7rem;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 9999px;
            background: #0f172a;
            color: #ffffff;
            font-family: 'JetBrains Mono', monospace;
        }
        .cell-slots {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }
        .slot-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 3px 7px;
            border-radius: 6px;
            font-size: 0.74rem;
            font-weight: 700;
        }
        .slot-row-1 {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }
        .slot-row-2 {
            background: #faf5ff;
            color: #7e22ce;
            border: 1px solid #e9d5ff;
        }
        .slot-row-other {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }
        .slot-count {
            font-family: 'JetBrains Mono', monospace;
            font-weight: 800;
        }
        .cell-empty {
            font-size: 0.74rem;
            color: #cbd5e1;
            text-align: center;
            margin: auto 0;
        }
        @media (max-width: 900px) {
            .calendar-cell {
                min-height: 92px;
                padding: 0.4rem;
            }
            .slot-row {
                font-size: 0.68rem;
                padding: 2px 4px;
            }
        }
        .slot-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            padding: 1rem;
        }
        .slot-modal-overlay.open {
            display: flex;
        }
        .slot-modal-box {
            background: #ffffff;
            border-radius: 14px;
            width: 100%;
            max-width: 460px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }
        .slot-modal-header {
            background: #0f2a4a;
            color: #ffffff;
            padding: 0.9rem 1.15rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .slot-modal-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.5rem;
            padding: 0.85rem 1.15rem 0;
        }
        .slot-tab-btn {
            padding: 0.55rem 0.75rem;
            border-radius: 8px;
            border: 1.5px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            text-align: center;
            transition: all 0.15s ease;
        }
        .slot-tab-btn.active-s1 {
            background: #eff6ff;
            border-color: #2563eb;
            color: #1d4ed8;
        }
        .slot-tab-btn.active-s2 {
            background: #faf5ff;
            border-color: #7e22ce;
            color: #7e22ce;
        }
        .slot-modal-body {
            padding: 0.9rem 1.15rem 1.15rem;
        }
        .slot-input-group {
            margin-bottom: 0.65rem;
        }
        .slot-input-label {
            display: block;
            font-size: 0.75rem;
            font-weight: 700;
            color: #475569;
            margin-bottom: 0.25rem;
        }
        .slot-input {
            width: 100%;
            height: 38px;
            padding: 0 0.75rem;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.86rem;
            color: #0f172a;
            outline: none;
            box-sizing: border-box;
        }
        .slot-input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.12);
        }
        .slot-input[readonly] {
            background: #f1f5f9;
            color: #475569;
            cursor: not-allowed;
        }
        .slot-locked-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
            border-radius: 9999px;
            padding: 3px 10px;
            font-size: 0.74rem;
            font-weight: 700;
            margin-bottom: 0.65rem;
        }
        .advance-alert-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.72);
            backdrop-filter: blur(3px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9998;
            padding: 1rem;
        }
        .advance-alert-overlay.open {
            display: flex;
        }
        .advance-alert-box {
            background: #ffffff;
            border-radius: 16px;
            width: 100%;
            max-width: 560px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.35);
            overflow: hidden;
            border: 2px solid #dc2626;
        }
        .advance-alert-header {
            background: linear-gradient(135deg, #991b1b, #dc2626);
            color: #ffffff;
            padding: 1.05rem 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .advance-alert-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.75rem 0.9rem;
            border: 1px solid #fecaca;
            background: #fef2f2;
            border-radius: 10px;
            margin-bottom: 0.55rem;
        }
    </style>
</head>
<body>
<div class="app-wrapper">
    @include('layouts.crm-sidebar')

    <div class="app-main">
        <header class="top-bar no-print">
            <div class="top-bar-left">
                <button type="button" class="topbar-toggle-sidebar-btn" onclick="toggleSidebarMenu()" title="Open Navigation Menu" aria-label="Toggle Sidebar">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="4" y1="6" x2="20" y2="6"/>
                        <line x1="4" y1="12" x2="20" y2="12"/>
                        <line x1="4" y1="18" x2="20" y2="18"/>
                    </svg>
                </button>
                <div class="topbar-page-breadcrumb">
                    <span class="breadcrumb-item breadcrumb-desktop-only">Exams</span>
                    <span class="breadcrumb-separator breadcrumb-desktop-only">/</span>
                    <span class="breadcrumb-active-tag">
                        <span class="breadcrumb-dot"></span>
                        <span class="breadcrumb-lead-full">Exam Slots Calendar</span>
                        <span class="breadcrumb-lead-mobile">Slots Calendar</span>
                    </span>
                </div>
            </div>

            <div class="top-bar-right">
                <a href="{{ route('exam.examslotdata') }}" class="btn-header-action" title="Slot Data Ledger">
                    <span>Slot Ledger</span>
                </a>
                @include('layouts.role-switcher')
            </div>
        </header>

        <main class="main-body" style="padding: 1.25rem 1.75rem;">
            <!-- Month Summary Metrics -->
            <div class="emp-month-totals" style="display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.65rem; margin-bottom: 0.9rem;">
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.45rem 0.85rem; display: flex; align-items: center; justify-content: space-between; height: 40px;">
                    <span style="font-size: 0.74rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Month Total</span>
                    <span style="font-size: 1.1rem; font-weight: 800; color: #0f172a; font-family: 'JetBrains Mono', monospace;">{{ $monthTotal }}</span>
                </div>
                <div style="background: #ffffff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 0.45rem 0.85rem; display: flex; align-items: center; justify-content: space-between; height: 40px;">
                    <span style="font-size: 0.74rem; font-weight: 700; color: #1d4ed8; text-transform: uppercase;">Slot 1 Total</span>
                    <span style="font-size: 1.1rem; font-weight: 800; color: #1d4ed8; font-family: 'JetBrains Mono', monospace;">{{ $monthSlot1 }}</span>
                </div>
                <div style="background: #ffffff; border: 1px solid #e9d5ff; border-radius: 8px; padding: 0.45rem 0.85rem; display: flex; align-items: center; justify-content: space-between; height: 40px;">
                    <span style="font-size: 0.74rem; font-weight: 700; color: #7e22ce; text-transform: uppercase;">Slot 2 Total</span>
                    <span style="font-size: 1.1rem; font-weight: 800; color: #7e22ce; font-family: 'JetBrains Mono', monospace;">{{ $monthSlot2 }}</span>
                </div>
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.45rem 0.85rem; display: flex; align-items: center; justify-content: space-between; height: 40px;">
                    <span style="font-size: 0.74rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Exam Days</span>
                    <span style="font-size: 1.1rem; font-weight: 800; color: #0f172a; font-family: 'JetBrains Mono', monospace;">{{ $monthExamDays }}</span>
                </div>
            </div>

            <!-- Monthly Calendar -->
            <div class="calendar-card">
                <div class="calendar-toolbar">
                    <h2 class="calendar-title">{{ $currentMonth->format('F Y') }}</h2>

                    <div class="calendar-nav">
                        <button type="button" id="btnSendTomorrowSms" onclick="sendTomorrowSlotSms()" class="cal-btn" style="background: #7f1d1d; color: #ffffff; border-color: #7f1d1d;" title="Send Exam Slot Reminder SMS to all students scheduled for tomorrow">
                            &#128233; Send Tomorrow SMS
                        </button>
                        <a href="{{ route('exam.empslots', ['month' => $prevMonth]) }}" class="cal-btn">&larr; Prev</a>
                        <a href="{{ route('exam.empslots', ['month' => now()->format('Y-m')]) }}" class="cal-btn cal-btn-primary">Today</a>
                        <a href="{{ route('exam.empslots', ['month' => $nextMonth]) }}" class="cal-btn">Next &rarr;</a>

                        <form method="GET" action="{{ route('exam.empslots') }}" style="display: inline-flex; align-items: center; gap: 0.35rem; margin-left: 0.25rem;">
                            <input type="month" name="month" value="{{ $currentMonth->format('Y-m') }}" class="cal-month-input" onchange="this.form.submit()">
                        </form>
                    </div>
                </div>

                <div class="calendar-weekdays">
                    <div class="calendar-weekday">Sun</div>
                    <div class="calendar-weekday">Mon</div>
                    <div class="calendar-weekday">Tue</div>
                    <div class="calendar-weekday">Wed</div>
                    <div class="calendar-weekday">Thu</div>
                    <div class="calendar-weekday">Fri</div>
                    <div class="calendar-weekday">Sat</div>
                </div>

                <div class="calendar-grid">
                    @foreach($calendarDays as $cell)
                            @php
                                $c = $cell['counts'];
                                $s1Locked = !empty($savedSlots[$cell['date'] . '|Slot 1']);
                                $s2Locked = !empty($savedSlots[$cell['date'] . '|Slot 2']);
                            @endphp
                            <div class="calendar-cell {{ !$cell['inMonth'] ? 'outside-month' : '' }} {{ $cell['isToday'] ? 'is-today' : '' }} {{ $c ? 'has-bookings' : '' }}"
                                 onclick="openSlotModal('{{ $cell['date'] }}', 'Slot 1')">
                                <div class="cell-header">
                                    <span class="cell-day">{{ $cell['day'] }}<span class="cell-weekday">{{ \Carbon\Carbon::parse($cell['date'])->format('D') }}</span></span>
                                    @if($c)
                                        <span class="cell-total-badge" title="Total Students">Total: {{ $c['total'] }}</span>
                                    @endif
                                </div>

                                @if($c)
                                    <div class="cell-slots">
                                        <div class="slot-row slot-row-1" onclick="event.stopPropagation(); openSlotModal('{{ $cell['date'] }}', 'Slot 1')">
                                            <span>Slot 1 @if($s1Locked)<span data-lock-badge="{{ $cell['date'] }}|Slot 1" title="Locked">&#128274;</span>@else<span data-lock-badge="{{ $cell['date'] }}|Slot 1"></span>@endif</span>
                                            <span class="slot-count">{{ $c['slot1'] }}</span>
                                        </div>
                                        <div class="slot-row slot-row-2" onclick="event.stopPropagation(); openSlotModal('{{ $cell['date'] }}', 'Slot 2')">
                                            <span>Slot 2 @if($s2Locked)<span data-lock-badge="{{ $cell['date'] }}|Slot 2" title="Locked">&#128274;</span>@else<span data-lock-badge="{{ $cell['date'] }}|Slot 2"></span>@endif</span>
                                            <span class="slot-count">{{ $c['slot2'] }}</span>
                                        </div>
                                        @if($c['other'] > 0)
                                            <div class="slot-row slot-row-other">
                                                <span>Other</span>
                                                <span class="slot-count">{{ $c['other'] }}</span>
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <div class="cell-slots">
                                        <div class="slot-row slot-row-1" onclick="event.stopPropagation(); openSlotModal('{{ $cell['date'] }}', 'Slot 1')">
                                            <span>Slot 1 @if($s1Locked)<span data-lock-badge="{{ $cell['date'] }}|Slot 1" title="Locked">&#128274;</span>@else<span data-lock-badge="{{ $cell['date'] }}|Slot 1"></span>@endif</span>
                                            <span class="slot-count">0</span>
                                        </div>
                                        <div class="slot-row slot-row-2" onclick="event.stopPropagation(); openSlotModal('{{ $cell['date'] }}', 'Slot 2')">
                                            <span>Slot 2 @if($s2Locked)<span data-lock-badge="{{ $cell['date'] }}|Slot 2" title="Locked">&#128274;</span>@else<span data-lock-badge="{{ $cell['date'] }}|Slot 2"></span>@endif</span>
                                            <span class="slot-count">0</span>
                                        </div>
                                    </div>
                                @endif
                            </div>
                    @endforeach
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Big Blocking 2-Day Advance Alert Modal -->
<div id="advanceAlertModal" class="advance-alert-overlay">
    <div class="advance-alert-box">
        <div class="advance-alert-header">
            <div style="font-size: 1.65rem; line-height: 1;">&#9888;</div>
            <div>
                <div style="font-size: 1.05rem; font-weight: 800;">Action Required: 2-Day Advance Exam Slot Details</div>
                <div style="font-size: 0.8rem; opacity: 0.92;">
                    Upcoming exam slots within the next 2 days require phone numbers. Fill all pending slots to continue.
                </div>
            </div>
        </div>
        <div style="padding: 1rem 1.25rem;">
            <div id="advanceAlertList"></div>
            <div style="font-size: 0.74rem; color: #64748b; margin-top: 0.5rem; font-weight: 600;">
                This alert cannot be dismissed until all pending slots above are filled and saved.
            </div>
        </div>
    </div>
</div>

<!-- Slot Phone Numbers Modal -->
<div id="empSlotModal" class="slot-modal-overlay" onclick="if (event.target === this) closeSlotModal()">
    <div class="slot-modal-box">
        <div class="slot-modal-header">
            <div>
                <div style="font-size: 0.98rem; font-weight: 800;" id="slotModalTitle">Exam Slot Details</div>
                <div style="font-size: 0.76rem; opacity: 0.85;" id="slotModalSubTitle">Select slot &amp; enter 4 phone numbers</div>
            </div>
            <button type="button" onclick="closeSlotModal()" style="background: transparent; border: none; color: #ffffff; font-size: 1.3rem; cursor: pointer; line-height: 1;">&times;</button>
        </div>

        <div class="slot-modal-tabs">
            <button type="button" id="tabSlot1" class="slot-tab-btn" onclick="switchModalSlot('Slot 1')">
                Slot 1 (11AM to 1PM)
            </button>
            <button type="button" id="tabSlot2" class="slot-tab-btn" onclick="switchModalSlot('Slot 2')">
                Slot 2 (2:00PM to 4:00 PM)
            </button>
        </div>

        <form id="empSlotForm" class="slot-modal-body" onsubmit="saveEmpSlot(event)">
            <input type="hidden" id="modalSlotDate" value="">
            <input type="hidden" id="modalSlotName" value="Slot 1">

            <div id="slotLockedBanner" class="slot-locked-badge" style="display: none;">
                &#128274; Filled &amp; Locked
            </div>

            <div class="slot-input-group">
                <label class="slot-input-label" for="slotExamCode">Exam Code</label>
                <input type="text" id="slotExamCode" class="slot-input" maxlength="255" placeholder="Enter Exam Code">
            </div>
            <div class="slot-input-group" style="margin-bottom: 1.25rem; padding-bottom: 1rem; border-bottom: 1px solid #e2e8f0;">
                <label class="slot-input-label" for="slotResumeCode">Resume Code</label>
                <input type="text" id="slotResumeCode" class="slot-input" maxlength="255" placeholder="Enter Resume Code">
            </div>

            <div class="slot-input-group">
                <label class="slot-input-label" for="slotPh1">Phone Number 1</label>
                <input type="tel" id="slotPh1" class="slot-input" maxlength="10" inputmode="numeric" oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)" placeholder="Enter 10-digit Phone 1">
            </div>
            <div class="slot-input-group">
                <label class="slot-input-label" for="slotPh2">Phone Number 2</label>
                <input type="tel" id="slotPh2" class="slot-input" maxlength="10" inputmode="numeric" oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)" placeholder="Enter 10-digit Phone 2">
            </div>
            <div class="slot-input-group">
                <label class="slot-input-label" for="slotPh3">Phone Number 3</label>
                <input type="tel" id="slotPh3" class="slot-input" maxlength="10" inputmode="numeric" oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)" placeholder="Enter 10-digit Phone 3">
            </div>
            <div class="slot-input-group">
                <label class="slot-input-label" for="slotPh4">Phone Number 4</label>
                <input type="tel" id="slotPh4" class="slot-input" maxlength="10" inputmode="numeric" oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)" placeholder="Enter 10-digit Phone 4">
            </div>

            <div id="slotSaveStatus" style="font-size: 0.78rem; font-weight: 700; min-height: 18px; margin-bottom: 0.6rem;"></div>

            <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                <button type="button" class="cal-btn" onclick="closeSlotModal()">Cancel</button>
                <button type="submit" id="btnSaveEmpSlot" class="cal-btn cal-btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
    const savedSlotsMap = @json($savedSlots ?? []);
    let pendingAdvanceList = @json($pendingAdvanceSlots ?? []);
    let openedFromAdvanceAlert = false;

    function formatDisplayDate(isoDate) {
        const parts = (isoDate || '').split('-');
        if (parts.length !== 3) return isoDate;
        return parts[2] + '-' + parts[1] + '-' + parts[0];
    }

    function renderAdvanceAlert() {
        const modal = document.getElementById('advanceAlertModal');
        const listEl = document.getElementById('advanceAlertList');
        if (!modal || !listEl) return;

        if (!pendingAdvanceList || pendingAdvanceList.length === 0) {
            modal.classList.remove('open');
            return;
        }

        listEl.innerHTML = pendingAdvanceList.map(item => `
            <div class="advance-alert-item">
                <div>
                    <div style="font-size: 0.88rem; font-weight: 800; color: #7f1d1d;">
                        ${item.displayDate} (${item.dayLabel}) &bull; ${item.slot}
                    </div>
                    <div style="font-size: 0.76rem; color: #991b1b; font-weight: 600; margin-top: 2px;">
                        ${item.timeLabel} &bull; ${item.bookedCount} student(s) booked
                    </div>
                </div>
                <button type="button"
                        class="cal-btn cal-btn-primary"
                        style="background: #dc2626; border-color: #dc2626; white-space: nowrap;"
                        onclick="openSlotFromAdvanceAlert('${item.date}', '${item.slot}')">
                    Fill Details
                </button>
            </div>
        `).join('');

        modal.classList.add('open');
    }

    function openSlotFromAdvanceAlert(isoDate, slotName) {
        openedFromAdvanceAlert = true;
        document.getElementById('advanceAlertModal').classList.remove('open');
        openSlotModal(isoDate, slotName);
    }

    function openSlotModal(isoDate, slotName) {
        document.getElementById('modalSlotDate').value = isoDate;
        document.getElementById('slotModalTitle').textContent = 'Date: ' + formatDisplayDate(isoDate);
        switchModalSlot(slotName || 'Slot 1');
        document.getElementById('empSlotModal').classList.add('open');
    }

    function closeSlotModal() {
        document.getElementById('empSlotModal').classList.remove('open');
        if (openedFromAdvanceAlert || (pendingAdvanceList && pendingAdvanceList.length > 0)) {
            openedFromAdvanceAlert = false;
            renderAdvanceAlert();
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        renderAdvanceAlert();
    });

    function switchModalSlot(slotName) {
        const isoDate = document.getElementById('modalSlotDate').value;
        const dmy = formatDisplayDate(isoDate);
        document.getElementById('modalSlotName').value = slotName;

        const tab1 = document.getElementById('tabSlot1');
        const tab2 = document.getElementById('tabSlot2');
        tab1.className = 'slot-tab-btn' + (slotName === 'Slot 1' ? ' active-s1' : '');
        tab2.className = 'slot-tab-btn' + (slotName === 'Slot 2' ? ' active-s2' : '');

        const key = isoDate + '|' + slotName;
        const existing = savedSlotsMap[key] || {};
        const isLocked = Boolean(
            (existing.ph1 && existing.ph1.trim() !== '') ||
            (existing.ph2 && existing.ph2.trim() !== '') ||
            (existing.ph3 && existing.ph3.trim() !== '') ||
            (existing.ph4 && existing.ph4.trim() !== '')
        );

        const inputs = [
            { el: document.getElementById('slotPh1'), val: existing.ph1 || '' },
            { el: document.getElementById('slotPh2'), val: existing.ph2 || '' },
            { el: document.getElementById('slotPh3'), val: existing.ph3 || '' },
            { el: document.getElementById('slotPh4'), val: existing.ph4 || '' },
            { el: document.getElementById('slotExamCode'), val: existing.examcode || '' },
            { el: document.getElementById('slotResumeCode'), val: existing.resumecode || '' },
        ];
        inputs.forEach(item => {
            item.el.value = item.val;
            item.el.readOnly = isLocked;
        });

        const lockedBanner = document.getElementById('slotLockedBanner');
        const saveBtn = document.getElementById('btnSaveEmpSlot');
        if (lockedBanner) lockedBanner.style.display = isLocked ? 'inline-flex' : 'none';
        if (saveBtn) saveBtn.style.display = isLocked ? 'none' : 'inline-flex';

        const statusEl = document.getElementById('slotSaveStatus');
        statusEl.textContent = '';
    }

    async function saveEmpSlot(e) {
        e.preventDefault();
        const btn = document.getElementById('btnSaveEmpSlot');
        const statusEl = document.getElementById('slotSaveStatus');
        const payload = {
            date: document.getElementById('modalSlotDate').value,
            slot: document.getElementById('modalSlotName').value,
            ph1: document.getElementById('slotPh1').value.trim(),
            ph2: document.getElementById('slotPh2').value.trim(),
            ph3: document.getElementById('slotPh3').value.trim(),
            ph4: document.getElementById('slotPh4').value.trim(),
            examcode: document.getElementById('slotExamCode').value.trim(),
            resumecode: document.getElementById('slotResumeCode').value.trim(),
        };

        if (!payload.ph1 && !payload.ph2 && !payload.ph3 && !payload.ph4) {
            statusEl.style.color = '#dc2626';
            statusEl.textContent = 'Please enter at least one 10-digit phone number before saving.';
            return;
        }

        const phoneFields = [
            { label: 'Phone Number 1', val: payload.ph1 },
            { label: 'Phone Number 2', val: payload.ph2 },
            { label: 'Phone Number 3', val: payload.ph3 },
            { label: 'Phone Number 4', val: payload.ph4 },
        ];
        for (const pf of phoneFields) {
            if (pf.val && !/^\d{10}$/.test(pf.val)) {
                statusEl.style.color = '#dc2626';
                statusEl.textContent = pf.label + ' must be a valid 10-digit number.';
                return;
            }
        }

        btn.disabled = true;
        btn.textContent = 'Saving...';
        statusEl.style.color = '#475569';
        statusEl.textContent = 'Saving...';

        try {
            const res = await fetch('{{ route("exam.empslots.save") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                savedSlotsMap[data.key] = data.record;
                const lockBadge = document.querySelector(`[data-lock-badge="${data.key}"]`);
                if (lockBadge) lockBadge.innerHTML = '&#128274;';
                switchModalSlot(payload.slot);
                pendingAdvanceList = (pendingAdvanceList || []).filter(
                    item => !(item.date === payload.date && item.slot === payload.slot)
                );
                statusEl.style.color = '#15803d';
                statusEl.textContent = (data.message || 'Saved successfully.') + ' Slot is now locked.';

                if (openedFromAdvanceAlert) {
                    setTimeout(() => {
                        openedFromAdvanceAlert = false;
                        document.getElementById('empSlotModal').classList.remove('open');
                        renderAdvanceAlert();
                    }, 500);
                }
            } else {
                statusEl.style.color = '#dc2626';
                statusEl.textContent = data.message || 'Failed to save.';
            }
        } catch (err) {
            statusEl.style.color = '#dc2626';
            statusEl.textContent = 'Network error while saving.';
        } finally {
            btn.disabled = false;
            btn.textContent = 'Save';
        }
    }

    async function sendTomorrowSlotSms() {
        const btn = document.getElementById('btnSendTomorrowSms');
        if (!btn) return;
        if (!confirm("Send Exam Slot Reminder SMS to all students scheduled for tomorrow's exam?")) {
            return;
        }

        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.textContent = 'Sending SMS...';

        try {
            const res = await fetch('{{ route("exam.empslots.sendSms") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                },
                body: JSON.stringify({}),
            });
            const data = await res.json();
            alert(data.message || (res.ok ? 'Completed.' : 'Failed to send SMS.'));
        } catch (err) {
            alert('Network error while sending tomorrow exam SMS.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        }
    }
</script>
</body>
</html>

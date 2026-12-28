<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>No Exam Day | VFSTR CRM</title>
    <link rel="stylesheet" href="{{ asset('css/crm-dashboard.css') }}">
    <style>
        .ned-kpi-row { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.85rem; margin-bottom: 1rem; }
        .ned-kpi-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.85rem 1rem; display: flex; flex-direction: column; gap: 3px; }
        .ned-kpi-lbl { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #64748b; }
        .ned-kpi-val { font-size: 1.45rem; font-weight: 800; color: #0f172a; }
        .ned-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; }
        .ned-head { padding: 0.9rem 1.15rem; border-bottom: 1px solid #e2e8f0; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; background: #f8fafc; }
        .ned-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); border-top: 1px solid #e2e8f0; }
        .ned-dow { padding: 0.55rem; text-align: center; font-size: 0.74rem; font-weight: 800; text-transform: uppercase; background: #0f2847; color: #fff; border-right: 1px solid #1e3a5f; }
        .ned-cell { min-height: 105px; padding: 0.55rem; border-right: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; display: flex; flex-direction: column; justify-content: space-between; gap: 0.45rem; background: #fff; }
        .ned-cell.is-muted { background: #f8fafc; color: #94a3b8; }
        .ned-cell.is-locked { background: #fef2f2; }
        .ned-cell.is-today { outline: 2px solid #2563eb; outline-offset: -2px; }
        .ned-day-top { display: flex; align-items: center; justify-content: space-between; font-size: 0.85rem; font-weight: 800; }
        .ned-stu-btn { display: inline-flex; align-items: center; justify-content: space-between; width: 100%; padding: 0.32rem 0.55rem; border-radius: 6px; border: 1px solid #bfdbfe; background: #eff6ff; color: #1d4ed8; font-size: 0.75rem; font-weight: 700; cursor: pointer; }
        .ned-stu-btn:hover { background: #dbeafe; }
        .ned-lock-btn { width: 100%; padding: 0.35rem 0.55rem; border-radius: 6px; border: 1px solid #7f1d1d; background: #7f1d1d; color: #fff; font-size: 0.74rem; font-weight: 700; cursor: pointer; }
        .ned-lock-btn:hover { background: #991b1b; }
        .ned-locked-badge { width: 100%; text-align: center; padding: 0.35rem 0.55rem; border-radius: 6px; background: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; font-size: 0.74rem; font-weight: 800; }
        .ned-modal-backdrop { position: fixed; inset: 0; background: rgba(15,23,42,0.5); display: none; align-items: center; justify-content: center; z-index: 9999; padding: 1rem; }
        .ned-modal { background: #fff; border-radius: 12px; width: 100%; max-width: 780px; max-height: 85vh; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,0.25); }
        .ned-modal-head { padding: 0.9rem 1.15rem; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; background: #f8fafc; }
        .ned-modal-body { padding: 1rem 1.15rem; overflow-y: auto; }
        .ned-table { width: 100%; border-collapse: collapse; font-size: 0.8rem; }
        .ned-table th { text-align: left; padding: 0.55rem 0.65rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; font-size: 0.71rem; text-transform: uppercase; color: #475569; font-weight: 800; }
        .ned-table td { padding: 0.55rem 0.65rem; border-bottom: 1px solid #f1f5f9; color: #1e293b; }
    </style>
</head>
<body data-role-id="{{ $roleId ?? 6 }}">
<div class="app-wrapper">
    @include('layouts.crm-sidebar')

    <div class="app-main">
        <header class="top-bar no-print">
            <div class="top-bar-left">
                <button type="button" class="topbar-toggle-sidebar-btn" onclick="toggleSidebarMenu()" title="Toggle Navigation">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/>
                    </svg>
                </button>
                <div class="topbar-page-breadcrumb">
                    <span class="breadcrumb-item breadcrumb-desktop-only">Exams</span>
                    <span class="breadcrumb-separator breadcrumb-desktop-only">/</span>
                    <span class="breadcrumb-active-tag">
                        <span class="breadcrumb-dot"></span>
                        <span class="breadcrumb-lead-full">No Exam Day</span>
                        <span class="breadcrumb-lead-mobile">No Exam Day</span>
                    </span>
                </div>
            </div>
            <div class="top-bar-right">
                @include('layouts.role-switcher')
            </div>
        </header>

        <main class="main-body" style="padding: 1rem 1.35rem;">
            <div class="ned-kpi-row">
                <div class="ned-kpi-card">
                    <span class="ned-kpi-lbl">Month Booked Students</span>
                    <span class="ned-kpi-val" style="color: #2563eb;">{{ number_format($monthBookedTotal) }}</span>
                </div>
                <div class="ned-kpi-card">
                    <span class="ned-kpi-lbl">Locked Days (This Month)</span>
                    <span class="ned-kpi-val" style="color: #dc2626;" id="kpiMonthLocked">{{ number_format($monthLockedCount) }}</span>
                </div>
                <div class="ned-kpi-card">
                    <span class="ned-kpi-lbl">Total Locked No-Exam Days</span>
                    <span class="ned-kpi-val" style="color: #7f1d1d;" id="kpiTotalLocked">{{ number_format($totalLockedCount) }}</span>
                </div>
            </div>

            @php
                $prevMonth = $monthStart->copy()->subMonth()->format('Y-m');
                $nextMonth = $monthStart->copy()->addMonth()->format('Y-m');
                $todayStr = now()->toDateString();
                $gridStart = $monthStart->copy()->startOfWeek(\Carbon\Carbon::SUNDAY);
                $gridEnd = $monthEnd->copy()->endOfWeek(\Carbon\Carbon::SATURDAY);
            @endphp

            <div class="ned-card">
                <div class="ned-head">
                    <div style="font-size: 1.05rem; font-weight: 800; color: #0f172a;">
                        {{ $monthStart->format('F Y') }} — No Exam Day Lock Calendar
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <a href="{{ route('exam.noExamDay', ['month' => $prevMonth]) }}" style="height: 34px; line-height: 34px; padding: 0 0.8rem; border: 1px solid #cbd5e1; border-radius: 7px; font-size: 0.8rem; font-weight: 700; text-decoration: none; color: #334155; background: #fff;">&larr; Prev</a>
                        <a href="{{ route('exam.noExamDay', ['month' => now()->format('Y-m')]) }}" style="height: 34px; line-height: 34px; padding: 0 0.9rem; border-radius: 7px; font-size: 0.8rem; font-weight: 700; text-decoration: none; color: #fff; background: #0f2847;">Today</a>
                        <a href="{{ route('exam.noExamDay', ['month' => $nextMonth]) }}" style="height: 34px; line-height: 34px; padding: 0 0.8rem; border: 1px solid #cbd5e1; border-radius: 7px; font-size: 0.8rem; font-weight: 700; text-decoration: none; color: #334155; background: #fff;">Next &rarr;</a>
                        <input type="month" value="{{ $monthStart->format('Y-m') }}" onchange="window.location='{{ route('exam.noExamDay') }}?month=' + this.value" style="height: 34px; border: 1px solid #cbd5e1; border-radius: 7px; padding: 0 0.55rem; font-size: 0.8rem; font-weight: 600;">
                    </div>
                </div>

                <div class="ned-grid">
                    @foreach(['SUN', 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT'] as $dow)
                        <div class="ned-dow">{{ $dow }}</div>
                    @endforeach

                    @for($d = $gridStart->copy(); $d->lte($gridEnd); $d->addDay())
                        @php
                            $dStr = $d->toDateString();
                            $inMonth = $d->month === $monthStart->month;
                            $isLocked = $lockedRows->has($dStr);
                            $booked = (int) ($bookedCounts[$dStr] ?? 0);
                        @endphp
                        <div class="ned-cell {{ !$inMonth ? 'is-muted' : '' }} {{ $isLocked ? 'is-locked' : '' }} {{ $dStr === $todayStr ? 'is-today' : '' }}" data-date="{{ $dStr }}">
                            <div class="ned-day-top">
                                <span>{{ $d->day }}<span class="cell-weekday">{{ $d->format('D') }}</span></span>
                                @if($isLocked)
                                    <span title="Permanently Locked">🔒</span>
                                @endif
                            </div>

                            @if($inMonth)
                                <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                                    <button type="button" class="ned-stu-btn" onclick="openBookedStudentsModal('{{ $dStr }}')">
                                        <span>Students</span>
                                        <span>{{ $booked }}</span>
                                    </button>

                                    @if($isLocked)
                                        <div class="ned-locked-badge">🔒 Locked</div>
                                    @else
                                        <button type="button" class="ned-lock-btn" onclick="lockExamDay('{{ $dStr }}', this)">
                                            🔒 Lock Day
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endfor
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Booked Students Modal -->
<div id="nedStudentsModal" class="ned-modal-backdrop" onclick="if(event.target === this) closeStudentsModal()">
    <div class="ned-modal">
        <div class="ned-modal-head">
            <strong id="nedModalTitle" style="font-size: 0.95rem; color: #0f172a;">Booked Students</strong>
            <button type="button" onclick="closeStudentsModal()" style="border: none; background: transparent; font-size: 1.25rem; cursor: pointer; color: #64748b;">&times;</button>
        </div>
        <div class="ned-modal-body" id="nedModalBody">Loading...</div>
    </div>
</div>

<script>
    async function lockExamDay(dateStr, btn) {
        if (!confirm(`Lock ${dateStr} as a No Exam Day?\n\nOnce locked, it CANNOT be unlocked and no student can book an exam on this date.`)) {
            return;
        }
        btn.disabled = true;
        btn.textContent = 'Locking...';

        try {
            const res = await fetch('{{ route("exam.noExamDay.lock") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ exam_date: dateStr })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                window.location.reload();
            } else {
                alert(data.message || 'Could not lock date.');
                btn.disabled = false;
                btn.textContent = '🔒 Lock Day';
            }
        } catch (err) {
            alert('Network error while locking date.');
            btn.disabled = false;
            btn.textContent = '🔒 Lock Day';
        }
    }

    async function openBookedStudentsModal(dateStr) {
        const modal = document.getElementById('nedStudentsModal');
        const title = document.getElementById('nedModalTitle');
        const body = document.getElementById('nedModalBody');
        title.textContent = `Booked Students on ${dateStr}`;
        body.innerHTML = '<div style="padding: 1.5rem; text-align: center; color: #64748b;">Loading...</div>';
        modal.style.display = 'flex';

        try {
            const res = await fetch(`{{ route("exam.noExamDay.students") }}?date=${encodeURIComponent(dateStr)}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                body.innerHTML = `<div style="color: #dc2626; padding: 1rem;">${data.message || 'Failed to load students.'}</div>`;
                return;
            }
            if (!data.students || data.students.length === 0) {
                body.innerHTML = '<div style="padding: 1.5rem; text-align: center; color: #64748b; font-weight: 600;">No students booked on this date.</div>';
                return;
            }
            let html = `<table class="ned-table mobile-cards"><thead><tr><th>S.No</th><th>App No</th><th>CRM ID</th><th>Student Name</th><th>Phone</th><th>Program / Branch</th><th>Slot</th></tr></thead><tbody>`;
            data.students.forEach((s, idx) => {
                html += `<tr><td>${idx + 1}</td><td><strong>${s.applino}</strong></td><td>${s.crmid}</td><td>${s.name}</td><td>${s.phoneno}</td><td>${s.program} / ${s.branch}</td><td>${s.exam_slot}</td></tr>`;
            });
            html += '</tbody></table>';
            body.innerHTML = html;
        } catch (err) {
            body.innerHTML = '<div style="color: #dc2626; padding: 1rem;">Network error loading students.</div>';
        }
    }

    function closeStudentsModal() {
        document.getElementById('nedStudentsModal').style.display = 'none';
    }
</script>
</body>
</html>

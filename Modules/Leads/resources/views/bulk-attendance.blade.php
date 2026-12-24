<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BulkCounsellor Attendance | VFSTR Admissions CRM</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="/images/vignan-logo.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/crm-dashboard.css">

    <style>
        .att-kpi-row {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        @media (max-width: 900px) {
            .att-kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .att-kpi-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        }
        .att-kpi-lbl {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748b;
        }
        .att-kpi-val {
            font-size: 1.25rem;
            font-weight: 800;
            font-family: 'JetBrains Mono', monospace;
            color: #0f172a;
        }
        .att-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        .att-card-head {
            padding: 0.85rem 1.15rem;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .att-date-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 32px;
            padding: 0 0.75rem;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 0.8rem;
            font-weight: 700;
            color: #0f172a;
            font-family: 'JetBrains Mono', monospace;
        }
        .att-matrix {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 0.75rem;
            padding: 1rem 1.15rem;
        }
        .att-tile {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            padding: 0.75rem 0.9rem;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            background: #ffffff;
            cursor: pointer;
            transition: all 0.15s ease;
            user-select: none;
        }
        .att-tile:hover {
            border-color: #cbd5e1;
            background: #f8fafc;
        }
        .att-tile.is-checked {
            border-color: #7f1d1d;
            background: #fef2f2;
        }
        .att-chk {
            width: 18px;
            height: 18px;
            accent-color: #7f1d1d;
            cursor: pointer;
            flex-shrink: 0;
        }
        .att-tile-info {
            min-width: 0;
            flex: 1;
        }
        .att-tile-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.45rem;
        }
        .att-tile-name {
            font-size: 0.84rem;
            font-weight: 700;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .emp-badge {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.72rem;
            font-weight: 700;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            padding: 1px 7px;
            border-radius: 6px;
            flex-shrink: 0;
        }
        .att-tile-meta {
            margin-top: 0.3rem;
            font-size: 0.71rem;
            color: #64748b;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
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
                        <line x1="4" y1="6" x2="20" y2="6"/>
                        <line x1="4" y1="12" x2="20" y2="12"/>
                        <line x1="4" y1="18" x2="20" y2="18"/>
                    </svg>
                </button>
                <div class="topbar-page-breadcrumb">
                    <span class="breadcrumb-item breadcrumb-desktop-only">Bulk Counsellor</span>
                    <span class="breadcrumb-separator breadcrumb-desktop-only">/</span>
                    <span class="breadcrumb-active-tag">
                        <span class="breadcrumb-dot"></span>
                        <span class="breadcrumb-lead-full">BulkCounsellor Attendance</span>
                        <span class="breadcrumb-lead-mobile">Attendance</span>
                    </span>
                </div>
            </div>

            <div class="top-bar-right">
                @include('layouts.role-switcher')
            </div>
        </header>

        <main class="main-body" style="padding: 1rem 1.35rem;">
            <!-- Summary KPIs -->
            <div class="att-kpi-row">
                <div class="att-kpi-card">
                    <span class="att-kpi-lbl">Bulk Counsellors</span>
                    <span class="att-kpi-val">{{ $counsellors->count() }}</span>
                </div>
                <div class="att-kpi-card">
                    <span class="att-kpi-lbl">Selected Present</span>
                    <span class="att-kpi-val" id="kpiPresentCount" style="color: #15803d;">0</span>
                </div>
                <div class="att-kpi-card">
                    <span class="att-kpi-lbl">Unallocated Bulk Leads</span>
                    <span class="att-kpi-val" id="kpiUnallocatedBulk" style="color: #2563eb;">{{ number_format($unallocatedBulkCount) }}</span>
                </div>
                @php
                    $allMarkedToday = $counsellors->isNotEmpty() && $counsellors->every(fn ($c) => $todayAttendance->has(trim((string) $c->emp_code)));
                @endphp
                <div class="att-kpi-card">
                    <span class="att-kpi-lbl">Auto-Alloc / Present (1–1000)</span>
                    <input type="text"
                           id="bulkAllocPerCounsellorInput"
                           inputmode="numeric"
                           pattern="[0-9]*"
                           value="100"
                           maxlength="4"
                           title="Enter a number between 1 and 1000"
                           {{ $allMarkedToday ? 'disabled' : '' }}
                           oninput="this.value = this.value.replace(/[^0-9]/g, ''); if (parseInt(this.value, 10) > 1000) this.value = '1000'; updateAllocButtonText();"
                           style="width: 96px; margin-top: 2px; font-size: 1.2rem; font-weight: 800; color: #7f1d1d; border: 1.5px solid #cbd5e1; border-radius: 7px; padding: 0.2rem 0.45rem; text-align: center; background: {{ $allMarkedToday ? '#f1f5f9' : '#ffffff' }};">
                </div>
            </div>

            <!-- Attendance Matrix Card (Fixed Today Date) -->
            <div class="att-card">
                <div class="att-card-head">
                    <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                        <span style="font-size: 0.96rem; font-weight: 800; color: #0f172a;">BulkCounsellor Attendance <br>(Select to Present, Unselect to Absent)</span>
                        <span class="att-date-pill" title="Fixed to Today's Date">
                            {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}
                        </span>
                    </div>

                    <div style="display: flex; align-items: center; gap: 0.55rem;">
                        <button type="button" onclick="toggleAllAttendance(true)" {{ $allMarkedToday ? 'disabled' : '' }} style="height: 34px; padding: 0 0.75rem; border: 1px solid #cbd5e1; background: #ffffff; border-radius: 7px; font-size: 0.78rem; font-weight: 700; cursor: {{ $allMarkedToday ? 'not-allowed' : 'pointer' }}; opacity: {{ $allMarkedToday ? '0.6' : '1' }};">
                            PRESENT All
                        </button>
                        <button type="button" onclick="toggleAllAttendance(false)" {{ $allMarkedToday ? 'disabled' : '' }} style="height: 34px; padding: 0 0.75rem; border: 1px solid #cbd5e1; background: #ffffff; border-radius: 7px; font-size: 0.78rem; font-weight: 700; cursor: {{ $allMarkedToday ? 'not-allowed' : 'pointer' }}; opacity: {{ $allMarkedToday ? '0.6' : '1' }};">
                            ABSENT All
                        </button>
                        <button type="button" id="btnSaveBulkAttendance" onclick="saveBulkAttendance()" {{ $allMarkedToday ? 'disabled' : '' }}
                                style="height: 36px; padding: 0 1.1rem; background: {{ $allMarkedToday ? '#94a3b8' : '#7f1d1d' }}; color: #ffffff; border: none; border-radius: 8px; font-size: 0.82rem; font-weight: 700; cursor: {{ $allMarkedToday ? 'not-allowed' : 'pointer' }};">
                            {{ $allMarkedToday ? 'Marked for Today (Locked)' : 'Mark Attendance & Allocate 100 Bulk Leads' }}
                        </button>
                    </div>
                </div>

                <div id="attAlertBanner" style="display: none; padding: 0.7rem 1.15rem; font-size: 0.82rem; font-weight: 700;"></div>

                @if($counsellors->isNotEmpty())
                    <div class="att-matrix">
                        @foreach($counsellors as $c)
                            @php
                                $code = trim((string) $c->emp_code);
                                $attRow = $todayAttendance->get($code);
                                $isLocked = (bool) $attRow;
                                $isChecked = $attRow ? (bool) $attRow->is_present : true;
                            @endphp
                            <label class="att-tile {{ $isChecked ? 'is-checked' : '' }}" style="{{ $isLocked ? 'opacity: 0.78; cursor: not-allowed;' : '' }}">
                                <input type="checkbox"
                                       class="att-chk bulk-att-checkbox"
                                       value="{{ $code }}"
                                       {{ $isChecked ? 'checked' : '' }}
                                       {{ $isLocked ? 'disabled' : '' }}
                                       onchange="onTileToggle(this)">
                                <div class="att-tile-info">
                                    <div class="att-tile-top">
                                        <span class="att-tile-name" title="{{ $c->full_name }}">{{ $c->full_name }}</span>
                                        <span class="emp-badge">{{ $code }}{{ $isLocked ? ' 🔒' : '' }}</span>
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                @else
                    <div style="text-align: center; padding: 2.5rem; color: #64748b; font-weight: 600;">
                        No active Bulk Counsellors (Role 8) found in database.
                    </div>
                @endif
            </div>
        </main>
    </div>
</div>

<script>
    function onTileToggle(cb) {
        const tile = cb.closest('.att-tile');
        if (tile) tile.classList.toggle('is-checked', cb.checked);
        updatePresentCount();
    }

    function updatePresentCount() {
        const checked = document.querySelectorAll('.bulk-att-checkbox:checked').length;
        const el = document.getElementById('kpiPresentCount');
        if (el) el.textContent = checked;
    }

    function toggleAllAttendance(state) {
        document.querySelectorAll('.bulk-att-checkbox:not(:disabled)').forEach(cb => {
            cb.checked = state;
            const tile = cb.closest('.att-tile');
            if (tile) tile.classList.toggle('is-checked', state);
        });
        updatePresentCount();
    }

    function updateAllocButtonText() {
        const btn = document.getElementById('btnSaveBulkAttendance');
        const input = document.getElementById('bulkAllocPerCounsellorInput');
        if (!btn || !input || btn.disabled) return;
        const val = parseInt(input.value, 10);
        const displayVal = (!isNaN(val) && val > 0) ? val : 0;
        btn.textContent = `Mark Attendance & Allocate ${displayVal} Bulk Leads`;
    }

    async function saveBulkAttendance() {
        const btn = document.getElementById('btnSaveBulkAttendance');
        const banner = document.getElementById('attAlertBanner');
        const allocInput = document.getElementById('bulkAllocPerCounsellorInput');
        const rawVal = allocInput ? allocInput.value.replace(/[^0-9]/g, '') : '100';
        const perCounsellorCount = parseInt(rawVal, 10);

        if (isNaN(perCounsellorCount) || perCounsellorCount < 1 || perCounsellorCount > 1000) {
            banner.style.display = 'block';
            banner.style.background = '#fef2f2';
            banner.style.color = '#b91c1c';
            banner.style.borderBottom = '1px solid #fecaca';
            banner.textContent = 'Please enter a valid number of leads (1 to 1000) per counsellor.';
            if (allocInput) allocInput.focus();
            return;
        }

        const presentCodes = Array.from(document.querySelectorAll('.bulk-att-checkbox:checked')).map(cb => cb.value);

        btn.disabled = true;
        const origText = btn.textContent;
        btn.textContent = 'Saving & Allocating...';

        try {
            const res = await fetch('{{ route("bulkleads.attendance.save") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                },
                body: JSON.stringify({
                    present_codes: presentCodes,
                    per_counsellor_count: perCounsellorCount,
                }),
            });
            const data = await res.json();
            banner.style.display = 'block';
            if (res.ok && data.success) {
                banner.style.background = '#ecfdf5';
                banner.style.color = '#15803d';
                banner.style.borderBottom = '1px solid #bbf7d0';
                banner.textContent = data.message;
                setTimeout(() => window.location.reload(), 900);
            } else {
                banner.style.background = '#fef2f2';
                banner.style.color = '#b91c1c';
                banner.style.borderBottom = '1px solid #fecaca';
                banner.textContent = data.message || 'Failed to save attendance.';
            }
        } catch (err) {
            banner.style.display = 'block';
            banner.style.background = '#fef2f2';
            banner.style.color = '#b91c1c';
            banner.textContent = 'Network error while saving attendance.';
        } finally {
            btn.disabled = false;
            btn.textContent = origText;
        }
    }

    document.addEventListener('DOMContentLoaded', updatePresentCount);
</script>
</body>
</html>

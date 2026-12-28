<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VSAT Upload Data - V-SAT Examination | VFSTR Vignan University</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="/images/vignan-logo.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/crm-dashboard.css">

    <style>
        .vsat-table-wrap {
            overflow: auto;
            max-height: calc(100vh - 245px);
            width: 100%;
        }
        .vsat-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.78rem;
            text-align: left;
            white-space: nowrap;
        }
        .vsat-table thead th {
            position: sticky;
            top: 0;
            z-index: 5;
            background: #f8fafc;
            color: #475569;
            font-weight: 800;
            font-size: 0.72rem;
            text-transform: uppercase;
            padding: 0.6rem 0.75rem;
            border-bottom: 1px solid #e2e8f0;
            border-right: 1px solid #f1f5f9;
        }
        .vsat-table tbody td {
            padding: 0.55rem 0.75rem;
            border-bottom: 1px solid #f1f5f9;
            border-right: 1px solid #f8fafc;
            color: #1e293b;
        }
        .vsat-table tbody tr:hover td {
            background: #f8fafc;
        }
        .slot-badge-1 {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            padding: 2px 7px;
            border-radius: 5px;
            font-weight: 700;
            font-size: 0.72rem;
        }
        .slot-badge-2 {
            background: #faf5ff;
            color: #7e22ce;
            border: 1px solid #e9d5ff;
            padding: 2px 7px;
            border-radius: 5px;
            font-weight: 700;
            font-size: 0.72rem;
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
                    <span class="breadcrumb-item breadcrumb-desktop-only">Exams</span>
                    <span class="breadcrumb-separator breadcrumb-desktop-only">/</span>
                    <span class="breadcrumb-active-tag">
                        <span class="breadcrumb-dot"></span>
                        <span class="breadcrumb-lead-full">VSAT Upload Data</span>
                        <span class="breadcrumb-lead-mobile">VSAT Data</span>
                    </span>
                </div>
            </div>

            <div class="top-bar-right">
                @include('layouts.role-switcher')
            </div>
        </header>

        <main class="main-body" style="padding: 1rem 1.25rem;">
            <div class="content-card" style="background: #ffffff; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.03); overflow: visible;">

                <!-- Filter & Excel Export Bar (Single Line) -->
                <div class="card-header-bar filter-panel no-print" style="padding: 0.5rem 0.75rem; border-bottom: 1px solid #e2e8f0; background: #fafafa; overflow: visible; border-radius: 10px 10px 0 0;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.35rem; flex-wrap: nowrap; width: 100%; overflow-x: auto;">
                        <div style="display: flex; align-items: center; gap: 0.3rem; flex-wrap: nowrap; flex-shrink: 0;">
                            <select id="vsatYearFilter" class="filter-select" onchange="filterVsatTable()" style="width: 78px; height: 30px; font-size: 0.73rem; padding: 0 0.3rem;" title="Year">
                                <option value="">All Years</option>
                                @foreach($distinctYears as $yr)
                                    <option value="{{ $yr }}">{{ $yr }}</option>
                                @endforeach
                            </select>

                            <select id="vsatMonthFilter" class="filter-select" onchange="filterVsatTable()" style="width: 88px; height: 30px; font-size: 0.73rem; padding: 0 0.3rem;" title="Month">
                                <option value="">All Months</option>
                                @foreach($monthsList as $num => $mName)
                                    <option value="{{ $num }}">{{ $mName }}</option>
                                @endforeach
                            </select>

                            <div style="display: flex; align-items: center; gap: 0.3rem; height: 30px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 0.4rem;">
                                <label style="display: flex; align-items: center; gap: 3px; font-size: 0.72rem; font-weight: 700; color: #1d4ed8; cursor: pointer; margin: 0; white-space: nowrap;">
                                    <input type="checkbox" id="vsatChkSlot1" checked onchange="filterVsatTable()" style="accent-color: #2563eb; width: 12px; height: 12px; cursor: pointer;">
                                    <span>Slot 1</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 3px; font-size: 0.72rem; font-weight: 700; color: #7e22ce; cursor: pointer; margin: 0; white-space: nowrap;">
                                    <input type="checkbox" id="vsatChkSlot2" checked onchange="filterVsatTable()" style="accent-color: #7e22ce; width: 12px; height: 12px; cursor: pointer;">
                                    <span>Slot 2</span>
                                </label>
                            </div>

                            <div style="position: relative;">
                                <button type="button" id="vsatGroupBtn" onclick="toggleVsatGroupMenu(event)" class="filter-select" style="width: 96px; height: 30px; font-size: 0.73rem; display: inline-flex; align-items: center; justify-content: space-between; gap: 3px; padding: 0 0.4rem; background: #ffffff; cursor: pointer; border: 1px solid #cbd5e1; border-radius: 6px;">
                                    <span id="vsatGroupLabel" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">All Groups</span>
                                    <svg width="10" height="10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="vsatGroupMenu" style="display: none; position: absolute; top: calc(100% + 4px); left: 0; min-width: 175px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.12); padding: 0.5rem; z-index: 100;">
                                    <label style="display: flex; align-items: center; gap: 7px; padding: 5px 6px; font-size: 0.76rem; font-weight: 700; color: #0f172a; cursor: pointer; border-bottom: 1px solid #e2e8f0; margin-bottom: 4px;">
                                        <input type="checkbox" id="vsatChkAllGroups" checked onchange="toggleAllVsatGroups(this)" style="accent-color: #2563eb; width: 14px; height: 14px; cursor: pointer;">
                                        <span>Select All</span>
                                    </label>
                                    @foreach($distinctGroups ?? [] as $grp)
                                        <label style="display: flex; align-items: center; gap: 7px; padding: 4px 6px; font-size: 0.76rem; font-weight: 600; color: #334155; cursor: pointer;">
                                            <input type="checkbox" class="vsat-grp-chk" value="{{ $grp }}" checked onchange="onVsatGroupChange()" style="accent-color: #2563eb; width: 14px; height: 14px; cursor: pointer;">
                                            <span>{{ $grp }}</span>
                                        </label>
                                    @endforeach
                                    <label style="display: flex; align-items: center; gap: 7px; padding: 4px 6px; font-size: 0.76rem; font-weight: 600; color: #64748b; cursor: pointer;">
                                        <input type="checkbox" class="vsat-grp-chk" value="NA" checked onchange="onVsatGroupChange()" style="accent-color: #2563eb; width: 14px; height: 14px; cursor: pointer;">
                                        <span style="font-style: italic; color: #94a3b8;">NA / Unspecified</span>
                                    </label>
                                </div>
                            </div>

                            <input type="date" id="vsatStartDate" class="filter-select" onchange="filterVsatTable()" style="width: 108px; height: 30px; font-size: 0.71rem; padding: 0 0.3rem;" title="Start Date">
                            <input type="date" id="vsatEndDate" class="filter-select" onchange="filterVsatTable()" style="width: 108px; height: 30px; font-size: 0.71rem; padding: 0 0.3rem;" title="End Date">

                            <input type="text" id="vsatSearchInput" placeholder="Name, phone, app #..." onkeyup="filterVsatTable()" class="filter-select" style="width: 120px; height: 30px; font-size: 0.73rem; padding: 0 0.4rem;">

                            <button type="button" onclick="resetVsatFilters()" class="btn-reset-action" style="height: 30px; padding: 0 0.5rem; font-size: 0.72rem; cursor: pointer; white-space: nowrap;">
                                &#8634; Reset
                            </button>
                        </div>

                        <div style="display: flex; align-items: center; gap: 0.35rem; flex-shrink: 0;">
                            <span id="vsatCountBadge" style="height: 30px; display: inline-flex; align-items: center; font-size: 0.72rem; font-weight: 700; color: #1e40af; background: #eff6ff; border: 1px solid #bfdbfe; padding: 0 8px; border-radius: 6px; white-space: nowrap;">
                                Showing: {{ $rows->count() }}
                            </span>
                            <button type="button" onclick="downloadVsatExcel()" class="btn-print-action" style="height: 30px; padding: 0 0.7rem; font-size: 0.73rem; font-weight: 700; display: inline-flex; align-items: center; gap: 5px; white-space: nowrap; cursor: pointer; background: #15803d; border-color: #15803d; color: #ffffff;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                    <polyline points="7 10 12 15 17 10"/>
                                    <line x1="12" y1="15" x2="12" y2="3"/>
                                </svg>
                                <span>Download Excel</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Fixed-Format Table (Columns A to U) -->
                <div class="vsat-table-wrap">
                    <table class="vsat-table mobile-cards" id="vsatUploadTable">
                        <thead>
                            <tr>
                                @foreach(['A (App No)','B (Name)','C (App No)','D (DOB)','E','F','G','H','I','J','K','L','M','N','O','P (Phone)','Q','R','S (Exam Date)','T (Slot)','U (Mode)'] as $colLabel)
                                    <th>{{ $colLabel }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $row)
                                <tr class="vsat-data-row"
                                    data-year="{{ $row['year'] }}"
                                    data-month="{{ $row['month'] }}"
                                    data-slot="{{ $row['slot_norm'] }}"
                                    data-group="{{ $row['group'] }}"
                                    data-date="{{ $row['exam_ymd'] }}"
                                    data-search="{{ $row['search'] }}">
                                    @foreach($row['cells'] as $idx => $cell)
                                        <td>
                                            @if($idx === 19)
                                                <span class="{{ $cell === 'slot1' ? 'slot-badge-1' : 'slot-badge-2' }}">{{ $cell }}</span>
                                            @else
                                                {{ $cell }}
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="21" style="text-align: center; padding: 2rem; color: #64748b; font-weight: 600;">
                                        No exam slot records found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
    function toggleVsatGroupMenu(e) {
        e.stopPropagation();
        const menu = document.getElementById('vsatGroupMenu');
        if (menu) menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
    }

    document.addEventListener('click', function (e) {
        const menu = document.getElementById('vsatGroupMenu');
        const btn = document.getElementById('vsatGroupBtn');
        if (menu && btn && !menu.contains(e.target) && !btn.contains(e.target)) {
            menu.style.display = 'none';
        }
    });

    function toggleAllVsatGroups(master) {
        document.querySelectorAll('.vsat-grp-chk').forEach(cb => cb.checked = master.checked);
        updateVsatGroupLabel();
        filterVsatTable();
    }

    function onVsatGroupChange() {
        const all = Array.from(document.querySelectorAll('.vsat-grp-chk'));
        const checked = all.filter(c => c.checked);
        const master = document.getElementById('vsatChkAllGroups');
        if (master) master.checked = checked.length === all.length;
        updateVsatGroupLabel();
        filterVsatTable();
    }

    function updateVsatGroupLabel() {
        const all = Array.from(document.querySelectorAll('.vsat-grp-chk'));
        const checked = all.filter(c => c.checked);
        const lbl = document.getElementById('vsatGroupLabel');
        if (!lbl) return;
        if (checked.length === all.length) lbl.textContent = 'All Groups';
        else if (checked.length === 0) lbl.textContent = 'None';
        else if (checked.length === 1) lbl.textContent = checked[0].value;
        else lbl.textContent = checked.length + ' Groups';
    }

    function getSelectedGroups() {
        const all = Array.from(document.querySelectorAll('.vsat-grp-chk'));
        const checked = all.filter(c => c.checked).map(c => c.value);
        return { allCount: all.length, checked };
    }

    function filterVsatTable() {
        const year = document.getElementById('vsatYearFilter').value;
        const month = document.getElementById('vsatMonthFilter').value;
        const s1 = document.getElementById('vsatChkSlot1').checked;
        const s2 = document.getElementById('vsatChkSlot2').checked;
        const startDate = document.getElementById('vsatStartDate').value;
        const endDate = document.getElementById('vsatEndDate').value;
        const q = document.getElementById('vsatSearchInput').value.trim().toLowerCase();
        const grpState = getSelectedGroups();

        let visible = 0;
        document.querySelectorAll('#vsatUploadTable tbody tr.vsat-data-row').forEach(tr => {
            const rYear = tr.dataset.year || '';
            const rMonth = tr.dataset.month || '';
            const rSlot = tr.dataset.slot || '';
            const rGroup = tr.dataset.group || 'NA';
            const rDate = tr.dataset.date || '';
            const rSearch = tr.dataset.search || '';

            let show = true;
            if (year && rYear !== year) show = false;
            if (month && rMonth !== month) show = false;
            if (rSlot === 'slot1' && !s1) show = false;
            if (rSlot === 'slot2' && !s2) show = false;
            if (grpState.checked.length < grpState.allCount && !grpState.checked.includes(rGroup)) show = false;
            if (startDate && (!rDate || rDate < startDate)) show = false;
            if (endDate && (!rDate || rDate > endDate)) show = false;
            if (q && !rSearch.includes(q)) show = false;

            tr.style.display = show ? '' : 'none';
            if (show) {
                visible++;
                const sno = String(500000 + visible);
                if (tr.cells[0]) tr.cells[0].textContent = sno;
                if (tr.cells[2]) tr.cells[2].textContent = sno;
            }
        });

        const badge = document.getElementById('vsatCountBadge');
        if (badge) badge.textContent = 'Showing: ' + visible;
    }

    function resetVsatFilters() {
        ['vsatYearFilter', 'vsatMonthFilter', 'vsatStartDate', 'vsatEndDate', 'vsatSearchInput'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });
        document.getElementById('vsatChkSlot1').checked = true;
        document.getElementById('vsatChkSlot2').checked = true;
        const master = document.getElementById('vsatChkAllGroups');
        if (master) {
            master.checked = true;
            toggleAllVsatGroups(master);
        } else {
            filterVsatTable();
        }
    }

    function downloadVsatExcel() {
        const params = new URLSearchParams();
        const year = document.getElementById('vsatYearFilter').value;
        const month = document.getElementById('vsatMonthFilter').value;
        const s1 = document.getElementById('vsatChkSlot1').checked ? '1' : '0';
        const s2 = document.getElementById('vsatChkSlot2').checked ? '1' : '0';
        const startDate = document.getElementById('vsatStartDate').value;
        const endDate = document.getElementById('vsatEndDate').value;
        const q = document.getElementById('vsatSearchInput').value.trim();
        const grpState = getSelectedGroups();

        if (year) params.set('year', year);
        if (month) params.set('month', month);
        params.set('slot1', s1);
        params.set('slot2', s2);
        if (grpState.checked.length < grpState.allCount) {
            params.set('groups', grpState.checked.join(','));
        }
        if (startDate) params.set('start_date', startDate);
        if (endDate) params.set('end_date', endDate);
        if (q) params.set('q', q);

        window.location.href = '{{ route("exam.vsatuploaddata.export") }}?' + params.toString();
    }
</script>
</body>
</html>

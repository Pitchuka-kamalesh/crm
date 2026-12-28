<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Follow-up &amp; Student History | VFSTR CRM</title>
    <link rel="stylesheet" href="{{ asset('css/crm-dashboard.css') }}">
    <style>
        .fu-kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.85rem; margin-bottom: 1rem; }
        .fu-kpi-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.85rem 1rem; display: flex; flex-direction: column; gap: 3px; }
        .fu-kpi-lbl { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #64748b; }
        .fu-kpi-val { font-size: 1.45rem; font-weight: 800; color: #0f172a; }
        .fu-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; }
        .fu-head { padding: 0.9rem 1.15rem; border-bottom: 1px solid #e2e8f0; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; background: #f8fafc; }
        .fu-pills { display: flex; flex-wrap: wrap; gap: 0.45rem; padding: 0.75rem 1.15rem; border-bottom: 1px solid #e2e8f0; background: #fff; }
        .fu-pill { display: inline-flex; align-items: center; gap: 6px; padding: 0.35rem 0.75rem; border-radius: 999px; font-size: 0.76rem; font-weight: 700; text-decoration: none; border: 1px solid #cbd5e1; color: #334155; background: #fff; }
        .fu-pill.active { background: #7f1d1d; color: #fff; border-color: #7f1d1d; }
        .fu-table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
        .fu-table th { text-align: left; padding: 0.7rem 0.85rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; font-size: 0.72rem; text-transform: uppercase; color: #475569; font-weight: 800; }
        .fu-table td { padding: 0.68rem 0.85rem; border-bottom: 1px solid #f1f5f9; color: #1e293b; vertical-align: middle; }
        .fu-badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; }
        .fu-badge-today { background: #fef3c7; color: #92400e; }
        .fu-badge-future { background: #dcfce7; color: #166534; }
        .fu-badge-past { background: #fee2e2; color: #991b1b; }
        @media (max-width: 900px) { .fu-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    </style>
</head>
<body data-role-id="{{ $roleId ?? 4 }}">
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
                    <span class="breadcrumb-item breadcrumb-desktop-only">{{ $isBulk ? 'Bulk Leads' : 'Leads' }}</span>
                    <span class="breadcrumb-separator breadcrumb-desktop-only">/</span>
                    <span class="breadcrumb-active-tag">
                        <span class="breadcrumb-dot"></span>
                        <span class="breadcrumb-lead-full">Follow-up &amp; Student History</span>
                        <span class="breadcrumb-lead-mobile">Follow-ups</span>
                    </span>
                </div>
            </div>

            <div class="top-bar-right">
                @include('layouts.role-switcher')
            </div>
        </header>

        <main class="main-body" style="padding: 1rem 1.35rem;">
            @php
                $userFullName = $user?->employee?->full_name ?? $user?->usercode ?? 'Counsellor';
            @endphp

            <div class="fu-kpi-grid">
                <div class="fu-kpi-card">
                    <span class="fu-kpi-lbl">Total History Logs</span>
                    <span class="fu-kpi-val">{{ number_format($totalHistoryCount) }}</span>
                </div>
                <div class="fu-kpi-card">
                    <span class="fu-kpi-lbl">Unique Students</span>
                    <span class="fu-kpi-val" style="color: #2563eb;">{{ number_format($uniqueStudentsCount) }}</span>
                </div>
                <div class="fu-kpi-card">
                    <span class="fu-kpi-lbl">Follow-ups Today</span>
                    <span class="fu-kpi-val" style="color: #d97706;">{{ number_format($todayFollowupsCount) }}</span>
                </div>
                <div class="fu-kpi-card">
                    <span class="fu-kpi-lbl">Upcoming Follow-ups</span>
                    <span class="fu-kpi-val" style="color: #16a34a;">{{ number_format($upcomingFollowupsCount) }}</span>
                </div>
            </div>

            <div class="fu-card">
                <div class="fu-head">
                    <div style="font-size: 0.98rem; font-weight: 800; color: #0f172a;">
                        {{ $userFullName }} ({{ $user?->usercode }}) — Date-wise Student History
                    </div>
                    <form method="GET" action="{{ route($routePrefix . '.followups') }}" style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem;">
                        <input type="date" name="date" value="{{ $selectedDate }}" style="height: 34px; border: 1px solid #cbd5e1; border-radius: 7px; padding: 0 0.6rem; font-size: 0.8rem;">
                        <input type="text" name="q" value="{{ $search }}" placeholder="Search phone, app no, remark..." style="height: 34px; border: 1px solid #cbd5e1; border-radius: 7px; padding: 0 0.7rem; font-size: 0.8rem; width: 210px;">
                        <button type="submit" style="height: 34px; padding: 0 0.9rem; background: #7f1d1d; color: #fff; border: none; border-radius: 7px; font-size: 0.8rem; font-weight: 700; cursor: pointer;">Filter</button>
                        <a href="{{ route($routePrefix . '.followups') }}" style="height: 34px; line-height: 34px; padding: 0 0.8rem; border: 1px solid #cbd5e1; border-radius: 7px; font-size: 0.8rem; font-weight: 700; text-decoration: none; color: #334155; background: #fff;">Reset</a>
                    </form>
                </div>

                <div class="fu-pills">
                    <a href="{{ route($routePrefix . '.followups', ['mode' => 'all']) }}" class="fu-pill {{ $selectedDate === '' && $mode === 'all' ? 'active' : '' }}">All History ({{ $totalHistoryCount }})</a>
                    <a href="{{ route($routePrefix . '.followups', ['mode' => 'today']) }}" class="fu-pill {{ $selectedDate === '' && $mode === 'today' ? 'active' : '' }}">Today ({{ $todayFollowupsCount }})</a>
                    <a href="{{ route($routePrefix . '.followups', ['mode' => 'upcoming']) }}" class="fu-pill {{ $selectedDate === '' && $mode === 'upcoming' ? 'active' : '' }}">Today &amp; Upcoming ({{ $todayFollowupsCount + $upcomingFollowupsCount }})</a>
                    <a href="{{ route($routePrefix . '.followups', ['mode' => 'scheduled']) }}" class="fu-pill {{ $selectedDate === '' && $mode === 'scheduled' ? 'active' : '' }}">All Scheduled</a>
                    @foreach($dateCounts as $dStr => $cnt)
                        <a href="{{ route($routePrefix . '.followups', ['date' => $dStr]) }}" class="fu-pill {{ $selectedDate === $dStr ? 'active' : '' }}">
                            {{ \Carbon\Carbon::parse($dStr)->format('d M Y') }} ({{ $cnt }})
                        </a>
                    @endforeach
                </div>

                <div style="overflow-x: auto;">
                    <table class="fu-table mobile-cards">
                        <thead>
                            <tr>
                                <th>S.No</th>
                                <th>Follow-up Date</th>
                                <th>Logged Date &amp; Time</th>
                                <th>Phone No</th>
                                <th>App No</th>
                                <th>Student Name</th>
                                <th>Stage</th>
                                <th>Disposition / Remark</th>
                                <th>Duration</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($tasks as $idx => $t)
                                @php
                                    $stu = ($t->applino && $t->applino !== '0' && $studentsByAppli->has((string) $t->applino))
                                        ? $studentsByAppli->get((string) $t->applino)
                                        : $studentsByPhone->get((string) $t->phoneno);
                                    $fDate = $t->followup_date ? \Carbon\Carbon::parse($t->followup_date)->toDateString() : null;
                                @endphp
                                <tr>
                                    <td>{{ $tasks->firstItem() + $idx }}</td>
                                    <td>
                                        @if($fDate)
                                            @php
                                                $cls = $fDate === $today ? 'fu-badge-today' : ($fDate > $today ? 'fu-badge-future' : 'fu-badge-past');
                                            @endphp
                                            <span class="fu-badge {{ $cls }}">{{ \Carbon\Carbon::parse($fDate)->format('d M Y') }}</span>
                                        @else
                                            <span style="color: #94a3b8;">—</span>
                                        @endif
                                    </td>
                                    <td>{{ $t->log_timestamp ? \Carbon\Carbon::parse($t->log_timestamp)->format('d M Y, h:i A') : '-' }}</td>
                                    <td><strong>{{ $t->phoneno ?: '-' }}</strong></td>
                                    <td>{{ ($t->applino && $t->applino !== '0') ? $t->applino : '-' }}</td>
                                    <td>{{ $stu?->name ?: ($t->stage_callperson ?: '-') }}</td>
                                    <td>{{ $t->stage_name ?: '-' }}</td>
                                    <td>{{ $t->stage_remark ?: '-' }}</td>
                                    <td>{{ $t->stage_call_duration ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" style="text-align: center; padding: 2rem; color: #64748b; font-weight: 600;">
                                        No student call history found for the selected filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($tasks->hasPages())
                    <div style="padding: 0.85rem 1.15rem; border-top: 1px solid #e2e8f0;">
                        {{ $tasks->links() }}
                    </div>
                @endif
            </div>
        </main>
    </div>
</div>
</body>
</html>

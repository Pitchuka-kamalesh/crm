@php
    use Carbon\Carbon;
    use Modules\Crm\Services\CallStatsService;

    $format = fn ($seconds) => CallStatsService::formatSeconds((int) $seconds);
    $answerRate = fn ($row) => $row->calls > 0 ? round($row->answered * 100 / $row->calls) . '%' : '—';
    $periodLabel = $from->isSameDay($to) ? $from->format('d M Y') : $from->format('d M Y') . ' to ' . $to->format('d M Y');
    $statusLabels = [
        'initiated' => 'Calling', 'ringing' => 'Ringing', 'answered' => 'Talking', 'completed' => 'Answered',
        'no_answer' => 'No answer', 'busy' => 'Busy', 'failed' => 'Failed',
    ];
    $telecallerQuery = $selected ? ['telecaller' => $selected->emp_code] : [];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Call Dashboard - VFSTR Admissions CRM</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="/images/vignan-logo.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">

    <!-- Shared Enterprise CRM Styles -->
    <link rel="stylesheet" href="/css/crm-dashboard.css?v={{ file_exists(public_path('css/crm-dashboard.css')) ? filemtime(public_path('css/crm-dashboard.css')) : time() }}">

    <style>
        .call-kpi {
            --ck-surface: #ffffff; --ck-border: #e2e8f0; --ck-text: #1e293b; --ck-muted: #64748b; --ck-head: #f8fafc;
            --ck-answered: #0284c7; --ck-missed: #ea580c;
            padding: 1.5rem; color: var(--ck-text);
        }
        [data-theme-mode="dark"] .call-kpi {
            --ck-surface: #131d31; --ck-border: #334155; --ck-text: #f1f5f9; --ck-muted: #94a3b8; --ck-head: #1a253c;
        }
        .ck-header { padding: 1rem 1.5rem; border-bottom: 1px solid var(--card-border, #e2e8f0); }
        .ck-header h1 { font-size: 1.15rem; font-weight: 700; margin: 0; }
        .ck-header p { font-size: 0.8rem; margin: 4px 0 0; opacity: 0.75; }
        .ck-filters { display: flex; flex-wrap: wrap; gap: 0.6rem; align-items: center; margin-bottom: 1.25rem; }
        .ck-filters input, .ck-filters select, .ck-filters button, .ck-preset {
            height: 36px; padding: 0 0.8rem; font: 600 0.82rem 'Plus Jakarta Sans', sans-serif; color: var(--ck-text);
            background: var(--ck-surface); border: 1px solid var(--ck-border); border-radius: 8px;
        }
        [data-theme-mode="dark"] .ck-filters input { color-scheme: dark; }
        .ck-filters button { cursor: pointer; background: #0369a1; border-color: #0369a1; color: #ffffff; }
        .ck-preset { display: inline-flex; align-items: center; text-decoration: none; }
        .ck-preset.is-active { border-color: var(--ck-answered); box-shadow: inset 0 0 0 1px var(--ck-answered); }
        .ck-tiles { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.85rem; margin-bottom: 1.25rem; }
        .ck-card { border: 1px solid var(--ck-border); border-radius: 10px; background: var(--ck-surface); }
        .ck-tile { padding: 0.85rem 1rem; }
        .ck-tile-label { font-size: 0.78rem; font-weight: 600; color: var(--ck-muted); }
        .ck-tile-value { font-size: 1.45rem; font-weight: 800; margin-top: 0.2rem; }
        .ck-tile-note { font-size: 0.75rem; color: var(--ck-muted); margin-top: 0.1rem; }
        .ck-charts { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 380px), 1fr)); gap: 1.25rem; margin-bottom: 1.25rem; }
        .ck-chart { padding: 1rem 1.25rem; min-width: 0; }
        .ck-section-title { font-size: 0.95rem; font-weight: 700; margin: 0; }
        .ck-section-note { font-size: 0.78rem; color: var(--ck-muted); margin: 2px 0 0.75rem; }
        .ck-canvas { position: relative; height: 260px; }
        .ck-table-card { margin-bottom: 1.25rem; overflow: hidden; }
        .ck-table-card > .ck-section-title { padding: 1rem 1.25rem 0; }
        .ck-table-card > .ck-section-note { padding: 0 1.25rem; }
        .ck-scroll { overflow-x: auto; }
        .ck-table { width: 100%; border-collapse: collapse; font-size: 0.83rem; }
        .ck-table th { text-align: left; font-size: 0.76rem; font-weight: 700; color: var(--ck-muted); background: var(--ck-head); white-space: nowrap; }
        .ck-table th, .ck-table td { padding: 0.65rem 0.7rem; border-top: 1px solid var(--ck-border); }
        .ck-table .ck-num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .ck-table th:first-child, .ck-table td:first-child { padding-left: 1.25rem; white-space: nowrap; }
        .ck-table a { color: inherit; font-weight: 700; }
        .ck-code { font-size: 0.74rem; color: var(--ck-muted); }
        .ck-empty { text-align: center; color: var(--ck-muted); padding: 2rem 1rem !important; }
        .ck-status::before { content: ''; display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 6px; background: var(--ck-muted); }
        .ck-status-completed::before, .ck-status-answered::before { background: var(--ck-answered); }
        .ck-status-no_answer::before, .ck-status-busy::before, .ck-status-failed::before { background: var(--ck-missed); }
        .ck-pages { padding: 0.75rem 1.25rem; border-top: 1px solid var(--ck-border); display: flex; justify-content: space-between; align-items: center; font-size: 0.82rem; }
        .ck-pages a { color: inherit; font-weight: 700; }
        @media (max-width: 768px) {
            .call-kpi { padding: 0.85rem 0.65rem; }
            .ck-tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .ck-table th, .ck-table td { padding: 0.55rem 0.75rem; }
        }
    </style>
    <script src="/js/chart.min.js"></script>
</head>
<body>
<div class="app-wrapper">
    @include('layouts.crm-sidebar')

    <div class="app-main">
        <header class="top-bar">
            <div class="top-bar-left">
                <button type="button" class="topbar-toggle-sidebar-btn" onclick="toggleSidebarMenu()" title="Open Navigation Menu" aria-label="Toggle Sidebar">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="4" y1="6" x2="20" y2="6"/>
                        <line x1="4" y1="12" x2="20" y2="12"/>
                        <line x1="4" y1="18" x2="20" y2="18"/>
                    </svg>
                </button>
                <div class="topbar-page-breadcrumb">
                    <span class="breadcrumb-item breadcrumb-desktop-only">KPI</span>
                    <span class="breadcrumb-separator breadcrumb-desktop-only">/</span>
                    <span class="breadcrumb-active-tag"><span class="breadcrumb-dot"></span> Call Dashboard</span>
                </div>
            </div>
            <div class="top-bar-right">
                @include('layouts.role-switcher')
            </div>
        </header>

        <main class="main-body">
            <div class="content-card">
                <div class="ck-header">
                    <h1>{{ $showAll ? ($selected ? 'Calls by ' . $selected->name : 'Calls by all telecallers') : 'My calls' }}</h1>
                    <p>{{ $periodLabel }}. Talk time counts from when the student answers.</p>
                </div>

                <div class="call-kpi">
                    <form method="GET" action="{{ route('kpi.callkpi') }}" class="ck-filters">
                        @foreach($presets as $label => [$presetFrom, $presetTo])
                            @php $isActive = $from->toDateString() === $presetFrom && $to->toDateString() === $presetTo; @endphp
                            <a class="ck-preset {{ $isActive ? 'is-active' : '' }}" @if($isActive) aria-current="true" @endif
                               href="{{ route('kpi.callkpi', ['from' => $presetFrom, 'to' => $presetTo] + $telecallerQuery) }}">{{ $label }}</a>
                        @endforeach
                        <input type="date" name="from" value="{{ $from->toDateString() }}" aria-label="From date">
                        <input type="date" name="to" value="{{ $to->toDateString() }}" aria-label="To date">
                        @if($showAll)
                            <select name="telecaller" aria-label="Telecaller" onchange="this.form.submit()">
                                <option value="">All telecallers</option>
                                @foreach($callers as $caller)
                                    <option value="{{ $caller->emp_code }}" @selected($selected?->emp_code === $caller->emp_code)>{{ $caller->name }} ({{ $caller->emp_code }})</option>
                                @endforeach
                            </select>
                        @endif
                        <button type="submit">Show</button>
                    </form>

                    <div class="ck-tiles">
                        <div class="ck-card ck-tile">
                            <div class="ck-tile-label">Talk time</div>
                            <div class="ck-tile-value">{{ $format($totals->talk_seconds) }}</div>
                            <div class="ck-tile-note">{{ number_format($totals->talk_seconds) }} seconds</div>
                        </div>
                        <div class="ck-card ck-tile">
                            <div class="ck-tile-label">Calls made</div>
                            <div class="ck-tile-value">{{ number_format($totals->calls) }}</div>
                        </div>
                        <div class="ck-card ck-tile">
                            <div class="ck-tile-label">Answered</div>
                            <div class="ck-tile-value">{{ number_format($totals->answered) }}</div>
                            <div class="ck-tile-note">{{ $answerRate($totals) }} of calls</div>
                        </div>
                        <div class="ck-card ck-tile">
                            <div class="ck-tile-label">Not answered</div>
                            <div class="ck-tile-value">{{ number_format($totals->not_answered) }}</div>
                        </div>
                        <div class="ck-card ck-tile">
                            <div class="ck-tile-label">Average talk per call</div>
                            <div class="ck-tile-value">{{ $format($totals->average_seconds) }}</div>
                        </div>
                        <div class="ck-card ck-tile">
                            <div class="ck-tile-label">Longest call</div>
                            <div class="ck-tile-value">{{ $format($totals->longest_seconds) }}</div>
                        </div>
                    </div>

                    <div class="ck-charts">
                        <section class="ck-card ck-chart">
                            <h2 class="ck-section-title">Talk time per {{ $timeline['unit'] }}</h2>
                            <p class="ck-section-note">Minutes</p>
                            <div class="ck-canvas"><canvas id="talkChart" role="img" aria-label="Talk time in minutes per {{ $timeline['unit'] }}"></canvas></div>
                        </section>
                        <section class="ck-card ck-chart">
                            <h2 class="ck-section-title">Calls per {{ $timeline['unit'] }}</h2>
                            <p class="ck-section-note">Answered and not answered</p>
                            <div class="ck-canvas"><canvas id="callsChart" role="img" aria-label="Answered and unanswered calls per {{ $timeline['unit'] }}"></canvas></div>
                        </section>
                    </div>

                    @if($showAll)
                        <section class="ck-card ck-table-card">
                            <h2 class="ck-section-title">Telecallers</h2>
                            <p class="ck-section-note">Most talk time first. Select a name to see only that person.</p>
                            <div class="ck-scroll">
                                <table class="ck-table mobile-cards">
                                    <thead>
                                        <tr>
                                            <th>Telecaller</th>
                                            <th class="ck-num">Talk time</th>
                                            <th class="ck-num">Talk seconds</th>
                                            <th class="ck-num">Calls</th>
                                            <th class="ck-num">Answered</th>
                                            <th class="ck-num">Not answered</th>
                                            <th class="ck-num">Answer rate</th>
                                            <th class="ck-num">Average talk</th>
                                            <th class="ck-num">Longest call</th>
                                            <th class="ck-num">Last call</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($rows as $row)
                                            <tr>
                                                <td>
                                                    @if($row->emp_code)
                                                        <a href="{{ route('kpi.callkpi', ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'telecaller' => $row->emp_code]) }}">{{ $row->name }}</a>
                                                        <div class="ck-code">{{ $row->emp_code }}</div>
                                                    @else
                                                        {{ $row->name }}
                                                    @endif
                                                </td>
                                                <td class="ck-num">{{ $format($row->talk_seconds) }}</td>
                                                <td class="ck-num">{{ number_format($row->talk_seconds) }}</td>
                                                <td class="ck-num">{{ number_format($row->calls) }}</td>
                                                <td class="ck-num">{{ number_format($row->answered) }}</td>
                                                <td class="ck-num">{{ number_format($row->not_answered) }}</td>
                                                <td class="ck-num">{{ $answerRate($row) }}</td>
                                                <td class="ck-num">{{ $format($row->average_seconds) }}</td>
                                                <td class="ck-num">{{ $format($row->longest_seconds) }}</td>
                                                <td class="ck-num">{{ $row->last_call_at ? Carbon::parse($row->last_call_at)->format('d M, g:i A') : '—' }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="10" class="ck-empty">No telecallers found.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    @endif

                    <section class="ck-card ck-table-card">
                        <h2 class="ck-section-title">Call list</h2>
                        <p class="ck-section-note">Newest first</p>
                        <div class="ck-scroll">
                            <table class="ck-table mobile-cards">
                                <thead>
                                    <tr>
                                        <th>Time</th>
                                        @if($showAll)<th>Telecaller</th>@endif
                                        <th>Student number</th>
                                        <th>Result</th>
                                        <th class="ck-num">Talk time</th>
                                        <th class="ck-num">Talk seconds</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recent as $call)
                                        @php $talked = $call->answered_at ? (int) $call->duration : 0; @endphp
                                        <tr>
                                            <td>{{ $call->created_at->format('d M Y, g:i A') }}</td>
                                            @if($showAll)<td>{{ $callers->get($call->user_id)?->name ?? 'Unknown user' }}</td>@endif
                                            <td>{{ str_repeat('*', 4) . substr((string) $call->destination, 4) }}</td>
                                            <td><span class="ck-status ck-status-{{ $call->status }}">{{ $statusLabels[$call->status] ?? $call->status }}</span></td>
                                            <td class="ck-num">{{ $format($talked) }}</td>
                                            <td class="ck-num">{{ number_format($talked) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="{{ $showAll ? 6 : 5 }}" class="ck-empty">No calls in this period.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if($recent->hasPages())
                            <nav class="ck-pages" aria-label="Call list pages">
                                <span>@if($recent->previousPageUrl())<a href="{{ $recent->previousPageUrl() }}">Newer calls</a>@endif</span>
                                <span>Page {{ $recent->currentPage() }} of {{ $recent->lastPage() }}</span>
                                <span>@if($recent->nextPageUrl())<a href="{{ $recent->nextPageUrl() }}">Older calls</a>@endif</span>
                            </nav>
                        @endif
                    </section>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
(function () {
    const timeline = @json($timeline);
    const box = document.querySelector('.call-kpi');
    let charts = [];

    function formatSeconds(total) {
        const h = Math.floor(total / 3600), m = Math.floor(total % 3600 / 60), s = total % 60;
        return (h ? h + 'h ' : '') + (h || m ? m + 'm ' : '') + s + 's';
    }

    function bars(label, data, color) {
        return { label: label, data: data, backgroundColor: color, maxBarThickness: 24, borderRadius: 4 };
    }

    function draw() {
        const css = getComputedStyle(box);
        const color = name => css.getPropertyValue(name).trim();
        const options = (stacked, tooltip) => ({
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: stacked, position: 'bottom', labels: { color: color('--ck-text'), boxWidth: 12, boxHeight: 12 } },
                tooltip: tooltip ? { callbacks: { label: tooltip } } : {}
            },
            scales: {
                x: { stacked: stacked, grid: { display: false }, ticks: { color: color('--ck-muted'), maxRotation: 0, autoSkipPadding: 12 } },
                y: { stacked: stacked, beginAtZero: true, border: { display: false }, grid: { color: color('--ck-border') }, ticks: { color: color('--ck-muted'), precision: stacked ? 0 : undefined } }
            }
        });

        charts.forEach(chart => chart.destroy());
        charts = [
            new Chart(document.getElementById('talkChart'), {
                type: 'bar',
                data: { labels: timeline.labels, datasets: [bars('Talk time', timeline.talk.map(s => s / 60), color('--ck-answered'))] },
                options: options(false, item => ' ' + formatSeconds(timeline.talk[item.dataIndex]))
            }),
            new Chart(document.getElementById('callsChart'), {
                type: 'bar',
                data: {
                    labels: timeline.labels,
                    datasets: [
                        Object.assign(bars('Answered', timeline.answered, color('--ck-answered')), { borderRadius: 0 }),
                        Object.assign(bars('Not answered', timeline.not_answered, color('--ck-missed')), { borderColor: color('--ck-surface'), borderWidth: { bottom: 2 }, borderSkipped: false })
                    ]
                },
                options: options(true)
            })
        ];
    }

    draw();
    // the sidebar switches light and dark mode without reloading the page
    new MutationObserver(draw).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme-mode'] });
})();
</script>
</body>
</html>

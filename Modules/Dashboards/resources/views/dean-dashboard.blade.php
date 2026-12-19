<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dean Executive Dashboard | VFSTR Admissions CRM</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="/images/vignan-logo.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/crm-dashboard.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/echarts@5.5.0/dist/echarts.min.js"></script>

    <style>
        .dean-kpi-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 0.7rem;
            margin-bottom: 1rem;
        }
        @media (max-width: 1200px) {
            .dean-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 640px) {
            .dean-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .dean-kpi-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.8rem 0.95rem;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }
        .dean-kpi-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            margin-bottom: 0.3rem;
        }
        .dean-kpi-val {
            font-size: 1.4rem;
            font-weight: 800;
            color: #0f172a;
            font-family: 'JetBrains Mono', monospace;
            line-height: 1.15;
        }
        .dean-kpi-sub {
            font-size: 0.7rem;
            color: #64748b;
            margin-top: 0.25rem;
            font-weight: 600;
        }
        .dean-three-maps {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        @media (max-width: 1180px) {
            .dean-three-maps { grid-template-columns: 1fr; }
        }
        .dean-two-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        @media (max-width: 1024px) {
            .dean-two-col { grid-template-columns: 1fr; }
        }
        .dean-panel {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        .dean-panel-head {
            padding: 0.75rem 1.05rem;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .dean-panel-title {
            font-size: 0.88rem;
            font-weight: 800;
            color: #0f172a;
        }
        .dean-panel-sub {
            font-size: 0.72rem;
            color: #64748b;
            font-weight: 600;
        }
        .dean-panel-body {
            padding: 0.9rem 1rem;
        }
        .dean-map-box {
            width: 100%;
            height: 360px;
        }
        .dean-chart-box {
            position: relative;
            width: 100%;
            height: 295px;
        }
        .trend-btn-group {
            display: inline-flex;
            gap: 4px;
            background: #e2e8f0;
            padding: 2px;
            border-radius: 7px;
        }
        .trend-btn {
            border: none;
            background: transparent;
            color: #475569;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .trend-btn.active {
            background: #7f1d1d;
            color: #ffffff;
        }
    </style>
</head>
<body data-role-id="{{ $roleId ?? 3 }}">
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
                    <span class="breadcrumb-item breadcrumb-desktop-only">Dashboards</span>
                    <span class="breadcrumb-separator breadcrumb-desktop-only">/</span>
                    <span class="breadcrumb-active-tag">
                        <span class="breadcrumb-dot"></span>
                        <span class="breadcrumb-lead-full">Dean Analytics &amp; Geo Heat Maps</span>
                        <span class="breadcrumb-lead-mobile">Dashboard</span>
                    </span>
                </div>
            </div>

            <div class="top-bar-right">
                @include('layouts.role-switcher')
            </div>
        </header>

        <main class="main-body" style="padding: 1rem 1.35rem;">
            <!-- Top Executive KPIs -->
            <div class="dean-kpi-grid">
                <div class="dean-kpi-card">
                    <div class="dean-kpi-label">Total Leads</div>
                    <div class="dean-kpi-val">{{ number_format($totalLeads) }}</div>
                    <div class="dean-kpi-sub">{{ number_format($allocatedLeads) }} allocated &bull; {{ number_format($unallocatedLeads) }} queue</div>
                </div>
                <div class="dean-kpi-card">
                    <div class="dean-kpi-label">Registered Students</div>
                    <div class="dean-kpi-val" style="color: #4338ca;">{{ number_format($totalRegistered) }}</div>
                    <div class="dean-kpi-sub">{{ $totalLeads > 0 ? round(($totalRegistered / $totalLeads) * 100, 1) : 0 }}% of leads</div>
                </div>
                <div class="dean-kpi-card">
                    <div class="dean-kpi-label">Application Fee Paid</div>
                    <div class="dean-kpi-val" style="color: #15803d;">{{ number_format($feePaidCount) }}</div>
                    <div class="dean-kpi-sub">&#8377;{{ number_format($totalRevenue, 0) }} collected</div>
                </div>
                <div class="dean-kpi-card">
                    <div class="dean-kpi-label">Exam Slots Booked</div>
                    <div class="dean-kpi-val" style="color: #7e22ce;">{{ number_format($examBookedCount) }}</div>
                    <div class="dean-kpi-sub">{{ $totalRegistered > 0 ? round(($examBookedCount / $totalRegistered) * 100, 1) : 0 }}% of registered</div>
                </div>
                <div class="dean-kpi-card">
                    <div class="dean-kpi-label">Coupons Used</div>
                    <div class="dean-kpi-val" style="color: #b45309;">{{ number_format($couponsUsed) }}</div>
                    <div class="dean-kpi-sub">Personal discount codes</div>
                </div>
                <div class="dean-kpi-card">
                    <div class="dean-kpi-label">Active Telecallers</div>
                    <div class="dean-kpi-val" style="color: #0369a1;">{{ number_format($telecallerCount) }}</div>
                    <div class="dean-kpi-sub">Outreach &amp; counselling team</div>
                </div>
            </div>

            <!-- Row 1: True Admissions Funnel (ECharts) + Registrations Trend (15D / 1M / 6M / 1Y) -->
            <div class="dean-two-col">
                <div class="dean-panel">
                    <div class="dean-panel-head">
                        <span class="dean-panel-title">Admissions Conversion Funnel</span>
                        <div class="trend-btn-group">
                            <button type="button" class="trend-btn funnel-btn active" data-scope="all" onclick="setFunnelScope('all')">All</button>
                            <button type="button" class="trend-btn funnel-btn" data-scope="phd" onclick="setFunnelScope('phd')">Ph.D Only</button>
                        </div>
                    </div>
                    <div class="dean-panel-body">
                        <div id="deanFunnelEChart" class="dean-chart-box"></div>
                    </div>
                </div>

                <div class="dean-panel">
                    <div class="dean-panel-head">
                        <span class="dean-panel-title">Registrations Trend</span>
                        <div class="trend-btn-group">
                            <button type="button" class="trend-btn" data-range="15d" onclick="setTrendRange('15d')">15D</button>
                            <button type="button" class="trend-btn active" data-range="1m" onclick="setTrendRange('1m')">1M</button>
                            <button type="button" class="trend-btn" data-range="6m" onclick="setTrendRange('6m')">6M</button>
                            <button type="button" class="trend-btn" data-range="1y" onclick="setTrendRange('1y')">1Y</button>
                        </div>
                    </div>
                    <div class="dean-panel-body">
                        <div class="dean-chart-box">
                            <canvas id="deanDailyTrendChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 2: Program-wise Grouped Bar + Stage Polar Area + Campus Doughnut -->
            <div class="dean-three-maps" style="grid-template-columns: 1.3fr 1fr 0.9fr;">
                <div class="dean-panel">
                    <div class="dean-panel-head">
                        <span class="dean-panel-title">Program-wise Admissions</span>
                        <span class="dean-panel-sub">Registered vs Fee Paid vs Exam</span>
                    </div>
                    <div class="dean-panel-body">
                        <div class="dean-chart-box">
                            <canvas id="deanProgramChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="dean-panel">
                    <div class="dean-panel-head">
                        <span class="dean-panel-title">Top Branches Distribution</span>
                        <span class="dean-panel-sub">Registrations by branch</span>
                    </div>
                    <div class="dean-panel-body">
                        <div class="dean-chart-box">
                            <canvas id="deanBranchPolarChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="dean-panel">
                    <div class="dean-panel-head">
                        <span class="dean-panel-title">Campus-wise Share</span>
                        <span class="dean-panel-sub">Registrations by campus</span>
                    </div>
                    <div class="dean-panel-body">
                        <div class="dean-chart-box">
                            <canvas id="deanCampusChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 3: All Telecaller / Counsellor Conversions (Horizontal Stacked Bar) -->
            <div class="dean-panel" style="margin-bottom: 1rem;">
                <div class="dean-panel-head">
                    <span class="dean-panel-title">All Telecallers / Counsellors Conversions ({{ count($topTelecallers ?? []) }})</span>
                    <span class="dean-panel-sub">Allocated, Registered, Personal, Academic, Documents, Fee Paid &amp; Exam Slot</span>
                </div>
                <div class="dean-panel-body" style="max-height: 460px; overflow-y: auto;">
                    <div id="deanTelecallerChartWrap" class="dean-chart-box" style="height: {{ max(320, count($topTelecallers ?? []) * 28) }}px;">
                        <canvas id="deanTelecallerChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Bottom Row: 3 Geographic Heat Maps (India, Andhra Pradesh, Telangana) -->
            <div class="dean-three-maps" style="margin-bottom: 0.5rem;">
                <div class="dean-panel">
                    <div class="dean-panel-head">
                        <span class="dean-panel-title">India Student Heat Map</span>
                        <span class="dean-panel-sub">State-wise registrations</span>
                    </div>
                    <div class="dean-panel-body">
                        <div id="mapIndia" class="dean-map-box"></div>
                    </div>
                </div>

                <div class="dean-panel">
                    <div class="dean-panel-head">
                        <span class="dean-panel-title">Andhra Pradesh Heat Map</span>
                        <span class="dean-panel-sub">District-wise students</span>
                    </div>
                    <div class="dean-panel-body">
                        <div id="mapAP" class="dean-map-box"></div>
                    </div>
                </div>

                <div class="dean-panel">
                    <div class="dean-panel-head">
                        <span class="dean-panel-title">Telangana Heat Map</span>
                        <span class="dean-panel-sub">District-wise students</span>
                    </div>
                    <div class="dean-panel-body">
                        <div id="mapTS" class="dean-map-box"></div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
let trendChartInstance = null;
let funnelChartInstance = null;
const dailyTrendRaw = @json($dailyTrend ?? []);
const allFunnelData = [
    { value: {{ (int) $totalRegistered }}, name: 'Registered' },
    { value: {{ (int) $personalCompleted }}, name: 'Personal' },
    { value: {{ (int) $academicCompleted }}, name: 'Academic' },
    { value: {{ (int) $docsCompleted }}, name: 'Documents' },
    { value: {{ (int) $feePaidCount }}, name: 'Fee Paid' },
    { value: {{ (int) $examBookedCount }}, name: 'Exam Booked' }
];
const phdFunnelObj = @json($phdFunnel ?? []);
const phdFunnelData = [
    { value: Number(phdFunnelObj.registered || 0), name: 'Registered' },
    { value: Number(phdFunnelObj.personal || 0), name: 'Personal' },
    { value: Number(phdFunnelObj.academic || 0), name: 'Academic' },
    { value: Number(phdFunnelObj.docs || 0), name: 'Documents' },
    { value: Number(phdFunnelObj.fee_paid || 0), name: 'Fee Paid' },
    { value: Number(phdFunnelObj.exam_booked || 0), name: 'Exam Booked' }
];

function setFunnelScope(scope) {
    document.querySelectorAll('.funnel-btn').forEach(b => {
        b.classList.toggle('active', b.dataset.scope === scope);
    });
    if (funnelChartInstance) {
        funnelChartInstance.setOption({
            series: [{ data: scope === 'phd' ? phdFunnelData : allFunnelData }]
        });
    }
}

function setTrendRange(range) {
    document.querySelectorAll('.trend-btn').forEach(b => {
        b.classList.toggle('active', b.dataset.range === range);
    });

    const countByDate = {};
    const countByMonth = {};
    dailyTrendRaw.forEach(d => {
        if (d.dt) {
            countByDate[d.dt] = (countByDate[d.dt] || 0) + (Number(d.total) || 0);
            const ym = d.dt.slice(0, 7);
            countByMonth[ym] = (countByMonth[ym] || 0) + (Number(d.total) || 0);
        }
    });

    const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const now = new Date();
    let labels = [];
    let values = [];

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

    if (trendChartInstance) {
        trendChartInstance.data.labels = labels;
        trendChartInstance.data.datasets[0].data = values;
        trendChartInstance.update();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const stateMapData = @json($stateMapData ?? []);
    const apDistrictData = @json($apDistrictData ?? []);
    const tsDistrictData = @json($tsDistrictData ?? []);
    const programStats = @json($programStats ?? []);
    const branchStats = @json($branchStats ?? []);
    const campusStats = @json($campusStats ?? []);
    const topTelecallers = @json($topTelecallers ?? []);

    // 1. ECharts True Funnel Chart
    const funnelEl = document.getElementById('deanFunnelEChart');
    if (funnelEl && typeof echarts !== 'undefined') {
        funnelChartInstance = echarts.init(funnelEl);
        funnelChartInstance.setOption({
            tooltip: { trigger: 'item', formatter: '{b}: <b>{c}</b>' },
            color: ['#4338ca', '#2563eb', '#0284c7', '#0d9488', '#16a34a', '#7e22ce'],
            series: [{
                name: 'Funnel',
                type: 'funnel',
                left: '6%',
                top: 12,
                bottom: 12,
                width: '88%',
                minSize: '18%',
                maxSize: '100%',
                sort: 'none',
                gap: 3,
                label: { show: true, position: 'inside', formatter: '{b}: {c}', color: '#fff', fontWeight: 700, fontSize: 11 },
                data: allFunnelData
            }]
        });
        window.addEventListener('resize', () => funnelChartInstance.resize());
    }

    // 2. Smooth Area Trend Chart (15D / 1M / 6M / 1Y)
    trendChartInstance = new Chart(document.getElementById('deanDailyTrendChart'), {
        type: 'line',
        data: {
            labels: [],
            datasets: [{
                label: 'Registrations',
                data: [],
                borderColor: '#7f1d1d',
                backgroundColor: 'rgba(127, 29, 29, 0.14)',
                fill: true,
                tension: 0.35,
                pointRadius: 4,
                pointBackgroundColor: '#7f1d1d'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
    setTrendRange('1m');

    // 3. Program-wise Grouped Bar Chart
    new Chart(document.getElementById('deanProgramChart'), {
        type: 'bar',
        data: {
            labels: programStats.map(p => `${p.program} (${p.registered})`),
            datasets: [
                { label: 'Registered', data: programStats.map(p => p.registered), backgroundColor: '#4338ca', borderRadius: 4 },
                { label: 'Fee Paid', data: programStats.map(p => p.fee_paid), backgroundColor: '#16a34a', borderRadius: 4 },
                { label: 'Exam Booked', data: programStats.map(p => p.exam_booked), backgroundColor: '#7e22ce', borderRadius: 4 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    // 4. Polar Area Chart (Top Branches Distribution)
    new Chart(document.getElementById('deanBranchPolarChart'), {
        type: 'polarArea',
        data: {
            labels: branchStats.map(b => `${b.branch} (${b.total})`),
            datasets: [{
                data: branchStats.map(b => b.total),
                backgroundColor: [
                    'rgba(127, 29, 29, 0.78)',
                    'rgba(37, 99, 235, 0.75)',
                    'rgba(22, 163, 74, 0.75)',
                    'rgba(217, 119, 6, 0.75)',
                    'rgba(126, 34, 206, 0.75)',
                    'rgba(13, 148, 136, 0.75)',
                    'rgba(2, 132, 199, 0.75)',
                    'rgba(100, 116, 139, 0.75)'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } }
        }
    });

    // 5. Campus-wise Doughnut Chart
    new Chart(document.getElementById('deanCampusChart'), {
        type: 'doughnut',
        data: {
            labels: campusStats.map(c => `${c.campus} (${c.total})`),
            datasets: [{
                data: campusStats.map(c => c.total),
                backgroundColor: ['#7f1d1d', '#2563eb', '#16a34a', '#d97706', '#7e22ce', '#0d9488']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } }
        }
    });

    // 6. Top Telecaller Conversions (Horizontal Stacked Bar)
    new Chart(document.getElementById('deanTelecallerChart'), {
        type: 'bar',
        data: {
            labels: topTelecallers.map(t => `${t.full_name} (${t.emp_code})`),
            datasets: [
                { label: 'Allocated', data: topTelecallers.map(t => t.leads_allocated || 0), backgroundColor: '#94a3b8', borderRadius: 3 },
                { label: 'Registered', data: topTelecallers.map(t => t.registration || 0), backgroundColor: '#2563eb', borderRadius: 3 },
                { label: 'Personal Details', data: topTelecallers.map(t => t.pers || 0), backgroundColor: '#f59e0b', borderRadius: 3 },
                { label: 'Academic Details', data: topTelecallers.map(t => t.acad || 0), backgroundColor: '#ec4899', borderRadius: 3 },
                { label: 'Document Upload', data: topTelecallers.map(t => t.docs || 0), backgroundColor: '#06b6d4', borderRadius: 3 },
                { label: 'Fee Paid', data: topTelecallers.map(t => t.fee || 0), backgroundColor: '#16a34a', borderRadius: 3 },
                { label: 'Exam Slot', data: topTelecallers.map(t => t.exam_slot || 0), backgroundColor: '#7c3aed', borderRadius: 3 }
            ]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { stacked: true, beginAtZero: true, ticks: { precision: 0 } },
                y: { stacked: true }
            }
        }
    });

    // 7. Bottom Geo Heat Maps (India, AP, Telangana)
    async function renderHeatMap(domId, mapKey, geoUrl, nameProp, dataRows) {
        const el = document.getElementById(domId);
        if (!el || typeof echarts === 'undefined') return;
        const chart = echarts.init(el);
        chart.showLoading({ text: 'Loading map...', color: '#991b1b' });

        try {
            const res = await fetch(geoUrl);
            const geoJson = await res.json();
            echarts.registerMap(mapKey, geoJson);

            const maxVal = Math.max(1, ...dataRows.map(d => Number(d.value) || 0));
            chart.hideLoading();
            chart.setOption({
                tooltip: {
                    trigger: 'item',
                    formatter: params => {
                        const val = Number.isFinite(params.value) ? params.value : 0;
                        return `<strong>${params.name}</strong><br/>Students: <b>${val.toLocaleString()}</b>`;
                    }
                },
                visualMap: {
                    min: 0,
                    max: maxVal,
                    left: 'left',
                    bottom: 6,
                    text: ['High', '0'],
                    calculable: false,
                    inRange: {
                        color: ['#f1f5f9', '#fed7aa', '#fb923c', '#ea580c', '#9a3412', '#7f1d1d']
                    },
                    itemWidth: 12,
                    itemHeight: 80,
                    textStyle: { fontSize: 11, color: '#475569' }
                },
                series: [{
                    name: 'Students',
                    type: 'map',
                    map: mapKey,
                    nameProperty: nameProp,
                    roam: true,
                    emphasis: {
                        label: { show: true, fontSize: 11, fontWeight: 'bold', color: '#0f172a' },
                        itemStyle: { areaColor: '#fde047' }
                    },
                    itemStyle: {
                        areaColor: '#f1f5f9',
                        borderColor: '#94a3b8',
                        borderWidth: 0.7
                    },
                    data: dataRows
                }]
            });
            window.addEventListener('resize', () => chart.resize());
        } catch (err) {
            chart.hideLoading();
            el.innerHTML = '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:#64748b;font-size:0.8rem;">Unable to load map data.</div>';
        }
    }

    renderHeatMap('mapIndia', 'INDIA_STATES', '/geojson/india-states.geojson', 'ST_NM', stateMapData);
    renderHeatMap('mapAP', 'AP_DISTRICTS', '/geojson/andhra-pradesh.geojson', 'district', apDistrictData);
    renderHeatMap('mapTS', 'TS_DISTRICTS', '/geojson/telangana.geojson', 'district', tsDistrictData);
});
</script>
</body>
</html>

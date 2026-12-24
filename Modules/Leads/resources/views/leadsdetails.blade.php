<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leads Details - Counsellor Funnel Summary | VFSTR Vignan University</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="/images/vignan-logo.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="/css/crm-dashboard.css">

    <style>
       
              .ld-kpi-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 0.5rem;
            margin-bottom: 0.65rem;
        }
        @media (max-width: 768px) {
            .ld-kpi-grid {



                display: flex;
                flex-wrap: nowrap;
                overflow-x: auto;
            }
            .ld-kpi-card {
                min-width: 150px;
                flex: 1 0 150px;
            }
        }
       
       
               .ld-kpi-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.55rem;
            padding: 0.45rem 0.75rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.45rem;
            min-width: 0;
        }
        .ld-kpi-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: #64748b;
            margin-bottom: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            min-width: 0;
        }
        .ld-kpi-value {
            font-size: 1.05rem;
            font-weight: 800;
            line-height: 1.1;
            color: #0f172a;
            font-family: 'JetBrains Mono', monospace;
            flex-shrink: 0;
        }
        .ld-card {
            background: #ffffff;



            border: 1px solid #e2e8f0;
            border-radius: 0.8rem;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            overflow: hidden;
       
       


        }
        .ld-toolbar {
            display: flex;
            flex-wrap: nowrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.55rem 0.9rem;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
        }
        @media (max-width: 960px) {
            .ld-toolbar {
                flex-wrap: wrap;
            }
        }
        .ld-toolbar-left {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            min-width: 0;
            flex: 1 1 auto;
        }
        .ld-toolbar-title {
            font-size: 0.9rem;
            font-weight: 800;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .ld-search-form {
            display: flex;
            flex-wrap: nowrap;
            align-items: center;
            gap: 0.4rem;
            flex-shrink: 0;
        }
        .ld-input {
            height: 32px;
            padding: 0 0.65rem;
            border: 1px solid #cbd5e1;
            border-radius: 0.45rem;
            font-size: 0.78rem;
            color: #0f172a;
            background: #ffffff;
            width: 195px;
            min-width: 160px;
        }
        .ld-btn {
            height: 32px;
            padding: 0 0.75rem;
            border-radius: 0.45rem;
            font-size: 0.76rem;
            font-weight: 700;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            text-decoration: none;
            white-space: nowrap;
        }
        .ld-btn-primary { background: #0f172a; color: #ffffff; }
        .ld-btn-export { background: #16a34a; color: #ffffff; }



        .ld-btn-reset { background: #ffffff; color: #475569; border: 1px solid #cbd5e1; }

        .ld-top-scroll {
            width: 100%;
            overflow-x: auto;
            overflow-y: hidden;
            height: 14px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        .ld-top-scroll-inner { height: 1px; }

        .ld-table-wrap {
            width: 100%;
            max-height: calc(100vh - 300px);
            min-height: 260px;
            overflow: auto;
        }
        .ld-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 0.82rem;
        }
        .ld-table th,
        .ld-table td {
            padding: 0.72rem 0.85rem;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .ld-table thead th {
            position: sticky;
            top: 0;
            z-index: 4;
            background: #f1f5f9;
            color: #334155;
            font-size: 0.73rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            text-align: center;
            border-bottom: 2px solid #cbd5e1;
        }
        .ld-table thead th.text-left { text-align: left; }
        .ld-table tbody td { background: #ffffff; }
        .ld-table tbody tr:hover td { background: #f8fafc; }

        .ld-sticky-sno {
            position: sticky;
            left: 0;
            z-index: 3;
            width: 56px;
            min-width: 56px;
            max-width: 56px;
            text-align: left;
        }
        .ld-sticky-name {
            position: sticky;
            left: 56px;
            z-index: 3;
            min-width: 200px;
            box-shadow: 2px 0 6px -2px rgba(15, 23, 42, 0.1);
        }
        .ld-table thead th.ld-sticky-sno,
        .ld-table thead th.ld-sticky-name {
            z-index: 6;
            background: #f1f5f9;
        }
        .ld-table tfoot td {
            position: sticky;
            bottom: 0;
            z-index: 4;
            background: #0f172a;
            color: #ffffff;
            font-weight: 800;
            font-family: 'JetBrains Mono', monospace;
            text-align: center;
            border-bottom: none;
        }
        .ld-table tfoot td.ld-sticky-total {
            left: 0;
            z-index: 6;
            text-align: left;
            font-family: 'Plus Jakarta Sans', sans-serif;
            box-shadow: 2px 0 6px -2px rgba(15, 23, 42, 0.3);
        }
        .ld-table td.num {
            text-align: center;
            font-family: 'JetBrains Mono', monospace;
            font-weight: 600;
            color: #0f172a;
        }
        .ld-drill-btn {
            background: transparent;
            border: none;
            padding: 0;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.12s ease;
        }
        .ld-drill-btn:hover { transform: scale(1.07); }
        .ld-pill {
            display: inline-block;
            min-width: 34px;
            padding: 0.2rem 0.55rem;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 700;
            text-align: center;
        }
        .ld-pill-zero { background: #f1f5f9; color: #94a3b8; }
        .ld-pill-alloc { background: #eff6ff; color: #1d4ed8; }
        .ld-pill-reg { background: #eef2ff; color: #4338ca; }
               .ld-pill-step { background: #ecfeff; color: #0e7490; }
        .ld-pill-fee { background: #dcfce7; color: #15803d; }
        .ld-pill-exam { background: #f3e8ff; color: #7e22ce; }
        .ld-pill-coupon { background: #fef3c7; color: #b45309; }
        .ld-pill-contacted { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
        .ld-split-cell {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
        }
        .ld-split-sep {
            color: #94a3b8;
            font-weight: 700;
            font-size: 0.78rem;
            user-select: none;
        }
        .ld-task-entry {
            padding: 0.45rem 0.55rem;
            border: 1px solid #e2e8f0;
            border-radius: 0.45rem;
            background: #f8fafc;
            margin-bottom: 0.4rem;
        }
        .ld-task-entry:last-child { margin-bottom: 0; }
        .ld-emp-badge {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.76rem;
            font-weight: 700;

            padding: 0.2rem 0.55rem;
            border-radius: 0.35rem;
            background: #e2e8f0;
            color: #0f172a;
            text-decoration: underline dotted;
        }

        /* Modal */
        .ld-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .ld-modal-backdrop.open { display: flex; }
        .ld-modal {
            width: 100%;
            max-width: 1120px;
            max-height: 88vh;
            background: #ffffff;
            border-radius: 0.85rem;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .ld-modal-header {
            padding: 0.95rem 1.25rem;
            background: #0f172a;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .ld-modal-title { font-size: 0.96rem; font-weight: 800; }
        .ld-modal-sub { font-size: 0.76rem; color: #cbd5e1; margin-top: 0.15rem; }
        .ld-modal-close {
            background: rgba(255, 255, 255, 0.14);
            color: #ffffff;
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 0.4rem;
            font-size: 1.1rem;
            cursor: pointer;
        }
        .ld-modal-filter {
            padding: 0.7rem 1.25rem;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .ld-modal-body {
            overflow: auto;
            flex: 1;
        }
        .ld-modal-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.79rem;
        }
        .ld-modal-table th,
        .ld-modal-table td {
            padding: 0.65rem 0.8rem;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
            vertical-align: top;
        }
        .ld-modal-table thead th {
            position: sticky;
            top: 0;
            background: #f1f5f9;
            color: #334155;
            font-size: 0.71rem;
            font-weight: 800;
            text-transform: uppercase;
            z-index: 2;
        }
        .ld-remark-box {
            max-width: 320px;
            white-space: normal;
            line-height: 1.4;
            color: #334155;
        }
        .ld-stage-chip {
            display: inline-block;
            padding: 0.14rem 0.45rem;
            border-radius: 0.35rem;
            font-size: 0.71rem;
            font-weight: 700;
            background: #e0f2fe;
            color: #0369a1;
            margin-bottom: 0.25rem;
        }
    </style>
</head>
<body>
<div class="app-wrapper">
    @include('layouts.crm-sidebar')

    <div class="app-main">
        <header class="top-bar">
            <div class="top-bar-left">
                <button type="button" class="topbar-toggle-sidebar-btn" onclick="toggleSidebarMenu()" title="Open Navigation Menu" aria-label="Toggle Sidebar">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
                <div class="topbar-page-breadcrumb">
                    <span class="breadcrumb-item breadcrumb-desktop-only">Leads</span>
                    <span class="breadcrumb-separator breadcrumb-desktop-only">/</span>
                    <span class="breadcrumb-active-tag">
                        <span class="breadcrumb-dot"></span>
                        <span>Counsellor Leads Details</span>
                    </span>
                </div>
            </div>

            <div class="top-bar-right">
                @include('layouts.role-switcher')
            </div>
        </header>

        <main class="main-body">
            <div class="ld-kpi-grid">
                <div class="ld-kpi-card">
                    <div class="ld-kpi-label">Available Counsellors</div>
                    <div class="ld-kpi-value">{{ number_format($totals['counsellors'] ?? 0) }}</div>
                </div>
                <div class="ld-kpi-card">
                    <div class="ld-kpi-label">Leads Allocated</div>
                    <div class="ld-kpi-value" style="color: #1d4ed8;">{{ number_format($totals['leads_allocated'] ?? 0) }}</div>
                </div>
                <div class="ld-kpi-card">
                    <div class="ld-kpi-label">Registrations</div>
                    <div class="ld-kpi-value" style="color: #4338ca;">{{ number_format($totals['registration'] ?? 0) }}</div>
                </div>
                <div class="ld-kpi-card">
                    <div class="ld-kpi-label">Fee Paid</div>
                    <div class="ld-kpi-value" style="color: #15803d;">{{ number_format($totals['fee'] ?? 0) }}</div>
                </div>
                <div class="ld-kpi-card">
                    <div class="ld-kpi-label">Coupons Used</div>
                    <div class="ld-kpi-value" style="color: #b45309;">{{ number_format($totals['coupons_used'] ?? 0) }}</div>
                </div>
            </div>

           
                  
                 <div class="ld-card">
                <div class="ld-toolbar">
                    <div class="ld-toolbar-left">
                        <div class="ld-toolbar-title" title="Counsellor-Wise Lead & Application Stage Completion">Counsellor-Wise Lead &amp; Stage Completion</div>
                    </div>
                    <form method="GET" action="{{ route(($routePrefix ?? 'leads') . '.details') }}" class="ld-search-form">
                        <input
                            type="text"






                            name="q"
                            value="{{ $search }}"
                            placeholder="Search counsellor name or emp code..."
                            class="ld-input"
                        
                        
                                                >
                        <button type="submit" class="ld-btn ld-btn-primary">Filter</button>
                        @if($search !== '')
                            <a href="{{ route(($routePrefix ?? 'leads') . '.details') }}" class="ld-btn ld-btn-reset">Reset</a>
                        @endif
                        <a href="{{ route(($routePrefix ?? 'leads') . '.details.export', ['q' => $search]) }}" class="ld-btn ld-btn-export">Export CSV</a>
                    </form>
                </div>





                <div class="ld-top-scroll" id="leadsDetailsTopScroll">
                    <div class="ld-top-scroll-inner" id="leadsDetailsTopScrollInner"></div>
                </div>

                <div class="ld-table-wrap" id="leadsDetailsTableScroll">
                    <table class="ld-table" id="leadsDetailsTable">
                        <thead>
                                                 
                        
                                                                      <tr>
                                <th class="text-left ld-sticky-sno">S.No</th>
                                <th class="text-left ld-sticky-name">Counsellor Name</th>
                                <th class="text-left">Emp Code</th>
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
                                <th class="text-left">Allocated Time</th>
                            </tr>
                        </thead>
                        

                        
                        
                        
                    
                        <tbody>
                            @forelse($counsellors as $index => $row)
                                @php
                                    $pill = fn (int $val, string $cls) => $val > 0 ? $cls : 'ld-pill-zero';
                                    $splitColumns = [
                                        ['key' => 'registration', 'label' => 'Registration',     'a' => $row['registration'], 'b' => $row['registration_contacted'] ?? 0, 'cls' => 'ld-pill-reg'],
                                        ['key' => 'pers',         'label' => 'Personal Details', 'a' => $row['pers'],         'b' => $row['pers_contacted'] ?? 0,         'cls' => 'ld-pill-step'],
                                        ['key' => 'acad',         'label' => 'Academic Details', 'a' => $row['acad'],         'b' => $row['acad_contacted'] ?? 0,         'cls' => 'ld-pill-step'],
                                        ['key' => 'docs',         'label' => 'Document Upload',  'a' => $row['docs'],         'b' => $row['docs_contacted'] ?? 0,         'cls' => 'ld-pill-step'],
                                        ['key' => 'fee',          'label' => 'Fee Paid',         'a' => $row['fee'],          'b' => $row['fee_contacted'] ?? 0,          'cls' => 'ld-pill-fee'],
                                        ['key' => 'exam_slot',    'label' => 'Exam Slot',        'a' => $row['exam_slot'],    'b' => $row['exam_slot_contacted'] ?? 0,    'cls' => 'ld-pill-exam'],
                                    ];
                                @endphp
                                
                                

                                <tr>
                                    <td class="ld-sticky-sno">{{ $index + 1 }}</td>
                                    <td class="ld-sticky-name" style="font-weight: 700; color: #0f172a;">{{ $row['full_name'] }}</td>
                                    <td>
                                        <button type="button" class="ld-drill-btn"
                                            onclick="openDrilldown('{{ e($row['emp_code']) }}', '{{ e($row['full_name']) }}', 'allocated', 'All Allocated Leads', 'completed')">

                             
                                            <span class="ld-emp-badge">{{ $row['emp_code'] }}</span>
                                       
                                                                         </button>
                                    </td>
                                    <td class="num">
                                        <button type="button" class="ld-drill-btn"
                                            onclick="openDrilldown('{{ e($row['emp_code']) }}', '{{ e($row['full_name']) }}', 'allocated', 'Leads Allocated', 'completed')">
                                            <span class="ld-pill {{ $pill($row['leads_allocated'], 'ld-pill-alloc') }}">{{ number_format($row['leads_allocated']) }}</span>

                                       
                                       
                                       
                                        </button>
                                    </td>
                                    @foreach($splitColumns as $col)
                                        <td class="num">
                                            <div class="ld-split-cell">
                                                <button type="button" class="ld-drill-btn" title="{{ $col['label'] }} — Step Completed"
                                                    onclick="openDrilldown('{{ e($row['emp_code']) }}', '{{ e($row['full_name']) }}', '{{ $col['key'] }}', '{{ $col['label'] }} (Completed)', 'completed')">
                                                    <span class="ld-pill {{ $pill($col['a'], $col['cls']) }}">{{ number_format($col['a']) }}</span>
                                                </button>
                                                <span class="ld-split-sep">|</span>
                                                <button type="button" class="ld-drill-btn" title="{{ $col['label'] }} — Counsellor Contacted"
                                                    onclick="openDrilldown('{{ e($row['emp_code']) }}', '{{ e($row['full_name']) }}', '{{ $col['key'] }}', '{{ $col['label'] }} (Counsellor Contacted)', 'contacted')">
                                                    <span class="ld-pill {{ $pill($col['b'], 'ld-pill-contacted') }}">{{ number_format($col['b']) }}</span>
                                                </button>
                                           
                                       
                                                                                       </div>
                                        </td>
                                    @endforeach
                                    <td class="num">
                                        <button type="button" class="ld-drill-btn"
                                            onclick="openDrilldown('{{ e($row['emp_code']) }}', '{{ e($row['full_name']) }}', 'coupons_used', 'Coupons Used', 'completed')">

                                           
                                            <span class="ld-pill {{ $pill($row['coupons_used'], 'ld-pill-coupon') }}">{{ number_format($row['coupons_used']) }}</span>
                                        </button>
                                    </td>
                                    <td style="font-family: 'JetBrains Mono', monospace; color: #334155; font-size: 0.78rem;">
                                     
                                    
                               {{ $row['latest_allocated_at'] ?? '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="12" style="text-align: center; padding: 2rem; color: #64748b; font-weight: 600;">

                                    
                                    
                                    No counsellors found matching your filter.
                                    </td>
                                </tr>
                            @endforelse



                    </tbody>
                        @if(!empty($counsellors))
                                                      <tfoot>
                                <tr>
                                    <td colspan="2" class="ld-sticky-total">TOTAL ({{ number_format($totals['counsellors']) }} Counsellors)</td>
                                    <td></td>

                                    <td>{{ number_format($totals['leads_allocated']) }}</td>
                                    <td>{{ number_format($totals['registration']) }} | {{ number_format($totals['registration_contacted'] ?? 0) }}</td>
                                    <td>{{ number_format($totals['pers']) }} | {{ number_format($totals['pers_contacted'] ?? 0) }}</td>
                                    <td>{{ number_format($totals['acad']) }} | {{ number_format($totals['acad_contacted'] ?? 0) }}</td>
                                    <td>{{ number_format($totals['docs']) }} | {{ number_format($totals['docs_contacted'] ?? 0) }}</td>
                                    <td>{{ number_format($totals['fee']) }} | {{ number_format($totals['fee_contacted'] ?? 0) }}</td>
                                    <td>{{ number_format($totals['exam_slot']) }} | {{ number_format($totals['exam_slot_contacted'] ?? 0) }}</td>
                                   
                                   
                                                                    <td>{{ number_format($totals['coupons_used']) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        @endif




                        
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Drilldown Modal -->
<div class="ld-modal-backdrop" id="ldModalBackdrop" onclick="if (event.target === this) closeDrilldown();">
    <div class="ld-modal">
        <div class="ld-modal-header">
            <div>
                <div class="ld-modal-title" id="ldModalTitle">Counsellor Details</div>
                <div class="ld-modal-sub" id="ldModalSub">Loading records...</div>
                       </div>
            <button type="button" class="ld-modal-close" onclick="closeDrilldown()" aria-label="Close">&times;</button>
        </div>
        <div class="ld-modal-filter">
            <input type="text" id="ldModalSearch" class="ld-input" placeholder="Search by name, reg no, VSAT ID, mobile or remark..." oninput="filterModalRows()" style="min-width: 300px; flex: 1;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <span id="ldModalCountBadge" style="font-size: 0.78rem; font-weight: 700; color: #475569;"></span>
                <a id="ldModalDownloadBtn" href="#" class="ld-btn ld-btn-export" style="height: 34px; font-size: 0.76rem;">Download CSV</a>
            </div>
        </div>
        <div class="ld-modal-body">
            <table class="ld-modal-table">
                <thead>
                    <tr>
                        <th style="width: 48px;">S.No</th>
                        <th id="ldModalSecondColHeader">Student Name</th>
                        <th>Reg Number</th>
                        <th>VSAT ID</th>
                        <th>Mobile Number</th>
                        <th>Program</th>

                        <th>Coupon</th>
                        <th>Details Filled by Counsellor</th>
                    </tr>
                </thead>
                <tbody id="ldModalTbody">
                    <tr><td colspan="8" style="text-align:center; padding:1.5rem; color:#64748b;">Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    (function () {
        const topScroll = document.getElementById('leadsDetailsTopScroll');
        const topInner = document.getElementById('leadsDetailsTopScrollInner');
        const tableScroll = document.getElementById('leadsDetailsTableScroll');
        const tableEl = document.getElementById('leadsDetailsTable');
        if (!topScroll || !topInner || !tableScroll || !tableEl) return;

        function syncWidth() {
            const width = tableEl.scrollWidth;
            topInner.style.width = width + 'px';
            topScroll.style.display = width > tableScroll.clientWidth ? 'block' : 'none';
        }

        let syncingTop = false;
        let syncingBottom = false;

        topScroll.addEventListener('scroll', function () {
            if (syncingTop) return;
            syncingBottom = true;
            tableScroll.scrollLeft = topScroll.scrollLeft;
            requestAnimationFrame(() => { syncingBottom = false; });
        });

        tableScroll.addEventListener('scroll', function () {
            if (syncingBottom) return;
            syncingTop = true;
            topScroll.scrollLeft = tableScroll.scrollLeft;
            requestAnimationFrame(() => { syncingTop = false; });
        });

        window.addEventListener('resize', syncWidth);
        if (typeof ResizeObserver !== 'undefined') {
            new ResizeObserver(syncWidth).observe(tableEl);
        }
            
        
                    syncWidth();
    })();

    const itemsRouteTemplate = @json(route(($routePrefix ?? 'leads') . '.details.items', ['empcode' => '__EMPCODE__']));
    const itemsExportRouteTemplate = @json(route(($routePrefix ?? 'leads') . '.details.items.export', ['empcode' => '__EMPCODE__']));
    let modalItems = [];
    let currentModalMetric = 'allocated';





    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')

            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function openDrilldown(empCode, fullName, metric, label, mode = 'completed') {
        currentModalMetric = metric;
        const backdrop = document.getElementById('ldModalBackdrop');
        const title = document.getElementById('ldModalTitle');
        const sub = document.getElementById('ldModalSub');
        const tbody = document.getElementById('ldModalTbody');
        const searchInput = document.getElementById('ldModalSearch');
        const countBadge = document.getElementById('ldModalCountBadge');
        const downloadBtn = document.getElementById('ldModalDownloadBtn');
        const secondColHeader = document.getElementById('ldModalSecondColHeader');

        if (secondColHeader) {
            secondColHeader.textContent = (metric === 'allocated') ? 'Allocated Time' : 'Student Name';
        }

        title.textContent = fullName + ' (' + empCode + ') — ' + label;
        sub.textContent = 'Fetching student and counsellor task details...';
        searchInput.value = '';
        countBadge.textContent = '';
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:1.5rem; color:#64748b;">Loading...</td></tr>';

        const query = '?metric=' + encodeURIComponent(metric) + '&mode=' + encodeURIComponent(mode);
        if (downloadBtn) {
            downloadBtn.href = itemsExportRouteTemplate.replace('__EMPCODE__', encodeURIComponent(empCode)) + query;
        }

        backdrop.classList.add('open');

        const url = itemsRouteTemplate.replace('__EMPCODE__', encodeURIComponent(empCode)) + query;
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(data => {
                modalItems = Array.isArray(data.items) ? data.items : [];

                sub.textContent = modalItems.length + ' record(s) found';
                renderModalRows(modalItems);
            })
            .catch(() => {
                tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:1.5rem; color:#dc2626;">Failed to load details.</td></tr>';
            });
    }

    function renderModalRows(list) {
        const tbody = document.getElementById('ldModalTbody');
        const countBadge = document.getElementById('ldModalCountBadge');
        countBadge.textContent = 'Showing ' + list.length + ' record(s)';

        if (!list.length) {
            tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:1.5rem; color:#64748b;">No records found for this selection.</td></tr>';
                   return;
        }

        tbody.innerHTML = list.map((item, idx) => {
            const tasks = Array.isArray(item.counsellor_tasks) && item.counsellor_tasks.length
                ? item.counsellor_tasks
                : [item.counsellor || {}];

            const tasksHtml = tasks.map(t => `
                <div class="ld-task-entry">
                    <span class="ld-stage-chip">${escapeHtml(t.stage_name || '-')}</span>
                    <div><strong>Remark:</strong> ${escapeHtml(t.remark || '-')}</div>
                    <div style="color:#64748b; font-size:0.72rem; margin-top:0.15rem;">
                        <strong>Call Person:</strong> ${escapeHtml(t.call_person || '-')} &bull;
                        <strong>Call Time:</strong> ${escapeHtml(t.call_time || '-')} &bull;
                        <strong>Duration:</strong> ${escapeHtml(t.call_duration || '-')}
                    </div>
                    <div style="color:#94a3b8; font-size:0.7rem;">
                        <strong>Logged At:</strong> ${escapeHtml(t.logged_at || '-')} &bull;
                        <strong>By:</strong> ${escapeHtml(t.logged_by || '-')}
                    </div>
                </div>
            `).join('');

            const secondColHtml = (currentModalMetric === 'allocated')
                ? `<td style="font-family:'JetBrains Mono',monospace; color:#334155;">${escapeHtml(item.allocated_at || '-')}</td>`
                : `<td style="font-weight:700; color:#0f172a;">${escapeHtml(item.name)}</td>`;

            return `<tr>
                <td>${idx + 1}</td>
                ${secondColHtml}
                <td style="font-family:'JetBrains Mono',monospace;">${escapeHtml(item.reg_no)}</td>
                <td style="font-family:'JetBrains Mono',monospace;">${escapeHtml(item.vsat_id)}</td>
                <td style="font-family:'JetBrains Mono',monospace;">${escapeHtml(item.mobile)}</td>
                <td>${escapeHtml(item.program)}</td>
                <td style="font-family:'JetBrains Mono',monospace;">${escapeHtml(item.coupon)}</td>
                <td class="ld-remark-box">${tasksHtml}</td>
            </tr>`;
        }).join('');
    }



    function filterModalRows() {
        const q = document.getElementById('ldModalSearch').value.trim().toLowerCase();
        if (!q) {
                       renderModalRows(modalItems);
            return;
        }
        const filtered = modalItems.filter(item => {
            const tasks = Array.isArray(item.counsellor_tasks) ? item.counsellor_tasks : [item.counsellor || {}];
            const taskText = tasks.map(t => [t.stage_name, t.remark, t.call_person, t.logged_by].join(' ')).join(' ');
            const hay = [
                item.name, item.allocated_at, item.reg_no, item.vsat_id, item.mobile, item.program, item.coupon, taskText
            ].join(' ').toLowerCase();
            return hay.includes(q);
        });
        renderModalRows(filtered);

    }

    function closeDrilldown() {
        document.getElementById('ldModalBackdrop').classList.remove('open');
    }
</script>
</body>
</html>

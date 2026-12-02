<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exams Slot Data - V-SAT Examination Schedule | VFSTR Vignan University</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="/images/vignan-logo.png">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">

    <!-- Shared Enterprise CRM Styles -->
    <link rel="stylesheet" href="/css/crm-dashboard.css">

    <style>
        .slot-pill-s1 {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            padding: 3px 8px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 0.76rem;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .slot-pill-s2 {
            background: #faf5ff;
            color: #7e22ce;
            border: 1px solid #e9d5ff;
            padding: 3px 8px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 0.76rem;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .status-badge-confirmed {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
            padding: 2px 8px;
            border-radius: 9999px;
            font-weight: 700;
            font-size: 0.72rem;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .filter-select {
            padding: 0.38rem 0.65rem;
            font-size: 0.78rem;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #ffffff;
            color: #1e293b;
            outline: none;
            cursor: pointer;
            height: 34px;
            font-family: inherit;
        }
        .filter-select:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 2px rgba(37,99,235,0.1);
        }
        .filter-field-label {
            font-size: 0.7rem;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            margin-bottom: 2px;
            display: block;
        }
        .filter-item {
            display: flex;
            flex-direction: column;
        }
        .btn-print-action {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.45rem 1rem;
            background: #0f2a4a;
            color: #ffffff;
            border: 1px solid #0f2a4a;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            height: 34px;
            transition: all 0.15s ease;
            box-shadow: 0 1px 2px rgba(15,42,74,0.15);
        }
        .btn-print-action:hover {
            background: #1e40af;
            border-color: #1e40af;
        }
        .btn-reset-action {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.45rem 0.85rem;
            background: #ffffff;
            color: #475569;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            height: 34px;
            transition: all 0.15s ease;
        }
        .btn-reset-action:hover {
            background: #f1f5f9;
            color: #0f172a;
        }

        @media (max-width: 768px) {
            .btn-header-action {
                display: none !important;
            }
            .metrics-compact-row {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 0.5rem !important;
            }
            .metrics-compact-row > div {
                padding: 0.35rem 0.65rem !important;
                height: auto !important;
                min-height: 38px !important;
            }
            .filter-panel {
                padding: 0.65rem 0.75rem !important;
            }
            .filter-separator {
                display: none !important;
            }
            .filter-item-search {
                width: 100% !important;
                flex: 1 1 100% !important;
            }
            #examSearchInput {
                width: 100% !important;
            }
        }
        @media (max-width: 480px) {
            .metrics-compact-row {
                grid-template-columns: 1fr 1fr !important;
            }
            .metrics-compact-row span:first-child {
                font-size: 0.68rem !important;
            }
            .metrics-compact-row span:last-child {
                font-size: 0.95rem !important;
            }
        }

        /* Proper Print Stylesheet */
        @media print {
            @page {
                size: A4 landscape;
                margin: 10mm 8mm;
            }
            body {
                background: #ffffff !important;
                color: #000000 !important;
                font-size: 9.5px !important;
            }
            .app-wrapper {
                display: block !important;
            }
            .crm-sidebar, 
            .top-bar, 
            .card-header-bar, 
            .filter-panel, 
            .no-print,
            .topbar-toggle-sidebar-btn {
                display: none !important;
            }
            .app-main {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }
            .main-body {
                padding: 0 !important;
            }
            .content-card {
                border: none !important;
                box-shadow: none !important;
            }
            .print-header-banner {
                display: block !important;
                margin-bottom: 12px;
                border-bottom: 2px solid #0F2A4A;
                padding-bottom: 8px;
            }
            .metrics-compact-row {
                display: flex !important;
                gap: 8px !important;
                margin-bottom: 10px !important;
            }
            .metrics-compact-row > div {
                border: 1px solid #cbd5e1 !important;
                padding: 3px 6px !important;
                flex: 1 !important;
                height: auto !important;
            }
            .crm-table {
                width: 100% !important;
                border-collapse: collapse !important;
                font-size: 9px !important;
            }
            .crm-table th, .crm-table td {
                border: 1px solid #cbd5e1 !important;
                padding: 3.5px 5px !important;
                color: #0f172a !important;
            }
            .crm-table th {
                background: #f1f5f9 !important;
                font-weight: 800 !important;
            }
        }
    </style>
</head>
<body>
<div class="app-wrapper">
    <!-- 1. LEFT SIDEBAR -->
    @include('layouts.crm-sidebar')

    <!-- 2. MAIN CONTENT AREA -->
    <div class="app-main">
        <!-- Top Navigation Header -->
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
                        <span class="breadcrumb-lead-full">Slot Data Ledger</span>
                        <span class="breadcrumb-lead-mobile">Slot Data</span>
                    </span>
                </div>
            </div>

            <div class="top-bar-right">
                <a href="{{ route('crm.stddata') }}" class="btn-header-action" title="Go to CRM Enquiries">
                    <span>👥 Student Data</span>
                </a>
                @include('layouts.role-switcher')
            </div>
        </header>

        <!-- Main Body -->
        <main class="main-body" style="padding: 1.25rem 1.75rem;">

            <!-- Print Only Header Banner -->
            <div class="print-header-banner" style="display: none;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="vertical-align: middle; width: 55px;">
                            <img src="/images/vignan-logo.png" style="height: 38px; display: block;" alt="Vignan's">
                        </td>
                        <td style="vertical-align: middle; padding-left: 10px;">
                            <div style="font-size: 15px; font-weight: 800; color: #0F2A4A; line-height: 1.2;">
                                VIGNAN'S FOUNDATION FOR SCIENCE, TECHNOLOGY &amp; RESEARCH (Deemed to be University)
                            </div>
                            <div style="font-size: 10.5px; font-weight: 700; color: #475569; margin-top: 2px;">
                                V-SAT Entrance Examination Schedule &amp; Slot Ledger &bull; Confirmed Candidates
                            </div>
                        </td>
                        <td style="vertical-align: middle; text-align: right; font-size: 9px; color: #64748b;">
                            Printed: {{ now()->format('d M Y, h:i A') }}
                        </td>
                    </tr>
                </table>
            </div>

            <!-- Metrics Bar: 4 compact 1-line boxes with NO logos -->
            <div class="metrics-compact-row" style="display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.65rem; margin-bottom: 0.85rem;">
                <!-- Card 1: Total Bookings -->
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.4rem 0.85rem; display: flex; align-items: center; justify-content: space-between; height: 38px; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
                    <span style="font-size: 0.74rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Bookings</span>
                    <span style="font-size: 1.1rem; font-weight: 800; color: #0f172a; font-family: 'JetBrains Mono', monospace;">{{ $totalBookings }}</span>
                </div>

                <!-- Card 2: Slot 1 (Morning) -->
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.4rem 0.85rem; display: flex; align-items: center; justify-content: space-between; height: 38px; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
                    <span style="font-size: 0.74rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Slot 1 (11 AM - 1 PM)</span>
                    <span style="font-size: 1.1rem; font-weight: 800; color: #1d4ed8; font-family: 'JetBrains Mono', monospace;">{{ $slot1Count }}</span>
                </div>

                <!-- Card 3: Slot 2 (Afternoon) -->
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.4rem 0.85rem; display: flex; align-items: center; justify-content: space-between; height: 38px; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
                    <span style="font-size: 0.74rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Slot 2 (2 PM - 4 PM)</span>
                    <span style="font-size: 1.1rem; font-weight: 800; color: #7e22ce; font-family: 'JetBrains Mono', monospace;">{{ $slot2Count }}</span>
                </div>

                <!-- Card 4: Confirmed Status -->
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.4rem 0.85rem; display: flex; align-items: center; justify-content: space-between; height: 38px; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
                    <span style="font-size: 0.74rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Confirmed Status</span>
                    <span style="font-size: 1.1rem; font-weight: 800; color: #047857; font-family: 'JetBrains Mono', monospace;">{{ $confirmedCount }}</span>
                </div>
            </div>

            <!-- Content Card: Exam Schedules Table -->
            <div class="content-card" style="background: #ffffff; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.03); overflow: visible;">
                
                <!-- Filter Panel: Year, Month, Dates (From/To), Slots (From/To), Search, Reset, Download Button (Single Line) -->
                <div class="card-header-bar filter-panel no-print" style="padding: 0.5rem 0.85rem; border-bottom: 1px solid #e2e8f0; background: #fafafa; overflow: visible; border-radius: 10px 10px 0 0;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.4rem; flex-wrap: wrap;">
                        
                        <!-- Filter Controls Left -->
                        <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                            <!-- 1. Year Filter -->
                            <div class="filter-item">
                                <select id="yearFilterSelect" class="filter-select" onchange="filterExamTable()" style="width: 82px; height: 30px; font-size: 0.75rem; padding: 0 0.35rem;" title="Year">
                                    <option value="">All Years</option>
                                    @foreach($distinctYears as $yr)
                                        <option value="{{ $yr }}">{{ $yr }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- 2. Month Filter -->
                            <div class="filter-item">
                                <select id="monthFilterSelect" class="filter-select" onchange="filterExamTable()" style="width: 90px; height: 30px; font-size: 0.75rem; padding: 0 0.35rem;" title="Month">
                                    <option value="">All Months</option>
                                    @foreach($monthsList as $num => $mName)
                                        <option value="{{ $num }}">{{ $mName }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- 3. Slot 1 & Slot 2 Checkboxes -->
                            <div class="filter-item">
                                <div style="display: flex; align-items: center; gap: 0.35rem; height: 30px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 0.4rem;" title="Filter by Slot">
                                    <label style="display: flex; align-items: center; gap: 3px; font-size: 0.73rem; font-weight: 700; color: #1d4ed8; cursor: pointer; margin: 0; white-space: nowrap;" title="11:00 AM - 1:00 PM">
                                        <input type="checkbox" id="chkSlot1" checked onchange="filterExamTable()" style="accent-color: #2563eb; width: 13px; height: 13px; cursor: pointer;">
                                        <span>Slot 1</span>
                                    </label>
                                    <label style="display: flex; align-items: center; gap: 3px; font-size: 0.73rem; font-weight: 700; color: #7e22ce; cursor: pointer; margin: 0; white-space: nowrap;" title="2:00 PM - 4:00 PM">
                                        <input type="checkbox" id="chkSlot2" checked onchange="filterExamTable()" style="accent-color: #7e22ce; width: 13px; height: 13px; cursor: pointer;">
                                        <span>Slot 2</span>
                                    </label>
                                </div>
                            </div>

                            <!-- 4. Inter Group Filter (Dropdown with Checkboxes) -->
                            <div class="filter-item" style="position: relative;">
                                <div class="group-dropdown-wrap" style="position: relative;">
                                    <button type="button" 
                                            id="btnGroupDropdown" 
                                            onclick="toggleGroupDropdown(event)" 
                                            class="filter-select" 
                                            style="width: 110px; height: 30px; font-size: 0.75rem; display: inline-flex; align-items: center; justify-content: space-between; gap: 4px; padding: 0 0.45rem; background: #ffffff; cursor: pointer; border: 1px solid #cbd5e1; border-radius: 6px;" title="Inter Group">
                                        <span id="groupDropdownLabel" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 82px;">All Groups</span>
                                        <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div id="groupDropdownMenu" style="display: none; position: absolute; top: calc(100% + 4px); left: 0; min-width: 175px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.12), 0 8px 10px -6px rgba(0,0,0,0.1); padding: 0.5rem; z-index: 100;">
                                        <label style="display: flex; align-items: center; gap: 7px; padding: 5px 6px; font-size: 0.76rem; font-weight: 700; color: #0f172a; cursor: pointer; border-bottom: 1px solid #e2e8f0; margin-bottom: 4px;">
                                            <input type="checkbox" id="chkGroupSelectAll" checked onchange="toggleAllGroups(this)" style="accent-color: #2563eb; width: 14px; height: 14px; cursor: pointer;">
                                            <span>Select All</span>
                                        </label>
                                        @foreach($distinctGroups ?? [] as $grp)
                                            <label style="display: flex; align-items: center; gap: 7px; padding: 4px 6px; font-size: 0.76rem; font-weight: 600; color: #334155; cursor: pointer; border-radius: 4px;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='transparent'">
                                                <input type="checkbox" class="chk-group-filter" value="{{ $grp }}" checked onchange="onGroupCheckboxChange()" style="accent-color: #2563eb; width: 14px; height: 14px; cursor: pointer;">
                                                <span>{{ $grp }}</span>
                                            </label>
                                        @endforeach
                                        <label style="display: flex; align-items: center; gap: 7px; padding: 4px 6px; font-size: 0.76rem; font-weight: 600; color: #64748b; cursor: pointer; border-radius: 4px;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='transparent'">
                                                <input type="checkbox" class="chk-group-filter" value="NA" checked onchange="onGroupCheckboxChange()" style="accent-color: #2563eb; width: 14px; height: 14px; cursor: pointer;">
                                                <span style="font-style: italic; color: #94a3b8;">NA / Unspecified</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Start Date -->
                            <div class="filter-item">
                                <input type="date" id="startDateInput" class="filter-select" onchange="filterExamTable()" style="width: 110px; height: 30px; font-size: 0.73rem; padding: 0 0.35rem;" title="Start Date">
                            </div>

                            <!-- End Date -->
                            <div class="filter-item">
                                <input type="date" id="endDateInput" class="filter-select" onchange="filterExamTable()" style="width: 110px; height: 30px; font-size: 0.73rem; padding: 0 0.35rem;" title="End Date">
                            </div>

                            <!-- Live Search Input -->
                            <div class="filter-item">
                                <input type="text"
                                       id="examSearchInput"
                                       placeholder="Name, phone, app #..."
                                       onkeyup="filterExamTable()"
                                       class="filter-select"
                                       style="width: 130px; height: 30px; font-size: 0.75rem; padding: 0 0.45rem;" title="Search">
                            </div>

                            <!-- Reset Button -->
                            <div class="filter-item">
                                <button type="button" onclick="resetExamFilters()" class="btn-reset-action" style="height: 30px; padding: 0 0.55rem; font-size: 0.75rem;" title="Clear all filters">
                                    <span>↺ Reset</span>
                                </button>
                            </div>
                        </div>

                        <!-- Right Actions: Count badge & Download Button -->
                        <div style="display: flex; align-items: center; gap: 0.35rem; flex-shrink: 0;">
                            <span class="filter-count-badge" id="examCountDisplay" style="height: 30px; display: inline-flex; align-items: center; font-size: 0.75rem; font-weight: 700; color: #1e40af; background: #eff6ff; border: 1px solid #bfdbfe; padding: 0 8px; border-radius: 6px; white-space: nowrap;">
                                Total: {{ $totalBookings }}
                            </span>
                            <button type="button" onclick="downloadExamSlotCsv()" class="btn-print-action" style="height: 30px; padding: 0 0.7rem; font-size: 0.75rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; white-space: nowrap;" title="Download filtered exam slot ledger data as CSV">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                    <polyline points="7 10 12 15 17 10"/>
                                    <line x1="12" y1="15" x2="12" y2="3"/>
                                </svg>
                                <span>Download</span>
                            </button>
                        </div>
                    </div>
                </div>

                <style>
                    .exam-top-scroll {
                        overflow-x: auto;
                        overflow-y: hidden;
                        width: 100%;
                        background: #f8fafc;
                        border-bottom: 1px solid #e2e8f0;
                        scrollbar-width: auto;
                        scrollbar-color: #64748b #e2e8f0;
                    }
                    .exam-table-scroll {
                        overflow: auto;
                        max-height: 68vh;
                        width: 100%;
                        position: relative;
                        border-radius: 0 0 10px 10px;
                        scrollbar-width: auto;
                        scrollbar-color: #64748b #e2e8f0;
                    }
                    .exam-top-scroll::-webkit-scrollbar,
                    .exam-table-scroll::-webkit-scrollbar {
                        height: 16px;
                        width: 14px;
                    }
                    .exam-top-scroll::-webkit-scrollbar-track,
                    .exam-table-scroll::-webkit-scrollbar-track {
                        background: #e2e8f0;
                        border-radius: 8px;
                    }
                    .exam-top-scroll::-webkit-scrollbar-thumb,
                    .exam-table-scroll::-webkit-scrollbar-thumb {
                        background: #64748b;
                        border-radius: 8px;
                        border: 3px solid #e2e8f0;
                    }
                    .exam-top-scroll::-webkit-scrollbar-thumb:hover,
                    .exam-table-scroll::-webkit-scrollbar-thumb:hover {
                        background: #334155;
                    }
                    #examScheduleTable thead th {
                        position: sticky;
                        top: 0;
                        z-index: 15;
                        background: #f8fafc;
                        box-shadow: inset 0 -2px 0 #e2e8f0;
                    }
                    #examScheduleTable th.sticky-app-col {
                        position: sticky;
                        left: 0;
                        top: 0;
                        z-index: 30;
                        background: #f8fafc;
                        border-right: 1px solid #e2e8f0;
                        box-shadow: 2px 0 6px rgba(15, 23, 42, 0.06);
                    }
                    #examScheduleTable td.sticky-app-col {
                        position: sticky;
                        left: 0;
                        z-index: 10;
                        background: #ffffff;
                        border-right: 1px solid #e2e8f0;
                        box-shadow: 2px 0 6px rgba(15, 23, 42, 0.04);
                    }
                    #examScheduleTable tbody tr:hover td.sticky-app-col {
                        background: #f8fafc;
                    }
                </style>

                <div id="examTopScroll" class="exam-top-scroll no-print" style="display: none;">
                    <div id="examTopScrollInner" style="height: 1px;"></div>
                </div>

                <!-- Table Content -->
                <div class="exam-table-scroll" id="examTableScroll">
                    <table class="crm-table" id="examScheduleTable" style="width: 100%; border-collapse: collapse; font-size: 0.83rem;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; text-align: left; color: #475569; font-weight: 700; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.03em;">
                                <th style="padding: 0.75rem 0.85rem; width: 45px; text-align: center;">#</th>
                                <th class="sticky-app-col" style="padding: 0.75rem 0.85rem; white-space: nowrap;">Application #</th>
                                <th style="padding: 0.75rem 0.85rem; white-space: nowrap;">Candidate Name</th>
                                <th style="padding: 0.75rem 0.85rem; white-space: nowrap;">Phone No</th>
                                <th style="padding: 0.75rem 0.85rem; white-space: nowrap;">CRM ID</th>
                                <th style="padding: 0.75rem 0.85rem; white-space: nowrap;">Program</th>
                                <th style="padding: 0.75rem 0.85rem; white-space: nowrap;">Branch</th>
                                <th style="padding: 0.75rem 0.85rem; white-space: nowrap; text-align: center;">Inter Group</th>
                                <th style="padding: 0.75rem 0.85rem; white-space: nowrap;">Scheduled Date</th>
                                <th style="padding: 0.75rem 0.85rem; white-space: nowrap;">Exam Slot</th>
                                <th style="padding: 0.75rem 0.85rem; white-space: nowrap;">Timing</th>
                                <th style="padding: 0.75rem 0.85rem; white-space: nowrap; text-align: center;">Status</th>
                                <th style="padding: 0.75rem 0.85rem; white-space: nowrap;">Booking Details</th>
                                <th class="no-print" style="padding: 0.75rem 0.85rem; white-space: nowrap; text-align: center;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($schedules as $index => $row)
                                @php
                                    $student = $row->student;
                                    $candidateName = $student?->name ?: 'Candidate #' . $row->applino;
                                    $progObj = $student?->program;
                                    $branchObj = $student?->branch;
                                    $progTitle = $progObj ? ($progObj->program_short_name ?: $progObj->program_name) : ($student?->programlevel ?: 'Undergraduate');
                                    $branchTitle = $branchObj ? ($branchObj->branch_short_name ?: $branchObj->branch_name) : '';
                                    
                                    $pu2Group = trim((string)($student?->academicDetails?->pu2_group ?? ''));
                                    $pu2GroupDisplay = !empty($pu2Group) ? $pu2Group : 'NA';
                                    
                                    $dt = !empty($row->examdate) ? \Carbon\Carbon::parse($row->examdate) : null;
                                    $dateFormatted = $dt ? $dt->format('d M Y') : 'N/A';
                                    $dateRaw = $dt ? $dt->format('Y-m-d') : '';
                                    $yearRaw = $dt ? $dt->format('Y') : '';
                                    $monthRaw = $dt ? $dt->format('m') : '';
                                    
                                    $slotStr = trim((string) $row->exam_slot);
                                    $isS1 = str_contains(strtoupper($slotStr), 'S1') || str_contains(strtoupper($slotStr), 'SLOT 1') || str_contains($slotStr, '11');
                                    $isS2 = str_contains(strtoupper($slotStr), 'S2') || str_contains(strtoupper($slotStr), 'SLOT 2') || str_contains($slotStr, '2:00') || str_contains($slotStr, '2 PM');
                                    $slotCode = $isS1 ? 'S1' : ($isS2 ? 'S2' : 'OTHER');

                                    $slotLabel = $isS1 ? 'Slot 1' : ($isS2 ? 'Slot 2' : ($slotStr !== '' ? $slotStr : 'Assigned'));
                                    $slotTiming = '';
                                    if (preg_match('/\(([^)]+)\)/', $slotStr, $tm)) {
                                        $slotTiming = trim($tm[1]);
                                        if (!$isS1 && !$isS2) {
                                            $slotLabel = trim(preg_replace('/\s*\([^)]+\)/', '', $slotStr)) ?: $slotLabel;
                                        }
                                    } elseif ($isS1) {
                                        $slotTiming = '11:00 AM - 1:00 PM';
                                    } elseif ($isS2) {
                                        $slotTiming = '2:00 PM - 4:00 PM';
                                    } else {
                                        $slotTiming = '-';
                                    }
                                    
                                    $isConfirmed = (int) $row->exam_status === 1 || empty($row->exam_status);
                                    
                                    $logTimeFormatted = !empty($row->logdatetime) ? \Carbon\Carbon::parse($row->logdatetime)->format('d M Y, h:i A') : 'Recorded';
                                @endphp
                                <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s ease;"
                                    data-name="{{ strtolower($candidateName) }}"
                                    data-appli="{{ strtolower((string)$row->applino) }}"
                                    data-phone="{{ strtolower((string)$row->phoneno) }}"
                                    data-crmid="{{ strtolower((string)$row->crmid) }}"
                                    data-prog="{{ strtolower($progTitle) }}"
                                    data-branch="{{ strtolower($branchTitle) }}"
                                    data-group="{{ strtolower($pu2GroupDisplay) }}"
                                    data-date="{{ $dateRaw }}"
                                    data-year="{{ $yearRaw }}"
                                    data-month="{{ $monthRaw }}"
                                    data-slot="{{ $slotCode }}">
                                    
                                    <!-- Index -->
                                    <td style="padding: 0.75rem 0.85rem; text-align: center; color: #94a3b8; font-weight: 600;">
                                        {{ $index + 1 }}
                                    </td>

                                    <!-- Application No -->
                                    <td class="sticky-app-col" style="padding: 0.75rem 0.85rem; font-weight: 800; color: #0f172a; white-space: nowrap;">
                                        <a href="{{ route('application.show', ['id' => $row->applino]) }}" target="_blank" style="color: #2563eb; text-decoration: none;" title="Open Candidate Dossier">
                                            {{ $row->applino }}
                                        </a>
                                    </td>

                                    <!-- Candidate Name -->
                                    <td style="padding: 0.75rem 0.85rem; font-weight: 700; color: #1e293b; white-space: nowrap;">
                                        {{ $candidateName }}
                                    </td>

                                    <!-- Phone Number -->
                                    <td style="padding: 0.75rem 0.85rem; color: #334155; font-family: 'JetBrains Mono', monospace; font-size: 0.82rem; white-space: nowrap;">
                                        {{ $row->phoneno ?: 'N/A' }}
                                    </td>

                                    <!-- CRM ID -->
                                    <td style="padding: 0.75rem 0.85rem; white-space: nowrap;">
                                        <span style="display: inline-block; background: #f8fafc; border: 1px solid #e2e8f0; color: #0f172a; font-family: 'JetBrains Mono', monospace; font-size: 0.76rem; font-weight: 700; padding: 2px 7px; border-radius: 4px;">
                                            {{ $row->crmid ?: ('V-SAT-' . substr((string)$row->applino, -4)) }}
                                        </span>
                                    </td>

                                    <!-- Program -->
                                    <td style="padding: 0.75rem 0.85rem; white-space: nowrap; font-weight: 700; color: #0f172a;">
                                        {{ $progTitle }}
                                    </td>

                                    <!-- Branch -->
                                    <td style="padding: 0.75rem 0.85rem; white-space: nowrap; color: #334155; font-weight: 600;">
                                        {{ $branchTitle ?: 'N/A' }}
                                    </td>

                                    <!-- Inter / PU-2 Group -->
                                    <td style="padding: 0.75rem 0.85rem; white-space: nowrap; text-align: center;">
                                        @if($pu2GroupDisplay !== 'NA')
                                            <span style="display: inline-block; background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; font-family: 'JetBrains Mono', monospace; font-size: 0.76rem; font-weight: 800; padding: 2px 8px; border-radius: 6px;">
                                                {{ $pu2GroupDisplay }}
                                            </span>
                                        @else
                                            <span style="display: inline-block; background: #f1f5f9; color: #94a3b8; border: 1px solid #e2e8f0; font-size: 0.74rem; font-weight: 600; padding: 2px 7px; border-radius: 6px;">
                                                NA
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Exam Date -->
                                    <td style="padding: 0.75rem 0.85rem; white-space: nowrap;">
                                        <div style="font-weight: 700; color: #0f172a;">
                                            {{ $dateFormatted }}
                                        </div>
                                    </td>

                                    <!-- Exam Slot -->
                                    <td style="padding: 0.75rem 0.85rem; white-space: nowrap;">
                                        @if($isS1)
                                            <span class="slot-pill-s1">
                                                <span>{{ $slotLabel }}</span>
                                            </span>
                                        @elseif($isS2)
                                            <span class="slot-pill-s2">
                                                <span>{{ $slotLabel }}</span>
                                            </span>
                                        @else
                                            <span style="background: #f1f5f9; color: #334155; padding: 3px 8px; border-radius: 6px; font-weight: 600; font-size: 0.76rem;">
                                                {{ $slotLabel }}
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Timing -->
                                    <td style="padding: 0.75rem 0.85rem; white-space: nowrap; font-family: 'JetBrains Mono', monospace; font-size: 0.78rem; font-weight: 600; color: #334155;">
                                        {{ $slotTiming }}
                                    </td>

                                    <!-- Status -->
                                    <td style="padding: 0.75rem 0.85rem; text-align: center; white-space: nowrap;">
                                        @if($isConfirmed)
                                            <span class="status-badge-confirmed">
                                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="display: inline-block; vertical-align: middle;"><polyline points="20 6 9 17 4 12"/></svg>
                                                Confirmed
                                            </span>
                                        @else
                                            <span style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a; padding: 2px 8px; border-radius: 9999px; font-size: 0.72rem; font-weight: 700;">
                                                Pending
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Booking Details (Timestamp + IP) -->
                                    <td style="padding: 0.75rem 0.85rem; white-space: nowrap; font-size: 0.76rem; color: #64748b;">
                                        <div>{{ $logTimeFormatted }}</div>
                                        <div style="font-family: monospace; color: #94a3b8; font-size: 0.72rem;">IP: {{ $row->ipaddress ?: '127.0.0.1' }}</div>
                                    </td>

                                    <!-- Action -->
                                    <td class="no-print" style="padding: 0.75rem 0.85rem; text-align: center; white-space: nowrap;">
                                        <a href="{{ route('application.show', ['id' => $row->applino]) }}" target="_blank" class="btn-table-action" style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.74rem; font-weight: 700; color: #1e40af; background: #eff6ff; border: 1px solid #bfdbfe; padding: 4px 10px; border-radius: 6px; text-decoration: none;">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <span>View Form</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="14" style="text-align: center; padding: 3rem 1rem; color: #64748b;">
                                        <div style="font-size: 1rem; font-weight: 700; color: #1e293b;">No Exam Slot Bookings Found</div>
                                        <p style="font-size: 0.82rem; margin: 0.25rem 0 0;">Candidates who complete Stage 5 slot booking will automatically appear in this ledger.</p>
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

<!-- Dynamic Filter & Print Script -->
<script>
    function toggleGroupDropdown(e) {
        if (e) e.stopPropagation();
        const menu = document.getElementById('groupDropdownMenu');
        if (!menu) return;
        const isHidden = menu.style.display === 'none' || !menu.style.display;
        menu.style.display = isHidden ? 'block' : 'none';
    }

    document.addEventListener('click', function(e) {
        const menu = document.getElementById('groupDropdownMenu');
        const btn = document.getElementById('btnGroupDropdown');
        if (menu && menu.style.display === 'block') {
            if (!menu.contains(e.target) && !btn?.contains(e.target)) {
                menu.style.display = 'none';
            }
        }
    });

    function toggleAllGroups(masterChk) {
        const chks = document.querySelectorAll('.chk-group-filter');
        chks.forEach(function(c) {
            c.checked = masterChk.checked;
        });
        updateGroupDropdownLabel();
        filterExamTable();
    }

    function onGroupCheckboxChange() {
        const chks = Array.from(document.querySelectorAll('.chk-group-filter'));
        const checkedCount = chks.filter(c => c.checked).length;
        const masterChk = document.getElementById('chkGroupSelectAll');
        if (masterChk) {
            masterChk.checked = (checkedCount === chks.length);
            masterChk.indeterminate = (checkedCount > 0 && checkedCount < chks.length);
        }
        updateGroupDropdownLabel();
        filterExamTable();
    }

    function updateGroupDropdownLabel() {
        const chks = Array.from(document.querySelectorAll('.chk-group-filter'));
        const checked = chks.filter(c => c.checked);
        const label = document.getElementById('groupDropdownLabel');
        if (!label) return;

        if (checked.length === chks.length) {
            label.textContent = 'All Groups';
        } else if (checked.length === 0) {
            label.textContent = 'None Selected';
        } else if (checked.length === 1) {
            label.textContent = checked[0].value;
        } else {
            label.textContent = checked.length + ' Selected';
        }
    }

    function filterExamTable() {
        const query = (document.getElementById('examSearchInput')?.value || '').toLowerCase().trim();
        const year = document.getElementById('yearFilterSelect')?.value || '';
        const month = document.getElementById('monthFilterSelect')?.value || '';
        const startDate = document.getElementById('startDateInput')?.value || '';
        const endDate = document.getElementById('endDateInput')?.value || '';
        const chkS1 = document.getElementById('chkSlot1')?.checked ?? false;
        const chkS2 = document.getElementById('chkSlot2')?.checked ?? false;

        const selectedGroupChks = Array.from(document.querySelectorAll('.chk-group-filter:checked'));
        const selectedGroups = selectedGroupChks.map(c => c.value.toLowerCase());

        const table = document.getElementById('examScheduleTable');
        const rows = table.querySelectorAll('tbody tr');
        let visibleCount = 0;

        rows.forEach(function(row) {
            // Check if it's the empty placeholder row
            if (row.children.length === 1 && row.children[0].colSpan > 1) {
                return;
            }

            const rowName = row.getAttribute('data-name') || '';
            const rowAppli = row.getAttribute('data-appli') || '';
            const rowPhone = row.getAttribute('data-phone') || '';
            const rowCrmid = row.getAttribute('data-crmid') || '';
            const rowProg = row.getAttribute('data-prog') || '';
            const rowBranch = row.getAttribute('data-branch') || '';
            const rowGroup = (row.getAttribute('data-group') || 'na').toLowerCase();
            const rowDate = row.getAttribute('data-date') || '';
            const rowYear = row.getAttribute('data-year') || '';
            const rowMonth = row.getAttribute('data-month') || '';
            const rowSlot = row.getAttribute('data-slot') || '';

            // Search query matches
            let matchesQuery = !query || 
                rowName.includes(query) || 
                rowAppli.includes(query) || 
                rowPhone.includes(query) || 
                rowCrmid.includes(query) ||
                rowProg.includes(query) ||
                rowBranch.includes(query) ||
                rowGroup.includes(query);

            // Year match
            let matchesYear = !year || rowYear === year;

            // Month match
            let matchesMonth = !month || rowMonth === month;

            // Date Range Match (Start Date & End Date)
            let matchesStartDate = !startDate || (rowDate && rowDate >= startDate);
            let matchesEndDate = !endDate || (rowDate && rowDate <= endDate);

            // Slot Checkboxes Match
            let matchesSlot = true;
            if (chkS1 && !chkS2) {
                matchesSlot = (rowSlot === 'S1');
            } else if (!chkS1 && chkS2) {
                matchesSlot = (rowSlot === 'S2');
            } else if (!chkS1 && !chkS2) {
                matchesSlot = false; // Neither slot checked
            } else {
                matchesSlot = true; // Both checked -> all slots
            }

            // Inter Group Checkboxes Match
            let matchesGroup = selectedGroups.includes(rowGroup);

            if (matchesQuery && matchesYear && matchesMonth && matchesStartDate && matchesEndDate && matchesSlot && matchesGroup) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const countBadge = document.getElementById('examCountDisplay');
        if (countBadge) {
            countBadge.textContent = 'Showing: ' + visibleCount;
        }
    }

    function resetExamFilters() {
        const ids = ['examSearchInput', 'yearFilterSelect', 'monthFilterSelect', 'startDateInput', 'endDateInput'];
        ids.forEach(function(id) {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });
        const chk1 = document.getElementById('chkSlot1');
        const chk2 = document.getElementById('chkSlot2');
        if (chk1) chk1.checked = true;
        if (chk2) chk2.checked = true;

        const groupChks = document.querySelectorAll('.chk-group-filter');
        groupChks.forEach(c => c.checked = true);
        const masterChk = document.getElementById('chkGroupSelectAll');
        if (masterChk) {
            masterChk.checked = true;
            masterChk.indeterminate = false;
        }
        updateGroupDropdownLabel();

        filterExamTable();
    }

    function downloadExamSlotCsv() {
        const table = document.getElementById('examScheduleTable');
        if (!table) return;

        const headers = ['S.No', 'Application No', 'Candidate Name', 'Phone No', 'CRM ID', 'Program', 'Branch', 'Inter Group', 'Scheduled Date', 'Exam Slot', 'Timing', 'Status', 'Booking Details'];
        const rows = [];
        
        const trs = table.querySelectorAll('tbody tr');
        let index = 1;
        trs.forEach(function(tr) {
            if (tr.style.display !== 'none' && !tr.querySelector('td[colspan]')) {
                const cells = tr.querySelectorAll('td');
                if (cells.length >= 13) {
                    const appNo = cells[1].innerText.replace(/^[#\s]+/, '').trim();
                    const name = cells[2].innerText.replace(/\s+/g, ' ').trim();
                    const phone = cells[3].innerText.replace(/\s+/g, ' ').trim();
                    const crmId = cells[4].innerText.replace(/\s+/g, ' ').trim();
                    const prog = cells[5].innerText.replace(/\s+/g, ' ').trim();
                    const branch = cells[6].innerText.replace(/\s+/g, ' ').trim();
                    const interGroup = cells[7].innerText.replace(/\s+/g, ' ').trim();
                    const schedDate = cells[8].innerText.replace(/\s+/g, ' ').trim();
                    const examSlot = cells[9].innerText
                        .replace(/[🌅☀️\u{1F300}-\u{1F9FF}\u{2600}-\u{26FF}\u{2700}-\u{27BF}]/gu, '')
                        .replace(/\s+/g, ' ')
                        .trim();
                    const examTiming = cells[10].innerText.replace(/\s+/g, ' ').trim();
                    const status = cells[11].innerText
                        .replace(/[✓✔\u{2705}\u{2713}\u{2714}]/gu, '')
                        .replace(/\s+/g, ' ')
                        .trim();
                    const bookingDetails = cells[12].innerText.replace(/\s+/g, ' ').trim();

                    rows.push([
                        index++,
                        appNo,
                        name,
                        phone,
                        crmId,
                        prog,
                        branch,
                        interGroup,
                        schedDate,
                        examSlot,
                        examTiming,
                        status,
                        bookingDetails
                    ]);
                }
            }
        });

        if (rows.length === 0) {
            alert('No exam slot records available to download for the selected filters.');
            return;
        }

        let csvContent = "\uFEFF";
        csvContent += headers.map(h => `"${(h || '').toString().replace(/"/g, '""')}"`).join(",") + "\r\n";
        rows.forEach(r => {
            csvContent += r.map(c => `"${(c ?? '').toString().replace(/"/g, '""')}"`).join(",") + "\r\n";
        });

        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement("a");
        const today = new Date().toISOString().slice(0, 10);
        link.setAttribute("href", URL.createObjectURL(blob));
        link.setAttribute("download", `VSAT_Exam_Slot_Bookings_${today}.csv`);
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    // Dual Horizontal Scrollbar Sync (Top + Bottom) for Exam Schedule Table
    (function() {
        const topScroll = document.getElementById('examTopScroll');
        const topInner = document.getElementById('examTopScrollInner');
        const tableScroll = document.getElementById('examTableScroll');
        const tableEl = document.getElementById('examScheduleTable');

        if (!topScroll || !topInner || !tableScroll || !tableEl) return;

        const syncWidth = function() {
            const width = tableEl.scrollWidth;
            topInner.style.width = width + 'px';
            topScroll.style.display = width > tableScroll.clientWidth ? 'block' : 'none';
        };

        let activeDriver = null;
        let driverTimer = null;
        const lockDriver = function(name) {
            activeDriver = name;
            if (driverTimer) clearTimeout(driverTimer);
            driverTimer = setTimeout(function() { activeDriver = null; }, 180);
        };

        ['pointerdown', 'mousedown', 'touchstart', 'wheel', 'keydown'].forEach(function(evt) {
            topScroll.addEventListener(evt, function() { lockDriver('top'); }, { passive: true });
            tableScroll.addEventListener(evt, function() { lockDriver('table'); }, { passive: true });
        });

        topScroll.onscroll = function() {
            if (activeDriver && activeDriver !== 'top') return;
            lockDriver('top');
            const target = Math.round(topScroll.scrollLeft);
            if (Math.abs(tableScroll.scrollLeft - target) >= 2) {
                tableScroll.scrollLeft = target;
            }
        };

        tableScroll.onscroll = function() {
            if (activeDriver && activeDriver !== 'table') return;
            lockDriver('table');
            const target = Math.round(tableScroll.scrollLeft);
            if (Math.abs(topScroll.scrollLeft - target) >= 2) {
                topScroll.scrollLeft = target;
            }
        };

        syncWidth();
        if (typeof ResizeObserver !== 'undefined') {
            const ro = new ResizeObserver(syncWidth);
            ro.observe(tableScroll);
            ro.observe(tableEl);
        } else {
            window.addEventListener('resize', syncWidth);
        }
    })();
</script>
</body>
</html>

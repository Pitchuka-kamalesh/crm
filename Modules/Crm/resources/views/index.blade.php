<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $roleName }} - Leads & Admission Counseling Portal | VFSTR Vignan University</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="/images/vignan-logo.png">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">

    <!-- Shared Enterprise CRM Styles -->
    <link rel="stylesheet" href="/css/crm-dashboard.css">

    <style>
        :root {
            --brand-primary: #1e40af;
            --brand-accent: #3b82f6;
            --surface-bg: #f8fafc;
            --card-border: #e2e8f0;
            --text-heading: #0f172a;
            --text-body: #334155;
            --text-muted: #64748b;
        }

        /* Metric KPI Cards (Single Row - Small Compact Squares) */
        .telecaller-stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.85rem;
            margin-bottom: 1.25rem;
        }

        @media (max-width: 900px) {
            .telecaller-stats-row {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 500px) {
            .telecaller-stats-row {
                grid-template-columns: 1fr;
            }
        }

        .stat-card-modern {
            background: #ffffff;
            border: 1px solid var(--card-border);
            border-radius: 0.65rem;
            padding: 0.85rem 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
            transition: all 0.2s ease;
        }

        .stat-card-modern:hover {
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.05);
            border-color: #cbd5e1;
        }

        .stat-meta {
            display: flex;
            flex-direction: column;
            gap: 0.15rem;
        }

        .stat-title {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
        }

        .stat-number {
            font-size: 1.35rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.1;
        }

        .stat-caption {
            font-size: 0.68rem;
            color: #10b981;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.2rem;
            white-space: nowrap;
        }

        .stat-icon-disc {
            width: 36px;
            height: 36px;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #475569;
            flex-shrink: 0;
        }

        .stat-icon-blue { background: #eff6ff; border-color: #dbeafe; color: #2563eb; }
        .stat-icon-green { background: #f0fdf4; border-color: #dcfce7; color: #16a34a; }
        .stat-icon-amber { background: #fffbeb; border-color: #fef3c7; color: #d97706; }
        .stat-icon-purple { background: #faf5ff; border-color: #f3e8ff; color: #9333ea; }

        .main-body {
            padding: 0.9rem 1.15rem !important;
        }

        /* Portal Table Card */
        .portal-card-shell {
            background: #ffffff;
            border: 1px solid var(--card-border);
            border-radius: 0.75rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            overflow: hidden;
        }

        .portal-card-topbar {
            padding: 0.65rem 0.95rem;
            border-bottom: 1px solid var(--card-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.65rem;
            background: #ffffff;
        }

        .filter-nav-pills {
            display: flex;
            gap: 0.35rem;
            flex-wrap: wrap;
        }

        .filter-nav-pill {
            padding: 0.4rem 0.85rem;
            border-radius: 0.5rem;
            font-size: 0.78rem;
            font-weight: 600;
            color: #64748b;
            text-decoration: none;
            border: 1px solid transparent;
            transition: all 0.15s ease;
        }

        .filter-nav-pill:hover {
            color: #0f172a;
            background: #f1f5f9;
        }

        .filter-nav-pill.is-active {
            color: var(--theme-accent, #1d4ed8);
            background: var(--theme-accent-light, #eff6ff);
            border-color: var(--theme-accent, #bfdbfe);
            font-weight: 700;
        }

        /* Clean Table */
        .tele-table {
            width: 100%;
            min-width: 860px;
            border-collapse: collapse;
            font-size: 0.84rem;
            text-align: left;
        }

        .tele-table th {
            background: #f8fafc;
            padding: 0.55rem 0.85rem;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            border-bottom: 1px solid var(--card-border);
            white-space: nowrap;
        }

        .tele-table td {
            padding: 0.55rem 0.85rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: var(--text-body);
            white-space: nowrap;
        }

        @media (max-width: 640px) {
            .portal-card-topbar {
                padding: 0.55rem 0.75rem !important;
            }
            .portal-card-topbar > div {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 0.5rem !important;
            }
            .leads-dir-toolbar {
                width: 100% !important;
                display: flex !important;
                flex-wrap: nowrap !important;
                align-items: center !important;
                gap: 0.35rem !important;
            }
            .leads-search-wrapper {
                flex: 1 1 auto !important;
                min-width: 0 !important;
            }
            .leads-search-wrapper input {
                width: 100% !important;
                min-width: 110px !important;
            }
            #btnResetFilters {
                flex-shrink: 0 !important;
                padding: 0.4rem 0.55rem !important;
            }
            .leads-size-wrapper {
                flex-shrink: 0 !important;
            }
        }

        .tele-table tbody tr:hover {
            background: #f8fafc;
        }

        /* Allotted Leads Dual Scrollbar (Top + Bottom) & Fixed Sticky Phone Number Column */
        .allotted-top-scroll {
            overflow-x: auto;
            overflow-y: hidden;
            width: 100%;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            scrollbar-width: auto;
            scrollbar-color: #64748b #e2e8f0;
        }

        .allotted-table-scroll {
            overflow-x: auto;
            width: 100%;
            position: relative;
            scrollbar-width: auto;
            scrollbar-color: #64748b #e2e8f0;
        }

        .allotted-top-scroll::-webkit-scrollbar,
        .allotted-table-scroll::-webkit-scrollbar {
            height: 16px;
        }

        .allotted-top-scroll::-webkit-scrollbar-track,
        .allotted-table-scroll::-webkit-scrollbar-track {
            background: #e2e8f0;
            border-radius: 8px;
        }

        .allotted-top-scroll::-webkit-scrollbar-thumb,
        .allotted-table-scroll::-webkit-scrollbar-thumb {
            background: #64748b;
            border-radius: 8px;
            border: 3px solid #e2e8f0;
        }

        .allotted-top-scroll::-webkit-scrollbar-thumb:hover,
        .allotted-table-scroll::-webkit-scrollbar-thumb:hover {
            background: #334155;
        }

        #allottedLeadsTable {
            border-collapse: separate;
            border-spacing: 0;
            min-width: 1280px;
        }

        #allottedLeadsTable th.sticky-phone-col,
        #allottedLeadsTable td.sticky-phone-col {
            position: sticky;
            left: 0;
            border-right: 1px solid #e2e8f0;
            box-shadow: 4px 0 8px -4px rgba(15, 23, 42, 0.12);
        }

        #allottedLeadsTable th.sticky-phone-col {
            z-index: 4;
            background: #f8fafc;
        }

        #allottedLeadsTable td.sticky-phone-col {
            z-index: 2;
            background: #ffffff;
        }

        #allottedLeadsTable tbody tr:hover td.sticky-phone-col {
            background: #f8fafc;
        }

        .candidate-title {
            font-weight: 700;
            color: var(--text-heading);
            font-size: 0.88rem;
        }

        .candidate-sub {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.72rem;
            color: var(--text-muted);
            margin-top: 0.15rem;
        }

        /* Progress Pill */
        .stage-meter-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.28rem 0.65rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }

        .stage-meter-badge.is-completed-full {
            background: #f0fdf4;
            color: #166534;
            border-color: #bbf7d0;
        }

        /* Pagination Bar */
        .tele-pagination-bar {
            padding: 1rem 1.4rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-top: 1px solid var(--card-border);
            background: #ffffff;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .tele-pagination-meta {
            font-size: 0.8rem;
            color: #64748b;
        }

        .tele-pagination-links .pagination {
            display: flex;
            gap: 0.3rem;
            list-style: none;
            margin: 0;
            padding: 0;
            align-items: center;
        }

        .tele-pagination-links .page-item .page-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 32px;
            height: 32px;
            padding: 0 0.5rem;
            font-size: 0.8rem;
            font-weight: 600;
            color: #334155;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.4rem;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .tele-pagination-links .page-item.active .page-link {
            background: var(--theme-accent, #2563eb) !important;
            color: #ffffff !important;
            border-color: var(--theme-accent, #2563eb) !important;
            font-weight: 700;
        }

        .tele-pagination-links .page-item.disabled .page-link {
            opacity: 0.5;
            cursor: not-allowed;
            background: #f8fafc;
        }

        .tele-pagination-links .page-item:not(.active):not(.disabled) .page-link:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
            color: #0f172a;
        }

        /* Loading indicator for live search */
        .live-search-spinner {
            display: none;
            position: absolute;
            right: 10px;
            width: 14px;
            height: 14px;
            border: 2px solid #e2e8f0;
            border-top: 2px solid #2563eb;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* ==========================================================================
           LEADS INCHARGE TELECALLER & STEP ALLOCATION COMMAND CARD (CLEAN MODERN UI)
           ========================================================================== */
        .btn-bucket-preset {
            padding: 0.35rem 0.75rem;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 700;
            color: #334155;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-bucket-preset:hover {
            background: #e0e7ff;
            border-color: #a5b4fc;
            color: #4338ca;
        }
        .btn-bucket-preset.btn-bucket-fill {
            background: #ecfdf5;
            border-color: #a7f3d0;
            color: #047857;
        }
        .btn-bucket-preset.btn-bucket-fill:hover {
            background: #d1fae5;
            border-color: #6ee7b7;
            color: #065f46;
        }
        .allocation-command-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.65rem 0.95rem;
            margin-bottom: 0.65rem;
            box-shadow: 0 2px 8px -2px rgba(15, 23, 42, 0.04);
            transition: all 0.2s ease;
            overflow: visible !important;
        }

        .allocation-single-row {
            display: flex;
            align-items: flex-end;
            gap: 0.75rem;
            width: 100%;
            flex-wrap: nowrap;
        }

        .incharge-action-btn-group {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            flex-shrink: 0;
            white-space: nowrap;
        }

        .incharge-header-wrap {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.15rem;
            gap: 1rem;
            padding-bottom: 0.85rem;
            border-bottom: 1px solid #f1f5f9;
        }

        .incharge-brand-box {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            flex: 1;
        }

        .incharge-icon-emblem {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            border: 1.5px solid #a7f3d0;
            color: #059669;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(16, 185, 129, 0.12);
        }

        .incharge-title-text {
            font-size: 1rem;
            font-weight: 800;
            color: #0f172a;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            letter-spacing: -0.01em;
        }

        .incharge-sub-text {
            font-size: 0.76rem;
            color: #64748b;
            margin: 0.2rem 0 0 0;
            line-height: 1.4;
        }

        .incharge-sub-text code {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.72rem;
            background: #f1f5f9;
            color: #475569;
            padding: 0.1rem 0.45rem;
            border-radius: 4px;
            border: 1px solid #e2e8f0;
        }

        .incharge-selection-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.45rem 1rem;
            border-radius: 9999px;
            font-size: 0.78rem;
            font-weight: 700;
            background: #f8fafc;
            color: #64748b;
            border: 1.5px solid #e2e8f0;
            white-space: nowrap;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }

        .incharge-selection-badge.has-selected {
            background: #eff6ff;
            color: #1d4ed8;
            border-color: #93c5fd;
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.14);
        }

        .incharge-badge-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #94a3b8;
            display: inline-block;
            transition: all 0.2s ease;
        }

        .incharge-selection-badge.has-selected .incharge-badge-dot {
            background: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
        }

        /* 2-Row Form Grid */
        .incharge-controls-grid {
            display: grid;
            grid-template-columns: 1.35fr 1fr 1.35fr;
            gap: 1.15rem;
            margin-bottom: 1.15rem;
        }

        @media (max-width: 1024px) {
            .incharge-controls-grid {
                grid-template-columns: 1fr;
                gap: 0.85rem;
            }
        }

        .incharge-action-row {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 1.15rem;
            align-items: flex-end;
        }

        @media (max-width: 768px) {
            .incharge-action-row {
                grid-template-columns: 1fr;
                gap: 0.85rem;
            }
            .incharge-action-row button {
                width: 100%;
            }
        }

        .incharge-field-group {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }

        .incharge-label {
            font-size: 0.77rem;
            font-weight: 700;
            color: #334155;
            letter-spacing: 0.01em;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .incharge-label .required-dot {
            color: #ef4444;
            font-weight: 800;
            margin-left: 2px;
        }

        .incharge-control-shell {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
        }

        .incharge-control-shell .input-icon-left {
            position: absolute;
            left: 12px;
            color: #94a3b8;
            pointer-events: none;
            display: flex;
            align-items: center;
        }

        .incharge-select,
        .incharge-input {
            width: 100%;
            height: 42px;
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            padding: 0 0.85rem 0 2.35rem;
            font-size: 0.84rem;
            font-weight: 600;
            color: #0f172a;
            outline: none;
            transition: all 0.2s ease;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        }

        .incharge-input-no-icon {
            padding-left: 0.85rem !important;
        }

        .incharge-select:hover,
        .incharge-input:hover {
            border-color: #94a3b8;
        }

        .incharge-select:focus,
        .incharge-input:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.18);
            background: #ffffff;
        }

        .incharge-btn-submit {
            height: 42px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #ffffff;
            border: none;
            border-radius: 8px;
            padding: 0 1.6rem;
            font-size: 0.86rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.55rem;
            box-shadow: 0 3px 10px rgba(16, 185, 129, 0.28);
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .incharge-btn-submit:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            box-shadow: 0 5px 14px rgba(16, 185, 129, 0.38);
            transform: translateY(-1px);
        }

        .incharge-btn-submit:active {
            transform: translateY(0);
        }

        /* Dark Mode Support for Incharge Card */
        [data-theme-mode="dark"] .allocation-command-card {
            background: #131d31;
            border-color: #1e293b;
            box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.35);
        }
        [data-theme-mode="dark"] .incharge-header-wrap {
            border-color: #1e293b;
        }
        [data-theme-mode="dark"] .incharge-title-text {
            color: #f8fafc;
        }
        [data-theme-mode="dark"] .incharge-sub-text {
            color: #94a3b8;
        }
        [data-theme-mode="dark"] .incharge-sub-text code {
            background: #1e293b;
            color: #cbd5e1;
            border-color: #334155;
        }
        [data-theme-mode="dark"] .incharge-label {
            color: #cbd5e1;
        }
        [data-theme-mode="dark"] .incharge-select,
        [data-theme-mode="dark"] .incharge-input {
            background: #1a253c;
            border-color: #334155;
            color: #f1f5f9;
        }
        [data-theme-mode="dark"] .incharge-select:focus,
        [data-theme-mode="dark"] .incharge-input:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.25);
        }
        [data-theme-mode="dark"] .incharge-selection-badge {
            background: #1e293b;
            border-color: #334155;
            color: #94a3b8;
        }

        /* Moderate Buttons with SVG Icons */
        .tele-btn-action {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.38rem 0.7rem;
            border-radius: 0.45rem;
            font-size: 0.78rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.15s ease;
        }

        .tele-btn-call {
            background: #ecfdf5;
            color: #047857;
            border-color: #a7f3d0;
        }
        .tele-btn-call:hover {
            background: #10b981;
            color: #ffffff;
            border-color: #10b981;
        }

        .tele-btn-wapp {
            background: #f0fdf4;
            color: #15803d;
            border-color: #bbf7d0;
        }
        .tele-btn-wapp:hover {
            background: #22c55e;
            color: #ffffff;
            border-color: #22c55e;
        }

        .tele-btn-wizard {
            background: var(--theme-accent, #2563eb);
            color: #ffffff;
            border-color: var(--theme-accent-hover, #1d4ed8);
            box-shadow: 0 1px 2px var(--theme-accent-ring, rgba(37, 99, 235, 0.2));
        }
        .tele-btn-wizard:hover {
            background: var(--theme-accent-hover, #1d4ed8);
        }

        /* Leads Action Buttons (Allocate, Auto Allocate, Download) - Color Palette Shades & Micro-transitions */
        .btn-palette-action {
            height: 38px;
            margin: 0;
            padding: 0 1.05rem;
            font-size: 0.82rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            white-space: nowrap;
            border-radius: 8px;
            cursor: pointer;
            color: #ffffff !important;
            border: 1px solid transparent;
            transition: transform 0.22s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.22s ease, background-color 0.22s ease, border-color 0.22s ease;
        }
        .btn-palette-action:hover {
            transform: translateY(-2px);
        }
        .btn-palette-action:active {
            transform: translateY(0) scale(0.98);
        }

        /* Default / Maroon Palette Shades (3 Harmonious Shades of Maroon) */
        .btn-palette-allocate {
            background: #7b1113;
            border-color: #640a0b;
            box-shadow: 0 2px 6px rgba(123, 17, 19, 0.28);
        }
        .btn-palette-allocate:hover {
            background: #640a0b;
            box-shadow: 0 5px 14px rgba(123, 17, 19, 0.38);
        }
        .btn-palette-auto {
            background: #991b1b;
            border-color: #7f1d1d;
            box-shadow: 0 2px 6px rgba(153, 27, 27, 0.28);
        }
        .btn-palette-auto:hover {
            background: #7f1d1d;
            box-shadow: 0 5px 14px rgba(153, 27, 27, 0.38);
        }
        .btn-palette-download {
            background: #54090b;
            border-color: #3d0507;
            box-shadow: 0 2px 6px rgba(84, 9, 11, 0.28);
        }
        .btn-palette-download:hover {
            background: #3d0507;
            box-shadow: 0 5px 14px rgba(84, 9, 11, 0.38);
        }

        /* Blue Palette Shades (3 Harmonious Shades of Blue) */
        [data-theme-color="blue"] .btn-palette-allocate {
            background: #2563eb;
            border-color: #1d4ed8;
            box-shadow: 0 2px 6px rgba(37, 99, 235, 0.28);
        }
        [data-theme-color="blue"] .btn-palette-allocate:hover {
            background: #1d4ed8;
            box-shadow: 0 5px 14px rgba(37, 99, 235, 0.38);
        }
        [data-theme-color="blue"] .btn-palette-auto {
            background: #3b82f6;
            border-color: #2563eb;
            box-shadow: 0 2px 6px rgba(59, 130, 246, 0.28);
        }
        [data-theme-color="blue"] .btn-palette-auto:hover {
            background: #2563eb;
            box-shadow: 0 5px 14px rgba(59, 130, 246, 0.38);
        }
        [data-theme-color="blue"] .btn-palette-download {
            background: #1e3a8a;
            border-color: #172554;
            box-shadow: 0 2px 6px rgba(30, 58, 138, 0.28);
        }
        [data-theme-color="blue"] .btn-palette-download:hover {
            background: #172554;
            box-shadow: 0 5px 14px rgba(30, 58, 138, 0.38);
        }

        /* Green Palette Shades (3 Harmonious Shades of Green) */
        [data-theme-color="green"] .btn-palette-allocate {
            background: #059669;
            border-color: #047857;
            box-shadow: 0 2px 6px rgba(5, 150, 105, 0.28);
        }
        [data-theme-color="green"] .btn-palette-allocate:hover {
            background: #047857;
            box-shadow: 0 5px 14px rgba(5, 150, 105, 0.38);
        }
        [data-theme-color="green"] .btn-palette-auto {
            background: #10b981;
            border-color: #059669;
            box-shadow: 0 2px 6px rgba(16, 185, 129, 0.28);
        }
        [data-theme-color="green"] .btn-palette-auto:hover {
            background: #059669;
            box-shadow: 0 5px 14px rgba(16, 185, 129, 0.38);
        }
        [data-theme-color="green"] .btn-palette-download {
            background: #064e3b;
            border-color: #022c22;
            box-shadow: 0 2px 6px rgba(6, 78, 59, 0.28);
        }
        [data-theme-color="green"] .btn-palette-download:hover {
            background: #022c22;
            box-shadow: 0 5px 14px rgba(6, 78, 59, 0.38);
        }

        /* Purple Palette Shades (3 Harmonious Shades of Purple) */
        [data-theme-color="purple"] .btn-palette-allocate {
            background: #7c3aed;
            border-color: #6d28d9;
            box-shadow: 0 2px 6px rgba(124, 58, 237, 0.28);
        }
        [data-theme-color="purple"] .btn-palette-allocate:hover {
            background: #6d28d9;
            box-shadow: 0 5px 14px rgba(124, 58, 237, 0.38);
        }
        [data-theme-color="purple"] .btn-palette-auto {
            background: #8b5cf6;
            border-color: #7c3aed;
            box-shadow: 0 2px 6px rgba(139, 92, 246, 0.28);
        }
        [data-theme-color="purple"] .btn-palette-auto:hover {
            background: #7c3aed;
            box-shadow: 0 5px 14px rgba(139, 92, 246, 0.38);
        }
        [data-theme-color="purple"] .btn-palette-download {
            background: #4c1d95;
            border-color: #2e1065;
            box-shadow: 0 2px 6px rgba(76, 29, 149, 0.28);
        }
        [data-theme-color="purple"] .btn-palette-download:hover {
            background: #2e1065;
            box-shadow: 0 5px 14px rgba(76, 29, 149, 0.38);
        }

        .tele-status-select {
            padding: 0.38rem 1.85rem 0.38rem 0.75rem;
            border: 1.5px solid var(--card-border);
            border-radius: 0.5rem;
            font-size: 0.78rem;
            font-weight: 600;
            background: #ffffff;
            color: var(--text-heading);
            cursor: pointer;
            outline: none;
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2364748b' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.65rem center;
            background-size: 13px 13px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
            transition: all 0.15s ease;
        }
        .tele-status-select:hover {
            border-color: #cbd5e1;
            background-color: #f8fafc;
        }
        .tele-status-select:focus {
            border-color: var(--theme-accent, #2563eb);
            box-shadow: 0 0 0 3px var(--theme-accent-ring, rgba(37, 99, 235, 0.15));
            background-color: #ffffff;
        }
        .tele-status-select option {
            background: #ffffff;
            color: #0f172a;
            padding: 6px 10px;
        }

        /* ================= POPUP WIZARD MODAL ================= */
        .wizard-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(4px);
            z-index: 99999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        .wizard-overlay.active {
            display: flex;
        }

        .wizard-modal-box {
            background: #ffffff;
            border-radius: 1rem;
            width: 100%;
            max-width: 860px;
            box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.2);
            border: 1px solid var(--card-border);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            max-height: 88vh;
            animation: slideModal 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .wizard-modal-header {
            padding: 1.25rem 1.75rem;
            background: #0f172a;
            color: #ffffff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .candidate-header-info {
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }

        .candidate-header-name {
            font-size: 1.15rem;
            font-weight: 700;
            letter-spacing: -0.01em;
        }

        .candidate-header-badge {
            font-size: 0.7rem;
            padding: 0.15rem 0.5rem;
            background: rgba(255, 255, 255, 0.12);
            border-radius: 4px;
            font-family: 'JetBrains Mono', monospace;
            color: #cbd5e1;
        }

        .candidate-header-sub {
            color: #94a3b8;
            font-size: 0.78rem;
            margin-top: 0.2rem;
            display: flex;
            gap: 1rem;
        }

        .btn-close-modal {
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #ffffff;
            width: 32px;
            height: 32px;
            border-radius: 0.4rem;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-close-modal:hover {
            background: rgba(239, 68, 68, 0.85);
            border-color: transparent;
        }

        /* 5 Stepper Steps Inside Modal */
        .stepper-nav-bar {
            padding: 1rem 1.75rem;
            background: #f8fafc;
            border-bottom: 1px solid var(--card-border);
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 0.65rem;
        }

        .stepper-tab-item {
            background: #ffffff;
            border: 1px solid var(--card-border);
            border-radius: 0.55rem;
            padding: 0.65rem 0.25rem;
            text-align: center;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.3rem;
            transition: all 0.15s ease;
        }

        .stepper-tab-item:hover {
            border-color: #93c5fd;
            background: #f8fafc;
        }

        .stepper-tab-item.is-selected {
            border-color: #2563eb;
            background: #eff6ff;
            box-shadow: 0 1px 4px rgba(37, 99, 235, 0.12);
        }

        .stepper-tab-item.is-completed {
            background: #ffffff;
            border-color: #86efac;
        }

        .step-index-circle {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #f1f5f9;
            color: #64748b;
            font-size: 0.7rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s ease;
        }

        .stepper-tab-item.is-selected .step-index-circle {
            background: #2563eb;
            color: #ffffff;
        }

        .stepper-tab-item.is-completed .step-index-circle {
            background: #10b981;
            color: #ffffff;
        }

        .step-title-text {
            font-size: 0.68rem;
            font-weight: 600;
            color: #334155;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }

        .step-state-tag {
            font-size: 0.58rem;
            font-weight: 700;
            padding: 0.12rem 0.4rem;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .tag-done { background: #dcfce7; color: #15803d; }
        .tag-progress { background: #dbeafe; color: #1e40af; }
        .tag-locked { background: #f1f5f9; color: #64748b; }

        /* Assessment Card in Modal Body */
        .modal-body-content {
            padding: 1.5rem 1.75rem;
            overflow-y: auto;
            flex: 1;
            background: #ffffff;
        }

        .assessment-panel {
            border: 1px solid var(--card-border);
            border-radius: 0.75rem;
            padding: 1.35rem 1.5rem;
            background: #f8fafc;
        }

        .assessment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.15rem;
            padding-bottom: 0.85rem;
            border-bottom: 1px solid var(--card-border);
        }

        .stage-heading-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--text-heading);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .assessment-status-options {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.85rem;
            margin-top: 0.75rem;
        }

        @media (max-width: 600px) {
            .assessment-status-options {
                grid-template-columns: 1fr;
            }
        }

        .status-choice-card {
            background: #ffffff;
            border: 1.5px solid var(--card-border);
            border-radius: 0.65rem;
            padding: 0.95rem 1rem;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            cursor: pointer;
            transition: all 0.15s ease;
            font-size: 0.82rem;
            font-weight: 600;
            color: #334155;
        }

        .status-choice-card:hover {
            border-color: #cbd5e1;
            background: #ffffff;
        }

        .status-choice-card.active-completed {
            border-color: #10b981;
            background: #f0fdf4;
            color: #166534;
            box-shadow: 0 1px 3px rgba(16, 185, 129, 0.15);
        }

        .status-choice-card.active-progress {
            border-color: #2563eb;
            background: #eff6ff;
            color: #1d4ed8;
            box-shadow: 0 1px 3px rgba(37, 99, 235, 0.15);
        }

        .status-choice-card.active-locked {
            border-color: #94a3b8;
            background: #f8fafc;
            color: #475569;
        }

        .remarks-field-box {
            margin-top: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }

        .remarks-textarea {
            width: 100%;
            padding: 0.65rem 0.85rem;
            border: 1.5px solid var(--card-border);
            border-radius: 0.55rem;
            font-size: 0.8rem;
            font-family: inherit;
            resize: vertical;
            outline: none;
            background: #ffffff;
        }
        .remarks-textarea:focus {
            border-color: #2563eb;
        }

        /* Modal Footer */
        .wizard-modal-footer {
            padding: 1rem 1.75rem;
            background: #ffffff;
            border-top: 1px solid var(--card-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Clean Toast Alert */
        #teleToast {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: #0f172a;
            color: #ffffff;
            padding: 0.75rem 1.25rem;
            border-radius: 0.5rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            font-size: 0.82rem;
            font-weight: 600;
            display: none;
            z-index: 999999;
            align-items: center;
            gap: 0.5rem;
            border-left: 4px solid #10b981;
        }

        @keyframes slideModal {
            from { transform: translateY(16px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .lead-detail-primary {
            font-weight: 600;
            color: #0f172a;
        }

        .btn-print-leads {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.42rem 0.8rem;
            background: #ffffff;
            color: #334155;
            border: 1.5px solid var(--card-border);
            border-radius: 0.45rem;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
        }

        .btn-print-leads:hover {
            background: #f1f5f9;
            color: #0f172a;
            border-color: #94a3b8;
        }

        /* ================= DARK MODE OVERRIDES ================= */
        [data-theme-mode="dark"] .stat-card-modern {
            background: #131d31;
            border-color: #1e293b;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
        }

        [data-theme-mode="dark"] .stat-card-modern:hover {
            border-color: #334155;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
        }

        [data-theme-mode="dark"] .stat-title {
            color: #94a3b8;
        }

        [data-theme-mode="dark"] .stat-number {
            color: #f8fafc;
        }

        [data-theme-mode="dark"] .stat-icon-disc {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.1);
        }

        [data-theme-mode="dark"] .portal-card-shell {
            background: #131d31;
            border-color: #1e293b;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
        }

        [data-theme-mode="dark"] .portal-card-topbar {
            background: #131d31;
            border-color: #1e293b;
        }

        [data-theme-mode="dark"] .filter-nav-pill {
            color: #94a3b8;
        }

        [data-theme-mode="dark"] .filter-nav-pill:hover {
            color: #f8fafc;
            background: rgba(255, 255, 255, 0.06);
        }

        [data-theme-mode="dark"] .filter-nav-pill.is-active {
            background: rgba(37, 99, 235, 0.2);
            border-color: rgba(37, 99, 235, 0.4);
            color: #60a5fa;
        }

        [data-theme-mode="dark"] #liveSearchInput {
            background: #0f172a;
            border-color: #334155 !important;
            color: #f8fafc;
        }

        [data-theme-mode="dark"] #liveSearchInput:focus {
            border-color: #3b82f6 !important;
        }

        [data-theme-mode="dark"] .btn-print-leads {
            background: rgba(255, 255, 255, 0.05);
            color: #cbd5e1;
            border-color: rgba(255, 255, 255, 0.12);
        }

        [data-theme-mode="dark"] .btn-print-leads:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            border-color: rgba(255, 255, 255, 0.25);
        }

        [data-theme-mode="dark"] .tele-table th {
            background: #0f172a;
            border-color: #1e293b;
            color: #94a3b8;
        }

        [data-theme-mode="dark"] .tele-table td {
            border-color: #1e293b;
            color: #cbd5e1;
        }

        [data-theme-mode="dark"] .tele-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.03);
        }

        [data-theme-mode="dark"] .allotted-top-scroll {
            background: #0f172a;
            border-color: #1e293b;
        }

        [data-theme-mode="dark"] .allotted-top-scroll::-webkit-scrollbar-track,
        [data-theme-mode="dark"] .allotted-table-scroll::-webkit-scrollbar-track {
            background: #0f172a;
        }

        [data-theme-mode="dark"] .allotted-top-scroll::-webkit-scrollbar-thumb,
        [data-theme-mode="dark"] .allotted-table-scroll::-webkit-scrollbar-thumb {
            background: #475569;
            border: 3px solid #0f172a;
        }

        [data-theme-mode="dark"] .allotted-top-scroll::-webkit-scrollbar-thumb:hover,
        [data-theme-mode="dark"] .allotted-table-scroll::-webkit-scrollbar-thumb:hover {
            background: #64748b;
        }

        [data-theme-mode="dark"] #allottedLeadsTable th.sticky-phone-col {
            background: #0f172a;
            border-right-color: #1e293b;
        }

        [data-theme-mode="dark"] #allottedLeadsTable td.sticky-phone-col {
            background: #0b1120;
            border-right-color: #1e293b;
        }

        [data-theme-mode="dark"] #allottedLeadsTable tbody tr:hover td.sticky-phone-col {
            background: #131c31;
        }

        [data-theme-mode="dark"] .candidate-title {
            color: #f8fafc;
        }

        [data-theme-mode="dark"] .candidate-sub {
            color: #94a3b8;
        }

        [data-theme-mode="dark"] .lead-detail-primary {
            color: #f8fafc;
        }

        [data-theme-mode="dark"] .tele-status-select {
            background-color: #0f172a;
            border-color: #334155;
            color: #f8fafc;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2394a3b8' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
        }

        [data-theme-mode="dark"] .tele-status-select option {
            background: #0f172a;
            color: #f8fafc;
        }

        [data-theme-mode="dark"] .stage-meter-badge {
            background: rgba(37, 99, 235, 0.15);
            color: #93c5fd;
            border-color: rgba(37, 99, 235, 0.3);
        }

        [data-theme-mode="dark"] .stage-meter-badge.is-completed-full {
            background: rgba(16, 185, 129, 0.15);
            color: #6ee7b7;
            border-color: rgba(16, 185, 129, 0.3);
        }

        [data-theme-mode="dark"] .tele-pagination-bar {
            background: #131d31;
            border-color: #1e293b;
        }

        [data-theme-mode="dark"] .tele-pagination-meta {
            color: #94a3b8;
        }

        [data-theme-mode="dark"] .tele-pagination-links .page-item .page-link {
            background: #0f172a;
            border-color: #1e293b;
            color: #94a3b8;
        }

        [data-theme-mode="dark"] .tele-pagination-links .page-item:not(.active):not(.disabled) .page-link:hover {
            background: #1e293b;
            color: #f8fafc;
            border-color: #334155;
        }

        [data-theme-mode="dark"] .tele-pagination-links .page-item.disabled .page-link {
            background: #0b1120;
            color: #475569;
        }

        /* Wizard Modal Dark Mode */
        [data-theme-mode="dark"] .wizard-modal-box {
            background: #131d31;
            border-color: #1e293b;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        [data-theme-mode="dark"] .stepper-nav-bar {
            background: #0f172a;
            border-color: #1e293b;
        }

        [data-theme-mode="dark"] .stepper-tab-item {
            background: #131d31;
            border-color: #1e293b;
        }

        [data-theme-mode="dark"] .stepper-tab-item:hover {
            border-color: #334155;
            background: #1e293b;
        }

        [data-theme-mode="dark"] .stepper-tab-item.is-selected {
            border-color: #3b82f6;
            background: rgba(37, 99, 235, 0.2);
        }

        [data-theme-mode="dark"] .stepper-tab-item.is-completed {
            border-color: rgba(16, 185, 129, 0.4);
            background: #131d31;
        }

        [data-theme-mode="dark"] .step-index-circle {
            background: #1e293b;
            color: #94a3b8;
        }

        [data-theme-mode="dark"] .step-title-text {
            color: #cbd5e1;
        }

        [data-theme-mode="dark"] .tag-locked {
            background: #1e293b;
            color: #94a3b8;
        }

        [data-theme-mode="dark"] .modal-body-content {
            background: #131d31;
        }

        [data-theme-mode="dark"] .assessment-panel {
            background: #0f172a;
            border-color: #1e293b;
        }

        [data-theme-mode="dark"] .assessment-header {
            border-color: #1e293b;
        }

        [data-theme-mode="dark"] .stage-heading-title {
            color: #f8fafc;
        }

        [data-theme-mode="dark"] .status-choice-card {
            background: #131d31;
            border-color: #1e293b;
            color: #cbd5e1;
        }

        [data-theme-mode="dark"] .status-choice-card:hover {
            border-color: #334155;
            background: #1e293b;
        }

        [data-theme-mode="dark"] .status-choice-card.active-completed {
            border-color: #10b981;
            background: rgba(16, 185, 129, 0.15);
            color: #6ee7b7;
        }

        [data-theme-mode="dark"] .status-choice-card.active-progress {
            border-color: #3b82f6;
            background: rgba(37, 99, 235, 0.15);
            color: #93c5fd;
        }

        [data-theme-mode="dark"] .status-choice-card.active-locked {
            border-color: #475569;
            background: #1e293b;
            color: #cbd5e1;
        }

        [data-theme-mode="dark"] .remarks-textarea {
            background: #0f172a;
            border-color: #334155;
            color: #f8fafc;
        }

        [data-theme-mode="dark"] .remarks-textarea:focus {
            border-color: #3b82f6;
        }

        [data-theme-mode="dark"] .wizard-modal-footer {
            background: #0f172a;
            border-color: #1e293b;
        }

        /* Call Duration Roller Popover */
        .duration-input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .duration-roller-trigger {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #475569;
            width: 26px;
            height: 26px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            cursor: pointer;
            padding: 0;
        }

        .duration-roller-trigger:hover {
            background: #f1f5f9;
            color: #0f172a;
        }

        .duration-roller-popover {
            position: fixed;
            display: none;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            box-shadow: 0 12px 28px -6px rgba(15, 23, 42, 0.22);
            padding: 8px;
            z-index: 100100;
            user-select: none;
            width: 184px;
        }

        .duration-roller-popover.open {
            display: block;
        }

        .duration-roller-headers {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 4px;
            margin-bottom: 4px;
        }

        .duration-roller-hdr {
            text-align: center;
            font-size: 0.62rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            color: #64748b;
            text-transform: uppercase;
        }

        .duration-roller-cols {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 4px;
        }

        .duration-roller-col {
            height: 192px;
            overflow-y: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
            scroll-snap-type: y proximity;
            border-radius: 4px;
        }

        .duration-roller-col::-webkit-scrollbar {
            display: none;
        }

        .duration-roller-item {
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.92rem;
            font-weight: 500;
            color: #0f172a;
            border-radius: 4px;
            cursor: pointer;
            scroll-snap-align: start;
            transition: background 0.1s ease;
        }

        .duration-roller-item:hover {
            background: #f1f5f9;
        }

        .duration-roller-item.is-selected {
            background: #d1d5db;
            color: #0f172a;
            font-weight: 700;
        }

        .duration-roller-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 6px;
            padding-top: 6px;
            border-top: 1px solid #e2e8f0;
            gap: 6px;
        }

        .duration-roller-done {
            background: #7c0e23;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 3px 10px;
            cursor: pointer;
        }

        [data-theme-mode="dark"] .duration-roller-popover {
            background: #1e293b;
            border-color: #334155;
        }

        [data-theme-mode="dark"] .duration-roller-item {
            color: #f8fafc;
        }

        [data-theme-mode="dark"] .duration-roller-item:hover {
            background: #334155;
        }

        [data-theme-mode="dark"] .duration-roller-item.is-selected {
            background: #475569;
            color: #ffffff;
        }

        [data-theme-mode="dark"] .duration-roller-footer {
            border-color: #334155;
        }

        /* ================= PRINT REPORT STYLES ================= */
        .print-only-header {
            display: none;
        }

        @media print {
            .crm-sidebar,
            .top-bar,
            .theme-preset-bar,
            .filter-nav-pills,
            .btn-print-leads,
            #liveSearchInput,
            .tele-btn-action,
            .tele-status-select,
            .tele-pagination-bar,
            .wizard-overlay,
            #teleToast {
                display: none !important;
            }

            body, .app-wrapper, .main-body, .app-main {
                background: #ffffff !important;
                color: #000000 !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            .main-body {
                padding: 10mm !important;
            }

            .print-only-header {
                display: block !important;
                margin-bottom: 15px;
                padding-bottom: 10px;
                border-bottom: 2px solid #0f172a;
            }

            .print-header-top {
                display: flex;
                align-items: center;
                gap: 1rem;
                margin-bottom: 0.5rem;
            }

            .print-org-info h2 {
                font-size: 13pt;
                font-weight: 800;
                margin: 0;
                color: #0f172a;
            }

            .print-org-info p {
                font-size: 8pt;
                margin: 2px 0 0;
                color: #475569;
            }

            .print-report-meta {
                background: #f8fafc;
                border: 1px solid #cbd5e1;
                border-radius: 6px;
                padding: 6px 12px;
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 6px;
                font-size: 8pt;
                color: #1e293b;
            }

            .telecaller-stats-row {
                display: grid !important;
                grid-template-columns: repeat(4, 1fr) !important;
                gap: 6px !important;
                margin-bottom: 12px !important;
            }

            .stat-card-modern {
                border: 1px solid #cbd5e1 !important;
                background: #ffffff !important;
                box-shadow: none !important;
                padding: 6px 8px !important;
            }

            .stat-icon-disc {
                display: none !important;
            }

            .portal-card-shell {
                border: 1px solid #94a3b8 !important;
                box-shadow: none !important;
            }

            .portal-card-topbar {
                display: none !important;
            }

            .tele-table {
                width: 100% !important;
                border-collapse: collapse !important;
            }

            .tele-table th, .tele-table td {
                border: 1px solid #cbd5e1 !important;
                padding: 5px 6px !important;
                font-size: 7.5pt !important;
                color: #000000 !important;
            }

            .tele-table th {
                background: #f1f5f9 !important;
                font-weight: 700 !important;
            }

            @page {
                size: A4 landscape;
                margin: 10mm;
            }
        }
    </style>
</head>
<body>
@php
    $rp = $routePrefix ?? 'leads';
@endphp
<script>const LEADS_BASE = '/{{ $rp }}'; const IS_BULK_MODE = @json($isBulk ?? false);</script>
<div class="app-wrapper">
    <!-- 1. LEFT SIDEBAR -->
    @include('layouts.crm-sidebar')

    <!-- 2. MAIN CONTENT AREA -->
    <div class="app-main">
        <!-- Top Navigation Header -->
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
                        @if($activeTab === 'upload')
                            <span>Leads Upload</span>
                        @elseif($activeTab === 'input')
                            <span class="breadcrumb-lead-full">Lead Input &bull; Complete Leads Directory</span>
                            <span class="breadcrumb-lead-mobile">Lead Input</span>
                        @elseif($activeTab === 'allocation' || in_array($roleId, [2, 3]))
                            <span class="breadcrumb-lead-full">Leads Allocation &bull; Unallocated Queue</span>
                            <span class="breadcrumb-lead-mobile">Leads Allocation</span>
                        @else
                            <span>Allotted Leads</span>
                        @endif
                    </span>
                </div>
            </div>

            <div class="top-bar-right">
                @include('layouts.role-switcher')
            </div>
        </header>

        <!-- Main Body -->
        <main class="main-body">
            <!-- Official Print Header (Visible only when printed) -->
            <div class="print-only-header">
                <div class="print-header-top">
                    <img src="/images/vignan-logo.png" alt="VFSTR Logo" style="height:44px;">
                    <div class="print-org-info">
                        <h2>VIGNAN'S FOUNDATION FOR SCIENCE, TECHNOLOGY &amp; RESEARCH</h2>
                        <p>(Deemed to be University) &bull; Admissions Counseling Wing &bull; Allotted Leads Report</p>
                    </div>
                </div>
                <div class="print-report-meta">
                    <div><strong>Officer:</strong> {{ $roleName }}</div>
                    <div><strong>Date &amp; Time:</strong> {{ date('d M Y, h:i A') }}</div>
                    <div><strong>Total Allotted:</strong> {{ $totalAllotted }}</div>
                    <div><strong>Unallocated:</strong> {{ $unallocatedCount ?? 0 }}</div>
                </div>
            </div>

            @if($activeTab !== 'upload' && session('upload_success'))
                <div style="background: #ecfdf5; border: 1.5px solid #a7f3d0; color: #065f46; padding: 1rem 1.25rem; border-radius: 0.65rem; margin-bottom: 1.25rem; font-size: 0.88rem; font-weight: 700; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.1);">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="font-size: 1.4rem;">✅</span>
                        <div>
                            <div>{{ session('upload_success') }}</div>
                            @if(session('upload_summary'))
                                @php $sum = session('upload_summary'); @endphp
                                <div style="font-size: 0.78rem; font-weight: 600; color: #047857; margin-top: 4px; display: flex; gap: 12px; flex-wrap: wrap;">
                                    <span>📊 Total Found: <strong>{{ $sum['total_rows'] }}</strong></span>
                                    <span>📥 Inserted New: <strong>{{ $sum['inserted_count'] }}</strong></span>
                                    <span>⚠️ Duplicates Skipped: <strong>{{ $sum['total_duplicates'] }}</strong></span>
                                </div>
                            @endif
                        </div>
                    </div>
                    <a href="{{ route($rp . '.allocation', ['tab' => 'allocation']) }}" style="padding: 0.5rem 1.15rem; background: #059669; color: #ffffff; border-radius: 6px; font-size: 0.82rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;">
                        Go to Leads Allocation &rarr;
                    </a>
                </div>
            @endif

            @if($activeTab !== 'upload' && session('upload_error'))
                <div style="background: #fef2f2; border: 1.5px solid #fecaca; color: #991b1b; padding: 0.95rem 1.25rem; border-radius: 0.65rem; margin-bottom: 1.25rem; font-size: 0.88rem; font-weight: 700; display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 1.3rem;">❌</span>
                    <div>{{ session('upload_error') }}</div>
                </div>
            @endif

            @if(session('status'))
                <div style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 0.75rem 1.25rem; border-radius: 0.5rem; margin-bottom: 1.25rem; font-size: 0.82rem; font-weight: 600;">
                    ✓ {{ session('status') }}
                </div>
            @endif

            <!-- 4 METRIC STAT CARDS WITH SVG ICONS (Hidden on Allocation, Allotted, and Upload Tabs) -->
            @if($activeTab !== 'allocation' && $activeTab !== 'allotted' && $activeTab !== 'upload')
            <div class="telecaller-stats-row">
                <div class="stat-card-modern">
                    <div class="stat-meta">
                        <span class="stat-title">Allotted Leads</span>
                        <span class="stat-number" id="statAllottedCount">{{ $totalAllotted }}</span>
                        <span class="stat-caption">In Telecaller Queues</span>
                    </div>
                    <div class="stat-icon-disc stat-icon-blue">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </div>
                </div>

                <div class="stat-card-modern">
                    <div class="stat-meta">
                        <span class="stat-title">Unallocated Leads</span>
                        <span class="stat-number" id="statUnallocatedCount" style="color: #b91c1c;">{{ $unallocatedCount ?? 0 }}</span>
                        <span class="stat-caption">Ready for Assignment</span>
                    </div>
                    <div class="stat-icon-disc stat-icon-amber">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </div>
                </div>

                <div class="stat-card-modern">
                    <div class="stat-meta">
                        <span class="stat-title">Stage Tasks</span>
                        <span class="stat-number" id="statTasksCount">{{ $totalTasksCount ?? 0 }}</span>
                        <span class="stat-caption">Tasks in Log</span>
                    </div>
                    <div class="stat-icon-disc stat-icon-green">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="9 11 12 14 22 4"></polyline>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                        </svg>
                    </div>
                </div>

                <div class="stat-card-modern">
                    <div class="stat-meta">
                        <span class="stat-title">Converted / Paid</span>
                        <span class="stat-number">{{ $converted }}</span>
                        <span class="stat-caption">Fee Paid &amp; Enrolled</span>
                    </div>
                    <div class="stat-icon-disc stat-icon-purple">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                            <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                            <path d="M4 22h16"></path>
                            <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"></path>
                            <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"></path>
                            <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                        </svg>
                    </div>
                </div>
            </div>
            @endif

            <!-- LEADS INCHARGE ALLOCATION CONTROL PANEL (Shown on Leads Allocation tab) -->
            @if($activeTab === 'allocation')
                <div class="allocation-command-card" style="padding: 0.65rem 0.85rem; margin-bottom: 0.65rem; overflow: visible !important;">
                    <!-- Single-line form: Select Telecaller, Allocation Target, Allocate, Auto Allocate, 15s Engine, Download -->
                    <form id="leadInchargeAllotForm" onsubmit="event.preventDefault(); openAllocateConfirmModal();" style="margin: 0; padding: 0; width: 100%;">
                        <div class="allocation-single-row" style="display: flex; align-items: flex-end; gap: 0.75rem; width: 100%; flex-wrap: nowrap;">
                            <!-- 1. Select Telecaller -->
                            <div style="flex: 1 1 220px; min-width: 170px;">
                                <label for="inchargeTelecallerSelect" class="incharge-label" style="font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 0.25rem; display: block; white-space: nowrap;">
                                    <span>Select Telecaller<span class="required-dot" style="color: #ef4444; margin-left: 2px;">*</span></span>
                                </label>
                                <div class="custom-select-container" id="customTelecallerDropdown">
                                    <select id="inchargeTelecallerSelect" style="position: absolute; opacity: 0; pointer-events: none; width: 0; height: 0;" required>
                                        <option value="" data-assigned="0">-- Choose Telecaller --</option>
                                        @foreach($telecallers as $tc)
                                            <option value="{{ $tc->emp_code }}" data-assigned="{{ $tc->assigned_count ?? 0 }}">
                                                {{ $tc->full_name }} ({{ $tc->emp_code }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="button" class="custom-select-trigger" id="customTelecallerTrigger" onclick="toggleCustomDropdown('customTelecallerDropdown')">
                                        <span class="custom-select-icon">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                            </svg>
                                        </span>
                                        <span class="custom-select-value is-placeholder" id="customTelecallerValue">-- Choose Telecaller --</span>
                                        <svg class="custom-select-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="6 9 12 15 18 9"/>
                                        </svg>
                                    </button>
                                    <div class="custom-select-dropdown" id="customTelecallerList">
                                        <div class="custom-select-option is-placeholder is-selected" data-value="" onclick="selectCustomOption('inchargeTelecallerSelect', '', '-- Choose Telecaller --', 'customTelecallerDropdown')">
                                            <span>-- Choose Telecaller --</span>
                                        </div>
                                        @foreach($telecallers as $tc)
                                            <div class="custom-select-option" data-value="{{ $tc->emp_code }}" data-assigned="{{ $tc->assigned_count ?? 0 }}" onclick="selectCustomOption('inchargeTelecallerSelect', '{{ $tc->emp_code }}', '{{ addslashes($tc->full_name) }}', 'customTelecallerDropdown')">
                                                <span class="option-name">{{ $tc->full_name }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <!-- 2. Allocation Target -->
                            <div style="flex: 1 1 220px; min-width: 170px;">
                                <label for="inchargeTargetSelect" class="incharge-label" style="font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 0.25rem; display: block; white-space: nowrap;">
                                    <span>Allocation Target<span class="required-dot" style="color: #ef4444; margin-left: 2px;">*</span></span>
                                </label>
                                <div class="custom-select-container" id="customTargetDropdown">
                                    <select id="inchargeTargetSelect" style="position: absolute; opacity: 0; pointer-events: none; width: 0; height: 0;" required>
                                        <option value="selected">Selected Checked Leads</option>
                                        <option value="100">Bucket: 100 Leads</option>
                                        <option value="300">Bucket: 300 Leads</option>
                                        <option value="500">Bucket: 500 Leads</option>
                                        <option value="1000">Bucket: 1,000 Leads</option>
                                        <option value="2500">Bucket: 2,500 Leads</option>
                                        <option value="5000">Bucket: 5,000 Leads</option>
                                        <option value="10000">Bucket: 10,000 Leads</option>
                                        <option value="fill_bucket">Fill Remaining Leads</option>
                                        <option value="unallocated">All Unallocated Leads</option>
                                    </select>
                                    <button type="button" class="custom-select-trigger" id="customTargetTrigger" onclick="toggleCustomDropdown('customTargetDropdown')">
                                        <span class="custom-select-icon">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                                <circle cx="9" cy="7" r="4"/>
                                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                            </svg>
                                        </span>
                                        <span class="custom-select-value" id="customTargetValue">Selected Checked Leads</span>
                                        <svg class="custom-select-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="6 9 12 15 18 9"/>
                                        </svg>
                                    </button>
                                    <div class="custom-select-dropdown" id="customTargetList">
                                        <div class="custom-select-option is-selected" data-value="selected" onclick="selectCustomOption('inchargeTargetSelect', 'selected', 'Selected Checked Leads', 'customTargetDropdown')">
                                            <span>Selected Checked Leads</span>
                                        </div>
                                        <div class="custom-select-option" data-value="100" onclick="selectCustomOption('inchargeTargetSelect', '100', 'Bucket: 100 Leads', 'customTargetDropdown')">
                                            <span>Bucket: 100 Leads</span>
                                        </div>
                                        <div class="custom-select-option" data-value="300" onclick="selectCustomOption('inchargeTargetSelect', '300', 'Bucket: 300 Leads', 'customTargetDropdown')">
                                            <span>Bucket: 300 Leads</span>
                                        </div>
                                        <div class="custom-select-option" data-value="500" onclick="selectCustomOption('inchargeTargetSelect', '500', 'Bucket: 500 Leads', 'customTargetDropdown')">
                                            <span>Bucket: 500 Leads</span>
                                        </div>
                                        <div class="custom-select-option" data-value="1000" onclick="selectCustomOption('inchargeTargetSelect', '1000', 'Bucket: 1,000 Leads', 'customTargetDropdown')">
                                            <span>Bucket: 1,000 Leads</span>
                                        </div>
                                        <div class="custom-select-option" data-value="2500" onclick="selectCustomOption('inchargeTargetSelect', '2500', 'Bucket: 2,500 Leads', 'customTargetDropdown')">
                                            <span>Bucket: 2,500 Leads</span>
                                        </div>
                                        <div class="custom-select-option" data-value="5000" onclick="selectCustomOption('inchargeTargetSelect', '5000', 'Bucket: 5,000 Leads', 'customTargetDropdown')">
                                            <span>Bucket: 5,000 Leads</span>
                                        </div>
                                        <div class="custom-select-option" data-value="10000" onclick="selectCustomOption('inchargeTargetSelect', '10000', 'Bucket: 10,000 Leads', 'customTargetDropdown')">
                                            <span>Bucket: 10,000 Leads</span>
                                        </div>
                                        <div class="custom-select-option" data-value="fill_bucket" onclick="selectCustomOption('inchargeTargetSelect', 'fill_bucket', 'Fill Remaining Leads', 'customTargetDropdown')">
                                            <span>Fill Remaining Leads</span>
                                        </div>
                                        <div class="custom-select-option" data-value="unallocated" onclick="selectCustomOption('inchargeTargetSelect', 'unallocated', 'All Unallocated Leads', 'customTargetDropdown')">
                                            <span>All Unallocated Leads</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Action Buttons: Allocate, Auto Allocate, 15s Engine, Download -->
                            <div class="incharge-action-btn-group" style="flex-shrink: 0; display: inline-flex; align-items: center; gap: 7px; margin-bottom: 1px; white-space: nowrap;">
                                <button type="submit" id="btnInchargeAllot" class="btn-palette-action btn-palette-allocate" title="Allocate selected or bucket leads to chosen telecaller">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                        <circle cx="9" cy="7" r="4"/>
                                        <polyline points="16 11 18 13 22 9"/>
                                    </svg>
                                    <span>Allocate</span>
                                </button>
                                <button type="button" id="btnAutoAllocateTrigger" onclick="openAutoAllocateModal()" class="btn-palette-action btn-palette-auto" title="Auto allocate leads sequentially across all active telecallers in round-robin sequence">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/>
                                    </svg>
                                    <span>Auto Allocate</span>
                                </button>
                                <span id="autoAllocateEngineStatus" title="15-Second Auto Allocation Engine actively distributes incoming leads sequentially in ASC round-robin" style="display: inline-flex; align-items: center; gap: 5px; font-size: 0.72rem; font-weight: 700; color: #047857; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 5px 10px; border-radius: 9999px; white-space: nowrap;">
                                    <span style="width: 7px; height: 7px; border-radius: 50%; background: #10b981; display: inline-block;"></span>
                                    15s Active
                                </span>
                                <button type="button" id="btnDownloadLeadsTrigger" onclick="openLeadDownloadModal()" class="btn-palette-action btn-palette-download" title="Download Leads in PDF or Excel format">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                        <polyline points="7 10 12 15 17 10"/>
                                        <line x1="12" y1="15" x2="12" y2="3"/>
                                    </svg>
                                    <span>Download</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            @elseif($activeTab === 'input')
                <div class="allocation-command-card" style="padding: 0.85rem 1.15rem; margin-bottom: 0.65rem;">
                    <div class="incharge-header-wrap" style="margin-bottom: 0; padding-bottom: 0; border-bottom: none;">
                        <div class="incharge-brand-box">
                            <div class="incharge-icon-emblem">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 20h9"></path>
                                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                </svg>
                            </div>
                            <div>
                                <h3 class="incharge-title-text">
                                    <span>Lead Input &bull; Complete Master Leads Directory</span>
                                </h3>
                                <p class="incharge-sub-text">
                                    Displays the entire leads dataset including allocated telecaller queues, branch CRM IDs, step progress, and latest task remarks.
                                </p>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
                            <button type="button" onclick="openAddLeadModal()" class="incharge-btn-submit" style="height: 36px; padding: 0 1rem; font-size: 0.8rem;">
                                <span>+ Add Lead Input</span>
                            </button>
                            <a href="{{ route($rp . '.allocation', ['tab' => 'allocation']) }}" style="font-size: 0.78rem; font-weight: 700; color: #b91c1c; text-decoration: none; padding: 0.45rem 0.85rem; background: #fef2f2; border: 1px solid #fecaca; border-radius: 0.45rem;">
                                Unallocated Queue (<span id="bannerUnallocCount">{{ $unallocatedCount ?? 0 }}</span>) &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            @endif

            @if($activeTab === 'upload')
                <!-- LEADS UPLOAD HEADER & ACTIONS BAR (SPACE SAVER) -->
                <div class="allocation-command-card" style="padding: 1rem 1.25rem; margin-bottom: 1.25rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: nowrap; overflow-x: auto;">
                        <!-- Left Group: Title & Action Buttons -->
                        <div style="display: flex; align-items: center; gap: 10px; flex-shrink: 0;">
                            <div style="font-size: 1.15rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px; white-space: nowrap;">
                                <span>Leads Upload</span>
                            </div>
                            <button type="button"
                                    onclick="openLeadUploadModal()"
                                    class="incharge-btn-submit"
                                    id="btnHeaderBrowseComputer"
                                    style="height: 36px; padding: 0 1.15rem; font-size: 0.825rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; border-radius: 8px; cursor: pointer; background: #2563eb; color: #ffffff; border: none; box-shadow: 0 1px 3px rgba(37,99,235,0.25); white-space: nowrap; transition: all 0.15s ease;"
                                    onmouseover="this.style.background='#1d4ed8'"
                                    onmouseout="this.style.background='#2563eb'">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7 10 12 15 17 10"></polyline>
                                    <line x1="12" y1="3" x2="12" y2="15"></line>
                                </svg>
                                <span>Browse Computer</span>
                            </button>
                            <a href="{{ route($rp . '.downloadSample') }}"
                               style="height: 36px; padding: 0 1.05rem; display: inline-flex; align-items: center; gap: 6px; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 8px; color: #334155; font-size: 0.825rem; font-weight: 700; text-decoration: none; white-space: nowrap; box-shadow: 0 1px 2px rgba(0,0,0,0.03); transition: all 0.15s ease;"
                               onmouseover="this.style.borderColor='#94a3b8'; this.style.color='#0f172a'"
                               onmouseout="this.style.borderColor='#cbd5e1'; this.style.color='#334155'">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7 10 12 15 17 10"></polyline>
                                    <line x1="12" y1="3" x2="12" y2="15"></line>
                                </svg>
                                <span>Download Sample Template</span>
                            </a>
                        </div>

                        @php
                            $effectiveTotalLeads = isset($totalLeadsCount) && $totalLeadsCount > 0
                                ? $totalLeadsCount
                                : (int) \App\Models\Lead::count();

                            $effectiveNormalLeads = isset($normalLeadsCount)
                                ? $normalLeadsCount
                                : (int) \App\Models\Lead::where(function ($q) {
                                      $q->whereIn('log_userid', ['PORTAL', 'SELF_REGISTER', 'AUTOSAVE', 'MANUAL'])
                                        ->orWhereNotNull('applino')
                                        ->orWhere('phnostatus', '!=', 'New Lead');
                                  })->count();

                            $effectiveBulkLeads = isset($bulkLeadsCount)
                                ? $bulkLeadsCount
                                : max(0, $effectiveTotalLeads - $effectiveNormalLeads);
                        @endphp
                        <!-- Right Group: Metric Badges (Strictly 1 Single Line) -->
                        <div style="display: flex; align-items: center; gap: 8px; flex-shrink: 0; white-space: nowrap;">
                            <!-- 1. Total Leads -->
                            <div style="display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
                                <span style="display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: #2563eb;"></span>
                                <span style="font-size: 0.74rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.3px;">Total Leads Count:</span>
                                <strong id="headerTotalLeadsBadge" style="font-size: 0.94rem; font-weight: 800; color: #0f172a; font-family: 'JetBrains Mono', monospace;">
                                    {{ number_format($effectiveTotalLeads) }}
                                </strong>
                            </div>

                            <!-- 2. Bulk Upload -->
                            <div style="display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; background: #f0fdf4; border: 1.5px solid #bbf7d0; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
                                <span style="display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: #16a34a;"></span>
                                <span style="font-size: 0.74rem; font-weight: 700; color: #166534; text-transform: uppercase; letter-spacing: 0.3px;">Bulk Upload:</span>
                                <strong id="headerBulkLeadsBadge" style="font-size: 0.94rem; font-weight: 800; color: #15803d; font-family: 'JetBrains Mono', monospace;">
                                    {{ number_format($effectiveBulkLeads) }}
                                </strong>
                            </div>

                            <!-- 3. Normal Leads -->
                            <div style="display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; background: #eff6ff; border: 1.5px solid #bfdbfe; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
                                <span style="display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: #6366f1;"></span>
                                <span style="font-size: 0.74rem; font-weight: 700; color: #1e40af; text-transform: uppercase; letter-spacing: 0.3px;">Normal:</span>
                                <strong id="headerNormalLeadsBadge" style="font-size: 0.94rem; font-weight: 800; color: #1d4ed8; font-family: 'JetBrains Mono', monospace;">
                                    {{ number_format($effectiveNormalLeads) }}
                                </strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Prominent Notifications for Upload (Session Alerts & AJAX Feedback) -->
                <div id="uploadNotificationArea">
                    @if(session('upload_success'))
                        <div class="upload-alert-box" style="background: #f0fdf4; border: 2px solid #22c55e; border-radius: 12px; padding: 1.25rem 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 4px 16px rgba(34,197,94,0.12);">
                            <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                                <div style="display: flex; align-items: flex-start; gap: 14px;">
                                    <div style="width: 44px; height: 44px; border-radius: 50%; background: #dcfce7; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #16a34a; flex-shrink: 0; font-weight: 800;">
                                        ✓
                                    </div>
                                    <div>
                                        <div style="font-size: 1.15rem; font-weight: 800; color: #15803d;">
                                            File Uploaded Successfully!
                                        </div>
                                        <div style="font-size: 0.9rem; font-weight: 600; color: #166534; margin-top: 4px;">
                                            {{ session('upload_success') }}
                                        </div>
                                        @if(session('upload_summary'))
                                            @php $sum = session('upload_summary'); @endphp
                                            <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 10px; padding-top: 10px; border-top: 1px dashed #bbf7d0; font-size: 0.82rem;">
                                                <span style="background: #ffffff; border: 1px solid #bbf7d0; border-radius: 6px; padding: 4px 10px; font-weight: 700; color: #0f172a;">
                                                    📊 Total in File: <span style="color: #2563eb;">{{ number_format($sum['total_rows'] ?? 0) }}</span>
                                                </span>
                                                <span style="background: #ffffff; border: 1px solid #86efac; border-radius: 6px; padding: 4px 10px; font-weight: 700; color: #15803d;">
                                                    🟢 New Leads Added: <span style="color: #16a34a;">{{ number_format($sum['inserted_count'] ?? 0) }}</span>
                                                </span>
                                                @if(($sum['total_duplicates'] ?? 0) > 0)
                                                    <span style="background: #ffffff; border: 1px solid #fde047; border-radius: 6px; padding: 4px 10px; font-weight: 700; color: #854d0e;">
                                                        ⚠️ Duplicates Skipped: <span style="color: #d97706;">{{ number_format($sum['total_duplicates']) }}</span>
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>
                                <a href="{{ route($rp . '.allocation', ['tab' => 'allocation']) }}" style="padding: 0.65rem 1.25rem; background: #16a34a; color: #ffffff; border-radius: 8px; font-size: 0.84rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(22,163,74,0.3);">
                                    <span>Go to Leads Allocation &rarr;</span>
                                </a>
                            </div>
                        </div>
                    @endif

                    @if(session('upload_error'))
                        <div class="upload-alert-box" style="background: #fef2f2; border: 2px solid #ef4444; border-radius: 12px; padding: 1.25rem 1.5rem; margin-bottom: 1.5rem;">
                            <div style="display: flex; align-items: center; gap: 14px;">
                                <div style="width: 44px; height: 44px; border-radius: 50%; background: #fee2e2; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; color: #dc2626; flex-shrink: 0; font-weight: 800;">
                                    ✕
                                </div>
                                <div>
                                    <div style="font-size: 1.05rem; font-weight: 800; color: #991b1b;">
                                        Upload Failed / Error
                                    </div>
                                    <div style="font-size: 0.86rem; color: #b91c1c; font-weight: 600; margin-top: 4px;">
                                        {{ session('upload_error') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="upload-alert-box" style="background: #fef2f2; border: 2px solid #ef4444; border-radius: 12px; padding: 1.25rem 1.5rem; margin-bottom: 1.5rem;">
                            <div style="display: flex; align-items: center; gap: 14px;">
                                <div style="width: 44px; height: 44px; border-radius: 50%; background: #fee2e2; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; color: #dc2626; flex-shrink: 0; font-weight: 800;">
                                    ✕
                                </div>
                                <div>
                                    <div style="font-size: 1.05rem; font-weight: 800; color: #991b1b;">
                                        Validation Error
                                    </div>
                                    <div style="font-size: 0.86rem; color: #b91c1c; font-weight: 600; margin-top: 4px;">
                                        @foreach($errors->all() as $err)
                                            <div>&bull; {{ $err }}</div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- ================= POPUP MODAL: LEADS UPLOAD ================= -->
                <div class="wizard-overlay" id="leadUploadModal" onclick="if(event.target.id==='leadUploadModal') closeLeadUploadModal()">
                    <div class="wizard-modal-box" style="max-width: 620px; border-radius: 1rem; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);">
                        <!-- Modal Header -->
                        <div class="wizard-modal-header" style="padding: 1.15rem 1.5rem; background: #0f172a; display: flex; justify-content: space-between; align-items: center;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div>
                                    <div class="candidate-header-name" style="font-size: 1.1rem; font-weight: 800; color: #ffffff;">Leads Upload</div>
                                    <div class="candidate-header-sub" style="font-size: 0.78rem; color: #94a3b8; margin-top: 2px;">Select or drop Excel/CSV file to ingest leads into system</div>
                                </div>
                            </div>
                            <button type="button" class="btn-close-modal" onclick="closeLeadUploadModal()" title="Close">✕</button>
                        </div>

                        <!-- Modal Body Content -->
                        <div class="modal-body-content" style="padding: 1.5rem 1.75rem; background: #ffffff;">
                            <div id="modalUploadNotificationArea"></div>
                            <form action="{{ route($rp . '.uploadExcel') }}" method="POST" enctype="multipart/form-data" id="leadExcelUploadForm">
                                @csrf
                                <div style="max-width: 100%; margin: 0 auto;">
                                    <!-- Dropzone Box -->
                                    <div style="border: 2px dashed #93c5fd; background: #f8fafc; border-radius: 14px; padding: 2.25rem 1.75rem; text-align: center; cursor: pointer; transition: all 0.2s ease; position: relative;"
                                         id="uploadDropzone"
                                         onclick="document.getElementById('leadsFileInput').click()">
                                        <input type="file"
                                               name="leads_file"
                                               id="leadsFileInput"
                                               accept=".xlsx, .xls, .csv, .txt, .XLSX, .XLS, .CSV, .TXT"
                                               required
                                               style="display: none;"
                                               onchange="handleLeadFileSelected(this)">

                                        <div style="width: 52px; height: 52px; margin: 0 auto 0.85rem auto; background: #eff6ff; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #2563eb;">
                                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                <polyline points="17 8 12 3 7 8"></polyline>
                                                <line x1="12" y1="3" x2="12" y2="15"></line>
                                            </svg>
                                        </div>
                                        <div style="font-size: 1.05rem; font-weight: 700; color: #0f172a; margin-bottom: 0.35rem;" id="dropzoneMainText">
                                            Click to select Excel/CSV file or drag &amp; drop here
                                        </div>
                                        <div style="font-size: 0.8rem; color: #64748b; margin-bottom: 1.25rem;" id="dropzoneSubText">
                                            Supports .xlsx, .xls, .csv &bull; Max file size 20MB
                                        </div>
                                        <button type="button" class="btn-action-sm btn-verify" style="padding: 0.55rem 1.5rem; font-size: 0.84rem; pointer-events: none;">
                                            Browse Computer
                                        </button>
                                    </div>

                                    <!-- Selected File Preview Badge -->
                                    <div id="fileSelectedBox" style="display: none; background: #ffffff; border: 1.5px solid #2563eb; border-radius: 10px; padding: 0.85rem 1.15rem; margin-top: 1rem; box-shadow: 0 4px 12px rgba(37,99,235,0.08);">
                                        <div style="display: flex; align-items: center; justify-content: space-between;">
                                            <div style="display: flex; align-items: center; gap: 10px;">
                                                <div style="text-align: left;">
                                                    <div style="font-weight: 800; color: #0f172a; font-size: 0.9rem;" id="previewFileName">filename.xlsx</div>
                                                    <div style="font-size: 0.74rem; color: #64748b;" id="previewFileSize">128 KB &bull; Ready to upload</div>
                                                </div>
                                            </div>
                                            <span style="font-size: 0.74rem; font-weight: 700; background: #ecfdf5; color: #059669; padding: 4px 10px; border-radius: 9999px; border: 1px solid #a7f3d0;">
                                                ✓ File Selected
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Upload Progress Status -->
                                    <div id="uploadProgressStatus" style="display: none; margin-top: 1rem; padding: 0.85rem 1rem; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; color: #1e40af; font-size: 0.84rem; font-weight: 600; text-align: center;">
                                        ⏳ Uploading file and ingesting mobile numbers into <code>crm.bulkleads</code>... Please wait.
                                    </div>

                                    <div style="margin-top: 1.5rem; display: flex; justify-content: flex-end; gap: 0.75rem; align-items: center;">
                                        <button type="button" onclick="closeLeadUploadModal()" class="tele-btn-action" style="background: #f8fafc; border: 1px solid var(--card-border); color: #475569; padding: 0.6rem 1.25rem; font-size: 0.84rem; border-radius: 8px; font-weight: 600;">
                                            Cancel
                                        </button>
                                        <button type="submit" id="btnSubmitUpload" class="incharge-btn-submit" style="min-width: 220px; height: 42px; font-size: 0.88rem; display: inline-flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 14px rgba(16, 185, 129, 0.3);" disabled>
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"></path>
                                                <path d="M12 12v9"></path>
                                                <path d="m16 16-4-4-4 4"></path>
                                            </svg>
                                            <span>Upload &amp; Ingest Leads</span>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- RECENTLY UPLOADED FILES HISTORY TABLE -->
                <div class="portal-card-shell" style="margin-top: 1.5rem;">
                    <div class="portal-card-topbar" style="padding: 0.85rem 1.25rem;">
                        <div style="font-size: 0.95rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                            Recently Uploaded Files
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="crm-table" id="recentUploadedFilesTable">
                            <thead>
                                <tr>
                                    <th>File Name</th>
                                    <th>File Size</th>
                                    <th>Total Records</th>
                                    <th>New Leads Added</th>
                                    <th>Duplicates Skipped</th>
                                    <th>Upload Status</th>
                                    <th>Uploaded By</th>
                                    <th>Upload Date &amp; Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentUploadedFiles as $file)
                                    @php
                                        $fName = is_array($file) ? ($file['file_name'] ?? $file['filename'] ?? 'uploaded_leads.xlsx') : ($file->file_name ?? $file->filename ?? 'uploaded_leads.xlsx');
                                        $fSize = is_array($file) ? ($file['file_size'] ?? $file['filesize'] ?? 'N/A') : ($file->file_size ?? $file->filesize ?? 'N/A');
                                        $fTotal = is_array($file) ? ($file['total_records'] ?? 0) : ($file->total_records ?? 0);
                                        $fNew = is_array($file) ? ($file['new_leads_added'] ?? $file['inserted_count'] ?? 0) : ($file->new_leads_added ?? $file->inserted_count ?? 0);
                                        $fDup = is_array($file) ? ($file['duplicates_skipped'] ?? $file['duplicates_count'] ?? 0) : ($file->duplicates_skipped ?? $file->duplicates_count ?? 0);
                                        $fStatus = is_array($file) ? ($file['upload_status'] ?? $file['status'] ?? 'Completed') : ($file->upload_status ?? $file->status ?? 'Completed');
                                        $fUser = is_array($file) ? ($file['uploaded_by'] ?? '-') : ($file->uploaded_by ?? '-');
                                        $rawTime = is_array($file) ? ($file['upload_date_time'] ?? $file['uploaded_at'] ?? null) : ($file->upload_date_time ?? $file->uploaded_at ?? null);
                                        $fTime = $rawTime instanceof \Carbon\Carbon
                                            ? $rawTime->format('d M Y, h:i A')
                                            : ($rawTime ?? 'Just now');
                                    @endphp
                                    <tr>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <strong style="font-family: 'JetBrains Mono', monospace; font-size: 0.86rem; color: #0f172a;">
                                                    {{ $fName }}
                                                </strong>
                                            </div>
                                        </td>
                                        <td>
                                            <span style="font-size: 0.8rem; color: #64748b; font-weight: 600;">
                                                {{ $fSize }}
                                            </span>
                                        </td>
                                        <td>
                                            <strong style="font-size: 0.84rem; color: #0f172a;">
                                                {{ number_format($fTotal) }} Leads
                                            </strong>
                                        </td>
                                        <td>
                                            <span class="tracking-pill pill-done" style="font-weight: 700;">
                                                ✓ {{ number_format($fNew) }} New
                                            </span>
                                        </td>
                                        <td>
                                            @if($fDup > 0)
                                                <span class="tracking-pill pill-pending" style="font-weight: 700;">
                                                    ⚠️ {{ number_format($fDup) }} Skipped
                                                </span>
                                            @else
                                                <span class="tracking-pill pill-awaiting">0 Skipped</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="tracking-pill pill-done" style="font-weight: 700;">
                                                ✓ {{ $fStatus }}
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-size: 0.82rem; font-weight: 600; color: #0f172a;">
                                                {{ $fUser }}
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-size: 0.78rem; color: #64748b;">
                                                {{ $fTime }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="no-files-row">
                                        <td colspan="8" style="text-align: center; padding: 2.5rem; color: #94a3b8;">
                                            No files uploaded yet. Select an Excel or CSV file above to ingest leads.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <script>
                    function escapeHtmlLead(text) {
                        if (!text) return '';
                        const div = document.createElement('div');
                        div.textContent = text;
                        return div.innerHTML;
                    }

                    window.openLeadUploadModal = function() {
                        const modal = document.getElementById('leadUploadModal');
                        if (modal) {
                            modal.classList.add('active');
                            document.body.style.overflow = 'hidden';
                        }
                    };

                    window.closeLeadUploadModal = function() {
                        const modal = document.getElementById('leadUploadModal');
                        if (modal) {
                            modal.classList.remove('active');
                            document.body.style.overflow = '';
                        }
                    };

                    document.addEventListener('keydown', function(e) {
                        if (e.key === 'Escape') {
                            const modal = document.getElementById('leadUploadModal');
                            if (modal && modal.classList.contains('active')) {
                                window.closeLeadUploadModal();
                            }
                        }
                    });

                    function handleLeadFileSelected(input) {
                        const file = input.files ? input.files[0] : null;
                        const btn = document.getElementById('btnSubmitUpload');
                        const mainTxt = document.getElementById('dropzoneMainText');
                        const subTxt = document.getElementById('dropzoneSubText');
                        const filePreview = document.getElementById('fileSelectedBox');
                        const previewName = document.getElementById('previewFileName');
                        const previewSize = document.getElementById('previewFileSize');

                        if (file) {
                            mainTxt.innerHTML = 'Selected: <strong style="color: #2563eb;">' + escapeHtmlLead(file.name) + '</strong>';
                            subTxt.textContent = 'Click to change file';
                            if (previewName) previewName.textContent = file.name;
                            if (previewSize) previewSize.textContent = (file.size / 1024).toFixed(1) + ' KB • Ready for upload';
                            if (filePreview) filePreview.style.display = 'block';
                            if (btn) {
                                btn.disabled = false;
                                btn.style.pointerEvents = 'auto';
                                btn.style.opacity = '1';
                                btn.innerHTML = `
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"></path>
                                        <path d="M12 12v9"></path>
                                        <path d="m16 16-4-4-4 4"></path>
                                    </svg>
                                    <span>Upload &amp; Ingest Leads (${escapeHtmlLead(file.name)})</span>
                                `;
                            }
                        } else {
                            mainTxt.textContent = 'Click to select Excel/CSV file or drag & drop here';
                            subTxt.textContent = 'Supports .xlsx, .xls, .csv • Max file size 20MB';
                            if (filePreview) filePreview.style.display = 'none';
                            if (btn) {
                                btn.disabled = true;
                                btn.innerHTML = `
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"></path>
                                        <path d="M12 12v9"></path>
                                        <path d="m16 16-4-4-4 4"></path>
                                    </svg>
                                    <span>Upload &amp; Ingest Leads</span>
                                `;
                            }
                        }
                    }

                    // Form submit handler with AJAX and instant feedback
                    document.addEventListener('DOMContentLoaded', function() {
                        const form = document.getElementById('leadExcelUploadForm');
                        if (form) {
                            form.addEventListener('submit', function(e) {
                                e.preventDefault();
                                const btn = document.getElementById('btnSubmitUpload');
                                const input = document.getElementById('leadsFileInput');
                                const notifyArea = document.getElementById('uploadNotificationArea');
                                const progressDiv = document.getElementById('uploadProgressStatus');

                                if (!input || !input.files || input.files.length === 0) {
                                    alert('Please select an Excel or CSV file first.');
                                    return;
                                }

                                const file = input.files[0];

                                if (btn) {
                                    btn.style.pointerEvents = 'none';
                                    btn.style.opacity = '0.85';
                                    btn.innerHTML = '<span>⏳</span> Uploading and validating leads... Please wait';
                                }
                                if (progressDiv) {
                                    progressDiv.style.display = 'block';
                                }

                                const formData = new FormData(form);
                                const tokenInput = form.querySelector('input[name="_token"]');
                                const csrfToken = tokenInput ? tokenInput.value : '';

                                fetch(form.action, {
                                    method: 'POST',
                                    body: formData,
                                    headers: {
                                        'X-Requested-With': 'XMLHttpRequest',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': csrfToken
                                    }
                                })
                                .then(response => {
                                    return response.json().then(data => ({
                                        status: response.status,
                                        ok: response.ok,
                                        data: data
                                    }));
                                })
                                .then(res => {
                                    if (progressDiv) progressDiv.style.display = 'none';
                                    if (btn) {
                                        btn.style.pointerEvents = 'auto';
                                        btn.style.opacity = '1';
                                    }

                                    if (res.ok && res.data && res.data.success) {
                                        const d = res.data;
                                        // Show green success alert box
                                        if (notifyArea) {
                                            notifyArea.innerHTML = `
                                                <div class="upload-alert-box" style="background: #f0fdf4; border: 2px solid #22c55e; border-radius: 12px; padding: 1.25rem 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 4px 16px rgba(34,197,94,0.12); animation: fadeIn 0.3s ease;">
                                                    <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                                                        <div style="display: flex; align-items: flex-start; gap: 14px;">
                                                            <div style="width: 44px; height: 44px; border-radius: 50%; background: #dcfce7; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #16a34a; flex-shrink: 0; font-weight: 800;">
                                                                ✓
                                                            </div>
                                                            <div>
                                                                <div style="font-size: 1.15rem; font-weight: 800; color: #15803d;">
                                                                    File Uploaded Successfully!
                                                                </div>
                                                                <div style="font-size: 0.9rem; font-weight: 600; color: #166534; margin-top: 4px;">
                                                                    ${escapeHtmlLead(d.message)}
                                                                </div>
                                                                <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 10px; padding-top: 10px; border-top: 1px dashed #bbf7d0; font-size: 0.82rem;">
                                                                    <span style="background: #ffffff; border: 1px solid #bbf7d0; border-radius: 6px; padding: 4px 10px; font-weight: 700; color: #0f172a;">
                                                                        📊 Total Records: <span style="color: #2563eb;">${d.summary.total_rows}</span>
                                                                    </span>
                                                                    <span style="background: #ffffff; border: 1px solid #86efac; border-radius: 6px; padding: 4px 10px; font-weight: 700; color: #15803d;">
                                                                        🟢 New Leads Added: <span style="color: #16a34a;">${d.summary.inserted_count}</span>
                                                                    </span>
                                                                    ${d.summary.total_duplicates > 0 ? `
                                                                        <span style="background: #ffffff; border: 1px solid #fde047; border-radius: 6px; padding: 4px 10px; font-weight: 700; color: #854d0e;">
                                                                            ⚠️ Duplicates Skipped: <span style="color: #d97706;">${d.summary.total_duplicates}</span>
                                                                        </span>
                                                                    ` : ''}
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <a href="{{ route($rp . '.allocation', ['tab' => 'allocation']) }}" style="padding: 0.65rem 1.25rem; background: #16a34a; color: #ffffff; border-radius: 8px; font-size: 0.84rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 8px rgba(22,163,74,0.3);">
                                                            <span>Go to Leads Allocation &rarr;</span>
                                                        </a>
                                                    </div>
                                                </div>
                                            `;
                                            notifyArea.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                                        }

                                        // Append to Recently Uploaded Files table
                                        if (d.file_record) {
                                            const tableBody = document.querySelector('#recentUploadedFilesTable tbody');
                                            if (tableBody) {
                                                const emptyRow = tableBody.querySelector('.no-files-row');
                                                if (emptyRow) emptyRow.remove();

                                                const tr = document.createElement('tr');
                                                tr.innerHTML = `
                                                    <td>
                                                        <div style="display: flex; align-items: center; gap: 8px;">
                                                            <strong style="font-family: 'JetBrains Mono', monospace; font-size: 0.86rem; color: #0f172a;">
                                                                ${escapeHtmlLead(d.file_record.filename)}
                                                            </strong>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span style="font-size: 0.8rem; color: #64748b; font-weight: 600;">
                                                            ${escapeHtmlLead(d.file_record.filesize)}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <strong style="font-size: 0.84rem; color: #0f172a;">
                                                            ${d.file_record.total_records} Leads
                                                        </strong>
                                                    </td>
                                                    <td>
                                                        <span class="tracking-pill pill-done" style="font-weight: 700;">
                                                            ✓ ${d.file_record.inserted_count} New
                                                        </span>
                                                    </td>
                                                    <td>
                                                        ${d.file_record.duplicates_count > 0 ? `
                                                            <span class="tracking-pill pill-pending" style="font-weight: 700;">
                                                                ⚠️ ${d.file_record.duplicates_count} Skipped
                                                            </span>
                                                        ` : `
                                                            <span class="tracking-pill pill-awaiting">0 Skipped</span>
                                                        `}
                                                    </td>
                                                    <td>
                                                        <span class="tracking-pill pill-done" style="font-weight: 700;">
                                                            ✓ Completed
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span style="font-size: 0.82rem; font-weight: 600; color: #0f172a;">
                                                            ${escapeHtmlLead(d.file_record.uploaded_by)}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span style="font-size: 0.78rem; color: #64748b;">
                                                            ${escapeHtmlLead(d.file_record.uploaded_at)}
                                                        </span>
                                                    </td>
                                                `;
                                                tableBody.insertBefore(tr, tableBody.firstChild);
                                            }
                                        }

                                        // Update live metric counters in header
                                        const leadsBadge = document.getElementById('headerTotalLeadsBadge');
                                        const bulkBadge = document.getElementById('headerBulkLeadsBadge');
                                        if (d.summary) {
                                            const addedLeads = parseInt(d.summary.total_rows || d.summary.inserted_count || 0, 10) || 0;
                                            if (leadsBadge) {
                                                const currentLeads = parseInt((leadsBadge.textContent || '0').replace(/,/g, ''), 10) || 0;
                                                leadsBadge.textContent = (currentLeads + addedLeads).toLocaleString();
                                            }
                                            if (bulkBadge) {
                                                const currentBulk = parseInt((bulkBadge.textContent || '0').replace(/,/g, ''), 10) || 0;
                                                bulkBadge.textContent = (currentBulk + addedLeads).toLocaleString();
                                            }
                                        }

                                        // Reset form
                                        form.reset();
                                        handleLeadFileSelected(input);
                                        if (typeof window.closeLeadUploadModal === 'function') {
                                            window.closeLeadUploadModal();
                                        }
                                    } else {
                                        const errMsg = (res.data && res.data.message) ? res.data.message : 'An error occurred during file upload.';
                                        const modalNotify = document.getElementById('modalUploadNotificationArea');
                                        if (modalNotify) {
                                            modalNotify.innerHTML = `
                                                <div class="upload-alert-box" style="background: #fef2f2; border: 2px solid #ef4444; border-radius: 12px; padding: 1rem 1.25rem; margin-bottom: 1.25rem;">
                                                    <div style="font-size: 0.95rem; font-weight: 800; color: #991b1b;">Upload Failed</div>
                                                    <div style="font-size: 0.84rem; color: #b91c1c; font-weight: 600; margin-top: 3px;">${escapeHtmlLead(errMsg)}</div>
                                                </div>
                                            `;
                                        }
                                        if (notifyArea) {
                                            notifyArea.innerHTML = `
                                                <div class="upload-alert-box" style="background: #fef2f2; border: 2px solid #ef4444; border-radius: 12px; padding: 1.25rem 1.5rem; margin-bottom: 1.5rem; animation: fadeIn 0.3s ease;">
                                                    <div style="display: flex; align-items: center; gap: 14px;">
                                                        <div style="width: 44px; height: 44px; border-radius: 50%; background: #fee2e2; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; color: #dc2626; flex-shrink: 0; font-weight: 800;">
                                                            ✕
                                                        </div>
                                                        <div>
                                                            <div style="font-size: 1.05rem; font-weight: 800; color: #991b1b;">
                                                                Upload Failed / Error
                                                            </div>
                                                            <div style="font-size: 0.86rem; color: #b91c1c; font-weight: 600; margin-top: 4px;">
                                                                ${escapeHtmlLead(errMsg)}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            `;
                                            notifyArea.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                                        }
                                        if (btn) {
                                            btn.innerHTML = `
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"></path>
                                                    <path d="M12 12v9"></path>
                                                    <path d="m16 16-4-4-4 4"></path>
                                                </svg>
                                                <span>Try Again (${escapeHtmlLead(file.name)})</span>
                                            `;
                                        }
                                    }
                                })
                                .catch(err => {
                                    if (progressDiv) progressDiv.style.display = 'none';
                                    if (btn) {
                                        btn.style.pointerEvents = 'auto';
                                        btn.style.opacity = '1';
                                        btn.disabled = false;
                                        btn.innerHTML = `
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"></path>
                                                <path d="M12 12v9"></path>
                                                <path d="m16 16-4-4-4 4"></path>
                                            </svg>
                                            <span>Upload &amp; Ingest Leads</span>
                                        `;
                                    }
                                    if (notifyArea) {
                                        notifyArea.innerHTML = `
                                            <div class="upload-alert-box" style="background: #fef2f2; border: 2px solid #ef4444; border-radius: 12px; padding: 1.25rem 1.5rem; margin-bottom: 1.5rem;">
                                                <div style="display: flex; align-items: center; gap: 14px;">
                                                    <div style="width: 44px; height: 44px; border-radius: 50%; background: #fee2e2; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; color: #dc2626; flex-shrink: 0; font-weight: 800;">
                                                        ✕
                                                    </div>
                                                    <div>
                                                        <div style="font-size: 1.05rem; font-weight: 800; color: #991b1b;">
                                                            Network / Server Error
                                                        </div>
                                                        <div style="font-size: 0.86rem; color: #b91c1c; font-weight: 600; margin-top: 4px;">
                                                            Could not complete file upload. Please check your connection or file size.
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        `;
                                    }
                                });
                            });
                        }

                        // Drag and drop support
                        const dz = document.getElementById('uploadDropzone');
                        if (dz) {
                            ['dragenter', 'dragover'].forEach(eventName => {
                                dz.addEventListener(eventName, (e) => {
                                    e.preventDefault();
                                    e.stopPropagation();
                                    dz.style.borderColor = '#2563eb';
                                    dz.style.background = '#eff6ff';
                                }, false);
                            });
                            ['dragleave', 'drop'].forEach(eventName => {
                                dz.addEventListener(eventName, (e) => {
                                    e.preventDefault();
                                    e.stopPropagation();
                                    dz.style.borderColor = '#93c5fd';
                                    dz.style.background = '#f8fafc';
                                }, false);
                            });
                            dz.addEventListener('drop', (e) => {
                                const dt = e.dataTransfer;
                                const files = dt.files;
                                if (files.length > 0) {
                                    const input = document.getElementById('leadsFileInput');
                                    input.files = files;
                                    handleLeadFileSelected(input);
                                }
                            }, false);
                        }
                    });
                </script>
            @else
                <!-- PORTAL TABLE CARD -->
                <div class="portal-card-shell">
                <!-- Top Toolbar -->
                <div class="portal-card-topbar" style="padding: 0.55rem 0.95rem; gap: 0.5rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.65rem; width: 100%;">
                        <div class="filter-nav-pills" id="statusFilterPills">
                            @if($activeTab === 'input')
                                <button type="button" onclick="applyStatusFilter('all', this)" class="filter-nav-pill {{ ($statusFilter ?? 'all') === 'all' ? 'is-active' : '' }}" style="background: none; cursor: pointer;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: -2px; margin-right: 4px;">
                                        <rect x="3" y="3" width="7" height="7"></rect>
                                        <rect x="14" y="3" width="7" height="7"></rect>
                                        <rect x="14" y="14" width="7" height="7"></rect>
                                        <rect x="3" y="14" width="7" height="7"></rect>
                                    </svg>All Leads
                                </button>
                                <button type="button" onclick="applyStatusFilter('telecaller', this)" class="filter-nav-pill {{ ($statusFilter ?? '') === 'telecaller' ? 'is-active' : '' }}" style="background: none; cursor: pointer;">Telecaller Stage</button>
                                <button type="button" onclick="applyStatusFilter('register', this)" class="filter-nav-pill {{ ($statusFilter ?? '') === 'register' ? 'is-active' : '' }}" style="background: none; cursor: pointer;">Register Form</button>
                                <button type="button" onclick="applyStatusFilter('payment', this)" class="filter-nav-pill {{ in_array(($statusFilter ?? ''), ['payment', 'stage1']) ? 'is-active' : '' }}" style="background: none; cursor: pointer;">Payment Stage</button>
                                <button type="button" onclick="applyStatusFilter('personal', this)" class="filter-nav-pill {{ in_array(($statusFilter ?? ''), ['personal', 'stage2']) ? 'is-active' : '' }}" style="background: none; cursor: pointer;">Personal Details</button>
                                <button type="button" onclick="applyStatusFilter('academic', this)" class="filter-nav-pill {{ in_array(($statusFilter ?? ''), ['academic', 'stage3']) ? 'is-active' : '' }}" style="background: none; cursor: pointer;">Academic Details</button>
                            @elseif($activeTab === 'allotted')
                                <div style="font-size: 0.84rem; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 6px;">
                                    My Allotted Leads
                                </div>
                            @else
                                <div style="font-size: 0.84rem; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 6px;">
                                    Leads Table Directory
                                </div>
                            @endif
                        </div>

                        <div class="leads-dir-toolbar" style="display: flex; gap: 0.45rem; align-items: center; flex-wrap: wrap;">
                            @if($activeTab !== 'allotted')
                                <select id="allocStatusFilterSelect" onchange="applyExtraFilter('alloc_status', this.value)" style="padding: 0.38rem 0.65rem; border: 1.5px solid var(--card-border); border-radius: 0.45rem; font-size: 0.78rem; font-weight: 600; color: #334155; background: #ffffff; outline: none;">
                                    <option value="all" {{ ($allocStatusFilter ?? 'all') === 'all' ? 'selected' : '' }}>Status: All Leads</option>
                                    <option value="unallocated" {{ ($allocStatusFilter ?? '') === 'unallocated' ? 'selected' : '' }}>Unallocated (empcode = 0)</option>
                                    <option value="allocated" {{ ($allocStatusFilter ?? '') === 'allocated' ? 'selected' : '' }}>Allocated (empcode != 0)</option>
                                    <option value="completed" {{ ($allocStatusFilter ?? '') === 'completed' ? 'selected' : '' }}>Completed (In Exam Schedule)</option>
                                </select>

                                <select id="callerFilterSelect" onchange="applyExtraFilter('caller', this.value)" style="padding: 0.38rem 0.65rem; border: 1.5px solid var(--card-border); border-radius: 0.45rem; font-size: 0.78rem; font-weight: 600; color: #334155; background: #ffffff; outline: none;">
                                    <option value="all">Telecaller: All</option>
                                    @foreach($telecallers as $tc)
                                        <option value="{{ $tc->emp_code }}" {{ ($callerFilter ?? '') === $tc->emp_code ? 'selected' : '' }}>{{ $tc->full_name }} ({{ $tc->emp_code }})</option>
                                    @endforeach
                                </select>
                            @endif

                            @if($activeTab === 'input')
                                <select id="programFilterSelect" onchange="applyExtraFilter('program', this.value)" style="padding: 0.38rem 0.65rem; border: 1.5px solid var(--card-border); border-radius: 0.45rem; font-size: 0.78rem; font-weight: 600; color: #334155; background: #ffffff; outline: none;">
                                    <option value="all">Program: All</option>
                                    @foreach($availablePrograms as $prog)
                                        <option value="{{ $prog->program_id }}" {{ (string)($programFilter ?? '') === (string)$prog->program_id ? 'selected' : '' }}>{{ $prog->program_short_name }}</option>
                                    @endforeach
                                </select>
                            @endif

                            <!-- Search Input -->
                            <div class="leads-search-wrapper" style="position: relative; display: flex; align-items: center;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="position: absolute; left: 10px;">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                </svg>
                                <input type="text" id="liveSearchInput" value="{{ $searchQuery ?? '' }}" oninput="handleLiveSearch(this.value)" placeholder="{{ $activeTab === 'allocation' ? 'Search phone, empcode...' : 'Search name, phone, app #, CRM ID...' }}" style="padding: 0.4rem 2rem 0.4rem 2rem; border: 1.5px solid var(--card-border); border-radius: 0.45rem; font-size: 0.78rem; width: 190px; outline: none; transition: border-color 0.15s ease;">
                                <div class="live-search-spinner" id="searchSpinner"></div>
                            </div>

                            <!-- Filter Reset Button (Right of Search) -->
                            <button type="button"
                                    id="btnResetFilters"
                                    onclick="resetAllFilters()"
                                    title="Reset all search & filters to default"
                                    style="padding: 0.4rem 0.65rem; border: 1.5px solid var(--card-border); border-radius: 0.45rem; font-size: 0.78rem; font-weight: 600; color: #475569; background: #ffffff; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; outline: none; transition: all 0.15s ease;"
                                    onmouseover="this.style.background='#f1f5f9'; this.style.color='#0f172a';"
                                    onmouseout="this.style.background='#ffffff'; this.style.color='#475569';">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                                    <path d="M3 3v5h5"/>
                                </svg>
                                <span>Reset</span>
                            </button>

                            <!-- Table Size (Limit Enforced: Max Leads Table Size) (Right of Search) -->
                            <div class="leads-size-wrapper" style="display: inline-flex; align-items: center; gap: 4px; background: #ffffff; border: 1.5px solid var(--card-border); border-radius: 0.45rem; padding: 0.1rem 0.45rem; height: 32px;" title="Rows per page (Limit up to leads table size: {{ $maxPageLimit ?? 100 }})">
                                <label for="tablePageSizeInput" style="font-size: 0.74rem; font-weight: 700; color: #64748b; margin: 0; white-space: nowrap;">Size:</label>
                                <input type="number"
                                       id="tablePageSizeInput"
                                       min="1"
                                       max="{{ $maxPageLimit ?? 100 }}"
                                       value="{{ $perPage ?? request('per_page', 25) }}"
                                       oninput="enforcePageSizeLimit(this)"
                                       onchange="handlePageSizeChange(this.value)"
                                       onkeydown="if(event.key === 'Enter'){ event.preventDefault(); handlePageSizeChange(this.value); }"
                                       placeholder="25"
                                       title="Enter number of rows per page (Max limit: {{ $maxPageLimit ?? 100 }})"
                                       style="width: 65px; border: none; font-size: 0.78rem; font-weight: 700; color: #0f172a; text-align: center; outline: none; background: transparent; padding: 0;">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Clean Table Shell Container (Updated dynamically via Live Search) -->
                <div id="leadsTableContainer">
                    @include('leads::partials.leads_table', [
                        'leads' => $leads,
                        'activeTab' => $activeTab,
                        'stageEligibilityMap' => $stageEligibilityMap ?? [],
                        'latestStageTasksByPhone' => $latestStageTasksByPhone ?? collect(),
                        'latestStageTasksByAppli' => $latestStageTasksByAppli ?? collect(),
                    ])
                </div>
            </div>
            @endif
        </main>
    </div>
</div>

<!-- ================= POPUP ACTION MODAL ================= -->
<div class="wizard-overlay" id="wizardModal" onclick="closeWizardModalOnBackdrop(event)">
    <div class="wizard-modal-box" style="max-width: 580px;">
        <!-- Header -->
        <div class="wizard-modal-header">
            <div>
                <div class="candidate-header-info">
                    <span class="candidate-header-name" id="modalCandidateName">Candidate Assessment</span>
                    <span class="candidate-header-badge" id="modalCandidateAppNo">APP#</span>
                </div>
                <div class="candidate-header-sub" id="modalCandidateSub">Program: B.Tech | +91 9912996788</div>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeWizardModal()" title="Close Dialog">✕</button>
        </div>

        <!-- Modal Body Content -->
        <div class="modal-body-content" style="padding: 1.25rem 1.5rem;">
            <!-- Stage Call Task Details (Logged to crm.telecaller_leads_tasks) -->
            <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.85rem;">
                <div>
                    <label for="modalStageNameSelect" style="display: block; font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 0.35rem;">
                        Stage Name <span style="color: #ef4444;">*</span>
                    </label>
                    <select id="modalStageNameSelect" class="incharge-select incharge-input-no-icon" style="height: 38px; font-size: 0.8rem;">
                        <option value="Telecaller Stage">Telecaller Stage</option>
                        <option value="Register Form completed">Register Form completed</option>
                        <option value="Personal Details completed">Personal Details completed</option>
                        <option value="Academic Info completed">Academic Info completed</option>
                        <option value="Document Upload completed">Document Upload completed</option>
                        <option value="Fee Payment completed">Fee Payment completed</option>
                        <option value="Exam Slot Booking completed" id="optSlotBooking">Exam Slot Booking completed</option>
                    </select>
                </div>

                <div>
                    <label for="modalStageCallPerson" style="display: block; font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 0.35rem;">
                        Stage Call Person
                    </label>
                    <select id="modalStageCallPerson" class="incharge-select incharge-input-no-icon" style="height: 38px; font-size: 0.8rem;">
                        <option value="Student / Candidate">Student / Candidate</option>
                        <option value="Father">Father</option>
                        <option value="Mother">Mother</option>
                        <option value="Guardian">Guardian</option>
                        <option value="Brother / Sister">Brother / Sister</option>
                        <option value="Other Family Member">Other Family Member</option>
                    </select>
                </div>

                <div>
                    <label for="modalStageCallTime" style="display: block; font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 0.35rem;">
                        Stage Call Date &amp; Time
                    </label>
                    <input type="datetime-local" id="modalStageCallTime" class="incharge-input incharge-input-no-icon" style="height: 38px; font-size: 0.8rem;">
                </div>

                <div>
                    <label for="modalCallDuration" style="display: block; font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 0.35rem;">
                        Call Duration
                    </label>
                    <div class="duration-input-wrap" id="durationInputWrap">
                        <input type="text" id="modalCallDuration" class="incharge-input incharge-input-no-icon" style="height: 38px; font-size: 0.8rem; padding-right: 2.1rem; cursor: pointer;" placeholder="e.g. 5 mins" value="5 mins" onfocus="openDurationRoller()" onclick="openDurationRoller()">
                        <button type="button" class="duration-roller-trigger" onclick="toggleDurationRoller(event)" title="Select call duration">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Remarks -->
            <div class="remarks-field-box" style="margin-top: 1rem;">
                <label for="modalStageRemarks" style="font-size: 0.78rem; font-weight: 700; color: #475569; display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.35rem;">
                    <span>Telecaller Calling Remarks</span>
                    <span style="font-size: 0.68rem; color: #64748b; font-weight: 500; background: #e2e8f0; padding: 0.1rem 0.45rem; border-radius: 4px;">Saved in DB</span>
                </label>
                <textarea id="modalStageRemarks" class="remarks-textarea" rows="3" placeholder="Enter counseling notes, discussion summary, or callback details..."></textarea>
            </div>
        </div>

        <!-- Footer -->
        <div class="wizard-modal-footer">
            <div></div>
            <div style="display: flex; gap: 0.6rem; align-items: center;">
                <button type="button" class="tele-btn-action" style="background: #f8fafc; border: 1px solid var(--card-border); color: #475569; padding: 0.5rem 1rem;" onclick="closeWizardModal()">
                    Cancel
                </button>
                <button type="button" class="tele-btn-action tele-btn-wizard" onclick="saveActiveStageUpdate()" style="padding: 0.5rem 1.4rem;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                        <polyline points="17 21 17 13 7 13 7 21"></polyline>
                        <polyline points="7 3 7 8 15 8"></polyline>
                    </svg>
                    <span>Save Stage Status</span>
                </button>
            </div>
        </div>

        <!-- Student Previous Task History (shown when records exist in crm.telecaller_leads_tasks) -->
        <div id="modalStudentHistorySection" style="display: none; border-top: 1px solid var(--card-border); background: #f8fafc; padding: 0.9rem 1.75rem 1.15rem; max-height: 210px; overflow-y: auto;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.55rem;">
                <span style="font-size: 0.74rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em; color: #334155;">
                    Previous Telecaller History
                </span>
                <span id="modalHistoryCount" style="font-size: 0.7rem; font-weight: 700; color: #475569; background: #e2e8f0; padding: 1px 7px; border-radius: 999px;">0</span>
            </div>
            <div id="modalStudentHistoryList" style="display: flex; flex-direction: column; gap: 0.45rem;"></div>
        </div>
    </div>
</div>

<!-- ================= STUDENT STAGE PARTICULARS DETAIL MODAL (ALLOTTED LEADS & TRACKING) ================= -->
<div id="studentStageDetailModal" class="stage-detail-modal-backdrop" style="display: none;" onclick="if(event.target.id==='studentStageDetailModal') closeStudentStageModal()">
    <div class="stage-detail-modal-card">
        <!-- Modal Header Bar -->
        <div class="stage-detail-modal-header" style="padding: 1.15rem 1.5rem; background: #ffffff; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span id="modalStageIcon" style="font-size: 1.25rem;">📝</span>
                <div>
                    <h3 id="modalStageTitle" style="margin: 0; font-size: 1.15rem; font-weight: 800; color: #0f172a;">Registration Form Details</h3>
                    <div id="modalStageSubtitle" style="font-size: 0.76rem; color: #64748b; font-weight: 500; margin-top: 2px;">Candidate Assessment</div>
                </div>
            </div>
            <button type="button" class="reg-modal-close-icon-btn" onclick="closeStudentStageModal()" title="Close (Esc)">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <!-- Modal Body: Stage Content (dynamically populated) -->
        <div id="modalStageBody" class="stage-detail-modal-body">
            <!-- Dynamically populated based on clicked stage -->
        </div>

        <!-- Modal Footer Bar -->
        <div class="stage-detail-modal-footer">
            <div style="font-size: 0.78rem; color: #64748b; display: flex; align-items: center; gap: 6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                <span id="modalStageFooterNote">Candidate counseling particulars and telecaller logs.</span>
            </div>
            <div style="display: flex; gap: 10px;">
                <button type="button" class="btn-stage-modal-close" onclick="closeStudentStageModal()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                    <span>Close</span>
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .widget-call-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 36px;
        padding: 0 14px;
        border-radius: 9px;
        border: 1px solid #15803d;
        background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
        color: #ffffff;
        font-size: 0.8rem;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(22, 163, 74, 0.28);
        transition: all 0.16s ease;
    }
    .widget-call-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(22, 163, 74, 0.36);
        background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
    }
    .widget-call-btn:disabled {
        opacity: 0.72;
        cursor: not-allowed;
        transform: none;
    }
    .fcw-card {
        position: fixed;
        bottom: 24px;
        right: 24px;
        width: 390px;
        max-width: calc(100vw - 32px);
        background: #0f172a;
        color: #f8fafc;
        border-radius: 16px;
        box-shadow: 0 22px 55px rgba(15, 23, 42, 0.55);
        border: 1px solid rgba(255, 255, 255, 0.16);
        z-index: 2147483000;
        overflow: hidden;
        font-family: inherit;
    }
    .fcw-head {
        padding: 0.9rem 1.15rem;
        background: rgba(255, 255, 255, 0.08);
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    .fcw-body { padding: 1.05rem 1.15rem; }
    .fcw-btn {
        height: 38px;
        padding: 0 15px;
        border-radius: 8px;
        font-size: 0.84rem;
        font-weight: 700;
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: opacity 0.15s ease;
    }
    .fcw-btn:hover { opacity: 0.9; }
    .fcw-btn-end { background: #dc2626; color: #fff; }
    .fcw-btn-test { background: #2563eb; color: #fff; }
    .fcw-btn-ghost { background: rgba(255,255,255,0.12); color: #e2e8f0; }

    .stage-detail-modal-backdrop {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background: rgba(15, 23, 42, 0.65);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        z-index: 99999;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.25rem;
        animation: stageFadeIn 0.2s ease-out;
    }
    @keyframes stageFadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    .stage-detail-modal-card {
        background: #ffffff;
        border-radius: 18px;
        max-width: 880px;
        width: 100%;
        max-height: 90vh;
        display: flex;
        flex-direction: column;
        box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35);
        border: 1px solid #e2e8f0;
        overflow: hidden;
        animation: stageSlideUp 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }
    @keyframes stageSlideUp {
        from { transform: translateY(20px) scale(0.98); opacity: 0; }
        to { transform: translateY(0) scale(1); opacity: 1; }
    }
    .reg-modal-close-icon-btn {
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        width: 34px;
        height: 34px;
        border-radius: 8px;
        color: #64748b;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.15s ease;
    }
    .reg-modal-close-icon-btn:hover {
        background: #fee2e2;
        border-color: #fca5a5;
        color: #ef4444;
        transform: scale(1.05);
    }
    .stage-detail-modal-body {
        padding: 1.5rem 1.75rem;
        overflow-y: auto;
        flex: 1;
        min-height: 300px;
        max-height: calc(90vh - 170px);
    }
    .stage-detail-modal-footer {
        padding: 0.95rem 1.5rem;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .btn-stage-modal-close {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 8px !important;
        height: 38px !important;
        min-width: 100px !important;
        padding: 0 1.25rem !important;
        border: 1px solid #0f172a !important;
        background: #0f172a !important;
        color: #ffffff !important;
        border-radius: 8px !important;
        font-size: 0.84rem !important;
        font-weight: 700 !important;
        cursor: pointer !important;
        transition: all 0.18s ease-in-out !important;
    }
    .btn-stage-modal-close:hover {
        background: #1e293b !important;
        color: #ffffff !important;
    }
    .stage-info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 1rem;
    }
    .stage-info-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.75rem 0.95rem;
    }
    .stage-info-card .card-lbl {
        font-size: 0.72rem;
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 0.5px;
        color: #64748b;
        margin-bottom: 4px;
        display: block;
    }
    .stage-info-card .card-val {
        font-size: 0.92rem;
        font-weight: 600;
        color: #0f172a;
        display: block;
        word-break: break-word;
    }
    .stage-info-card .card-val.font-mono {
        font-family: 'JetBrains Mono', monospace;
    }
    .badge-paid {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #86efac;
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 0.78rem;
        font-weight: 700;
        display: inline-block;
    }
    .badge-fee-due {
        background: #fee2e2;
        color: #b91c1c;
        border: 1px solid #fca5a5;
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 0.78rem;
        font-weight: 700;
        display: inline-block;
    }
    .academic-card-block {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 1rem;
    }
    .academic-card-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.65rem 1rem;
        font-weight: 700;
        font-size: 0.85rem;
        color: #334155;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
</style>

<!-- ================= ADD LEAD INPUT MODAL ================= -->
<div class="wizard-overlay" id="addLeadModal" onclick="if(event.target.id==='addLeadModal') closeAddLeadModal()">
    <div class="wizard-modal-box" style="max-width: 520px;">
        <div class="wizard-modal-header">
            <div>
                <div class="candidate-header-name">Add New Candidate Lead</div>
                <div class="candidate-header-sub">Creates candidate in crm.student_registration with auto CRM ID</div>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeAddLeadModal()" title="Close">✕</button>
        </div>
        <form onsubmit="event.preventDefault(); submitAddLeadModal();" style="padding: 1.5rem 1.75rem;">
            <div style="display: grid; gap: 0.9rem;">
                <div>
                    <label class="incharge-label">Candidate Name <span class="required-dot">*</span></label>
                    <input type="text" id="newLeadName" class="incharge-input incharge-input-no-icon" required placeholder="Full Name">
                </div>
                <div>
                    <label class="incharge-label">Mobile Number (10 digits) <span class="required-dot">*</span></label>
                    <input type="text" id="newLeadPhone" class="incharge-input incharge-input-no-icon" required pattern="[0-9]{10}" maxlength="10" placeholder="e.g. 9876543210">
                </div>
                <div>
                    <label class="incharge-label">Email Address</label>
                    <input type="email" id="newLeadEmail" class="incharge-input incharge-input-no-icon" placeholder="student@example.com">
                </div>
                <div>
                    <label class="incharge-label">Program <span class="required-dot">*</span></label>
                    <select id="newLeadProgram" class="incharge-select incharge-input-no-icon" required>
                        @foreach($availablePrograms as $prog)
                            <option value="{{ $prog->program_id }}">{{ $prog->program_short_name }} — {{ $prog->program_long_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="incharge-label">Assign Telecaller (Optional)</label>
                    <select id="newLeadCaller" class="incharge-select incharge-input-no-icon">
                        <option value="">-- Leave Unallocated (Goes to Leads Allocation) --</option>
                        @foreach($telecallers as $tc)
                            <option value="{{ $tc->emp_code }}">{{ $tc->full_name }} ({{ $tc->emp_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div id="addLeadNotice" style="display: none; font-size: 0.8rem; font-weight: 600;"></div>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 0.65rem; margin-top: 1.25rem;">
                <button type="button" onclick="closeAddLeadModal()" class="tele-btn-action" style="background: #f8fafc; border: 1px solid var(--card-border); color: #475569; padding: 0.5rem 1rem;">Cancel</button>
                <button type="submit" id="btnSubmitNewLead" class="incharge-btn-submit" style="height: 36px; padding: 0 1.25rem;">Save Lead</button>
            </div>
        </form>
    </div>
</div>

<!-- ================= AUTO ALLOCATE MODAL WIDGET ================= -->
<div class="wizard-overlay" id="autoAllocateModal" onclick="if(event.target.id==='autoAllocateModal') closeAutoAllocateModal()">
    <div class="wizard-modal-box" style="max-width: 580px; max-height: 90vh; display: flex; flex-direction: column; border-radius: 14px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);">
        <div class="wizard-modal-header" style="flex-shrink: 0; background: linear-gradient(135deg, #1e1b4b 0%, #312e81 100%); padding: 1.15rem 1.5rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.1);">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 38px; height: 38px; border-radius: 10px; background: rgba(255,255,255,0.15); display: flex; align-items: center; justify-content: center; color: #fff;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/>
                    </svg>
                </div>
                <div>
                    <div class="candidate-header-name" style="color: #ffffff; font-size: 1.05rem; font-weight: 700;">Auto Allocate Leads</div>
                    <div class="candidate-header-sub" style="color: #c7d2fe; font-size: 0.76rem;">Sequential Round-Robin Distribution across Active Telecallers</div>
                </div>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeAutoAllocateModal()" title="Close" style="color: #ffffff; opacity: 0.8; font-size: 1.25rem;">✕</button>
        </div>

        <form id="autoAllocateForm" onsubmit="event.preventDefault(); executeAutoAllocate();" style="padding: 1.4rem 1.6rem; background: #ffffff; overflow-y: auto; flex: 1 1 auto;">
            <!-- Summary stats row (2 database-driven cards) -->
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.65rem; margin-bottom: 1.15rem;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 9px; padding: 0.65rem 0.5rem; text-align: center;">
                    <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: #64748b; margin-bottom: 2px;">Telecallers</div>
                    <div style="font-size: 1.25rem; font-weight: 800; color: #1e293b; line-height: 1.2;" id="autoModalTelecallerCount">{{ $telecallers->count() }}</div>
                    <div style="font-size: 0.66rem; color: #10b981; font-weight: 600;">Active</div>
                </div>
                <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 9px; padding: 0.65rem 0.5rem; text-align: center;">
                    <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; color: #2563eb; margin-bottom: 2px;">In Queue</div>
                    <div style="font-size: 1.25rem; font-weight: 800; color: #1d4ed8; line-height: 1.2;" id="autoModalAvailableCount">{{ $unallocatedCount ?? 0 }}</div>
                    <div style="font-size: 0.66rem; color: #2563eb; font-weight: 600;">Unallocated</div>
                </div>
            </div>

            <!-- Next in queue banner -->
            @php
                $nextName = $nextTelecallerInfo['next_telecaller']?->full_name ?? ($nextTelecallerInfo['next_telecaller']?->emp_code ?? 'None');
                $nextCode = $nextTelecallerInfo['next_telecaller']?->emp_code ?? '';
                $maxAllocatable = $unallocatedCount ?? 0;
            @endphp
            <div style="background: #fdf4ff; border: 1px solid #f0abfc; border-radius: 8px; padding: 0.65rem 0.95rem; margin-bottom: 1.15rem; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #c026d3;"></span>
                    <span style="font-size: 0.78rem; font-weight: 600; color: #86198f;">Next in Sequence:</span>
                </div>
                <div style="font-size: 0.8rem; font-weight: 700; color: #701a75;" id="autoModalNextTelecaller">
                    {{ $nextName }} @if($nextCode) <span style="font-weight: 500; font-size: 0.72rem; opacity: 0.85;">({{ $nextCode }})</span> @endif
                </div>
            </div>

            <!-- Input to specify count to allocate -->
            <div style="margin-bottom: 1.15rem;">
                <label for="autoAllocateCountInput" style="display: block; font-size: 0.82rem; font-weight: 700; color: #334155; margin-bottom: 0.4rem;">
                    Number of Students to Allocate <span class="required-dot" style="color: #ef4444;">*</span>
                </label>
                <div style="position: relative;">
                    <input
                        type="number"
                        id="autoAllocateCountInput"
                        name="count"
                        min="1"
                        max="{{ $maxAllocatable }}"
                        placeholder="Enter number (Max {{ number_format($maxAllocatable) }})"
                        class="incharge-input incharge-input-no-icon"
                        style="height: 42px; font-size: 0.92rem; font-weight: 600; padding: 0.5rem 0.85rem; border: 2px solid #cbd5e1; border-radius: 8px; width: 100%; box-sizing: border-box;"
                        required
                        oninput="validateAutoAllocateInput(this)"
                    >
                    <button type="button" onclick="setAutoAllocatePreset('max');" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); font-size: 0.72rem; font-weight: 700; background: #e0e7ff; color: #4338ca; border: none; border-radius: 5px; padding: 4px 8px; cursor: pointer;">
                        MAX ({{ number_format($maxAllocatable) }})
                    </button>
                </div>
                <div id="autoAllocateValidationMsg" style="font-size: 0.75rem; color: #64748b; margin-top: 5px;">
                    Enter a count between 1 and {{ number_format($maxAllocatable) }}. Leads are distributed sequentially in round-robin fashion across active telecallers.
                </div>
            </div>

            <!-- Telecaller Assigned Breakdown Drawer -->
            <details style="margin-bottom: 1.15rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.5rem 0.75rem; font-size: 0.76rem;">
                <summary style="font-weight: 700; color: #334155; cursor: pointer; user-select: none;">
                    View Telecaller Statuses ({{ $telecallers->count() }} Employees)
                </summary>
                <div style="max-height: 160px; overflow-y: auto; margin-top: 0.5rem; display: flex; flex-direction: column; gap: 4px;">
                    @foreach($telecallers as $tc)
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 4px 6px; background: #ffffff; border: 1px solid #f1f5f9; border-radius: 6px;">
                            <span style="font-weight: 600; color: #1e293b;">{{ $tc->full_name }} ({{ $tc->emp_code }})</span>
                            <span style="font-size: 0.72rem; font-weight: 700; color: #059669;">
                                {{ number_format($tc->assigned_count ?? 0) }} Assigned
                            </span>
                        </div>
                    @endforeach
                </div>
            </details>

            <!-- Action buttons -->
            <div style="display: flex; justify-content: flex-end; align-items: center; gap: 0.75rem; border-top: 1px solid #f1f5f9; padding-top: 1rem;">
                <button type="button" onclick="closeAutoAllocateModal()" class="tele-btn-action" style="background: #f8fafc; border: 1px solid #cbd5e1; color: #475569; padding: 0.55rem 1.15rem; font-size: 0.82rem; font-weight: 600; border-radius: 7px; cursor: pointer;">
                    Cancel
                </button>
                <button type="submit" id="btnConfirmAutoAllocate" class="incharge-btn-submit" style="height: 40px; padding: 0 1.4rem; font-size: 0.84rem; font-weight: 600; background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%); border: none; border-radius: 7px; color: #ffffff; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 10px rgba(79, 70, 229, 0.3);">
                    <svg id="autoAllocateSpinner" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display: none; animation: spin 1s linear infinite;">
                        <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
                        <path d="M12 2a10 10 0 0 1 10 10"></path>
                    </svg>
                    <span id="autoAllocateBtnText">Allocate Leads Now</span>
                </button>
            </div>
        </form>
    </div>
</div>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ================= DOWNLOAD LEADS MODAL ================= -->
<div class="wizard-overlay" id="leadDownloadModal" onclick="if(event.target.id==='leadDownloadModal') closeLeadDownloadModal()">
    <div class="wizard-modal-box" style="max-width: 490px; border-radius: 14px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);">
        <div class="wizard-modal-header" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); padding: 1.1rem 1.4rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.1);">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 36px; height: 36px; border-radius: 9px; background: rgba(255,255,255,0.12); display: flex; align-items: center; justify-content: center; color: #fff;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/>
                        <line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                </div>
                <div>
                    <div style="color: #ffffff; font-size: 1rem; font-weight: 700;">Download Leads Report</div>
                    <div style="color: #94a3b8; font-size: 0.74rem;">Export leads into Excel or PDF document</div>
                </div>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeLeadDownloadModal()" title="Close" style="color: #ffffff; opacity: 0.8; font-size: 1.25rem;">✕</button>
        </div>

        <form id="leadDownloadForm" onsubmit="event.preventDefault(); submitLeadDownload();" style="padding: 1.35rem 1.5rem; background: #ffffff;">
            <!-- Format Choice: Excel (.csv) vs PDF -->
            <div style="margin-bottom: 1.2rem;">
                <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.45rem;">
                    1. Select Format <span style="color: #ef4444;">*</span>
                </label>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                    <label id="formatCardExcel" style="border: 2px solid #10b981; background: #f0fdf4; border-radius: 10px; padding: 0.75rem 0.9rem; display: flex; align-items: center; gap: 10px; cursor: pointer; transition: all 0.2s;">
                        <input type="radio" name="download_format" value="excel" checked onchange="onDownloadFormatChange('excel')" style="accent-color: #059669; width: 16px; height: 16px;">
                        <div>
                            <div style="font-size: 0.85rem; font-weight: 700; color: #065f46;">📊 Excel (.csv)</div>
                            <div style="font-size: 0.7rem; color: #047857;">Spreadsheet Data</div>
                        </div>
                    </label>
                    <label id="formatCardPdf" style="border: 2px solid #e2e8f0; background: #f8fafc; border-radius: 10px; padding: 0.75rem 0.9rem; display: flex; align-items: center; gap: 10px; cursor: pointer; transition: all 0.2s;">
                        <input type="radio" name="download_format" value="pdf" onchange="onDownloadFormatChange('pdf')" style="accent-color: #dc2626; width: 16px; height: 16px;">
                        <div>
                            <div style="font-size: 0.85rem; font-weight: 700; color: #991b1b;">PDF Document</div>
                            <div style="font-size: 0.7rem; color: #7f1d1d;">Formatted PDF</div>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 3 Checkboxes: All Leads, Allocated, Not Allocated -->
            <div style="margin-bottom: 1.25rem;">
                <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.45rem;">
                    2. Select Category (Checkboxes) <span style="color: #ef4444;">*</span>
                </label>
                <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 0.85rem 1rem; display: flex; flex-direction: column; gap: 0.7rem;">
                    <!-- Checkbox 1: All Leads -->
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; font-size: 0.82rem; font-weight: 600; color: #1e293b;">
                        <input type="checkbox" id="dl_chk_all" name="dl_status[]" value="all" checked onchange="toggleDownloadAllCheckboxes(this)" style="width: 17px; height: 17px; accent-color: #0f172a; cursor: pointer;">
                        <span>All Leads <span style="font-size: 0.72rem; color: #64748b; font-weight: 500;">(Complete lead directory)</span></span>
                    </label>

                    <div style="height: 1px; background: #e2e8f0; margin: 1px 0;"></div>

                    <!-- Checkbox 2: Allocated -->
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; font-size: 0.82rem; font-weight: 600; color: #1e293b;">
                        <input type="checkbox" id="dl_chk_allocated" name="dl_status[]" value="allocated" checked onchange="onDownloadChildCheckboxChange()" style="width: 17px; height: 17px; accent-color: #10b981; cursor: pointer;">
                        <span>Allocated <span style="font-size: 0.72rem; color: #059669; font-weight: 500;">(Assigned to telecaller)</span></span>
                    </label>

                    <!-- Checkbox 3: Not Allocated -->
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; font-size: 0.82rem; font-weight: 600; color: #1e293b;">
                        <input type="checkbox" id="dl_chk_unallocated" name="dl_status[]" value="unallocated" checked onchange="onDownloadChildCheckboxChange()" style="width: 17px; height: 17px; accent-color: #f59e0b; cursor: pointer;">
                        <span>Not Allocated <span style="font-size: 0.72rem; color: #d97706; font-weight: 500;">(Unassigned pool)</span></span>
                    </label>
                </div>
                <div id="dlValidationMsg" style="display: none; font-size: 0.74rem; color: #ef4444; font-weight: 600; margin-top: 5px;">
                    Please select at least one checkbox to download.
                </div>
            </div>

            <!-- Modal Footer -->
            <div style="display: flex; justify-content: flex-end; align-items: center; gap: 0.75rem; border-top: 1px solid #f1f5f9; padding-top: 1rem;">
                <button type="button" onclick="closeLeadDownloadModal()" class="tele-btn-action" style="background: #f8fafc; border: 1px solid #cbd5e1; color: #475569; padding: 0.55rem 1.15rem; font-size: 0.82rem; font-weight: 600; border-radius: 7px; cursor: pointer;">
                    Cancel
                </button>
                <button type="submit" id="btnExecuteDownload" style="height: 38px; padding: 0 1.35rem; font-size: 0.82rem; font-weight: 600; background: #0f172a; border: none; border-radius: 7px; color: #ffffff; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 3px 8px rgba(15, 23, 42, 0.25);">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/>
                        <line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    <span>Download File</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ================= ALLOCATE CONFIRMATION MODAL ================= -->
<div class="wizard-overlay" id="allocateConfirmModal" onclick="if(event.target.id==='allocateConfirmModal') closeAllocateConfirmModal()">
    <div class="wizard-modal-box" style="max-width: 480px; border-radius: 14px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);">
        <div class="wizard-modal-header" style="background: linear-gradient(135deg, #065f46 0%, #047857 100%); padding: 1.1rem 1.4rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(255,255,255,0.1);">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 36px; height: 36px; border-radius: 9px; background: rgba(255,255,255,0.15); display: flex; align-items: center; justify-content: center; color: #fff;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <polyline points="16 11 18 13 22 9"/>
                    </svg>
                </div>
                <div>
                    <div style="color: #ffffff; font-size: 1rem; font-weight: 700;">Confirm Leads Allocation</div>
                    <div style="color: #a7f3d0; font-size: 0.74rem;">Review and confirm allocation details</div>
                </div>
            </div>
            <button type="button" class="btn-close-modal" onclick="closeAllocateConfirmModal()" title="Close" style="color: #ffffff; opacity: 0.8; font-size: 1.25rem;">✕</button>
        </div>

        <div style="padding: 1.35rem 1.5rem; background: #ffffff;">
            <div style="background: #f0fdf4; border: 1.5px solid #bbf7d0; border-radius: 10px; padding: 0.95rem 1.1rem; margin-bottom: 1.15rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; font-size: 0.82rem;">
                    <span style="color: #64748b; font-weight: 600;">Selected Telecaller:</span>
                    <strong style="color: #065f46; font-size: 0.86rem;" id="allocConfirmTelecallerName">-</strong>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.82rem;">
                    <span style="color: #64748b; font-weight: 600;">Allocation Target:</span>
                    <strong style="color: #065f46; font-size: 0.86rem;" id="allocConfirmTargetName">-</strong>
                </div>
            </div>
            <p style="font-size: 0.82rem; color: #475569; margin: 0 0 1.25rem 0; line-height: 1.45;">
                Click <strong>Confirm & Allocate</strong> below to assign these leads to the selected telecaller.
            </p>
            <div style="display: flex; justify-content: flex-end; align-items: center; gap: 0.75rem; border-top: 1px solid #f1f5f9; padding-top: 1rem;">
                <button type="button" onclick="closeAllocateConfirmModal()" class="tele-btn-action" style="background: #f8fafc; border: 1px solid #cbd5e1; color: #475569; padding: 0.55rem 1.15rem; font-size: 0.82rem; font-weight: 600; border-radius: 7px; cursor: pointer;">
                    Cancel
                </button>
                <button type="button" id="btnConfirmExecuteAllocate" onclick="executeInchargeAllocationConfirmed()" style="height: 38px; padding: 0 1.35rem; font-size: 0.82rem; font-weight: 600; background: #059669; border: none; border-radius: 7px; color: #ffffff; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 3px 8px rgba(5, 150, 105, 0.3);">
                    <span>Confirm & Allocate</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Toast -->
<!-- Call Duration 3-Column Roller Popover -->
<div id="durationRollerPopover" class="duration-roller-popover" role="dialog" aria-label="Call Duration Picker">
    <div class="duration-roller-headers">
        <div class="duration-roller-hdr">Hrs</div>
        <div class="duration-roller-hdr">Min</div>
        <div class="duration-roller-hdr">Sec</div>
    </div>
    <div class="duration-roller-cols">
        <div class="duration-roller-col" id="rollerColHrs"></div>
        <div class="duration-roller-col" id="rollerColMins"></div>
        <div class="duration-roller-col" id="rollerColSecs"></div>
    </div>
    <div class="duration-roller-footer">
        <span id="durationRollerPreview" style="font-size: 0.72rem; font-weight: 600; color: #475569;">00:05:00</span>
        <button type="button" class="duration-roller-done" onclick="closeDurationRoller()">Done</button>
    </div>
</div>

<!-- Clean Floating Toast Notification -->
<div id="teleToast">
    <span id="toastMsg">Stage updated successfully!</span>
</div>

<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    let currentCandidate = null;

    function showToast(msg, isError = false) {
        const toast = document.getElementById('teleToast');
        const toastMsg = document.getElementById('toastMsg');
        toastMsg.textContent = msg;
        toast.style.borderLeftColor = isError ? '#ef4444' : '#10b981';
        toast.style.display = 'flex';
        setTimeout(() => { toast.style.display = 'none'; }, 2800);
    }

    function openWizardModal(applinano, name, phone, program, stages = {}, remarks = '', currentStage = '', allowedStages = null) {
        currentCandidate = { applinano, name, phone, program, stages, remarks: remarks || '', currentStage: currentStage || '' };

        document.getElementById('modalCandidateName').textContent = name || 'Candidate Lead';
        document.getElementById('modalCandidateAppNo').textContent = (applinano && applinano !== '0') ? `APP: ${applinano}` : `PHONE: ${phone}`;
        document.getElementById('modalCandidateSub').textContent = `Program: ${program || 'UG'} | Contact: +91 ${phone}`;

        const callTimeInput = document.getElementById('modalStageCallTime');
        if (callTimeInput) {
            const now = new Date();
            const offsetMs = now.getTimezoneOffset() * 60000;
            callTimeInput.value = new Date(now.getTime() - offsetMs).toISOString().slice(0, 16);
        }

        const durationInput = document.getElementById('modalCallDuration');
        if (durationInput && !durationInput.value) durationInput.value = '5 mins';

        const remarksInput = document.getElementById('modalStageRemarks');
        if (remarksInput) {
            remarksInput.value = remarks || '';
        }

        const progUpper = String(program || '').toUpperCase();
        const appliUpper = String(applinano || '').toUpperCase();
        const isCandidatePhd = Boolean(
            progUpper.includes('PHD') || progUpper.includes('DOCTOR') ||
            appliUpper.startsWith('PHD') ||
            (allowedStages && allowedStages.is_phd === true)
        );

        const stageSelect = document.getElementById('modalStageNameSelect');
        if (stageSelect) {
            const permissions = (allowedStages && typeof allowedStages === 'object') ? allowedStages : {};
            for (let i = 0; i < stageSelect.options.length; i++) {
                const opt = stageSelect.options[i];
                if (opt.value === 'Telecaller Stage') {
                    opt.disabled = false;
                    opt.style.display = '';
                } else if (opt.value === 'Exam Slot Booking completed') {
                    if (isCandidatePhd) {
                        opt.disabled = true;
                        opt.style.display = 'none';
                    } else {
                        opt.disabled = !(permissions[opt.value] === true);
                        opt.style.display = '';
                    }
                } else {
                    opt.disabled = !(permissions[opt.value] === true);
                    opt.style.display = '';
                }
            }
            stageSelect.value = 'Telecaller Stage';
        }

        document.getElementById('wizardModal').classList.add('active');
        document.body.style.overflow = 'hidden';
        loadModalStudentHistory(applinano, phone);
    }

    function escapeHistoryHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function loadModalStudentHistory(applinano, phone) {
        const section = document.getElementById('modalStudentHistorySection');
        const list = document.getElementById('modalStudentHistoryList');
        const countEl = document.getElementById('modalHistoryCount');
        if (!section || !list) return;

        section.style.display = 'none';
        list.innerHTML = '';
        if (countEl) countEl.textContent = '0';

        const targetAppli = (applinano && applinano !== '') ? applinano : '0';
        const url = `${LEADS_BASE}/${encodeURIComponent(targetAppli)}/history?phone=${encodeURIComponent(phone || '')}`;

        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(res => res.ok ? res.json() : null)
            .then(data => {
                if (!data || !data.success || !Array.isArray(data.history) || data.history.length === 0) {
                    section.style.display = 'none';
                    return;
                }

                if (countEl) countEl.textContent = String(data.history.length);
                list.innerHTML = data.history.map(item => `
                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.55rem 0.75rem; font-size: 0.76rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
                            <span style="font-weight: 700; color: #0f172a;">${escapeHistoryHtml(item.stage_name)}</span>
                            <span style="font-size: 0.7rem; color: #64748b; font-family: 'JetBrains Mono', monospace;">
                                ${escapeHistoryHtml(item.stage_calltime)} &bull; ${escapeHistoryHtml(item.stage_call_duration)}
                            </span>
                        </div>
                        <div style="margin-top: 0.2rem; color: #475569; font-size: 0.73rem;">
                            <strong>Person:</strong> ${escapeHistoryHtml(item.stage_callperson)}${item.stage_remark ? ` &nbsp;|&nbsp; <strong>Remarks:</strong> ${escapeHistoryHtml(item.stage_remark)}` : ''}
                        </div>
                    </div>
                `).join('');
                section.style.display = 'block';
            })
            .catch(() => {
                section.style.display = 'none';
            });
    }

    const durationRollerState = { hrs: 0, mins: 5, secs: 0, initialized: false };

    function padTwo(val) {
        return String(val).padStart(2, '0');
    }

    function formatDurationText(hrs, mins, secs) {
        const parts = [];
        if (hrs > 0) parts.push(`${hrs} ${hrs === 1 ? 'hr' : 'hrs'}`);
        if (mins > 0 || (hrs === 0 && secs === 0)) parts.push(`${mins} ${mins === 1 ? 'min' : 'mins'}`);
        if (secs > 0) parts.push(`${secs} ${secs === 1 ? 'sec' : 'secs'}`);
        return parts.join(' ');
    }

    function parseDurationText(raw) {
        const str = String(raw || '').trim().toLowerCase();
        if (/^\d{1,2}:\d{2}(:\d{2})?$/.test(str)) {
            const segs = str.split(':').map(n => parseInt(n, 10) || 0);
            if (segs.length === 3) return { hrs: Math.min(23, segs[0]), mins: Math.min(59, segs[1]), secs: Math.min(59, segs[2]) };
            return { hrs: 0, mins: Math.min(59, segs[0]), secs: Math.min(59, segs[1]) };
        }
        const hMatch = str.match(/(\d+)\s*h/);
        const mMatch = str.match(/(\d+)\s*m/);
        const sMatch = str.match(/(\d+)\s*s/);
        const hrs = hMatch ? Math.min(23, parseInt(hMatch[1], 10)) : 0;
        const mins = mMatch ? Math.min(59, parseInt(mMatch[1], 10)) : 0;
        const secs = sMatch ? Math.min(59, parseInt(sMatch[1], 10)) : 0;
        if (!hMatch && !mMatch && !sMatch) return { hrs: 0, mins: 5, secs: 0 };
        return { hrs, mins, secs };
    }

    function buildRollerColumn(colId, maxVal, unitKey) {
        const col = document.getElementById(colId);
        if (!col) return;
        col.innerHTML = '';
        for (let i = 0; i <= maxVal; i++) {
            const item = document.createElement('div');
            item.className = 'duration-roller-item';
            item.dataset.val = String(i);
            item.textContent = padTwo(i);
            item.addEventListener('click', (e) => {
                e.stopPropagation();
                durationRollerState[unitKey] = i;
                syncDurationRollerUI(true);
            });
            col.appendChild(item);
        }
    }

    let activeDurationInputId = 'modalCallDuration';

    function getActiveDurationInput() {
        return document.getElementById(activeDurationInputId)
            || document.getElementById('stageModalCallDuration')
            || document.getElementById('modalCallDuration');
    }

    function initDurationRoller() {
        if (durationRollerState.initialized) return;
        buildRollerColumn('rollerColHrs', 23, 'hrs');
        buildRollerColumn('rollerColMins', 59, 'mins');
        buildRollerColumn('rollerColSecs', 59, 'secs');
        durationRollerState.initialized = true;

        document.addEventListener('click', (e) => {
            const pop = document.getElementById('durationRollerPopover');
            if (!pop || !pop.classList.contains('open')) return;
            const wrap = document.getElementById('durationInputWrap');
            const stageWrap = document.getElementById('stageDurationInputWrap');
            const isClickInWrap = (wrap && wrap.contains(e.target)) || (stageWrap && stageWrap.contains(e.target));
            if (!pop.contains(e.target) && !isClickInWrap) {
                closeDurationRoller();
            }
        });
    }

    function syncDurationRollerUI(updateInput = false) {
        const { hrs, mins, secs } = durationRollerState;
        const map = [
            { colId: 'rollerColHrs', val: hrs },
            { colId: 'rollerColMins', val: mins },
            { colId: 'rollerColSecs', val: secs },
        ];
        map.forEach(({ colId, val }) => {
            const col = document.getElementById(colId);
            if (!col) return;
            const items = col.querySelectorAll('.duration-roller-item');
            items.forEach((el) => {
                const isSel = parseInt(el.dataset.val, 10) === val;
                el.classList.toggle('is-selected', isSel);
                if (isSel) {
                    const targetTop = Math.max(0, el.offsetTop - 32);
                    col.scrollTo({ top: targetTop, behavior: 'smooth' });
                }
            });
        });

        const preview = document.getElementById('durationRollerPreview');
        if (preview) preview.textContent = `${padTwo(hrs)}:${padTwo(mins)}:${padTwo(secs)}`;

        if (updateInput) {
            const input = getActiveDurationInput();
            if (input) input.value = formatDurationText(hrs, mins, secs);
        }
    }

    function positionDurationRoller() {
        const pop = document.getElementById('durationRollerPopover');
        const input = getActiveDurationInput();
        if (!pop || !input) return;
        const rect = input.getBoundingClientRect();
        const popHeight = 254;
        const spaceBelow = window.innerHeight - rect.bottom;
        const topPos = spaceBelow >= popHeight + 12 ? rect.bottom + 6 : Math.max(8, rect.top - popHeight - 6);
        const leftPos = Math.min(window.innerWidth - 196, Math.max(8, rect.right - 184));
        pop.style.top = `${topPos}px`;
        pop.style.left = `${leftPos}px`;
    }

    function openDurationRoller(targetInputId) {
        if (targetInputId) {
            activeDurationInputId = targetInputId;
        }
        initDurationRoller();
        const input = getActiveDurationInput();
        const parsed = parseDurationText(input ? input.value : '5 mins');
        durationRollerState.hrs = parsed.hrs;
        durationRollerState.mins = parsed.mins;
        durationRollerState.secs = parsed.secs;
        const pop = document.getElementById('durationRollerPopover');
        if (pop) {
            if (pop.parentElement !== document.body) {
                document.body.appendChild(pop);
            }
            positionDurationRoller();
            pop.classList.add('open');
            syncDurationRollerUI(false);
        }
    }

    function closeDurationRoller() {
        const pop = document.getElementById('durationRollerPopover');
        if (pop) pop.classList.remove('open');
    }

    function toggleDurationRoller(e, targetInputId) {
        if (e) e.stopPropagation();
        if (targetInputId) {
            activeDurationInputId = targetInputId;
        }
        const pop = document.getElementById('durationRollerPopover');
        if (pop && pop.classList.contains('open')) {
            closeDurationRoller();
        } else {
            openDurationRoller(targetInputId);
        }
    }

    function closeWizardModal() {
        closeDurationRoller();
        document.getElementById('wizardModal').classList.remove('active');
        document.body.style.overflow = '';
    }

    function closeWizardModalOnBackdrop(e) {
        if (e.target.id === 'wizardModal') {
            closeWizardModal();
        }
    }

    function saveActiveStageUpdate() {
        if (!currentCandidate) return;
        const stageNameVal = document.getElementById('modalStageNameSelect')?.value || 'Telecaller Stage';
        const callPersonVal = document.getElementById('modalStageCallPerson')?.value || 'Student / Candidate';
        const callTimeVal = document.getElementById('modalStageCallTime')?.value || '';
        const callDurationVal = document.getElementById('modalCallDuration')?.value || '';
        const remarksVal = document.getElementById('modalStageRemarks')?.value || '';

        fetch(`${LEADS_BASE}/${currentCandidate.applinano}/update-stage`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                stage_name: stageNameVal,
                stage_callperson: callPersonVal,
                stage_calltime: callTimeVal,
                call_duration: callDurationVal,
                remarks: remarksVal
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast(`✓ ${stageNameVal} saved successfully!`);
                closeWizardModal();

                // Immediately refresh table in the background live without full page reload
                fetchLeadsTable(1, false);
            } else {
                showToast(data.message || 'Update failed', true);
            }
        })
        .catch(err => {
            showToast('Network error updating stage.', true);
        });
    }

    function updateLeadDisposition(applinano, newStatus) {
        fetch(`${LEADS_BASE}/${applinano}/update-status`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ status: newStatus })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast(`Lead status updated: ${newStatus}`);
                // Refresh table live
                fetchLeadsTable(1, false);
            } else {
                showToast(data.message || 'Status update failed', true);
            }
        })
        .catch(err => {
            showToast('Network error updating status.', true);
        });
    }

    // ================= LIVE SEARCH & FILTERING WITH DYNAMIC PAGINATION =================
    let searchDebounceTimer = null;
    const activeTabName = '{{ $activeTab ?? "input" }}';
    let activeFilterStatus = '{{ $statusFilter ?? "all" }}';
    let activeAllocStatus = '{{ $allocStatusFilter ?? "all" }}';
    let activeCallerFilter = '{{ $callerFilter ?? "all" }}';
    let activeProgramFilter = '{{ $programFilter ?? "all" }}';
    let currentSearchTerm = '{{ $searchQuery ?? "" }}';
    let activePerPage = parseInt('{{ $perPage ?? request("per_page", 25) }}', 10) || 25;
    const maxTableLimit = parseInt('{{ $maxPageLimit ?? 100 }}', 10) || 100;
    let currentPage = 1;

    function enforcePageSizeLimit(input) {
        let val = parseInt(input.value, 10);
        if (isNaN(val)) return;
        if (val > maxTableLimit) {
            input.value = maxTableLimit;
        } else if (val < 1 && input.value !== '') {
            input.value = 1;
        }
    }

    function handlePageSizeChange(val) {
        let parsed = parseInt(val, 10);
        if (isNaN(parsed) || parsed < 1) parsed = 25;
        if (parsed > maxTableLimit) parsed = maxTableLimit;

        const input = document.getElementById('tablePageSizeInput');
        if (input) input.value = parsed;

        activePerPage = parsed;
        fetchLeadsTable(1, true);
    }

    function resetAllFilters() {
        currentSearchTerm = '';
        const searchInput = document.getElementById('liveSearchInput');
        if (searchInput) searchInput.value = '';

        activeFilterStatus = 'all';
        document.querySelectorAll('#statusFilterPills .filter-nav-pill').forEach(btn => btn.classList.remove('is-active'));
        const allBtn = document.querySelector('#statusFilterPills .filter-nav-pill');
        if (allBtn) allBtn.classList.add('is-active');

        activeAllocStatus = 'all';
        const allocSelect = document.getElementById('allocStatusFilterSelect');
        if (allocSelect) allocSelect.value = 'all';

        activeCallerFilter = 'all';
        const callerSelect = document.getElementById('callerFilterSelect');
        if (callerSelect) callerSelect.value = 'all';

        activeProgramFilter = 'all';
        const progSelect = document.getElementById('programFilterSelect');
        if (progSelect) progSelect.value = 'all';

        activePerPage = 25;
        const sizeInput = document.getElementById('tablePageSizeInput');
        if (sizeInput) sizeInput.value = 25;

        fetchLeadsTable(1, true);
        showToast('✓ All filters reset to default');
    }

    function handleLiveSearch(query) {
        clearTimeout(searchDebounceTimer);
        const spinner = document.getElementById('searchSpinner');
        if (spinner) spinner.style.display = 'block';

        searchDebounceTimer = setTimeout(() => {
            currentSearchTerm = query;
            fetchLeadsTable(1);
        }, 300);
    }

    function applyStatusFilter(status, btnElement) {
        activeFilterStatus = status;
        document.querySelectorAll('#statusFilterPills .filter-nav-pill').forEach(el => el.classList.remove('is-active'));
        if (btnElement) btnElement.classList.add('is-active');

        fetchLeadsTable(1);
    }

    function applyExtraFilter(filterKey, val) {
        if (filterKey === 'alloc_status') activeAllocStatus = val || 'all';
        if (filterKey === 'caller') activeCallerFilter = val || 'all';
        if (filterKey === 'program') activeProgramFilter = val || 'all';
        fetchLeadsTable(1);
    }

    function fetchLeadsTable(page = 1, showSpinner = true) {
        currentPage = page;
        const spinner = document.getElementById('searchSpinner');
        if (showSpinner && spinner) spinner.style.display = 'block';

        const url = new URL('{{ route($rp . ".index") }}', window.location.origin);
        if (activeTabName) {
            url.searchParams.set('tab', activeTabName);
        }
        if (activeFilterStatus && activeFilterStatus !== 'all') {
            url.searchParams.set('status', activeFilterStatus);
        }
        if (activeAllocStatus && activeAllocStatus !== 'all') {
            url.searchParams.set('alloc_status', activeAllocStatus);
        }
        if (activeCallerFilter && activeCallerFilter !== 'all') {
            url.searchParams.set('caller', activeCallerFilter);
        }
        if (activeProgramFilter && activeProgramFilter !== 'all') {
            url.searchParams.set('program', activeProgramFilter);
        }
        if (currentSearchTerm.trim()) {
            url.searchParams.set('q', currentSearchTerm.trim());
        }
        if (activePerPage) {
            url.searchParams.set('per_page', activePerPage);
        }
        if (page > 1) {
            url.searchParams.set('page', page);
        }

        const prevScrollLeft = document.getElementById('allottedTableScroll')?.scrollLeft || 0;

        fetch(url.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'text/html'
            }
        })
        .then(res => res.text())
        .then(html => {
            const container = document.getElementById('leadsTableContainer');
            if (container) {
                container.innerHTML = html;
                attachPaginationListeners();
                if (typeof initAllottedDualScroll === 'function') {
                    initAllottedDualScroll();
                }
                if (prevScrollLeft > 0) {
                    const ts = document.getElementById('allottedTableScroll');
                    const topS = document.getElementById('allottedTopScroll');
                    if (ts) ts.scrollLeft = prevScrollLeft;
                    if (topS) topS.scrollLeft = prevScrollLeft;
                }
            }
        })
        .catch(err => {
            console.error('Error fetching leads table:', err);
        })
        .finally(() => {
            if (spinner) spinner.style.display = 'none';
        });
    }

    function openAddLeadModal() {
        const modal = document.getElementById('addLeadModal');
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeAddLeadModal() {
        const modal = document.getElementById('addLeadModal');
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    function openAutoAllocateModal() {
        const modal = document.getElementById('autoAllocateModal');
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
            const input = document.getElementById('autoAllocateCountInput');
            if (input) {
                input.value = '';
                setTimeout(() => input.focus(), 100);
            }
            const preview = document.getElementById('autoAllocatePreviewBox');
            if (preview) preview.style.display = 'none';
        }
    }

    function closeAutoAllocateModal() {
        const modal = document.getElementById('autoAllocateModal');
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    function setAutoAllocatePreset(val) {
        const input = document.getElementById('autoAllocateCountInput');
        const maxAvail = parseInt(input?.getAttribute('max') || '0', 10);
        if (!input) return;
        if (val === 'max') {
            input.value = maxAvail;
        } else {
            input.value = Math.min(val, maxAvail);
        }
        validateAutoAllocateInput(input);
    }

    function updateTelecallerBucketMeter() {
        const select = document.getElementById('inchargeTelecallerSelect');
        const meter = document.getElementById('telecallerBucketMeter');
        if (!select || !meter) return;
        meter.style.display = 'none';
    }

    function validateAutoAllocateInput(input) {
        const max = parseInt(input.getAttribute('max') || '0', 10);
        const val = parseInt(input.value || '0', 10);
        const msg = document.getElementById('autoAllocateValidationMsg');
        const btn = document.getElementById('btnConfirmAutoAllocate');

        if (isNaN(val) || val <= 0) {
            if (msg) {
                msg.style.color = '#ef4444';
                msg.textContent = 'Please enter a valid count greater than 0.';
            }
            if (btn) btn.disabled = true;
            return false;
        } else if (val > max) {
            if (msg) {
                msg.style.color = '#ef4444';
                msg.textContent = `Count cannot exceed ${max.toLocaleString()} unallocated leads in queue.`;
            }
            if (btn) btn.disabled = true;
            return false;
        } else {
            if (msg) {
                msg.style.color = '#10b981';
                msg.textContent = `✓ Ready. ${val.toLocaleString()} lead(s) will be distributed across active telecallers.`;
            }
            if (btn) btn.disabled = false;
            return true;
        }
    }

    function executeAutoAllocate() {
        const input = document.getElementById('autoAllocateCountInput');
        const val = parseInt(input?.value || '0', 10);
        const max = parseInt(input?.getAttribute('max') || '0', 10);

        if (!val || val <= 0 || val > max) {
            validateAutoAllocateInput(input);
            return;
        }

        const btn = document.getElementById('btnConfirmAutoAllocate');
        const spinner = document.getElementById('autoAllocateSpinner');
        const btnText = document.getElementById('autoAllocateBtnText');

        if (btn) btn.disabled = true;
        if (spinner) spinner.style.display = 'inline-block';
        if (btnText) btnText.textContent = 'Allocating...';

        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || (typeof csrfToken !== 'undefined' ? csrfToken : '');

        fetch('{{ route($rp . ".autoAllocate") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ count: val })
        })
        .then(async response => {
            let data = null;
            try {
                data = await response.json();
            } catch (jsonErr) {
                const text = await response.text();
                throw new Error(text || 'Invalid server response');
            }

            if (response.ok && data && data.success) {
                closeAutoAllocateModal();
                if (typeof showToast === 'function') {
                    showToast(`✓ ${data.message}`);
                } else {
                    alert(data.message);
                }
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            } else {
                alert((data && data.message) ? data.message : 'Auto allocation failed. Please try a smaller batch size.');
                if (btn) btn.disabled = false;
                if (spinner) spinner.style.display = 'none';
                if (btnText) btnText.textContent = 'Allocate Leads Now';
            }
        })
        .catch(err => {
            console.error('Auto allocation error:', err);
            const errMsg = (err && err.message && !err.message.includes('<html') && !err.message.includes('<!DOCTYPE'))
                ? err.message
                : 'Server busy or request timed out while allocating. The leads may still be processing in the background.';
            alert(errMsg);
            if (btn) btn.disabled = false;
            if (spinner) spinner.style.display = 'none';
            if (btnText) btnText.textContent = 'Allocate Leads Now';
        });
    }

    function submitAddLeadModal() {
        const btn = document.getElementById('btnSubmitNewLead');
        const notice = document.getElementById('addLeadNotice');
        if (btn) btn.disabled = true;
        if (notice) notice.style.display = 'none';

        fetch('{{ route("leads.storeInput") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                name: document.getElementById('newLeadName')?.value || '',
                phoneno: document.getElementById('newLeadPhone')?.value || '',
                emailid: document.getElementById('newLeadEmail')?.value || '',
                program_id: document.getElementById('newLeadProgram')?.value || '',
                empcode: document.getElementById('newLeadCaller')?.value || ''
            })
        })
        .then(r => r.json())
        .then(data => {
            if (btn) btn.disabled = false;
            if (data.success) {
                closeAddLeadModal();
                showToast(`✓ ${data.message}`);
                document.getElementById('newLeadName').value = '';
                document.getElementById('newLeadPhone').value = '';
                document.getElementById('newLeadEmail').value = '';
                fetchLeadsTable(1, true);
            } else {
                if (notice) {
                    notice.style.display = 'block';
                    notice.style.color = '#dc2626';
                    notice.textContent = '✕ ' + (data.message || 'Unable to save lead.');
                }
            }
        })
        .catch(err => {
            if (btn) btn.disabled = false;
            if (notice) {
                notice.style.display = 'block';
                notice.style.color = '#dc2626';
                notice.textContent = 'Server error while saving lead.';
            }
        });
    }

    function attachPaginationListeners() {
        const paginationLinks = document.querySelectorAll('#leadsTableContainer .tele-pagination-links a');
        paginationLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const href = this.getAttribute('href');
                if (href) {
                    const url = new URL(href, window.location.origin);
                    const page = url.searchParams.get('page') || 1;
                    fetchLeadsTable(page);
                }
            });
        });
    }

    // ================= LEADS INCHARGE ALLOCATION ACTIONS =================
    function toggleSelectAllLeads(checked) {
        document.querySelectorAll('.lead-select-chk').forEach(chk => {
            chk.checked = checked;
        });
        updateSelectedLeadsCount();
    }

    function updateSelectedLeadsCount() {
        const selected = document.querySelectorAll('.lead-select-chk:checked');
        const badge = document.getElementById('selectedCountBadge');
        const badgeBox = document.getElementById('selectedCountBadgeBox');
        if (badge) {
            badge.textContent = `${selected.length} Leads Selected`;
        }
        if (badgeBox) {
            if (selected.length > 0) {
                badgeBox.classList.add('has-selected');
            } else {
                badgeBox.classList.remove('has-selected');
            }
        }
    }

    function onInchargeTargetChange(val) {
        const customGroup = document.getElementById('inchargeCustomCountGroup');
        if (customGroup) {
            customGroup.style.display = (val === 'custom') ? 'block' : 'none';
        }
    }

    function submitInchargeAllocation() {
        const empSelect = document.getElementById('inchargeTelecallerSelect');
        const empCode = empSelect?.value;
        if (!empCode) {
            alert('Please choose a telecaller from the dropdown.');
            document.getElementById('customTelecallerTrigger')?.focus();
            empSelect?.focus();
            return;
        }

        const targetMode = document.getElementById('inchargeTargetSelect')?.value || 'selected';
        const stageName = 'Stage 1: Calling & Verification';
        const remarks = 'Allocated via Leads Incharge allocation portal';

        let leadKeys = [];
        if (targetMode === 'selected') {
            const checkedBoxes = Array.from(document.querySelectorAll('.lead-select-chk:checked'));
            if (checkedBoxes.length === 0) {
                alert('Please select at least one lead from the table using checkboxes, or choose a bucket size (100, 300, 500, 1000).');
                return;
            }
            leadKeys = checkedBoxes.map(chk => ({
                applino: chk.value,
                phoneno: chk.getAttribute('data-phone') || ''
            }));
        }

        const btn = document.getElementById('btnInchargeAllot');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = 'Allocating...';
        }

        fetch(`${LEADS_BASE}/allocate`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                empcode: empCode,
                allot_mode: targetMode,
                lead_keys: leadKeys,
                stage_name: stageName,
                stage_remark: remarks
            })
        })
        .then(res => res.json())
        .then(data => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<span>📤</span> Allocate to Telecaller';
            }

            if (data.success) {
                showToast(`✓ ${data.message}`);
                // Refresh table live from page 1 so allocated rows move down to last
                fetchLeadsTable(1, true);
                // Reset selected checkboxes count
                const badge = document.getElementById('selectedCountBadge');
                if (badge) badge.textContent = '0 Leads Selected';
                const badgeBox = document.getElementById('selectedCountBadgeBox');
                if (badgeBox) badgeBox.classList.remove('has-selected');
                const selectAll = document.getElementById('selectAllLeadsCheckbox');
                if (selectAll) selectAll.checked = false;
            } else {
                showToast(data.message || 'Allocation failed', true);
            }
        })
        .catch(err => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<span>📤</span> Allocate to Telecaller';
            }
            console.error('Allocation error:', err);
            showToast('Server error while allocating leads.', true);
        });
    }

    // ===== LEADS DOWNLOAD MODAL FUNCTIONS =====
    function openLeadDownloadModal() {
        const modal = document.getElementById('leadDownloadModal');
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
            const valMsg = document.getElementById('dlValidationMsg');
            if (valMsg) valMsg.style.display = 'none';
        }
    }

    function closeLeadDownloadModal() {
        const modal = document.getElementById('leadDownloadModal');
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    function onDownloadFormatChange(fmt) {
        const cardExcel = document.getElementById('formatCardExcel');
        const cardPdf = document.getElementById('formatCardPdf');
        if (fmt === 'excel') {
            if (cardExcel) {
                cardExcel.style.borderColor = '#10b981';
                cardExcel.style.background = '#f0fdf4';
            }
            if (cardPdf) {
                cardPdf.style.borderColor = '#e2e8f0';
                cardPdf.style.background = '#f8fafc';
            }
        } else {
            if (cardPdf) {
                cardPdf.style.borderColor = '#ef4444';
                cardPdf.style.background = '#fef2f2';
            }
            if (cardExcel) {
                cardExcel.style.borderColor = '#e2e8f0';
                cardExcel.style.background = '#f8fafc';
            }
        }
    }

    function toggleDownloadAllCheckboxes(allCheckbox) {
        const chkAlloc = document.getElementById('dl_chk_allocated');
        const chkUnalloc = document.getElementById('dl_chk_unallocated');
        if (chkAlloc) chkAlloc.checked = allCheckbox.checked;
        if (chkUnalloc) chkUnalloc.checked = allCheckbox.checked;
        const valMsg = document.getElementById('dlValidationMsg');
        if (valMsg) valMsg.style.display = 'none';
    }

    function onDownloadChildCheckboxChange() {
        const chkAll = document.getElementById('dl_chk_all');
        const chkAlloc = document.getElementById('dl_chk_allocated');
        const chkUnalloc = document.getElementById('dl_chk_unallocated');
        if (chkAlloc && chkUnalloc && chkAll) {
            if (chkAlloc.checked && chkUnalloc.checked) {
                chkAll.checked = true;
            } else {
                chkAll.checked = false;
            }
        }
        const valMsg = document.getElementById('dlValidationMsg');
        if (valMsg) valMsg.style.display = 'none';
    }

    function submitLeadDownload() {
        const formatInput = document.querySelector('input[name="download_format"]:checked');
        const format = formatInput ? formatInput.value : 'excel';

        const chkAll = document.getElementById('dl_chk_all');
        const chkAlloc = document.getElementById('dl_chk_allocated');
        const chkUnalloc = document.getElementById('dl_chk_unallocated');

        let statuses = [];
        if (chkAll && chkAll.checked) {
            statuses = ['all'];
        } else {
            if (chkAlloc && chkAlloc.checked) statuses.push('allocated');
            if (chkUnalloc && chkUnalloc.checked) statuses.push('unallocated');
        }

        if (statuses.length === 0) {
            const valMsg = document.getElementById('dlValidationMsg');
            if (valMsg) valMsg.style.display = 'block';
            return;
        }

        const url = `${LEADS_BASE}/download?format=${encodeURIComponent(format)}&status=${encodeURIComponent(statuses.join(','))}`;
        closeLeadDownloadModal();
        if (typeof showToast === 'function') {
            showToast('Preparing your leads download...');
        }
        window.location.href = url;
    }

    // ===== ALLOCATE CONFIRMATION MODAL FUNCTIONS =====
    function openAllocateConfirmModal() {
        const empSelect = document.getElementById('inchargeTelecallerSelect');
        const empCode = empSelect?.value;
        if (!empCode) {
            alert('Please choose a telecaller from the dropdown.');
            document.getElementById('customTelecallerTrigger')?.focus();
            empSelect?.focus();
            return;
        }

        const targetSelect = document.getElementById('inchargeTargetSelect');
        const targetMode = targetSelect?.value || 'selected';

        let targetLabel = '';
        if (targetMode === 'selected') {
            const checkedBoxes = Array.from(document.querySelectorAll('.lead-select-chk:checked'));
            if (checkedBoxes.length === 0) {
                alert('Please select at least one lead from the table using checkboxes, or choose a bucket size (100, 300, 500, 1000).');
                return;
            }
            targetLabel = `${checkedBoxes.length} Selected Checked Lead(s)`;
        } else {
            targetLabel = targetSelect.options[targetSelect.selectedIndex]?.text || targetMode;
        }

        const telecallerText = empSelect.options[empSelect.selectedIndex]?.text || empCode;

        const nameEl = document.getElementById('allocConfirmTelecallerName');
        const targetEl = document.getElementById('allocConfirmTargetName');
        if (nameEl) nameEl.textContent = telecallerText;
        if (targetEl) targetEl.textContent = targetLabel;

        const modal = document.getElementById('allocateConfirmModal');
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeAllocateConfirmModal() {
        const modal = document.getElementById('allocateConfirmModal');
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    function executeInchargeAllocationConfirmed() {
        closeAllocateConfirmModal();
        submitInchargeAllocation();
    }

    // ===== LIVE 15-SECOND AUTO-ALLOCATION ENGINE =====
    let isAutoAllocatingQueue = false;

    function updateMetricsAndBuckets(data) {
        if (!data) return;

        if (data.metrics) {
            const elTotal = document.getElementById('statTotalLeads');
            if (elTotal && data.metrics.total_leads !== undefined) elTotal.textContent = Number(data.metrics.total_leads).toLocaleString();

            const elAssigned = document.getElementById('statAssignedLeads');
            if (elAssigned && data.metrics.assigned_leads !== undefined) elAssigned.textContent = Number(data.metrics.assigned_leads).toLocaleString();

            const elAllocInBuckets = document.getElementById('statAllocatedInBuckets');
            if (elAllocInBuckets && data.metrics.assigned_leads !== undefined) elAllocInBuckets.textContent = Number(data.metrics.assigned_leads).toLocaleString();
        }

        if (data.unallocated_count !== undefined) {
            const elUnalloc = document.getElementById('statUnallocatedQueue');
            if (elUnalloc) elUnalloc.textContent = Number(data.unallocated_count).toLocaleString();

            const elPending = document.getElementById('statPendingLeads');
            if (elPending) elPending.textContent = Number(data.unallocated_count).toLocaleString();
        }

        // Dynamically update telecaller dropdown options and bucket stats
        if (data.telecallers && Array.isArray(data.telecallers)) {
            const sel = document.getElementById('inchargeTelecallerSelect');
            if (sel) {
                let totalRemainingCap = 0;
                let totalCurrentAssigned = 0;

                data.telecallers.forEach(tc => {
                    const empCode = String(tc.emp_code);
                    const assigned = parseInt(tc.assigned_count || '0', 10);
                    const remaining = Math.max(0, 10000 - assigned);
                    const isFull = assigned >= 10000;
                    totalCurrentAssigned += assigned;
                    totalRemainingCap += remaining;

                    for (let i = 0; i < sel.options.length; i++) {
                        if (sel.options[i].value === empCode) {
                            sel.options[i].setAttribute('data-assigned', assigned);
                            sel.options[i].text = `${tc.full_name} (${empCode})`;
                            break;
                        }
                    }
                });

                const elAvailSlots = document.getElementById('statAvailableBucketSlots');
                if (elAvailSlots) elAvailSlots.textContent = Number(totalRemainingCap).toLocaleString();

                const elAllocInBuckets = document.getElementById('statAllocatedInBuckets');
                if (elAllocInBuckets) elAllocInBuckets.textContent = Number(totalCurrentAssigned).toLocaleString();

                updateTelecallerBucketMeter();
            }
        }
    }

    function triggerAutoQueueCheck() {
        if (isAutoAllocatingQueue) return;
        const stageModalEl = document.getElementById('studentStageDetailModal');
        const isStageModalOpen = stageModalEl && window.getComputedStyle(stageModalEl).display !== 'none';
        const modalOpen = isStageModalOpen ||
                          document.getElementById('wizardModal')?.classList.contains('active') ||
                          document.getElementById('allocateConfirmModal')?.classList.contains('active') ||
                          document.getElementById('autoAllocateModal')?.classList.contains('active');
        if (modalOpen) return;

        // Perform 15s queue auto-allocation if on allocation tab or overview
        isAutoAllocatingQueue = true;
        fetch('{{ route($rp . ".autoAllocateQueue") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'


                      }
        })
        .then(res => res.json())
        .then(data => {
            const allocatedCount = Number(data.allocated_count ?? data.count ?? 0);
            if (data.success && allocatedCount > 0) {
                showToast(`⚡ Auto-Engine: Allocated ${allocatedCount.toLocaleString()} new lead(s) equally across telecallers in 10K bucket round-robin!`, 'success');
                fetchLeadsTable(currentPage, false);
                updateMetricsAndBuckets(data);
            }
        })





        .catch(err => {
            console.warn('15s auto-allocate check notice:', err);
        })
        .finally(() => {
            isAutoAllocatingQueue = false;
        });
    }

    // Attach listeners on initial document load
    document.addEventListener('DOMContentLoaded', () => {
        attachPaginationListeners();

        const empSel = document.getElementById('inchargeTelecallerSelect');
        if (empSel) {


                    empSel.addEventListener('change', updateTelecallerBucketMeter);
            updateTelecallerBucketMeter();
        }

       // Auto-allocation is handled strictly on the server schedule (leads:auto-allocate).
        // Refresh table/metrics every 60s without triggering duplicate browser-side allocation.
        setInterval(() => {
            if (typeof fetchLeadsTable === 'function') {
                fetchLeadsTable(currentPage, false);
            }
        }, 60000);  //-- 15min=900000 ,, 30min=1800000 ,,1hour=3600000,,2hours=7200000 ,, 6hours=21600000 ,, 2min=120000 ,, 5min=300000
    });

    // ===== CUSTOM DROPDOWN LOGIC (Replaces OS Browser Dropdown) =====
    window.toggleCustomDropdown = function(containerId) {








        const container = document.getElementById(containerId);
        if (!container) return;
        const wasOpen = container.classList.contains('is-open');

        // Close any other open custom dropdowns
        document.querySelectorAll('.custom-select-container.is-open').forEach(c => {
            if (c.id !== containerId) c.classList.remove('is-open');
        });

        container.classList.toggle('is-open', !wasOpen);
    };

    window.selectCustomOption = function(selectId, value, label, containerId) {
        const select = document.getElementById(selectId);
        if (select) {
            select.value = value;
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        const container = document.getElementById(containerId);
        if (container) {
            const valueSpan = container.querySelector('.custom-select-value');
            if (valueSpan) {
                valueSpan.textContent = label;
                if (value === '') {
                    valueSpan.classList.add('is-placeholder');
                } else {
                    valueSpan.classList.remove('is-placeholder');
                }
            }

            container.querySelectorAll('.custom-select-option').forEach(opt => {
                opt.classList.toggle('is-selected', opt.getAttribute('data-value') === String(value));
            });

            container.classList.remove('is-open');
        }
    };

    // Close on outside click
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.custom-select-container')) {
            document.querySelectorAll('.custom-select-container.is-open').forEach(c => {
                c.classList.remove('is-open');
            });
        }
    });

    // Close on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.custom-select-container.is-open').forEach(c => {
                c.classList.remove('is-open');
            });
            if (typeof window.closeStudentStageModal === 'function') {
                window.closeStudentStageModal();
            }
        }
    });

    @php
        $activeCounsellerCouponsPayload = ($activeCounsellerCoupons ?? collect())->map(function($c) {
            return [
                'id' => $c->id,
                'code' => $c->couponsno ?: ('CNS' . $c->id),
                'name' => $c->couponname ?: 'Counseller Concession',
                'discount' => (float) ($c->discountamount ?? 0),
                'quotaLeft' => ($c->coupcount && $c->coupstdcount) ? max(0, (int)$c->coupcount - (int)($c->coupcurrcount ?? 0)) : null,
            ];
        })->values();
    @endphp
    // Active Counseller Coupons available from CRM Master (finance.couponinfo where coupontype = 'COUNSELLER')
    window.ACTIVE_COUNSELLER_COUPONS = {!! json_encode($activeCounsellerCouponsPayload) !!};

    // ================= STUDENT STAGE PARTICULARS DETAIL MODAL CONTROLLER =================
    window.currentModalStudentData = null;
    window.currentModalActiveStage = 'registration';

    window.openStudentStageModal = function(leadKey, stage) {
        stage = stage || 'registration';
        let row = document.getElementById('student-row-' + leadKey);
        if (!row) {
            row = document.querySelector(`tr[data-student*='"leadKey":"${leadKey}"']`);
        }
        if (!row) {
            row = document.querySelector(`tr[data-student*="${leadKey}"]`);
        }
        if (!row) {
            console.error('Lead row not found for leadKey: ' + leadKey);
            return;
        }

        const rawData = row.getAttribute('data-student');
        if (!rawData) {
            console.error('Student data payload missing on row for leadKey: ' + leadKey);
            return;
        }

        try {
            const student = JSON.parse(rawData);
            window.currentModalStudentData = student;
            window.currentModalActiveStage = stage;
            window.callCompletedForModal = false;

            const iconEl = document.getElementById('modalStageIcon');
            const titleEl = document.getElementById('modalStageTitle');
            const subTitleEl = document.getElementById('modalStageSubtitle');
            const footerNoteEl = document.getElementById('modalStageFooterNote');
            const body = document.getElementById('modalStageBody');

            const safe = function(val, def) {
                if (def === undefined) def = '-';
                return (val !== undefined && val !== null && String(val).trim() !== '' && String(val).trim() !== 'null') ? val : def;
            };

            // Determine stage completion and mapped task name
            let isStageCompleted = false;
            let mappedStageName = 'Telecaller Stage';
            let stageLabel = 'Stage Assessment';

            if (stage === 'registration') {
                isStageCompleted = student.isRegistered === true;
                stageLabel = 'Register Form';
                mappedStageName = isStageCompleted ? 'Register Form completed' : 'Register Form Follow-up';
            } else if (stage === 'personal') {
                isStageCompleted = Boolean(student.personal && student.personal.isFilled);
                stageLabel = 'Personal Details';
                mappedStageName = isStageCompleted ? 'Personal Details completed' : 'Personal Details Follow-up';
            } else if (stage === 'academic') {
                isStageCompleted = Boolean(student.academic && student.academic.isFilled);
                stageLabel = 'Academic Info';
                mappedStageName = isStageCompleted ? 'Academic Info completed' : 'Academic Info Follow-up';
            } else if (stage === 'docs' || stage === 'application') {
                isStageCompleted = Boolean(student.docs && student.docs.isUploaded);
                stageLabel = 'Document Upload';
                mappedStageName = isStageCompleted ? 'Document Upload completed' : 'Document Upload Follow-up';
            } else if (stage === 'fee' || stage === 'payment') {
                const feeObj = student.fee || student.payment || {};
                isStageCompleted = Boolean(feeObj.isPaid === true || feeObj.isFilled === true);
                stageLabel = 'Fee Payment';
                mappedStageName = isStageCompleted ? 'Fee Payment completed' : 'Fee Payment Follow-up';
            } else if (stage === 'slot' || stage === 'vsat') {
                isStageCompleted = Boolean(student.slot && (student.slot.isDone || student.slot.isBooked || student.slot.isFilled));
                stageLabel = 'Exam Slot Booking';
                mappedStageName = isStageCompleted ? 'Exam Slot Booking completed' : 'Exam Slot Booking Follow-up';
            }

            // Current Local Datetime ISO for input prefill
            const now = new Date();
            const padZ = (n) => String(n).padStart(2, '0');
            const currentLocalIso = `${now.getFullYear()}-${padZ(now.getMonth() + 1)}-${padZ(now.getDate())}T${padZ(now.getHours())}:${padZ(now.getMinutes())}`;

            // Telecaller recorded task data
            const tc = student.telecaller || {};
            const tcCallPerson = safe(tc.callPerson, 'Student / Candidate');
            const tcCallDateTime = safe(tc.callDateTime, '30-11-2026 08:21 PM');
            const tcCallDuration = safe(tc.callDuration, '5 mins');
            const tcRemarks = safe(tc.remarks, '-');

            // Build Telecaller Calling Particulars Widget
            let telecallerWidgetHtml = `
                <div class="stage-telecaller-widget" style="margin-top: 1.5rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1.25rem 1.35rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                    <!-- Header -->
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.95rem; border-bottom: 1px dashed #cbd5e1; padding-bottom: 0.65rem;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 1.15rem;">📞</span>
                            <span style="font-size: 0.86rem; font-weight: 800; color: #1e293b; text-transform: uppercase; letter-spacing: 0.04em;">Telecaller Calling Particulars</span>
                        </div>
                        <span class="${isStageCompleted ? 'badge-paid' : 'badge-fee-due'}" style="font-size: 0.72rem; padding: 2px 8px;">
                            ${isStageCompleted ? '✓ ' + stageLabel + ' Completed' : '⏳ ' + stageLabel + ' Pending'}
                        </span>
                    </div>
            `;

            if (isStageCompleted) {
                // BLOCK INPUTS: Stage was completed, lock all inputs for this particular step
                telecallerWidgetHtml += `
                    <!-- Stage Locked Banner -->
                    <div style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 9px; padding: 0.7rem 1rem; display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 1rem;">
                        <div style="display: flex; align-items: center; gap: 8px; color: #166534; font-size: 0.82rem; font-weight: 700;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                            <span>Stage Completed: Telecaller inputs are locked for ${stageLabel}.</span>
                        </div>
                        <span class="badge-paid" style="font-size: 0.72rem;">✓ Inputs Blocked</span>
                    </div>

                    <!-- Locked Form Fields -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.85rem;">
                        <div>
                            <label style="display: block; font-size: 0.74rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 4px;">Stage Call Person</label>
                            <select id="stageModalCallPerson" class="incharge-select" disabled style="height: 38px; font-size: 0.82rem; width: 100%; background: #f1f5f9; cursor: not-allowed; opacity: 0.85; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px; font-weight: 600; color: #334155;">
                                <option value="${tcCallPerson}" selected>${tcCallPerson}</option>
                            </select>
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.74rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 4px;">Stage Call Date &amp; Time</label>
                            <input type="text" id="stageModalCallTime" class="incharge-input" disabled value="${tcCallDateTime}" style="height: 38px; font-size: 0.82rem; width: 100%; background: #f1f5f9; cursor: not-allowed; opacity: 0.85; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px; font-family: 'JetBrains Mono', monospace; font-weight: 600; color: #2563eb;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.74rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 4px;">Call Duration</label>
                            <input type="text" id="stageModalCallDuration" class="incharge-input" disabled value="${tcCallDuration}" style="height: 38px; font-size: 0.82rem; width: 100%; background: #f1f5f9; cursor: not-allowed; opacity: 0.85; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px; font-family: 'JetBrains Mono', monospace; font-weight: 700; color: #059669;">
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <label style="display: block; font-size: 0.74rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 4px;">Telecaller Calling Remarks</label>
                            <textarea id="stageModalRemarks" class="remarks-textarea" disabled rows="2" style="width: 100%; background: #f1f5f9; cursor: not-allowed; opacity: 0.85; border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px 10px; font-size: 0.82rem; resize: none; color: #334155;">${tcRemarks !== '-' ? tcRemarks : 'No calling remarks recorded.'}</textarea>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end; align-items: center; gap: 8px; margin-top: 0.85rem;">
                        <span style="font-size: 0.76rem; color: #64748b; font-weight: 600;">Telecaller inputs locked because this stage is completed.</span>
                        <button type="button" class="tele-btn-action" disabled style="background: #e2e8f0; color: #94a3b8; border: 1px solid #cbd5e1; cursor: not-allowed; padding: 0.45rem 1rem; border-radius: 7px; font-size: 0.8rem; font-weight: 700; display: inline-flex; align-items: center; gap: 5px;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                            <span>Locked</span>
                        </button>
                    </div>
                `;
            } else {
                // ACTIVE INPUTS: Stage is incomplete, allow telecaller to log call & update stage
                telecallerWidgetHtml += `
                    <!-- Active Form Fields -->
                    <div id="callMandatoryNotice" style="display: none; margin-bottom: 0.75rem; padding: 0.55rem 0.8rem; border-radius: 8px; background: #fef3c7; border: 1px solid #fcd34d; color: #92400e; font-size: 0.78rem; font-weight: 700;">
                        ✓ Call completed — Stage Call Date &amp; Time, Call Duration, and Calling Remarks are now mandatory. Click "Save Stage Status" before closing.
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.85rem;">
                        <div>
                            <label style="display: block; font-size: 0.74rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 4px;">
                                Stage Call Person <span style="color: #ef4444;">*</span>
                            </label>
                            <select id="stageModalCallPerson" class="incharge-select incharge-input-no-icon" style="height: 38px; font-size: 0.82rem; width: 100%; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px; background: #ffffff;">
                                <option value="Student / Candidate" ${tcCallPerson === 'Student / Candidate' ? 'selected' : ''}>Student / Candidate</option>
                                <option value="Father" ${tcCallPerson === 'Father' ? 'selected' : ''}>Father</option>
                                <option value="Mother" ${tcCallPerson === 'Mother' ? 'selected' : ''}>Mother</option>
                                <option value="Guardian" ${tcCallPerson === 'Guardian' ? 'selected' : ''}>Guardian</option>
                                <option value="Brother / Sister" ${tcCallPerson === 'Brother / Sister' ? 'selected' : ''}>Brother / Sister</option>
                                <option value="Other Family Member" ${tcCallPerson === 'Other Family Member' ? 'selected' : ''}>Other Family Member</option>
                            </select>
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.74rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 4px;">
                                Stage Call Date &amp; Time <span id="callTimeReqStar" style="display: none; color: #ef4444;">*</span>
                            </label>
                            <input type="datetime-local" id="stageModalCallTime" class="incharge-input incharge-input-no-icon" value="" style="height: 38px; font-size: 0.82rem; width: 100%; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 10px; background: #ffffff;">
                        </div>
                        <div>
                            <label for="stageModalCallDuration" style="display: block; font-size: 0.74rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 4px;">
                                Call Duration <span id="callDurReqStar" style="display: none; color: #ef4444;">*</span>
                            </label>
                            <div class="duration-input-wrap" id="stageDurationInputWrap" style="position: relative; width: 100%;">
                                <input type="text" id="stageModalCallDuration" class="incharge-input incharge-input-no-icon" style="height: 38px; font-size: 0.82rem; width: 100%; border: 1px solid #cbd5e1; border-radius: 8px; padding-right: 2.2rem; cursor: pointer; background: #ffffff; font-family: inherit; font-weight: 600; color: #0f172a;" placeholder="Auto-filled after call (or select)" value="" onfocus="openDurationRoller('stageModalCallDuration')" onclick="openDurationRoller('stageModalCallDuration')">
                                <button type="button" class="duration-roller-trigger" onclick="toggleDurationRoller(event, 'stageModalCallDuration')" title="Select call duration">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <polyline points="12 6 12 12 16 14"></polyline>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <label style="display: block; font-size: 0.74rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.03em; margin-bottom: 6px;">
                                ${IS_BULK_MODE ? 'BulkCounsellor Calling Remarks' : 'Telecaller Calling Remarks'}
                            </label>
                            <div id="callRadioGroup" style="display: flex; flex-wrap: wrap; gap: 0.55rem; margin-bottom: 0.55rem;">
                                ${['Interested', 'Not Interested', 'Call Me Later', 'Not Answered', 'Not Reachable / Switch Off'].map((opt, idx) => `
                                    <label style="display: inline-flex; align-items: center; gap: 5px; padding: 5px 10px; border: 1px solid #cbd5e1; border-radius: 7px; background: #ffffff; font-size: 0.78rem; font-weight: 600; color: #0f172a; cursor: pointer;">
                                        <input type="radio" name="callDisposition" value="${opt}" ${idx === 0 ? 'checked' : ''} onchange="onCallDispositionChange(this.value)" style="accent-color: #7f1d1d; cursor: pointer;">
                                        <span>${opt}</span>
                                    </label>
                                `).join('')}
                            </div>
                            <div id="callFollowupDateWrap" style="display: none; margin-bottom: 0.55rem;">
                                <label style="display: block; font-size: 0.74rem; font-weight: 700; color: #7f1d1d; margin-bottom: 4px;">
                                    Call Me Later Date (Today or Future Required) <span style="color: #dc2626;">*</span>
                                </label>
                                <input type="date" id="stageModalFollowupDate" min="${new Date().toISOString().split('T')[0]}" style="width: 220px; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 6px 10px; font-size: 0.82rem; font-weight: 600; background: #ffffff; color: #0f172a;">
                            </div>
                            <div id="callRemarksWrap" style="display: none;">
                                <textarea id="stageModalRemarks" class="remarks-textarea" rows="2" style="width: 100%; border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px 10px; font-size: 0.82rem; background: #ffffff; resize: vertical;" placeholder="Enter reason / callback notes..."></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Action Button -->
                    <div style="display: flex; justify-content: flex-end; align-items: center; gap: 0.65rem; flex-wrap: wrap; margin-top: 0.85rem;">
                        ${(student.phone && student.phone !== '-' && student.phone !== '0') ? `
                            <button type="button" id="widgetCallStudentBtn" class="widget-call-btn" style="height: 38px;" onclick="initiateWidgetCall()">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                </svg>
                                <span>Call to student</span>
                            </button>
                        ` : ''}
                        <button type="button" class="tele-btn-action tele-btn-wizard" onclick="saveStageModalUpdate('${student.leadKey}', '${mappedStageName}')" style="height: 38px; padding: 0 1.4rem; font-weight: 700; display: inline-flex; align-items: center; gap: 7px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                <polyline points="7 3 7 8 15 8"></polyline>
                            </svg>
                            <span>Save Stage Status</span>
                        </button>
                    </div>
                `;
            }

            // Previous Telecaller History Section
            telecallerWidgetHtml += `
                    <!-- Telecaller Previous History -->
                    <div style="margin-top: 1.25rem; border-top: 1px solid #e2e8f0; padding-top: 0.85rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.65rem;">
                            <div style="display: flex; align-items: center; gap: 7px; font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em; color: #1e293b;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polyline points="12 6 12 12 14 14"></polyline>
                                </svg>
                                <span>Previous Telecaller History</span>
                            </div>
                            <span id="stageModalHistoryCount" style="font-size: 0.7rem; font-weight: 700; color: #475569; background: #e2e8f0; padding: 1px 7px; border-radius: 999px;">...</span>
                        </div>
                        <div id="stageModalHistoryList" style="display: flex; flex-direction: column; gap: 0.45rem; max-height: 190px; overflow-y: auto;">
                            <div style="font-size: 0.74rem; color: #94a3b8; padding: 0.35rem 0;">Loading history...</div>
                        </div>
                    </div>
                </div>
            `;

            let mainContentHtml = '';

            if (stage === 'registration') {
                if (iconEl) iconEl.textContent = '📝';
                if (titleEl) titleEl.textContent = 'Registration Form Details';
                if (subTitleEl) subTitleEl.textContent = 'Candidate Assessment & Basic Profile';
                if (footerNoteEl) footerNoteEl.textContent = 'Verified candidate registration form particulars.';

                const isReg = student.isRegistered === true;
                mainContentHtml = `
                    <div class="stage-info-grid">
                        <div class="stage-info-card">
                            <span class="card-lbl">Application Number</span>
                            <span class="card-val font-mono" style="color: #1e40af; font-weight: 700;">${safe(student.appliNo)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Student Full Name</span>
                            <span class="card-val" style="font-weight: 700;">${safe(student.name)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Primary Mobile Number</span>
                            <span class="card-val font-mono">+91 ${safe(student.phone)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Email Address</span>
                            <span class="card-val">${safe(student.email)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Campus Applied</span>
                            <span class="card-val" style="color: #4338ca; font-weight: 700;">${safe(student.campus)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Program Level / Program</span>
                            <span class="card-val">${safe(student.programLevel)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Branch / Specialization</span>
                            <span class="card-val">${safe(student.branch)}</span>
                        </div>


                                                <div class="stage-info-card">
                            <span class="card-lbl">Registration Date</span>
                            <span class="card-val font-mono">${safe(student.regDate)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Referee By</span>
                            <span class="card-val">${safe(student.referredBy)}${student.referredEmpCode && student.referredEmpCode !== '-' ? ' (Emp: ' + safe(student.referredEmpCode) + ')' : ''}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Registration Status</span>
                            <span class="card-val">
                                ${isReg




                                    ? '<span class="badge-paid">✓ Completed / Registered</span>'
                                    : '<span class="badge-fee-due">⏳ Pending Registration</span>'}
                            </span>
                        </div>
                    </div>
                `;
            } else if (stage === 'personal') {
                if (iconEl) iconEl.textContent = '👤';
                if (titleEl) titleEl.textContent = 'Personal Details';
                if (subTitleEl) subTitleEl.textContent = 'Candidate Family, Identity, and Residential Particulars';
                if (footerNoteEl) footerNoteEl.textContent = 'Candidate family, identity, and residential particulars.';

                const per = student.personal || {};
                mainContentHtml = `
                    ${!per.isFilled ? `
                        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.75rem 1rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; margin-bottom: 1rem;">
                            <span style="font-size: 0.84rem; color: #64748b;">Candidate personal particulars have not been submitted yet.</span>
                            <span class="badge-fee-due">⏳ Personal Details Pending</span>
                        </div>
                    ` : ''}
                    <div class="stage-info-grid">
                        <div class="stage-info-card">
                            <span class="card-lbl">Application Number</span>
                            <span class="card-val font-mono" style="color: #1e40af; font-weight: 700;">${safe(student.appliNo)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Student Full Name</span>
                            <span class="card-val" style="font-weight: 700;">${safe(student.name)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Father / Guardian Name</span>
                            <span class="card-val">${safe(per.parentName)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Parent Mobile Number</span>
                            <span class="card-val font-mono">${per.parentPhone && per.parentPhone !== '-' ? '+91 ' + safe(per.parentPhone) : '-'}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Date of Birth</span>
                            <span class="card-val">${safe(per.dob)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Gender</span>
                            <span class="card-val">${safe(per.gender)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Caste Category</span>
                            <span class="card-val">${safe(per.caste)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Village / Street</span>
                            <span class="card-val">${safe(per.village)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">City / Mandal</span>
                            <span class="card-val">${safe(per.city)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">District</span>
                            <span class="card-val">${safe(per.district)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">State</span>
                            <span class="card-val">${safe(per.state)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">PIN Code</span>
                            <span class="card-val font-mono">${safe(per.pincode)}</span>
                        </div>
                        <div class="stage-info-card" style="grid-column: 1 / -1;">
                            <span class="card-lbl">Referred By / Portal Channel</span>
                            <span class="card-val">${safe(per.referredBy)}</span>
                        </div>
                    </div>
                `;
            } else if (stage === 'academic') {
                if (iconEl) iconEl.textContent = '🎓';
                if (titleEl) titleEl.textContent = 'Academic Details';
                if (subTitleEl) subTitleEl.textContent = 'Candidate Qualification, School/College Records & Scores';
                if (footerNoteEl) footerNoteEl.textContent = 'Candidate qualification, school/college records, and score particulars.';

                const aca = student.academic || {};
                const hasTenthMarks = aca.tenthMarks && aca.tenthMarks !== '-' && aca.tenthMarks !== 'null';
                const hasInterMarks = aca.interMarks && aca.interMarks !== '-' && aca.interMarks !== 'null';
                const tenthBadge = hasTenthMarks
                    ? `<span class="badge-paid">${safe(aca.tenthMarks)}</span>`
                    : `<span class="badge-fee-due" style="background: #f8fafc; color: #64748b; border: 1px solid #cbd5e1; font-weight: 600;">Not Filled</span>`;
                const interBadge = hasInterMarks
                    ? `<span class="badge-paid">${safe(aca.interMarks)}</span>`
                    : `<span class="badge-fee-due" style="background: #f8fafc; color: #64748b; border: 1px solid #cbd5e1; font-weight: 600;">Not Filled</span>`;
                const tenthScoreVal = hasTenthMarks
                    ? `<span class="card-val font-mono" style="color: #15803d; font-weight: 700;">${safe(aca.tenthMarks)}</span>`
                    : `<span class="card-val" style="color: #64748b;">-</span>`;
                const interScoreVal = hasInterMarks
                    ? `<span class="card-val font-mono" style="color: #15803d; font-weight: 700;">${safe(aca.interMarks)}</span>`
                    : `<span class="card-val" style="color: #64748b;">-</span>`;

                mainContentHtml = `
                    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                        ${!aca.isFilled ? `
                            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.75rem 1rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                                <span style="font-size: 0.84rem; color: #64748b;">Academic qualification records have not been submitted by the candidate yet.</span>
                                <span class="badge-fee-due">⏳ Details Pending</span>
                            </div>
                        ` : ''}

                        <!-- Class 10 / Secondary Section -->
                        <div class="academic-card-block">
                            <div class="academic-card-header">
                                <span style="display: flex; align-items: center; gap: 8px;">
                                    <span>🏫</span>
                                    <span>Class 10 / Secondary School Particulars</span>
                                </span>
                                ${tenthBadge}
                            </div>
                            <div style="padding: 1rem 1.15rem;">
                                <div class="stage-info-grid">
                                    <div class="stage-info-card">
                                        <span class="card-lbl">School Name</span>
                                        <span class="card-val" style="font-weight: 700;">${safe(aca.tenthSchool)}</span>
                                    </div>
                                    <div class="stage-info-card">
                                        <span class="card-lbl">Board of Education</span>
                                        <span class="card-val">${safe(aca.tenthBoard)}</span>
                                    </div>
                                    <div class="stage-info-card">
                                        <span class="card-lbl">School City / Location</span>
                                        <span class="card-val">${safe(aca.tenthCity)}</span>
                                    </div>
                                    <div class="stage-info-card">
                                        <span class="card-lbl">Passing Year</span>
                                        <span class="card-val font-mono">${safe(aca.tenthYear)}</span>
                                    </div>
                                    <div class="stage-info-card">
                                        <span class="card-lbl">Score / CGPA</span>
                                        ${tenthScoreVal}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Class 12 / Intermediate Section -->
                        <div class="academic-card-block">
                            <div class="academic-card-header">
                                <span style="display: flex; align-items: center; gap: 8px;">
                                    <span>🏛️</span>
                                    <span>Class 12 / Intermediate / PU-2 Particulars</span>
                                </span>
                                ${interBadge}
                            </div>
                            <div style="padding: 1rem 1.15rem;">
                                <div class="stage-info-grid">
                                    <div class="stage-info-card">
                                        <span class="card-lbl">College / Junior College</span>
                                        <span class="card-val" style="font-weight: 700;">${safe(aca.interCollege)}</span>
                                    </div>
                                    <div class="stage-info-card">
                                        <span class="card-lbl">Study Board</span>
                                        <span class="card-val">${safe(aca.interBoard)}</span>
                                    </div>
                                    <div class="stage-info-card">
                                        <span class="card-lbl">College City</span>
                                        <span class="card-val">${safe(aca.interCity)}</span>
                                    </div>
                                    <div class="stage-info-card">
                                        <span class="card-lbl">Passing Year</span>
                                        <span class="card-val font-mono">${safe(aca.interYear)}</span>
                                    </div>
                                    <div class="stage-info-card">
                                        <span class="card-lbl">Score / Percentage</span>
                                        ${interScoreVal}
                                    </div>
                                    <div class="stage-info-card">
                                        <span class="card-lbl">Result Status</span>
                                        <span class="card-val">${safe(aca.interStatus)}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        ${aca.ugCollege && aca.ugCollege !== '-' ? `
                        <!-- Undergraduate Degree Section -->
                        <div class="academic-card-block">
                            <div class="academic-card-header">
                                <span style="display: flex; align-items: center; gap: 8px;">
                                    <span>🎓</span>
                                    <span>Undergraduate Degree Particulars</span>
                                </span>
                                <span class="badge-paid">${safe(aca.ugMarks)}</span>
                            </div>
                            <div style="padding: 1rem 1.15rem;">
                                <div class="stage-info-grid">
                                    <div class="stage-info-card">
                                        <span class="card-lbl">College Name</span>
                                        <span class="card-val" style="font-weight: 700;">${safe(aca.ugCollege)}</span>
                                    </div>
                                    <div class="stage-info-card">
                                        <span class="card-lbl">University / Board</span>
                                        <span class="card-val">${safe(aca.ugUniversity)}</span>
                                    </div>
                                    <div class="stage-info-card">
                                        <span class="card-lbl">Passing Year</span>
                                        <span class="card-val font-mono">${safe(aca.ugYear)}</span>
                                    </div>
                                    <div class="stage-info-card">
                                        <span class="card-lbl">Score / CGPA</span>
                                        <span class="card-val font-mono" style="color: #15803d; font-weight: 700;">${safe(aca.ugMarks)}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        ` : ''}

                        ${aca.pgCollege && aca.pgCollege !== '-' ? `
                        <!-- Postgraduate Degree Section -->
                        <div class="academic-card-block">
                            <div class="academic-card-header">
                                <span style="display: flex; align-items: center; gap: 8px;">
                                    <span>🏛️</span>
                                    <span>Postgraduate (PG / Master's) Degree Particulars</span>
                                </span>
                                <span class="badge-paid">${safe(aca.pgMarks)}</span>
                            </div>
                            <div style="padding: 1rem 1.15rem;">
                                <div class="stage-info-grid">
                                    <div class="stage-info-card">
                                        <span class="card-lbl">PG College Name</span>
                                        <span class="card-val" style="font-weight: 700;">${safe(aca.pgCollege)}</span>
                                    </div>
                                    <div class="stage-info-card">
                                        <span class="card-lbl">University / Board</span>
                                        <span class="card-val">${safe(aca.pgUniversity)}</span>
                                    </div>
                                    <div class="stage-info-card">
                                        <span class="card-lbl">Passing Year</span>
                                        <span class="card-val font-mono">${safe(aca.pgYear)}</span>
                                    </div>
                                    <div class="stage-info-card">
                                        <span class="card-lbl">Score / CGPA</span>
                                        <span class="card-val font-mono" style="color: #15803d; font-weight: 700;">${safe(aca.pgMarks)}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        ` : ''}
                    </div>
                `;
            } else if (stage === 'docs' || stage === 'application') {
                if (iconEl) iconEl.textContent = '📁';
                if (titleEl) titleEl.textContent = 'Document Uploads & Certificates';
                if (subTitleEl) subTitleEl.textContent = 'Candidate Verified Certificate and Document Uploads';
                if (footerNoteEl) footerNoteEl.textContent = 'Candidate certificate and identity document records.';

                const doc = student.docs || {};
                const isUploaded = doc.isUploaded === true;

                mainContentHtml = `
                    <div class="stage-info-grid">
                        <div class="stage-info-card">
                            <span class="card-lbl">Application Number</span>
                            <span class="card-val font-mono" style="color: #1e40af; font-weight: 700;">${safe(student.appliNo)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Student Full Name</span>
                            <span class="card-val" style="font-weight: 700;">${safe(student.name)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">10th Class Memo</span>
                            <span class="card-val">${doc.tenthDoc && doc.tenthDoc !== '-' ? '<span class="badge-paid">✓ ' + safe(doc.tenthDoc) + '</span>' : '<span style="color: #94a3b8;">-</span>'}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">12th / Inter Memo</span>
                            <span class="card-val">${doc.interDoc && doc.interDoc !== '-' ? '<span class="badge-paid">✓ ' + safe(doc.interDoc) + '</span>' : '<span style="color: #94a3b8;">-</span>'}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Aadhar Card</span>
                            <span class="card-val">${doc.aadharDoc && doc.aadharDoc !== '-' ? '<span class="badge-paid">✓ ' + safe(doc.aadharDoc) + '</span>' : '<span style="color: #94a3b8;">-</span>'}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Transfer Certificate</span>
                            <span class="card-val">${doc.transferDoc && doc.transferDoc !== '-' ? '<span class="badge-paid">✓ ' + safe(doc.transferDoc) + '</span>' : '<span style="color: #94a3b8;">-</span>'}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Upload Status</span>
                            <span class="card-val">
                                ${isUploaded
                                    ? '<span class="badge-paid">✓ Uploaded & Completed</span>'
                                    : '<span class="badge-fee-due">⏳ Documents Pending</span>'}
                            </span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Upload Date & Time</span>
                            <span class="card-val">${safe(doc.uploadDate, '-')}</span>
                        </div>
                    </div>
                `;
            } else if (stage === 'fee' || stage === 'payment') {
                if (iconEl) iconEl.textContent = '💳';
                if (titleEl) titleEl.textContent = 'Fee Payment Details';
                if (subTitleEl) subTitleEl.textContent = 'Application Fee Payment & Verification Records';
                if (footerNoteEl) footerNoteEl.textContent = 'Fee payment and transaction verification particulars.';

                const pay = student.payment || student.fee || {};
                const isPaid = Boolean(pay.isPaid === true || pay.isFilled === true);
                const statusBadge = isPaid
                    ? `<span class="badge-paid">✓ ${safe(pay.status, 'Paid & Verified')}</span>`
                    : `<span class="badge-fee-due">✕ ${safe(pay.status, 'Fee Due / Unpaid')}</span>`;

                const hasPerCoupon = Boolean(pay.perCoupon && String(pay.perCoupon).trim() !== '' && pay.perCoupon !== '-');
                const isCounsellerCouponApplied = hasPerCoupon && String(pay.perCouponType || '').toUpperCase() === 'COUNSELLER';
                const counsellerBadge = isCounsellerCouponApplied && pay.counsellerId
                    ? `<span style="display:inline-block; margin-left:6px; font-size:0.7rem; background:#e0e7ff; color:#3730a3; border:1px solid #c7d2fe; padding:1px 6px; border-radius:4px; font-family:'JetBrains Mono',monospace;">Counseller ID: ${safe(pay.counsellerId)}</span>`
                    : '';

                const availableCoupons = Array.isArray(window.ACTIVE_COUNSELLER_COUPONS) ? window.ACTIVE_COUNSELLER_COUPONS : [];
                const isPhdStudent = Boolean(
                    student.isPhd === true ||
                    pay.isPhd === true ||
                    (student.crmid && String(student.crmid).toUpperCase().startsWith('PHD')) ||
                    (student.appliNo && String(student.appliNo).toUpperCase().startsWith('PHD')) ||
                    (student.programLevel && String(student.programLevel).replace(/\./g, '').toUpperCase().includes('PHD'))
                );
                let counsellerSelectionHtml = '';

                if (!isPaid) {
                    if (isPhdStudent) {
                        counsellerSelectionHtml = `
                            <div style="margin-top: 1.15rem; background: #fff7ed; border: 1px solid #fed7aa; border-radius: 10px; padding: 0.75rem 1rem; font-size: 0.8rem; color: #9a3412; font-weight: 600;">
                                Coupons are not applicable for Ph.D candidates.
                            </div>
                        `;
                    } else if (student.appliNo && student.appliNo !== '-' && student.appliNo !== '0') {
                        if (availableCoupons.length > 0 || isCounsellerCouponApplied) {
                            const couponOptions = availableCoupons.map(c => {
                                const selectedAttr = (pay.sourceCouponId == c.id || (isCounsellerCouponApplied && pay.perCoupon === c.code)) ? 'selected' : '';
                                return `<option value="${c.id}" ${selectedAttr}>${c.code} — ${c.name} (-₹${Number(c.discount).toLocaleString('en-IN')})</option>`;
                            }).join('');

                            counsellerSelectionHtml = `
                                <div style="margin-top: 1.15rem; background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 12px; padding: 1rem 1.15rem;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; margin-bottom: 0.7rem;">
                                        <div style="display: flex; align-items: center; gap: 7px;">
                                            <span style="font-size: 1.05rem;">🎟️</span>
                                            <span style="font-size: 0.82rem; font-weight: 800; color: #312e81; text-transform: uppercase; letter-spacing: 0.03em;">Counseller Coupon Concession</span>
                                        </div>
                                        ${isCounsellerCouponApplied
                                            ? `<span class="badge-paid" style="font-size: 0.72rem; background:#e0e7ff; color:#3730a3; border-color:#a5b4fc;">✓ Applied (${safe(pay.perCoupon)}) • Counseller ID: ${safe(pay.counsellerId)}</span>`
                                            : (hasPerCoupon ? `<span class="badge-paid" style="font-size: 0.72rem;">Personal Coupon Active: ${safe(pay.perCoupon)}</span>` : `<span style="font-size:0.74rem; color:#4338ca; font-weight:700;">Available to Apply</span>`)}
                                    </div>
                                    ${availableCoupons.length > 0 ? `
                                        <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; align-items: center;">
                                            <select id="stageModalCounsellerCouponSelect" class="incharge-select incharge-input-no-icon" style="flex: 1; min-width: 220px; height: 38px; font-size: 0.82rem; border: 1px solid #a5b4fc; border-radius: 8px; padding: 0 10px; background: #ffffff; color: #1e293b; font-weight: 600;">
                                                <option value="">-- Select Counseller Coupon --</option>
                                                ${couponOptions}
                                            </select>
                                            <button type="button" onclick="applyStageCounsellerCoupon('${student.leadKey}', '${student.appliNo}', this)" style="height: 38px; padding: 0 1.15rem; background: #4338ca; color: #ffffff; border: none; border-radius: 8px; font-size: 0.8rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 5px;">
                                                <span>${isCounsellerCouponApplied ? 'Update Coupon' : 'Apply Coupon'}</span>
                                            </button>
                                            ${isCounsellerCouponApplied ? `
                                                <button type="button" onclick="removeStageCounsellerCoupon('${student.leadKey}', '${student.appliNo}', this)" style="height: 38px; padding: 0 0.9rem; background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; border-radius: 8px; font-size: 0.78rem; font-weight: 700; cursor: pointer;">
                                                    Remove
                                                </button>
                                            ` : ''}
                                        </div>
                                        <div style="font-size: 0.74rem; color: #4338ca; margin-top: 6px;">
                                            Selecting and applying reflects immediately on the student's Fee Payment page with your Counseller ID.
                                        </div>
                                    ` : `
                                        <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;">
                                            <span style="font-size:0.8rem; color:#3730a3; font-weight:600;">Counseller coupon <strong>${safe(pay.perCoupon)}</strong> (-₹${safe(pay.perDiscount, '0.00')}) is active for this candidate.</span>
                                            <button type="button" onclick="removeStageCounsellerCoupon('${student.leadKey}', '${student.appliNo}', this)" style="height: 34px; padding: 0 0.9rem; background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; border-radius: 8px; font-size: 0.76rem; font-weight: 700; cursor: pointer;">
                                                Remove
                                            </button>
                                        </div>
                                    `}
                                </div>
                            `;
                        } else {
                            counsellerSelectionHtml = `
                                <div style="margin-top: 1.15rem; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 10px; padding: 0.75rem 1rem; font-size: 0.78rem; color: #64748b;">
                                    No active Counseller Coupon is currently available in CRM Discount Coupon Master.
                                </div>
                            `;
                        }
                    } else {
                        counsellerSelectionHtml = `
                            <div style="margin-top: 1.15rem; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 10px; padding: 0.75rem 1rem; font-size: 0.78rem; color: #64748b;">
                                Counseller Coupon can be selected once this candidate completes Register Form (Application Number required).
                            </div>
                        `;
                    }
                }

                mainContentHtml = `
                    <div class="stage-info-grid">
                        <div class="stage-info-card">
                            <span class="card-lbl">Application Number</span>
                            <span class="card-val font-mono" style="color: #1e40af; font-weight: 700;">${safe(student.appliNo)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Student Full Name</span>
                            <span class="card-val" style="font-weight: 700;">${safe(student.name)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Payment Status</span>
                            <span class="card-val">${statusBadge}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Base Fee</span>
                            <span class="card-val font-mono" style="font-weight: 700; color: #0f172a;">₹ ${safe(pay.feePayable, '1,200.00')}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">${isPaid ? 'Amount Paid' : 'Net Payable'}</span>
                            <span class="card-val font-mono" style="font-weight: 700; color: ${isPaid ? '#15803d' : '#b91c1c'};">₹ ${isPaid ? safe(pay.amountPaid, '0.00') : safe(pay.netPayable, safe(pay.feePayable, '1,200.00'))}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Default Coupon</span>
                            <span class="card-val font-mono" style="color: #059669; font-weight: 700;">${safe(pay.defCoupon, 'None')} (-₹ ${safe(pay.defDiscount, '0.00')})</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">${isCounsellerCouponApplied ? 'Counseller Coupon' : 'Personal / Counseller Coupon'}</span>
                            <span class="card-val font-mono" style="color: #4338ca; font-weight: 700;">
                                ${hasPerCoupon ? `${safe(pay.perCoupon)} (-₹ ${safe(pay.perDiscount, '0.00')})` : 'None'}
                                ${counsellerBadge}
                            </span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Transaction Reference</span>
                            <span class="card-val font-mono" style="color: #4338ca;">${safe(pay.txnId)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Payment Method</span>
                            <span class="card-val">${safe(pay.payType, 'Online (PayU Payment Gateway)')}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Transaction Date & Time</span>
                            <span class="card-val">${safe(pay.txnDate)}</span>
                        </div>
                    </div>
                    ${counsellerSelectionHtml}
                `;
            } else if (stage === 'slot' || stage === 'vsat') {
                if (iconEl) iconEl.textContent = '📅';
                if (titleEl) titleEl.textContent = 'Exam Slot & Schedule Details';
                if (subTitleEl) subTitleEl.textContent = 'V-SAT Examination Slot Particulars';

                const slot = student.slot || {};
                const isDone = slot.isDone === true || slot.isBooked === true || slot.isFilled === true;

                if (footerNoteEl) {
                    footerNoteEl.textContent = isDone
                        ? 'Candidate examination slot booking and schedule particulars.'
                        : 'Candidate examination schedule is pending.';
                }

                mainContentHtml = `
                    <div class="stage-info-grid">
                        <div class="stage-info-card">
                            <span class="card-lbl">Application Number</span>
                            <span class="card-val font-mono" style="color: #1e40af; font-weight: 700;">${safe(student.appliNo)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Student Full Name</span>
                            <span class="card-val" style="font-weight: 700;">${safe(student.name)}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Exam Slot Selected</span>
                            <span class="card-val font-mono" style="color: #4338ca; font-weight: 700;">${safe(slot.slotName, '-')}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Examination Date</span>
                            <span class="card-val font-mono">${safe(slot.examDate, '-')}</span>
                        </div>
                        <div class="stage-info-card">
                            <span class="card-lbl">Booking Status</span>
                            <span class="card-val">
                                ${isDone
                                    ? '<span class="badge-paid">✓ ' + (slot.slotName && slot.slotName.includes('Exempted') ? 'Exempted' : 'Booked / Confirmed') + '</span>'
                                    : '<span class="badge-fee-due">⏳ Slot Pending</span>'}
                            </span>
                        </div>
                    </div>
                `;
            }

            if (body) {
                body.innerHTML = mainContentHtml + telecallerWidgetHtml;
            }

            const modalEl = document.getElementById('studentStageDetailModal');
            if (modalEl) {
                modalEl.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }

            // Immediately load previous history for this student
            loadStageModalHistory(student.appliNo, student.phone);

        } catch (e) {
            console.error('Error opening student stage modal:', e);
        }
    };

    window.closeStudentStageModal = function(forceClose) {
        if (window.callCompletedForModal && !forceClose) {
            alert('Call completed! Please fill the widget details and click "Save Stage Status" before closing.');
            return;
        }
        closeDurationRoller();
        const modalEl = document.getElementById('studentStageDetailModal');
        if (modalEl) {
            modalEl.style.display = 'none';
        }
        document.body.style.overflow = '';
    };

    // Load previous history asynchronously for the stage modal
    function loadStageModalHistory(applinano, phone) {
        const list = document.getElementById('stageModalHistoryList');
        const countEl = document.getElementById('stageModalHistoryCount');
        if (!list) return;

        const targetAppli = (applinano && applinano !== '-' && applinano !== '0') ? applinano : '0';
        const cleanPhone = (phone && phone !== '-' && phone !== '0') ? phone : '';
        const url = `${LEADS_BASE}/${encodeURIComponent(targetAppli)}/history?phone=${encodeURIComponent(cleanPhone)}`;

        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(res => res.ok ? res.json() : null)
            .then(data => {
                if (!data || !data.success || !Array.isArray(data.history) || data.history.length === 0) {
                    list.innerHTML = '<div style="font-size: 0.75rem; color: #94a3b8; font-style: italic; padding: 0.4rem 0;">No previous history records logged for this candidate.</div>';
                    if (countEl) countEl.textContent = '0';
                    return;
                }

                if (countEl) countEl.textContent = String(data.history.length);
                list.innerHTML = data.history.map(item => `
                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.55rem 0.8rem; font-size: 0.76rem; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
                            <span style="font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 5px;">
                                <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #2563eb;"></span>
                                ${escapeHistoryHtml(item.stage_name)}
                            </span>
                            <span style="font-size: 0.7rem; color: #64748b; font-family: 'JetBrains Mono', monospace;">
                                ${escapeHistoryHtml(item.stage_calltime)} &bull; ${escapeHistoryHtml(item.stage_call_duration)}
                            </span>
                        </div>
                        <div style="margin-top: 0.25rem; color: #475569; font-size: 0.73rem;">
                            <strong>Person:</strong> ${escapeHistoryHtml(item.stage_callperson)}${item.stage_remark ? ` &nbsp;|&nbsp; <strong>Remarks:</strong> ${escapeHistoryHtml(item.stage_remark)}` : ''}
                        </div>
                    </div>
                `).join('');
            })
            .catch(() => {
                list.innerHTML = '<div style="font-size: 0.75rem; color: #94a3b8; font-style: italic; padding: 0.4rem 0;">No history records available.</div>';
                if (countEl) countEl.textContent = '0';
            });
    }

    // Save stage update from inside the interactive stage modal
    window.onCallDispositionChange = function(val) {
        const remarksWrap = document.getElementById('callRemarksWrap');
        const dateWrap = document.getElementById('callFollowupDateWrap');
        const showRemarks = (val === 'Not Interested' || val === 'Call Me Later');
        const showDate = (val === 'Call Me Later');
        if (remarksWrap) {
            remarksWrap.style.display = showRemarks ? 'block' : 'none';
            if (!showRemarks) {
                const ta = document.getElementById('stageModalRemarks');
                if (ta) ta.value = '';
            }
        }
        if (dateWrap) {
            dateWrap.style.display = showDate ? 'block' : 'none';
            const dt = document.getElementById('stageModalFollowupDate');
            if (dt) {
                const todayYmd = new Date().toISOString().split('T')[0];
                dt.min = todayYmd;
                if (!showDate) dt.value = '';
            }
        }
    };

    window.saveStageModalUpdate = function(leadKey, stageName) {
        const student = window.currentModalStudentData;
        if (!student) return;

        const callPersonVal = document.getElementById('stageModalCallPerson')?.value || 'Student / Candidate';
        const callTimeInput = document.getElementById('stageModalCallTime');
        const callDurationInput = document.getElementById('stageModalCallDuration');
        const callTimeVal = callTimeInput?.value || '';
        const callDurationVal = callDurationInput?.value || '';
        const disp = document.querySelector('input[name="callDisposition"]:checked')?.value || 'Interested';

        if (window.callCompletedForModal) {
            if (!callTimeVal.trim()) {
                alert('Call completed: Stage Call Date & Time is mandatory.');
                if (callTimeInput) callTimeInput.focus();
                return;
            }
            if (!callDurationVal.trim()) {
                alert('Call completed: Call Duration is mandatory.');
                if (callDurationInput) callDurationInput.focus();
                return;
            }
        }
        const rawNote = document.getElementById('stageModalRemarks')?.value || '';
        const needsNote = (disp === 'Not Interested' || disp === 'Call Me Later');
        let followupDateVal = null;

        if (disp === 'Call Me Later') {
            const dtInput = document.getElementById('stageModalFollowupDate');
            const todayYmd = new Date().toISOString().split('T')[0];
            followupDateVal = dtInput ? dtInput.value.trim() : '';
            if (!followupDateVal || followupDateVal < todayYmd) {
                alert('Please select today or a future date for "Call Me Later".');
                if (dtInput) dtInput.focus();
                return;
            }
        }

        const remarksVal = (needsNote && rawNote.trim() !== '') ? `${disp}: ${rawNote.trim()}` : disp;

        const targetAppli = (student.appliNo && student.appliNo !== '-' && student.appliNo !== '0')
            ? student.appliNo
            : (student.phone || leadKey);

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || document.querySelector('input[name="_token"]')?.value;

        const btn = event?.currentTarget || document.activeElement;
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span>Saving...</span>';
        }

        fetch(`${LEADS_BASE}/${encodeURIComponent(targetAppli)}/update-stage`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                stage_name: stageName,
                stage_callperson: callPersonVal,
                stage_calltime: callTimeVal,
                call_duration: callDurationVal,
                remarks: remarksVal,
                followup_date: followupDateVal
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.callCompletedForModal = false;
                if (typeof showToast === 'function') {
                    showToast(`✓ ${stageName} saved successfully!`);
                }
                closeStudentStageModal(true);
                if (typeof fetchLeadsTable === 'function') {
                    fetchLeadsTable(1, false);
                } else {
                    window.location.reload();
                }
            } else {
                if (typeof showToast === 'function') {
                    showToast(data.message || 'Update failed', true);
                } else {
                    alert(data.message || 'Update failed');
                }
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<span>Save Stage Status</span>';
                }
            }
        })
        .catch(err => {
            console.error('Error saving stage status:', err);
            if (typeof showToast === 'function') {
                showToast('Network error updating stage.', true);
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<span>Save Stage Status</span>';
            }
        });
    };

    // Apply Counseller Coupon from inside Fee Payment Details modal
    window.applyStageCounsellerCoupon = function(leadKey, appliNo, btnEl) {
        const select = document.getElementById('stageModalCounsellerCouponSelect');
        const couponId = select ? select.value : '';
        if (!couponId) {
            if (typeof showToast === 'function') {
                showToast('Please select a Counseller Coupon from the dropdown first.', true);
            } else {
                alert('Please select a Counseller Coupon first.');
            }
            return;
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || document.querySelector('input[name="_token"]')?.value;

        if (btnEl) {
            btnEl.disabled = true;
            btnEl.textContent = 'Applying...';
        }

        fetch(`${LEADS_BASE}/${encodeURIComponent(appliNo)}/apply-counseller-coupon`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ coupon_id: parseInt(couponId, 10) })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success && data.breakdown) {
                const b = data.breakdown;
                const row = document.getElementById('student-row-' + leadKey) || document.querySelector(`tr[data-student*="${leadKey}"]`);
                if (row) {
                    try {
                        const studentObj = JSON.parse(row.getAttribute('data-student'));
                        const fmt = (n) => Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                        studentObj.payment = Object.assign({}, studentObj.payment || {}, {
                            defCoupon: b.def_coupon || 'None',
                            defDiscount: fmt(b.def_discount),
                            perCoupon: b.per_coupon || '',
                            perDiscount: fmt(b.per_discount),
                            perCouponType: b.per_coupon_type || 'COUNSELLER',
                            counsellerId: b.counseller_id || data.counseller_id || '',
                            sourceCouponId: parseInt(couponId, 10),
                            couponAmount: fmt(b.total_discount),
                            netPayable: fmt(b.net_payable),
                            coupon: [b.def_coupon, b.per_coupon].filter(Boolean).join(' + ') || 'None'
                        });
                        studentObj.fee = studentObj.payment;
                        row.setAttribute('data-student', JSON.stringify(studentObj));
                    } catch (err) {}
                }
                if (typeof showToast === 'function') {
                    showToast(data.message || 'Counseller coupon applied!');
                }
                openStudentStageModal(leadKey, 'fee');
                if (typeof fetchLeadsTable === 'function') {
                    fetchLeadsTable(1, false);
                }
            } else {
                if (typeof showToast === 'function') {
                    showToast(data.message || 'Could not apply coupon', true);
                } else {
                    alert(data.message || 'Could not apply coupon');
                }
                if (btnEl) {
                    btnEl.disabled = false;
                    btnEl.textContent = 'Apply Coupon';
                }
            }
        })
        .catch(() => {
            if (typeof showToast === 'function') {
                showToast('Network error applying Counseller coupon.', true);
            }
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.textContent = 'Apply Coupon';
            }
        });
    };

    // Remove Counseller Coupon from inside Fee Payment Details modal
    window.removeStageCounsellerCoupon = function(leadKey, appliNo, btnEl) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || document.querySelector('input[name="_token"]')?.value;

        if (btnEl) {
            btnEl.disabled = true;
            btnEl.textContent = 'Removing...';
        }

        fetch(`${LEADS_BASE}/${encodeURIComponent(appliNo)}/remove-counseller-coupon`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({})
        })
        .then(res => res.json())
        .then(data => {
            if (data.success && data.breakdown) {
                const b = data.breakdown;
                const row = document.getElementById('student-row-' + leadKey) || document.querySelector(`tr[data-student*="${leadKey}"]`);
                if (row) {
                    try {
                        const studentObj = JSON.parse(row.getAttribute('data-student'));
                        const fmt = (n) => Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                        studentObj.payment = Object.assign({}, studentObj.payment || {}, {
                            defCoupon: b.def_coupon || 'None',
                            defDiscount: fmt(b.def_discount),
                            perCoupon: '',
                            perDiscount: '0.00',
                            perCouponType: '',
                            counsellerId: '',
                            sourceCouponId: null,
                            couponAmount: fmt(b.total_discount),
                            netPayable: fmt(b.net_payable),
                            coupon: b.def_coupon || 'None'
                        });
                        studentObj.fee = studentObj.payment;
                        row.setAttribute('data-student', JSON.stringify(studentObj));
                    } catch (err) {}
                }
                if (typeof showToast === 'function') {
                    showToast(data.message || 'Counseller coupon removed.');
                }
                openStudentStageModal(leadKey, 'fee');
                if (typeof fetchLeadsTable === 'function') {
                    fetchLeadsTable(1, false);
                }
            } else {
                if (typeof showToast === 'function') {
                    showToast(data.message || 'Could not remove coupon', true);
                }
                if (btnEl) {
                    btnEl.disabled = false;
                    btnEl.textContent = 'Remove';
                }
            }
        })
        .catch(() => {
            if (typeof showToast === 'function') {
                showToast('Network error removing Counseller coupon.', true);
            }
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.textContent = 'Remove';
            }
        });
    };

    // Dual Horizontal Scrollbar Sync (Top + Bottom) for Allotted Leads Table
    window.initAllottedDualScroll = function() {
        const topScroll = document.getElementById('allottedTopScroll');
        const topInner = document.getElementById('allottedTopScrollInner');
        const tableScroll = document.getElementById('allottedTableScroll');
        const table = document.getElementById('allottedLeadsTable');

        if (!topScroll || !topInner || !tableScroll || !table) return;

        const syncWidth = function() {
            const width = table.scrollWidth;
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
            if (window._allottedScrollObserver) {
                window._allottedScrollObserver.disconnect();
            }
            window._allottedScrollObserver = new ResizeObserver(syncWidth);
            window._allottedScrollObserver.observe(tableScroll);
            window._allottedScrollObserver.observe(table);
        } else {
            window.removeEventListener('resize', syncWidth);
            window.addEventListener('resize', syncWidth);
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        initAllottedDualScroll();
    });

    window.initiateWidgetCall = function() {
        const student = window.currentModalStudentData;
        const btn = document.getElementById('widgetCallStudentBtn');
        if (!student || !student.phone) return;
        window.initiateTelephonyCall(btn, student.phone, student.leadKey || null);
    };

    function formatCallDuration(totalSeconds) {
        const sec = Math.max(1, Math.round(Number(totalSeconds) || 0));
        const m = Math.floor(sec / 60);
        const s = sec % 60;
        if (m > 0 && s > 0) return `${m} min${m > 1 ? 's' : ''} ${s} sec${s > 1 ? 's' : ''}`;
        if (m > 0) return `${m} min${m > 1 ? 's' : ''}`;
        return `${s} sec${s > 1 ? 's' : ''}`;
    }

    function toLocalDatetimeInputValue(d) {
        const pad = n => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
    }

    function renderFloatingCallWidget(phone, statusText, isTestMode) {
        let el = document.getElementById('floatingCallWidget');
        if (!el) {
            el = document.createElement('div');
            el.id = 'floatingCallWidget';
            el.className = 'fcw-card';
            document.body.appendChild(el);
        }
        el.style.display = 'block';
        el.innerHTML = `
            <div class="fcw-head">
                <div style="display:flex;align-items:center;gap:8px;">
                    <span style="width:10px;height:10px;border-radius:50%;background:#22c55e;display:inline-block;"></span>
                    <strong style="font-size:0.95rem;">Active Call</strong>
                </div>
                <span id="fcwTimer" style="font-family:monospace;font-size:1.05rem;font-weight:800;color:#93c5fd;">00:00</span>
            </div>
            <div class="fcw-body">
                <div id="fcwStatus" style="font-size:0.88rem;line-height:1.45;color:#e2e8f0;margin-bottom:0.9rem;">${statusText}</div>
                <div style="display:flex;gap:0.6rem;flex-wrap:wrap;">
                    ${isTestMode ? `<button type="button" class="fcw-btn fcw-btn-test" onclick="completeCallFromWidget(true)">✓ Complete Test Call</button>` : ''}
                    <button type="button" class="fcw-btn fcw-btn-ghost" onclick="hideFloatingCallWidget()">Hide</button>
                </div>
            </div>
        `;
    }

    window.hideFloatingCallWidget = function() {
        const el = document.getElementById('floatingCallWidget');
        if (el) el.style.display = 'none';
    };

    window.completeCallFromWidget = function(isTest, durationSecondsOverride) {
        if (window._fcwTimerInterval) {
            clearInterval(window._fcwTimerInterval);
            window._fcwTimerInterval = null;
        }
        const startedAt = window._activeCallStartedAt || new Date();
        const elapsedSec = durationSecondsOverride != null
            ? Number(durationSecondsOverride)
            : Math.max(1, Math.round((Date.now() - startedAt.getTime()) / 1000));

        const timeInput = document.getElementById('stageModalCallTime');
        const durInput = document.getElementById('stageModalCallDuration');
        if (timeInput) timeInput.value = toLocalDatetimeInputValue(startedAt);
        if (durInput) durInput.value = formatCallDuration(elapsedSec);

        window.callCompletedForModal = true;
        const notice = document.getElementById('callMandatoryNotice');
        if (notice) notice.style.display = 'block';
        const s1 = document.getElementById('callTimeReqStar');
        const s2 = document.getElementById('callDurReqStar');
        if (s1) s1.style.display = 'inline';
        if (s2) s2.style.display = 'inline';

        const statusEl = document.getElementById('fcwStatus');
        if (statusEl) statusEl.textContent = (isTest ? 'Test call completed' : 'Call completed') + ` (${formatCallDuration(elapsedSec)}). Fill & save modal.`;

        const btn = document.getElementById('widgetCallStudentBtn');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg><span>Call to student</span>`;
        }
        setTimeout(() => hideFloatingCallWidget(), 3000);
    };

    // ================= CLICK-TO-CALL THROUGH THE QUEUE (Call -> Cancel / Hang up) =================
    window._queueCall = null;   // the call in progress: { ref, leadKey, phone, status, clickedAt, answeredAt, timer, btnHtml }

    function queueCallRequest(method, url, body) {
        return fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            body: body ? JSON.stringify(body) : undefined
        }).then(async function(res) {
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const expired = res.status === 401 || res.status === 419;
                throw new Error(expired ? 'Session expired, please reload the page.' : (data.message || ('Call error (HTTP ' + res.status + ')')));
            }
            return data;
        });
    }

    function showQueueCallWidget(call) {
        let el = document.getElementById('floatingCallWidget');
        if (!el) {
            el = document.createElement('div');
            el.id = 'floatingCallWidget';
            el.className = 'fcw-card';
            document.body.appendChild(el);
        }
        el.style.display = 'block';
        el.innerHTML = `
            <div class="fcw-head">
                <strong id="fcwPhone" style="font-size:0.95rem;"></strong>
                <span id="fcwTimer" style="font-family:monospace;font-size:1.05rem;font-weight:800;color:#93c5fd;">00:00</span>
            </div>
            <div class="fcw-body">
                <div id="fcwStatus" style="font-size:0.88rem;line-height:1.45;color:#e2e8f0;margin-bottom:0.9rem;"></div>
                <div style="display:flex;gap:0.6rem;flex-wrap:wrap;">
                    <button type="button" id="fcwHangupBtn" class="fcw-btn fcw-btn-end" onclick="hangupQueueCall()">Cancel</button>
                    <button type="button" class="fcw-btn fcw-btn-ghost" onclick="hideFloatingCallWidget()">Hide</button>
                </div>
            </div>
        `;
        document.getElementById('fcwPhone').textContent = 'Call: ' + call.phone;
        updateQueueCallWidget(call);
    }

    function updateQueueCallWidget(call) {
        const labels = {
            sending: 'Adding to queue...',
            queued: 'In queue...',
            claimed: 'Your phone is ringing, please answer it.',
            originated: 'Calling the student / in call.'
        };
        const statusEl = document.getElementById('fcwStatus');
        const hangBtn = document.getElementById('fcwHangupBtn');
        if (statusEl) statusEl.textContent = labels[call.status] || call.status;
        if (hangBtn) {
            hangBtn.disabled = !call.ref;
            hangBtn.textContent = call.status === 'originated' ? 'Hang up' : 'Cancel';
        }
        if (call.hangupAt) {                        // hangup sent, call not over yet
            const waiting = Date.now() - call.hangupAt < 10000;
            if (hangBtn) hangBtn.disabled = waiting;
            if (statusEl) statusEl.textContent = waiting ? 'Hanging up...' : 'The call is still active. Please try again or cut it on your phone.';
        }
    }

    // The call is over. talked = the telecaller answered, so the stage form must be filled in.
    function finishQueueCall(call, talked, message) {
        if (window._queueCall !== call) return;
        window._queueCall = null;
        clearTimeout(call.timer);
        clearInterval(window._fcwTimerInterval);
        window._fcwTimerInterval = null;

        const hangBtn = document.getElementById('fcwHangupBtn');
        if (hangBtn) hangBtn.style.display = 'none';
        const btn = document.getElementById('widgetCallStudentBtn');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = call.btnHtml;
        }

        const openStudent = window.currentModalStudentData;
        const sameStudent = openStudent && String(openStudent.leadKey) === String(call.leadKey);
        if (talked && sameStudent) {
            window._activeCallStartedAt = call.answeredAt || call.clickedAt;
            const seconds = Math.max(1, Math.round((Date.now() - window._activeCallStartedAt.getTime()) / 1000));
            completeCallFromWidget(false, seconds);
            return;
        }
        const statusEl = document.getElementById('fcwStatus');
        if (statusEl) statusEl.textContent = message;
        setTimeout(function() { if (!window._queueCall) hideFloatingCallWidget(); }, 5000);
    }

    function applyQueueCallStatus(call, status, error) {
        if (window._queueCall !== call) return;
        if (status === 'originated' && !call.answeredAt) call.answeredAt = new Date();
        if (['queued', 'claimed', 'originated'].includes(status)) {
            call.status = status;
            updateQueueCallWidget(call);
            call.timer = setTimeout(function() { pollQueueCall(call); }, status === 'originated' && !call.hangupAt ? 2000 : 1000);
        } else if (status === 'ended') {
            finishQueueCall(call, true, 'Call ended.');
        } else if (status === 'cancelled') {
            finishQueueCall(call, false, 'Call cancelled.');
        } else if (status === 'expired') {
            finishQueueCall(call, false, 'Phone system is offline. Please try again.');
        } else {
            finishQueueCall(call, false, 'Call failed' + (error ? ': ' + error : '.'));
        }
    }

    function pollQueueCall(call) {
        queueCallRequest('GET', '/telephony/call/' + call.ref)
            .then(function(s) { applyQueueCallStatus(call, s.status, s.error); })
            .catch(function(err) {
                if (window._queueCall !== call) return;
                const statusEl = document.getElementById('fcwStatus');
                if (statusEl) statusEl.textContent = err.message;
                call.timer = setTimeout(function() { pollQueueCall(call); }, 3000);
            });
    }

    window.hangupQueueCall = function() {
        const call = window._queueCall;
        if (!call || !call.ref) return;
        const hangBtn = document.getElementById('fcwHangupBtn');
        if (hangBtn) hangBtn.disabled = true;
        queueCallRequest('POST', '/telephony/hangup/' + call.ref)
            .then(function(data) {
                if (window._queueCall !== call) return;
                if (data.result === 'cancelled') {
                    finishQueueCall(call, false, 'Call cancelled.');
                    return;
                }
                call.hangupAt = Date.now();         // polling shows the end once the phone system confirms it
                updateQueueCallWidget(call);
            })
            .catch(function(err) {
                if (hangBtn) hangBtn.disabled = false;
                const statusEl = document.getElementById('fcwStatus');
                if (statusEl) statusEl.textContent = err.message;
            });
    };

    window.initiateTelephonyCall = async function(btn, phone, leadId) {
        if (!phone) return;
        if (window._queueCall) {                    // one call at a time: show the one in progress
            const el = document.getElementById('floatingCallWidget');
            if (el) el.style.display = 'block';
            return;
        }
        const call = {
            ref: null, leadKey: leadId, phone: phone, status: 'sending',
            clickedAt: new Date(), answeredAt: null, timer: null, btnHtml: btn ? btn.innerHTML : 'Call to student'
        };
        window._queueCall = call;
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span>Calling...</span>';
        }
        showQueueCallWidget(call);

        clearInterval(window._fcwTimerInterval);
        window._fcwTimerInterval = setInterval(function() {
            const tEl = document.getElementById('fcwTimer');
            if (!tEl || !call.answeredAt) return;   // counts from when the telecaller answers
            const sec = Math.floor((Date.now() - call.answeredAt.getTime()) / 1000);
            tEl.textContent = String(Math.floor(sec / 60)).padStart(2, '0') + ':' + String(sec % 60).padStart(2, '0');
        }, 1000);

        try {
            const data = await queueCallRequest('POST', '/telephony/call', {
                phone: String(phone),
                lead_id: Number.isInteger(leadId) ? leadId : null
            });
            call.ref = data.ref;
            applyQueueCallStatus(call, data.status);
        } catch (err) {
            finishQueueCall(call, false, err.message);
        }
    };
</script>
</body>
</html>

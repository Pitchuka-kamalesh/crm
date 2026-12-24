<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Upload Staff / Roles | VFSTR CRM</title>
    <link rel="stylesheet" href="{{ asset('css/crm-dashboard.css') }}">
    <style>
        .ru-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; margin-bottom: 1rem; }
        .ru-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; }
        .ru-head { padding: 0.9rem 1.15rem; border-bottom: 1px solid #e2e8f0; background: #f8fafc; font-size: 0.96rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; justify-content: space-between; }
        .ru-body { padding: 1.1rem 1.15rem; }
        .ru-field { margin-bottom: 0.85rem; }
        .ru-label { display: block; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; color: #475569; margin-bottom: 4px; }
        .ru-input { width: 100%; height: 38px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0 0.75rem; font-size: 0.84rem; color: #0f172a; }
        .ru-roles-box { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 4px; }
        .ru-role-pill { display: inline-flex; align-items: center; gap: 6px; padding: 0.38rem 0.7rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.78rem; font-weight: 600; cursor: pointer; background: #fff; }
        .ru-btn { height: 38px; padding: 0 1.15rem; background: #7f1d1d; color: #fff; border: none; border-radius: 8px; font-size: 0.84rem; font-weight: 700; cursor: pointer; }
        .ru-table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
        .ru-table th { text-align: left; padding: 0.65rem 0.85rem; background: #f8fafc; border-bottom: 1px solid #e2e8f0; font-size: 0.72rem; text-transform: uppercase; color: #475569; font-weight: 800; }
        .ru-table td { padding: 0.65rem 0.85rem; border-bottom: 1px solid #f1f5f9; color: #1e293b; }
        .ru-badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; margin: 1px 3px 1px 0; }
        @media (max-width: 960px) { .ru-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body data-role-id="{{ $roleId ?? 2 }}">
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
                    <span class="breadcrumb-item breadcrumb-desktop-only">CRM</span>
                    <span class="breadcrumb-separator breadcrumb-desktop-only">/</span>
                    <span class="breadcrumb-active-tag">
                        <span class="breadcrumb-dot"></span>
                        <span class="breadcrumb-lead-full">Upload Staff / Roles</span>
                        <span class="breadcrumb-lead-mobile">Staff &amp; Roles</span>
                    </span>
                </div>
            </div>
            <div class="top-bar-right">
                @include('layouts.role-switcher')
            </div>
        </header>

        <main class="main-body" style="padding: 1rem 1.35rem;">
            @if(session('status'))
                <div style="background: #ecfdf5; border: 1px solid #bbf7d0; color: #15803d; padding: 0.75rem 1rem; border-radius: 10px; font-weight: 700; font-size: 0.85rem; margin-bottom: 1rem;">
                    ✓ {{ session('status') }}
                </div>
            @endif
            @if(session('error') || $errors->any())
                <div style="background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; padding: 0.75rem 1rem; border-radius: 10px; font-weight: 700; font-size: 0.85rem; margin-bottom: 1rem;">
                    {{ session('error') ?: $errors->first() }}
                </div>
            @endif

            <div class="ru-grid">
                <!-- Single Create / Update -->
                <div class="ru-card">
                    <div class="ru-head">Create Staff &amp; Assign Role(s)</div>
                    <div class="ru-body">
                        <form method="POST" action="{{ route('crm.roleUpload.create') }}">
                            @csrf
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                                <div class="ru-field">
                                    <label class="ru-label">Emp Code *</label>
                                    <input type="text" name="emp_code" class="ru-input" value="{{ old('emp_code') }}" placeholder="e.g. 99101" required>
                                </div>
                                <div class="ru-field">
                                    <label class="ru-label">Phone (10 digits) *</label>
                                    <input type="text" name="phone_primary" class="ru-input" value="{{ old('phone_primary') }}" maxlength="10" pattern="[0-9]{10}" placeholder="e.g. 9876543210" required>
                                </div>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                                <div class="ru-field">
                                    <label class="ru-label">Full Name *</label>
                                    <input type="text" name="full_name" class="ru-input" value="{{ old('full_name') }}" placeholder="Employee Name" required>
                                </div>
                                <div class="ru-field">
                                    <label class="ru-label">Official Email</label>
                                    <input type="email" name="ofc_mailid" class="ru-input" value="{{ old('ofc_mailid') }}" placeholder="optional@vignan.ac.in">
                                </div>
                            </div>
                            <div class="ru-field">
                                <label class="ru-label">Select Role(s) *</label>
                                <div class="ru-roles-box">
                                    @foreach($roles as $r)
                                        <label class="ru-role-pill">
                                            <input type="checkbox" name="role_ids[]" value="{{ $r->role_id }}" style="accent-color: #7f1d1d;">
                                            <span>{{ $r->role_name }} ({{ $r->role_id }})</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            <button type="submit" class="ru-btn">Create Staff &amp; Assign Roles</button>
                        </form>
                    </div>
                </div>

                <!-- Bulk Upload -->
                <div class="ru-card">
                    <div class="ru-head">
                        <span>Bulk Upload Staff &amp; Roles (CSV / Excel)</span>
                        <a href="{{ route('crm.roleUpload.sample') }}" style="font-size: 0.76rem; font-weight: 700; color: #2563eb; text-decoration: none;">⬇ Sample CSV</a>
                    </div>
                    <div class="ru-body">
                        <form method="POST" action="{{ route('crm.roleUpload.bulk') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="ru-field">
                                <label class="ru-label">CSV / XLSX File (emp_code, full_name, phone_primary, ofc_mailid, role_ids) *</label>
                                <input type="file" name="file" accept=".csv,.txt,.xlsx,.xls" class="ru-input" style="padding-top: 6px;" required>
                            </div>
                            <div class="ru-field">
                                <label class="ru-label">Default Role(s) (used if row leaves role_ids blank)</label>
                                <div class="ru-roles-box">
                                    @foreach($roles as $r)
                                        <label class="ru-role-pill">
                                            <input type="checkbox" name="default_role_ids[]" value="{{ $r->role_id }}" style="accent-color: #7f1d1d;">
                                            <span>{{ $r->role_name }} ({{ $r->role_id }})</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            <button type="submit" class="ru-btn">Upload &amp; Create Data</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="ru-card">
                <div class="ru-head">Recent Staff &amp; Assigned Roles</div>
                <div style="overflow-x: auto;">
                    <table class="ru-table">
                        <thead>
                            <tr>
                                <th>Emp Code</th>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Assigned Roles</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($employees as $emp)
                                @php
                                    $rList = $assignedByEmp[trim((string) $emp->emp_code)] ?? [($emp->role?->role_name ?? 'Role ' . $emp->role_id)];
                                @endphp
                                <tr>
                                    <td><strong>{{ $emp->emp_code }}</strong></td>
                                    <td>{{ $emp->full_name }}</td>
                                    <td>{{ $emp->phone_primary ?: '-' }}</td>
                                    <td>{{ $emp->ofc_mailid ?: '-' }}</td>
                                    <td>
                                        @foreach($rList as $rn)
                                            <span class="ru-badge">{{ $rn }}</span>
                                        @endforeach
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" style="text-align: center; padding: 1.5rem; color: #64748b;">No employees found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>
</body>
</html>

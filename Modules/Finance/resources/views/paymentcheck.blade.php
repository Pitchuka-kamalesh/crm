@php
    $results = session('results', []);
    $statusNames = ['initiated' => 'Not finished', 'failed' => 'Failed', 'success' => 'Paid, no receipt', 'pending' => 'Waiting for bank'];
    $money = fn ($amount) => '₹ ' . number_format((float) $amount, 2);
    $order = ['success' => 0, 'failed' => 1, 'pending' => 2, 'notfound' => 3];
    $results = collect($results)->sortBy(fn ($r) => [$order[$r['result']] ?? 4, $r['payu_status'] !== 'success'])->values()->all();
    $created = collect($results)->where('result', 'success')->count();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Check - VFSTR Admissions CRM</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="/images/vignan-logo.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">

    <!-- Shared Enterprise CRM Styles -->
    <link rel="stylesheet" href="/css/crm-dashboard.css?v={{ file_exists(public_path('css/crm-dashboard.css')) ? filemtime(public_path('css/crm-dashboard.css')) : time() }}">

    <style>
        .pay-check { --pc-border: #e2e8f0; --pc-text: #1e293b; --pc-muted: #64748b; --pc-field: #ffffff; --pc-good: #047857; --pc-bad: #b91c1c; --pc-wait: #92400e; color: var(--pc-text); }
        [data-theme-mode="dark"] .pay-check { --pc-border: #334155; --pc-text: #f1f5f9; --pc-muted: #94a3b8; --pc-field: #0f172a; --pc-good: #6ee7b7; --pc-bad: #fca5a5; --pc-wait: #fcd34d; }
        .pay-check .content-card { margin-bottom: 1.25rem; }
        .pc-head { padding: 1rem 1.5rem; border-bottom: 1px solid var(--pc-border); }
        .pc-head h1, .pc-head h2 { font-size: 1.1rem; font-weight: 700; margin: 0; }
        .pc-head p { font-size: 0.83rem; margin: 4px 0 0; color: var(--pc-muted); }
        .pc-bar { display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center; padding: 0.85rem 1.5rem; border-bottom: 1px solid var(--pc-border); }
        .pc-bar form { display: flex; flex-wrap: wrap; gap: 0.5rem; flex: 1 1 320px; }
        .pc-bar input, .pc-bar select { min-height: 40px; padding: 0.4rem 0.75rem; font: inherit; font-size: 0.85rem; border: 1px solid var(--pc-border); border-radius: 8px; background: var(--pc-field); color: inherit; }
        .pc-bar input { flex: 1 1 200px; min-width: 0; }
        .pc-button { min-height: 40px; padding: 0.4rem 1rem; font: inherit; font-size: 0.85rem; font-weight: 700; border-radius: 8px; border: 1px solid var(--pc-border); background: transparent; color: inherit; cursor: pointer; }
        .pc-button.is-main { background: #1d4ed8; border-color: #1d4ed8; color: #ffffff; }
        .pc-button:disabled { opacity: 0.55; cursor: not-allowed; }
        .pay-check td .pc-button { min-height: 34px; padding: 0.25rem 0.85rem; }
        .pay-check input[type="checkbox"] { width: 18px; height: 18px; vertical-align: middle; }
        .pay-check .crm-table th, .pay-check .crm-table td { padding-left: 0.85rem; padding-right: 0.85rem; }
        .pay-check #pcForm td:last-child { text-align: right; }
        .pay-check .crm-table td { color: var(--pc-text); border-color: var(--pc-border); }
        [data-theme-mode="dark"] .pay-check .crm-table th { background: #0f172a; color: #cbd5e1; border-color: var(--pc-border); }
        [data-theme-mode="dark"] .pay-check .crm-table tr:hover td { background: #1e293b; }
        .pc-num { font-variant-numeric: tabular-nums; white-space: nowrap; }
        .pc-sub { display: block; font-size: 0.76rem; color: var(--pc-muted); }
        .pc-good { color: var(--pc-good); font-weight: 700; }
        .pc-bad { color: var(--pc-bad); font-weight: 700; }
        .pc-wait { color: var(--pc-wait); font-weight: 700; }
        .pc-note { padding: 0.85rem 1.25rem; margin-bottom: 1.25rem; border: 1px solid currentColor; border-radius: 10px; font-size: 0.87rem; font-weight: 600; }
        .pc-empty { padding: 2.5rem 1.5rem; text-align: center; color: var(--pc-muted); }
        .pc-pages { padding: 0.85rem 1.5rem; display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center; justify-content: space-between; font-size: 0.83rem; }
        .pc-pages a { color: inherit; font-weight: 700; padding: 0.5rem; }
        @media (max-width: 768px) { .pc-head, .pc-bar, .pc-pages { padding-left: 1rem; padding-right: 1rem; } .pc-bar > .pc-button { width: 100%; } }
    </style>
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
                    <span class="breadcrumb-item breadcrumb-desktop-only">Finance</span>
                    <span class="breadcrumb-separator breadcrumb-desktop-only">/</span>
                    <span class="breadcrumb-active-tag"><span class="breadcrumb-dot"></span> Payment Check</span>
                </div>
            </div>
            <div class="top-bar-right">
                @include('layouts.role-switcher')
            </div>
        </header>

        <main class="main-body pay-check">
            @if($errors->any())
                <div class="pc-note pc-bad" role="alert">{{ $errors->first() }}</div>
            @endif
            @if(session('status'))
                <div class="pc-note" role="status">{{ session('status') }}</div>
            @endif
            @unless($isProduction)
                <div class="pc-note pc-wait">PayU test mode: real payments are not found here.</div>
            @endunless

            @if($results)
                <section class="content-card" id="pc-results">
                    <div class="pc-head">
                        <h2>Answer from PayU</h2>
                        <p>{{ count($results) }} checked, {{ $created }} paid and saved with a receipt.</p>
                    </div>
                    <div class="table-responsive">
                        <table class="crm-table mobile-cards">
                            <thead><tr><th>Student</th><th>Transaction</th><th>Result</th><th>Amount</th></tr></thead>
                            <tbody>
                            @foreach($results as $r)
                                <tr>
                                    <td data-label="Student">{{ $r['name'] ?? 'No registration' }}<span class="pc-sub">{{ $r['applino'] }}</span></td>
                                    <td data-label="Transaction" class="pc-num">{{ $r['txnid'] }}
                                        @if($r['result'] !== 'notfound' && $r['mihpayid'])<span class="pc-sub">PayU ID {{ $r['mihpayid'] }}</span>@endif
                                        @if($r['bank_ref'])<span class="pc-sub">Bank ref {{ $r['bank_ref'] }}</span>@endif
                                    </td>
                                    <td data-label="Result" style="min-width: 11rem;">
                                        @if($r['result'] === 'success')
                                            <span class="pc-good">Paid</span><span class="pc-sub pc-num">Receipt {{ $r['receiptno'] ?? '-' }}</span>
                                        @elseif($r['result'] === 'notfound')
                                            <span>Not found at PayU</span><span class="pc-sub">The student did not reach the PayU page</span>
                                        @elseif($r['result'] === 'pending')
                                            <span class="pc-wait">Waiting for the bank</span><span class="pc-sub">Check again later</span>
                                        @elseif($r['payu_status'] === 'success')
                                            <span class="pc-bad">Paid, but not saved</span><span class="pc-sub">The amount or application number is different. Check it by hand</span>
                                        @else
                                            <span class="pc-bad">Not paid</span><span class="pc-sub">{{ $r['error'] }}</span>
                                        @endif
                                    </td>
                                    <td data-label="Amount" class="pc-num">{{ $r['amount'] !== '' ? $money($r['amount']) : '-' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            <section class="content-card">
                <div class="pc-head">
                    <h1>Payments without a receipt</h1>
                    <p>Check a transaction with PayU. If it was paid, the payment, receipt and student stage are saved.</p>
                </div>
                <div class="pc-bar">
                    <form method="GET" action="{{ route('finance.paymentcheck') }}">
                        <input type="search" name="search" value="{{ $search }}" placeholder="Name, application or transaction" aria-label="Search">
                        <select name="status" aria-label="Status in the CRM">
                            <option value="">All statuses</option>
                            @foreach(['initiated', 'failed', 'success'] as $value)
                                <option value="{{ $value }}" @selected($status === $value)>{{ $statusNames[$value] }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="pc-button">Search</button>
                    </form>
                    <button type="submit" form="pcForm" class="pc-button is-main" id="pcCheck" disabled>Check selected</button>
                </div>

                <form method="POST" action="{{ route('finance.paymentcheck.run') }}" id="pcForm">
                    @csrf
                    <div class="table-responsive">
                        <table class="crm-table mobile-cards">
                            <thead>
                                <tr>
                                    <th><input type="checkbox" id="pcAll" aria-label="Select all on this page"></th>
                                    <th>Student</th><th>Transaction</th><th>To pay</th><th>Status in CRM</th><th></th>
                                </tr>
                            </thead>
                            <tbody>
                            @forelse($payments as $p)
                                <tr>
                                    <td data-label="Select"><input type="checkbox" class="pc-row" name="payments[]" value="{{ $p->feeid }}" aria-label="Select {{ $p->txncrmid }}" @disabled(!$p->txncrmid)></td>
                                    <td data-label="Student">{{ $p->student?->name ?? 'No registration' }}<span class="pc-sub">{{ $p->applino }}</span></td>
                                    <td data-label="Transaction" class="pc-num">{{ $p->txncrmid ?: 'No number' }}<span class="pc-sub">{{ $p->txndatetime?->format('d M Y, g:i A') }}</span></td>
                                    <td data-label="To pay" class="pc-num">{{ $money($p->feepayable - $p->totalcouponamount) }}</td>
                                    <td data-label="Status in CRM">{{ $statusNames[$p->txnstatus] ?? ($p->txnstatus ?: '-') }}@if($p->txnerror)<span class="pc-sub">{{ $p->txnerror }}</span>@endif</td>
                                    <td>@if($p->txncrmid)<button type="submit" class="pc-button" data-only="{{ $p->feeid }}">Check</button>@endif</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="pc-empty">{{ $search !== '' || $status !== '' ? 'No transactions match this search.' : 'Every payment has a receipt.' }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </form>

                @if($payments->total() > 0)
                    <div class="pc-pages">
                        <span>{{ $payments->firstItem() }} to {{ $payments->lastItem() }} of {{ $payments->total() }}</span>
                        <span>
                            @if(!$payments->onFirstPage())<a href="{{ $payments->previousPageUrl() }}">Previous</a>@endif
                            @if($payments->hasMorePages())<a href="{{ $payments->nextPageUrl() }}">Next</a>@endif
                        </span>
                    </div>
                @endif
            </section>
        </main>
    </div>
</div>

<script>
(() => {
    const form = document.getElementById('pcForm');
    const all = document.getElementById('pcAll');
    const main = document.getElementById('pcCheck');
    const rows = [...form.querySelectorAll('.pc-row:not(:disabled)')];
    const refresh = () => {
        const count = rows.filter(r => r.checked).length;
        main.disabled = count === 0;
        main.textContent = count ? `Check selected (${count})` : 'Check selected';
        all.checked = count > 0 && count === rows.length;
        all.indeterminate = count > 0 && count < rows.length;
    };
    all.addEventListener('change', () => { rows.forEach(r => { r.checked = all.checked; }); refresh(); });
    form.addEventListener('change', refresh);
    form.addEventListener('submit', event => {
        const only = event.submitter?.dataset.only;
        if (only) rows.forEach(r => { r.checked = r.value === only; });
        setTimeout(() => {                  // after the browser has collected the form
            document.querySelectorAll('.pay-check button').forEach(b => { b.disabled = true; });
            (only ? event.submitter : main).textContent = 'Checking...';
        });
    });
    window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); else refresh(); });
})();
</script>
</body>
</html>

# Leads Allocation System: Current Code vs Guide Comparison & Implementation Analysis

This document provides a detailed side-by-side comparison between your **Current Codebase** (`v1` branch in `crm`) and the architectural specifications proposed in **[LEADS_ALLOCATION_SYSTEM_CODE_GUIDE.md](file:///C:/Users/smani/Downloads/LEADS_ALLOCATION_SYSTEM_CODE_GUIDE.md)**.

---

## Executive Summary & Comparison Matrix

| Component / Feature | Current Codebase (`v1`) | Proposed Code Guide | Status & Impact |
| :--- | :--- | :--- | :--- |
| **1. 15-Second Background Queue Auto-Allocation** | Not present | Route `POST /leads/auto-allocate-queue` + Controller method `autoAllocateQueue()` + JS `setInterval(..., 15000)` | **New Feature**: Automatically allocates incoming leads in real-time every 15s in the background without user intervention. |
| **2. High-Speed PostgreSQL CTE Batch Query** | Present in `autoAllocateRoundRobin()`, but missing `FOR UPDATE SKIP LOCKED` and not used in manual `allocateLeads()` | Present with `FOR UPDATE SKIP LOCKED` across both manual `allocateLeads()` and `autoAllocateRoundRobin()` | **Concurrency Optimization**: Prevents race conditions and database deadlocks when multiple users/processes allocate simultaneously. |
| **3. Artisan Console Command** | Only default `inspire` command in `routes/console.php` | `php artisan leads:auto-allocate {--count=}` registered | **CLI Automation**: Allows scheduling round-robin allocations via cron jobs or background server tasks. |
| **4. Telecaller Sorting Order** | Ordered by `full_name asc` | Strictly ordered by `emp_code asc`, then `full_name asc` with natural sorting | **Deterministic Round-Robin**: Guarantees consistent sequential round-robin distribution starting from lowest employee code. |
| **5. Bucket Stats & Natural Capacity** | Calculated on the fly, static bucket limit | `TelecallerService::getTelecallersWithBucketStats()` enriched with natural sorting, `assigned_count`, and bucket metrics | **Analytics & Clean State**: Pre-aggregates telecaller metrics without blocking allocation when buckets exceed soft targets. |
| **6. Leads Incharge Single-Line Control Bar** | Multi-item wrap with default trigger styling | Clean `flex-wrap: nowrap; overflow: visible;` with 15s status indicator badge `⚡ 15s Active` | **UI/UX Modernization**: Fixes dropdown clip issues, removes horizontal scrollbars, and embeds the 15s live engine pill. |
| **7. Sequential Round-Robin Cache Resume** | Uses `auto_allocate_last_empcode`, but does not simulate exact step-by-step lead distribution | Simulates exact lead distribution sequence (`TC01 -> TC02 -> TC03 -> TC01...`), updates cache with exact last recipient | **Algorithmic Fairness**: Ensures fractional remainder leads (e.g. 16 leads across 3 telecallers) carry over perfectly to the next execution. |

---

## Detailed File-by-File Code Comparison

---

### File 1: `Modules/Leads/routes/web.php`

#### Current Code:
```php
Route::middleware(['auth', 'role:1,2,3,4'])->group(function () {
    // ...
    Route::post('/leads/allocate', [LeadsController::class, 'allocate'])->name('leads.allocate');
    Route::post('/leads/auto-allocate', [LeadsController::class, 'autoAllocate'])->name('leads.autoAllocate');
    Route::post('/leads/log-task', [LeadsController::class, 'logTask'])->name('leads.logTask');
    // ...
});
```

#### Proposed Guide Code:
```php
Route::middleware(['auth', 'role:1,2,3,4'])->group(function () {
    // ...
    Route::post('/leads/allocate', [LeadsController::class, 'allocate'])->name('leads.allocate');
    Route::post('/leads/auto-allocate', [LeadsController::class, 'autoAllocate'])->name('leads.autoAllocate');
    
    // +++ NEW: 15-second background automated queue allocation endpoint +++
    Route::post('/leads/auto-allocate-queue', [LeadsController::class, 'autoAllocateQueue'])->name('leads.autoAllocateQueue');
    
    Route::post('/leads/log-task', [LeadsController::class, 'logTask'])->name('leads.logTask');
    // ...
});
```

> **Comparison Note**: Adding `POST /leads/auto-allocate-queue` is required to support the automated 15-second background loop.

---

### File 2: `routes/console.php`

#### Current Code:
```php
<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
```

#### Proposed Guide Code:
```php
<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Modules\Leads\Models\Lead;
use Modules\Leads\Services\TelecallerService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// +++ NEW: CLI Command for cron scheduling +++
Artisan::command('leads:auto-allocate {--count=0 : Number of leads to allocate (0 for all unallocated)}', function () {
    $this->info('Starting round-robin lead allocation...');
    $count = (int) $this->option('count');
    if ($count <= 0) {
        $count = Lead::where(function ($q) {
            $q->whereNull('empcode')->orWhere('empcode', '0');
        })->count();
    }
    
    if ($count <= 0) {
        $this->comment('No unallocated leads found in queue.');
        return 0;
    }

    $res = TelecallerService::autoAllocateRoundRobin($count, 'CLI_SCHEDULER');
    if ($res['success']) {
        $this->info($res['message']);
        return 0;
    } else {
        $this->error($res['message']);
        return 1;
    }
})->purpose('Auto-allocate unallocated leads across telecallers in ASC round-robin sequence');
```

> **Comparison Note**: Enables automated server crons (e.g. `* * * * * php artisan leads:auto-allocate`) without relying solely on an open browser window.

---

### File 3: `Modules/Leads/app/Http/Controllers/LeadsController.php`

#### Difference A: In `index()` method
- **Current**: Passes `$telecallers = TelecallerService::getTelecallers();`.
- **Proposed**: Calls `$telecallers = TelecallerService::getTelecallersWithBucketStats();` which computes assigned counts from both `crm.leads` and `crm.telecaller_leads`, sorted naturally by `emp_code` ascending.

#### Difference B: New `autoAllocateQueue()` method
- **Current**: Only has manual modal `autoAllocate(Request $request)` taking user input count.
- **Proposed**: Adds `autoAllocateQueue(Request $request)` taking batch chunks (default 100 leads per tick) to allocate queued leads in 15ms background AJAX executions.

```php
/**
 * Automatically allocate unallocated queue leads across telecallers in ASC round-robin sequence (15s automated loop).
 */
public function autoAllocateQueue(Request $request): \Illuminate\Http\JsonResponse
{
    @ini_set('max_execution_time', '300');
    @set_time_limit(300);
    @ini_set('memory_limit', '1024M');

    try {
        $unallocatedCount = Lead::where(function ($q) {
            $q->whereNull('empcode')->orWhere('empcode', '0');
        })->count();

        if ($unallocatedCount <= 0) {
            return response()->json([
                'success' => true,
                'allocated_count' => 0,
                'unallocated_count' => 0,
                'message' => 'No unallocated leads pending in queue.',
                'metrics' => TelecallerService::getMetrics(),
                'telecallers' => TelecallerService::getTelecallersWithBucketStats(),
            ]);
        }

        $batchSize = (int) $request->input('batch_size', 100);
        $countToTake = min($unallocatedCount, $batchSize);

        $res = TelecallerService::autoAllocateRoundRobin(
            $countToTake,
            auth()->user()?->usercode ?? 'AUTO_15S',
            $request->ip() ?: '127.0.0.1'
        );

        $res['unallocated_count'] = Lead::where(function ($q) {
            $q->whereNull('empcode')->orWhere('empcode', '0');
        })->count();
        $res['telecallers'] = TelecallerService::getTelecallersWithBucketStats();

        return response()->json($res);
    } catch (\Throwable $e) {
        Log::error('LeadsController autoAllocateQueue error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Auto queue allocation failed: ' . $e->getMessage(),
            'allocated_count' => 0,
        ], 500);
    }
}
```

---

### File 4: `Modules/Leads/app/Services/TelecallerService.php`

#### Difference A: Sorting Order
- **Current**:
  ```php
  return $query->orderBy('full_name', 'asc')->get();
  ```
- **Proposed**:
  ```php
  return $query->orderBy('emp_code', 'asc')->orderBy('full_name', 'asc')->get();
  ```
  *Why it matters*: Guarantees that Telecaller 1 (`02598`), Telecaller 2, Telecaller 3 are visited in strict deterministic numerical sequence.

#### Difference B: CTE Query Concurrency Lock (`FOR UPDATE SKIP LOCKED`)
- **Current**:
  ```sql
  WITH unallocated AS (
      SELECT phoneno, COALESCE(applino, '0') as applino
      FROM crm.leads
      WHERE empcode IS NULL OR empcode = '0'
      ORDER BY log_timestamp DESC NULLS LAST
      LIMIT :countForThis
  ),
  ...
  ```
- **Proposed**:
  ```sql
  WITH unallocated AS (
      SELECT phoneno, COALESCE(applino, '0') as applino
      FROM crm.leads
      WHERE empcode IS NULL OR empcode = '0'
      ORDER BY log_timestamp DESC NULLS LAST
      LIMIT :countForThis
      FOR UPDATE SKIP LOCKED
  ),
  ...
  ```
  *Why it matters*: When multiple telecallers or the 15-second background loop run concurrently, `FOR UPDATE SKIP LOCKED` guarantees no two processes grab or lock the same leads.

#### Difference C: Step-by-Step Simulation for Sequential Carry-Over
- **Current**: Calculates `$base = intdiv($count, $numTelecallers)` and assigns remainder to the first `$rem` telecallers starting from `$startIndex`.
- **Proposed**: Uses a discrete simulation loop:
  ```php
  for ($l = 0; $l < $countToAllocate; $l++) {
      $checkIdx = $currIndex;
      $emp = (string) $eligibleTelecallers[$checkIdx]->emp_code;
      $leadSequence[] = $checkIdx;
      $assignedPerTc[$emp]++;
      $currIndex = ($checkIdx + 1) % $numEligible;
  }
  ```
  *Why it matters*: Accurately identifies `end($leadSequence)` so that if 1 lead arrives, it goes to `TC01`, the next 1 lead goes strictly to `TC02`, and so on.

---

### File 5: `Modules/Leads/resources/views/index.blade.php`

#### Difference A: Layout Structure & Scrollbar Fix
- **Current**:
  - Contains `.allocation-command-card` with potential dropdown clipping.
  - Buttons (`Allocate`, `Auto Allocate`, `Download`) wrap onto multiple lines if screen size decreases.
- **Proposed**:
  - Adds `overflow: visible !important;` to `.allocation-command-card`.
  - Sets `.allocation-single-row` to `flex-wrap: nowrap;` so all controls remain on one clean horizontal line.
  - Embeds the live status pill `⚡ 15s Active`.

#### Difference B: 15-Second Automated Background Polling Script
- **Current**: Requires incharge to manually click "Auto Allocate", type a number, and submit.
- **Proposed**:
  ```javascript
  let isAutoAllocatingQueue = false;

  function triggerAutoQueueCheck() {
      if (isAutoAllocatingQueue) return;
      // Do not interrupt if user is actively in a modal
      const modalOpen = document.getElementById('wizardModal')?.classList.contains('active') ||
                        document.getElementById('allocateConfirmModal')?.classList.contains('active') ||
                        document.getElementById('autoAllocateModal')?.classList.contains('active');
      if (modalOpen) return;

      isAutoAllocatingQueue = true;
      fetch('{{ route("leads.autoAllocateQueue") }}', {
          method: 'POST',
          headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': '{{ csrf_token() }}'
          }
      })
      .then(res => res.json())
      .then(data => {
          if (data.success && data.allocated_count > 0) {
              showToast(`⚡ 15s Auto-Engine: Allocated ${data.allocated_count.toLocaleString()} new lead(s) equally across telecallers!`, 'success');
              fetchLeadsTable(currentPage, false);
              updateMetricsAndBuckets(data);
          }
      })
      .catch(err => console.warn('15s auto-allocate check notice:', err))
      .finally(() => { isAutoAllocatingQueue = false; });
  }

  document.addEventListener('DOMContentLoaded', () => {
      setInterval(triggerAutoQueueCheck, 15000);
  });
  ```

---

## Recommendations & Next Step

1. **Keep What's Working**: Your current database schema (`crm.leads`, `crm.telecaller_leads`) is fully compatible with this proposed logic.
2. **Key Additions**:
   - Add `FOR UPDATE SKIP LOCKED` to CTE queries to ensure thread-safety.
   - Add the 15-second background auto-allocation loop for zero-touch lead routing.
   - Register the `php artisan leads:auto-allocate` command for system automation.

Would you like me to implement these improvements into your local `v1` branch?

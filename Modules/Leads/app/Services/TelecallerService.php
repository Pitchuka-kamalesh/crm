<?php

namespace Modules\Leads\Services;

use Modules\Auth\Services\RoleService;
use Modules\Crm\Models\CrmStudentRegistration;
use Modules\Auth\Models\Employee;
use Modules\Leads\Models\Lead;
use Modules\Leads\Models\BulkLead;
use Modules\Finance\Models\ReceiptDetail;
use App\Models\PayDetail;
use Modules\Auth\Models\RoleAssigned;
use Modules\Dashboards\Models\StudentAcademicDetail;
use Modules\Dashboards\Models\StudentPersonalInfo;
use Modules\Dashboards\Models\StudentUpload;
use App\Models\ExamSchedule;
use Modules\Leads\Models\TelecallerLead;
use Modules\Leads\Models\TelecallerLeadTask;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TelecallerService
{
    public const MAX_BUCKET_CAPACITY = 10000;

    /**
     * Get list of telecaller employees resolved dynamically from master.roles / master.roles_assigned / master.employees.
     */
    public static function getTelecallers(bool $isBulk = false): Collection
    {
        try {
            $telecallerRoleId = $isBulk ? RoleService::bulkCounsellorRoleId() : RoleService::telecallerRoleId();
            if ($telecallerRoleId === null) {
                return collect();
            }

            $telecallerCodes = RoleAssigned::where('roles_role_id', $telecallerRoleId)
                ->pluck('emp_id')
                ->filter()
                ->unique();

            $query = Employee::query();
            if ($telecallerCodes->isNotEmpty()) {
                $query->where(function ($q) use ($telecallerCodes, $telecallerRoleId) {
                    $q->whereIn('emp_code', $telecallerCodes)
                        ->orWhere('role_id', $telecallerRoleId);
                });
            } else {
                $query->where('role_id', $telecallerRoleId);
            }

            return $query->orderBy('emp_code', 'asc')->orderBy('full_name', 'asc')->get();
        } catch (\Throwable $e) {
            Log::error('Error fetching telecallers: ' . $e->getMessage());
            return collect();
        }
    }

    /**
     * Get all active telecallers enriched with 10K bucket capacity statistics, strictly sorted ASC.
     */
    public static function getTelecallersWithBucketStats(bool $isBulk = false): Collection
    {
        try {
            $telecallers = self::getTelecallers($isBulk)->sortBy('emp_code', SORT_NATURAL)->values();
            if ($telecallers->isEmpty()) {
                return collect();
            }

            $empCodes = $telecallers->pluck('emp_code')
                ->map(fn($c) => (string)$c)
                ->filter()
                ->unique()
                ->values()
                ->all();

            $leadsCounts = [];
            $tcCounts = [];
            $leadModel = $isBulk ? BulkLead::class : Lead::class;

            try {
                $leadsCounts = $leadModel::whereIn('empcode', $empCodes)
                    ->groupBy('empcode')
                    ->selectRaw('empcode, count(*) as total')
                    ->pluck('total', 'empcode')
                    ->all();
            } catch (\Throwable $e) {}

            try {
                $tcCounts = DB::table('crm.telecaller_leads')
                    ->whereIn('empcode', $empCodes)
                    ->groupBy('empcode')
                    ->selectRaw('empcode, count(*) as total')
                    ->pluck('total', 'empcode')
                    ->all();
            } catch (\Throwable $e) {}

            foreach ($telecallers as $tc) {
                $code = (string) $tc->emp_code;
                $cntLeads = (int) ($leadsCounts[$code] ?? 0);
                $cntTc = (int) ($tcCounts[$code] ?? 0);
                $assigned = max($cntLeads, $cntTc);

                $tc->assigned_count = $assigned;
                $tc->bucket_max = self::MAX_BUCKET_CAPACITY;
                $tc->bucket_remaining = max(0, self::MAX_BUCKET_CAPACITY - $assigned);
                $tc->is_bucket_full = false;
                $tc->bucket_percentage = min(100, round(($assigned / self::MAX_BUCKET_CAPACITY) * 100, 1));
            }

            return $telecallers;
        } catch (\Throwable $e) {
            Log::error('Error fetching telecallers with bucket stats: ' . $e->getMessage());
            return self::getTelecallers($isBulk);
        }
    }

    /**
     * Get 10K bucket statistics for a single employee.
     */
    public static function getEmployeeBucketStats(string $empCode, bool $isBulk = false): array
    {
        $empCode = trim($empCode);
        $assigned = 0;
        $leadModel = $isBulk ? BulkLead::class : Lead::class;
        try {
            $cnt1 = $leadModel::where('empcode', $empCode)->count();
            $cnt2 = DB::table('crm.telecaller_leads')->where('empcode', $empCode)->count();
            $assigned = max($cnt1, $cnt2);
        } catch (\Throwable $e) {}

        $remaining = max(0, self::MAX_BUCKET_CAPACITY - $assigned);
        return [
            'empcode' => $empCode,
            'assigned_count' => $assigned,
            'bucket_max' => self::MAX_BUCKET_CAPACITY,
            'bucket_remaining' => $remaining,
            'is_bucket_full' => $assigned >= self::MAX_BUCKET_CAPACITY,
            'bucket_percentage' => min(100, round(($assigned / self::MAX_BUCKET_CAPACITY) * 100, 1)),
        ];
    }

    /**
     * Allocate one or multiple leads to a telecaller with strict 10K bucket enforcement.
     * Persists into crm.telecaller_leads and updates crm.leads with blazing speed.
     *
     * @param array $params
     * @return array
     */
    public static function allocateLeads(array $params, bool $isBulk = false): array
    {
        @ini_set('max_execution_time', '300');
        @set_time_limit(300);
        @ini_set('memory_limit', '1024M');

        $leadModel = $isBulk ? BulkLead::class : Lead::class;
        $leadTable = $isBulk ? 'crm.bulkleads' : 'crm.leads';

        $empCode = trim((string) ($params['empcode'] ?? ''));
        $allotMode = trim((string) ($params['allot_mode'] ?? 'single'));
        $stageName = trim((string) ($params['stage_name'] ?? 'Stage 1: Calling & Verification'));
        $stageRemark = trim((string) ($params['stage_remark'] ?? 'Lead assigned to telecaller for admission follow-up'));
        $logUser = trim((string) ($params['log_userid'] ?? auth()->user()?->usercode ?? 'SYSTEM'));
        $ipAddress = trim((string) ($params['log_ipaddress'] ?? request()->ip() ?? '127.0.0.1'));

        if (empty($empCode)) {
            return ['success' => false, 'message' => 'Please select a valid telecaller employee.'];
        }

        $employee = Employee::where('emp_code', $empCode)->first();
        $employeeName = $employee ? $employee->full_name : $empCode;

        // Employee bucket stats
        $bucketStats = self::getEmployeeBucketStats($empCode, $isBulk);
        $remainingCapacity = $bucketStats['bucket_remaining'];

        $now = now();

        // 1. Single lead allocation
        if ($allotMode === 'single' || !empty($params['applino'])) {
            $targetAppli = trim((string) ($params['applino'] ?? ''));
            $targetPhone = trim((string) ($params['phoneno'] ?? ''));
            $found = null;
            if ($targetPhone) {
                $found = $leadModel::where('phoneno', $targetPhone)->first();
            }
            if (!$found && $targetAppli && $targetAppli !== '0') {
                $found = $leadModel::where('applino', $targetAppli)->first();
            }
            if (!$found) {
                $q = CrmStudentRegistration::query();
                if ($targetAppli) $q->where('applinano', $targetAppli);
                if ($targetPhone) $q->where('phoneno', $targetPhone);
                $found = $q->first();
            }
            if (!$found) {
                return ['success' => false, 'message' => 'Lead not found in records.', 'count' => 0];
            }

            $rawPhone = (string) ($found->phoneno ?? '0');
            $rawAppli = !empty($found->applino) ? (string)$found->applino : (!empty($found->applinano) ? (string)$found->applinano : '0');
            $currentEmpMaxCount = (int) TelecallerLead::where('empcode', $empCode)->max('leadcount');

            DB::beginTransaction();
            try {
                $currentEmpMaxCount++;
                TelecallerLead::updateOrCreate(
                    ['applino' => $rawAppli, 'phoneno' => $rawPhone],
                    [
                        'crmid' => '0',
                        'empcode' => $empCode,
                        'leadcount' => $currentEmpMaxCount,
                        'assigndatetime' => $now,
                        'log_userid' => $logUser,
                        'log_ipaddress' => $ipAddress,
                        'log_timestamp' => $now,
                    ]
                );

                $leadModel::where('phoneno', $rawPhone)->update([
                    'empcode' => $empCode,
                    'allocated_at' => $now,
                    'log_userid' => $logUser,
                ]);

                DB::commit();

                $newTotal = $bucketStats['assigned_count'] + 1;
                return [
                    'success' => true,
                    'message' => "Successfully allocated lead to {$employeeName} ({$empCode}). Bucket: " . number_format($newTotal) . " / 10,000.",
                    'count' => 1,
                    'allocated_applis' => [$rawAppli !== '0' ? $rawAppli : $rawPhone],
                    'employee' => $employeeName,
                    'empcode' => $empCode,
                    'bucket_total' => $newTotal,
                    'bucket_remaining' => max(0, self::MAX_BUCKET_CAPACITY - $newTotal),
                    'is_bucket_full' => $newTotal >= self::MAX_BUCKET_CAPACITY,
                    'metrics' => self::getMetrics($isBulk),
                ];
            } catch (\Throwable $e) {
                DB::rollBack();
                Log::error('TelecallerService allocate single lead error: ' . $e->getMessage());
                return ['success' => false, 'message' => 'Failed to allocate lead: ' . $e->getMessage(), 'count' => 0];
            }
        }

        // 2. Selected Checked Leads
        if ($allotMode === 'selected') {
            $leadKeys = (array) ($params['lead_keys'] ?? []);
            if (empty($leadKeys)) {
                return [
                    'success' => false,
                    'message' => 'Please select at least one lead from the table using checkboxes, or choose a bucket size.',
                    'count' => 0
                ];
            }

            if (count($leadKeys) > $remainingCapacity) {
                return [
                    'success' => false,
                    'message' => "Cannot allocate " . count($leadKeys) . " leads. {$employeeName} has only " . number_format($remainingCapacity) . " slots remaining before reaching the 10,000 lead bucket capacity limit.",
                    'count' => 0,
                ];
            }

            $targetPhones = [];
            $targetApplis = [];
            foreach ($leadKeys as $item) {
                $p = is_array($item) ? ($item['phoneno'] ?? '') : '';
                $a = is_array($item) ? ($item['applino'] ?? '') : (string)$item;
                if ($p && $p !== '0') $targetPhones[] = (string)$p;
                if ($a && $a !== '0') $targetApplis[] = (string)$a;
            }

            DB::beginTransaction();
            try {
                $candidates = $leadModel::where(function ($q) use ($targetPhones, $targetApplis) {
                    if (!empty($targetPhones)) {
                        $q->whereIn('phoneno', $targetPhones);
                    }
                    if (!empty($targetApplis)) {
                        $q->orWhereIn('applino', $targetApplis);
                    }
                })->get();

                if ($candidates->isEmpty()) {
                    DB::rollBack();
                    return ['success' => false, 'message' => 'No matching leads found to allocate.', 'count' => 0];
                }

                $allocatedCount = 0;
                $allocatedApplis = [];
                $currentEmpMaxCount = (int) TelecallerLead::where('empcode', $empCode)->max('leadcount');

                foreach ($candidates as $cLead) {
                    $cPhone = (string) $cLead->phoneno;
                    $cAppli = !empty($cLead->applino) ? (string) $cLead->applino : '0';
                    $currentEmpMaxCount++;

                    TelecallerLead::updateOrCreate(
                        ['applino' => $cAppli, 'phoneno' => $cPhone],
                        [
                            'crmid' => '0',
                            'empcode' => $empCode,
                            'leadcount' => $currentEmpMaxCount,
                            'assigndatetime' => $now,
                            'log_userid' => $logUser,
                            'log_ipaddress' => $ipAddress,
                            'log_timestamp' => $now,
                        ]
                    );

                    $cLead->update([
                        'empcode' => $empCode,
                        'allocated_at' => $now,
                        'log_userid' => $logUser,
                    ]);

                    $allocatedCount++;
                    if (count($allocatedApplis) < 50) {
                        $allocatedApplis[] = $cAppli !== '0' ? $cAppli : $cPhone;
                    }
                }

                DB::commit();

                $newTotal = $bucketStats['assigned_count'] + $allocatedCount;
                $newRemaining = max(0, self::MAX_BUCKET_CAPACITY - $newTotal);
                $isFull = $newTotal >= self::MAX_BUCKET_CAPACITY;

                return [
                    'success' => true,
                    'message' => "Successfully allocated " . number_format($allocatedCount) . " selected leads to {$employeeName} ({$empCode}). Bucket: " . number_format($newTotal) . " / 10,000 (" . number_format($newRemaining) . " slots left).",
                    'count' => $allocatedCount,
                    'allocated_applis' => $allocatedApplis,
                    'employee' => $employeeName,
                    'empcode' => $empCode,
                    'bucket_total' => $newTotal,
                    'bucket_remaining' => $newRemaining,
                    'is_bucket_full' => $isFull,
                    'metrics' => self::getMetrics(),
                ];
            } catch (\Throwable $e) {
                DB::rollBack();
                Log::error('TelecallerService allocate selected error: ' . $e->getMessage());
                return ['success' => false, 'message' => 'Failed to allocate selected leads: ' . $e->getMessage(), 'count' => 0];
            }
        }

        // 3. Ultra-Fast Bucket Allocation from Unallocated Pool (100, 300, 500, 1000, 2500, 5000, 10000, fill_bucket)
        $requestedCount = match ((string) $allotMode) {
            '100', 'bucket_100', 'first 100', 'first_100' => 100,
            '300', 'bucket_300' => 300,
            '500', 'bucket_500' => 500,
            '1000', 'bucket_1000' => 1000,
            '2500', 'bucket_2500' => 2500,
            '5000', 'bucket_5000' => 5000,
            '10000', 'bucket_10000', 'fill_bucket', 'bucket_max' => 10000,
            'first 10', 'first_10' => 10,
            'first 25', 'first_25' => 25,
            'first 50', 'first_50' => 50,
            'custom' => max(1, (int) ($params['allot_count'] ?? 15)),
            'unallocated' => $remainingCapacity,
            default => is_numeric($allotMode) ? (int)$allotMode : $remainingCapacity,
        };

        // Check available in crm.leads / crm.bulkleads
        $avail = $leadModel::where(function ($q) {
            $q->whereNull('empcode')->orWhere('empcode', '0');
        })->count();

        if ($avail <= 0) {
            return [
                'success' => false,
                'message' => 'No unallocated leads remaining in queue to allocate.',
                'count' => 0,
            ];
        }

        $takeCount = min($requestedCount, $avail);
        if ($takeCount <= 0) {
            return [
                'success' => false,
                'message' => "Please choose a valid number of leads to allocate.",
                'count' => 0,
            ];
        }

        DB::beginTransaction();
        try {
            $currMax = (int) DB::table('crm.telecaller_leads')->where('empcode', $empCode)->max('leadcount');

            $sql = "
                WITH unallocated AS (
                    SELECT phoneno, COALESCE(NULLIF(applino, '0'), '0') as applino
                    FROM {$leadTable}
                    WHERE empcode IS NULL OR empcode = '0'
                    ORDER BY log_timestamp DESC NULLS LAST
                    LIMIT " . (int)$takeCount . "
                    FOR UPDATE SKIP LOCKED
                ),
                updated_leads AS (
                    UPDATE {$leadTable} l
                    SET empcode = :emp1, allocated_at = :now1, log_userid = :user1
                    FROM unallocated u
                    WHERE l.phoneno = u.phoneno
                    RETURNING l.phoneno, COALESCE(NULLIF(l.applino, '0'), '0') as applino
                ),
                inserted AS (
                    INSERT INTO crm.telecaller_leads (applino, phoneno, crmid, empcode, leadcount, assigndatetime, log_userid, log_ipaddress, log_timestamp)
                    SELECT 
                        ul.applino,
                        CAST(ul.phoneno AS TEXT),
                        '0',
                        :emp2,
                        :curr_max + ROW_NUMBER() OVER (),
                        :now2,
                        :user2,
                        :ip,
                        :now3
                    FROM updated_leads ul
                    ON CONFLICT (applino, phoneno) DO UPDATE SET
                        empcode = EXCLUDED.empcode,
                        leadcount = EXCLUDED.leadcount,
                        assigndatetime = EXCLUDED.assigndatetime,
                        log_userid = EXCLUDED.log_userid,
                        log_ipaddress = EXCLUDED.log_ipaddress,
                        log_timestamp = EXCLUDED.log_timestamp
                    RETURNING phoneno, applino
                )
                SELECT 
                    COUNT(*)::int as total_allocated,
                    COALESCE(
                        (SELECT json_agg(sub.lead_ref) 
                         FROM (SELECT COALESCE(NULLIF(applino, '0'), phoneno) as lead_ref FROM inserted LIMIT 50) sub),
                        '[]'::json
                    )::text as sample_leads
                FROM inserted;
            ";

            $res = DB::selectOne($sql, [
                'emp1' => $empCode,
                'now1' => $now,
                'user1' => $logUser,
                'emp2' => $empCode,
                'curr_max' => $currMax,
                'now2' => $now,
                'user2' => $logUser,
                'ip' => $ipAddress,
                'now3' => $now,
            ]);

            $actualAllocated = (int) ($res->total_allocated ?? 0);
            DB::commit();

            $newTotal = $bucketStats['assigned_count'] + $actualAllocated;
            $newRemaining = max(0, self::MAX_BUCKET_CAPACITY - $newTotal);
            $isFull = $newTotal >= self::MAX_BUCKET_CAPACITY;

            $statusMsg = $isFull 
                ? "Bucket is now FULL at 10,000 / 10,000 leads." 
                : "Bucket status: " . number_format($newTotal) . " / 10,000 (" . number_format($newRemaining) . " slots remaining).";

            $samples = [];
            if (!empty($res->sample_leads)) {
                $samples = json_decode($res->sample_leads, true) ?: [];
            }

            return [
                'success' => true,
                'message' => "Successfully allocated " . number_format($actualAllocated) . " leads to {$employeeName} ({$empCode}). {$statusMsg}",
                'count' => $actualAllocated,
                'allocated_applis' => $samples,
                'employee' => $employeeName,
                'empcode' => $empCode,
                'bucket_total' => $newTotal,
                'bucket_remaining' => $newRemaining,
                'bucket_max' => self::MAX_BUCKET_CAPACITY,
                'is_bucket_full' => $isFull,
                'metrics' => self::getMetrics(),
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('TelecallerService allocate bucket CTE error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to allocate leads: ' . $e->getMessage(),
                'count' => 0,
            ];
        }
    }

    /**
     * Get the next telecaller in sequence for auto-allocation who has available bucket capacity.
     */
    public static function getNextTelecallerInfo(bool $isBulk = false): array
    {
        $telecallers = self::getTelecallersWithBucketStats($isBulk)->values();
        $numTelecallers = $telecallers->count();

        if ($numTelecallers === 0) {
            return [
                'next_telecaller' => null,
                'next_index' => 0,
                'total_telecallers' => 0,
                'eligible_count' => 0,
            ];
        }

        $cacheKey = $isBulk ? 'bulk_auto_allocate_last_empcode' : 'auto_allocate_last_empcode';
        $leadModel = $isBulk ? BulkLead::class : Lead::class;
        $lastEmpCode = Cache::get($cacheKey);
        if (!$lastEmpCode) {
            try {
                $lastLeadEmp = $leadModel::whereNotNull('empcode')
                    ->where('empcode', '<>', '0')
                    ->orderBy('allocated_at', 'desc')
                    ->orderBy('log_timestamp', 'desc')
                    ->value('empcode');
                if ($lastLeadEmp) {
                    $lastEmpCode = (string) $lastLeadEmp;
                }
            } catch (\Throwable $e) {}
        }

        $nextIndex = 0;
        if ($lastEmpCode) {
            $foundIndex = $telecallers->search(function ($tc) use ($lastEmpCode) {
                return (string) $tc->emp_code === (string) $lastEmpCode;
            });
            if ($foundIndex !== false) {
                $nextIndex = ($foundIndex + 1) % $numTelecallers;
            }
        }

        // Pick next telecaller who has remaining bucket capacity (up to 10K)
        $pickedIndex = $nextIndex;
        for ($i = 0; $i < $numTelecallers; $i++) {
            $checkIndex = ($nextIndex + $i) % $numTelecallers;
            if (($telecallers[$checkIndex]->bucket_remaining ?? 0) > 0) {
                $pickedIndex = $checkIndex;
                break;
            }
        }

        $nextTelecaller = $telecallers[$pickedIndex] ?? null;
        $eligibleCount = $telecallers->filter(fn($tc) => ($tc->bucket_remaining ?? 0) > 0)->count();

        return [
            'next_telecaller' => $nextTelecaller,
            'next_index' => $pickedIndex,
            'total_telecallers' => $numTelecallers,
            'eligible_count' => $eligibleCount,
        ];
    }

    /**
     * Auto-allocate leads across active telecallers in sequential round-robin order,
     * strictly enforcing the maximum 10,000 (10K) lead bucket capacity per telecaller.
     * Resumes from where the previous allocation stopped and skips full buckets.
     */

 public static function autoAllocateRoundRobin(int $count, ?string $logUser = null, ?string $ipAddress = null, ?int $minWaitMinutes = null, bool $isBulk = false): array
    {
        @ini_set('max_execution_time', '300');
        @set_time_limit(300);
        @ini_set('memory_limit', '1024M');

        $logUser = trim($logUser ?? auth()->user()?->usercode ?? 'SYSTEM');
        $ipAddress = trim($ipAddress ?? request()->ip() ?? '127.0.0.1');
        $leadModel = $isBulk ? BulkLead::class : Lead::class;
        $leadTable = $isBulk ? 'crm.bulkleads' : 'crm.leads';
        $cacheKey = $isBulk ? 'bulk_auto_allocate_last_empcode' : 'auto_allocate_last_empcode';

        if ($count <= 0) {
            return [
                'success' => false,
                'message' => 'Please enter a valid number of leads to allocate (at least 1).',
                'count' => 0,
            ];
        }

        $telecallers = self::getTelecallersWithBucketStats($isBulk)->values();
        $numTelecallers = $telecallers->count();

        if ($numTelecallers === 0) {
            return [
                'success' => false,
                'message' => $isBulk ? 'No active bulk counsellors found in the system to allocate leads.' : 'No active telecallers found in the system to allocate leads.',
                'count' => 0,
            ];
        }

        $eligibleTelecallers = $telecallers;
        $numEligible = $eligibleTelecallers->count();

              $cutoff = ($minWaitMinutes !== null && $minWaitMinutes > 0) ? now()->subMinutes($minWaitMinutes) : null;

        // Count available unallocated leads (respecting waiting period if set)
        $availableLeadsQuery = $leadModel::where(function ($q) {
            $q->whereNull('empcode')->orWhere('empcode', '0');
        });
        if ($cutoff !== null) {
            $availableLeadsQuery->where('log_timestamp', '<=', $cutoff);
        }
        $availableLeadsCount = $availableLeadsQuery->count();


        if ($availableLeadsCount <= 0) {
            return [
                'success' => false,
                'message' => 'No unallocated leads remaining in queue to allocate.',
                'count' => 0,
            ];
        }

        $countToAllocate = min($count, $availableLeadsCount);

        // Determine start index based on last allocated telecaller
        $lastEmpCode = Cache::get($cacheKey);
        $startIndex = 0;
        if ($lastEmpCode) {
            $foundIndex = $eligibleTelecallers->search(function ($tc) use ($lastEmpCode) {
                return (string) $tc->emp_code === (string) $lastEmpCode;
            });
            if ($foundIndex !== false) {
                $startIndex = ($foundIndex + 1) % $numEligible;
            }
        }

        // Initialize assignment counts
        $assignedPerTc = [];
        foreach ($eligibleTelecallers as $etc) {
            $code = (string) $etc->emp_code;
            $assignedPerTc[$code] = 0;
        }

        // Strictly ASC sequential round-robin lead allocation
        // Ensures if 3 TCs (TC1, TC2, TC3) get 15 leads (5, 5, 5), the 16th lead goes strictly to TC1 (5+1), 17th to TC2, etc.
        $leadSequence = [];
        $currIndex = $startIndex;

        for ($l = 0; $l < $countToAllocate; $l++) {
            $checkIdx = $currIndex;
            $emp = (string) $eligibleTelecallers[$checkIdx]->emp_code;
            $leadSequence[] = $checkIdx;
            $assignedPerTc[$emp]++;
            $currIndex = ($checkIdx + 1) % $numEligible;
        }

        // Identify the exact telecaller who received the very last lead
        $lastAllocatedIdx = !empty($leadSequence) ? end($leadSequence) : null;
        $nextCalculatedLastEmpCode = ($lastAllocatedIdx !== null && isset($eligibleTelecallers[$lastAllocatedIdx])) 
            ? (string) $eligibleTelecallers[$lastAllocatedIdx]->emp_code 
            : null;

        $now = now();
        $allocatedCount = 0;
        $allocatedApplis = [];
        $perTelecallerSummary = [];
        $lastAllocatedEmpCode = null;

        DB::beginTransaction();
        try {
            foreach ($eligibleTelecallers as $targetTelecaller) {
                $targetEmpCode = (string) $targetTelecaller->emp_code;
                $targetName = $targetTelecaller->full_name ?? $targetEmpCode;
                $countForThis = $assignedPerTc[$targetEmpCode] ?? 0;

                if ($countForThis <= 0) {
                    continue;
                }

                $currMax = (int) DB::table('crm.telecaller_leads')->where('empcode', $targetEmpCode)->max('leadcount');

                               $waitCondition = $cutoff !== null ? "AND log_timestamp <= :cutoff" : "";

                $sql = "
                    WITH unallocated AS (
                        SELECT phoneno, COALESCE(NULLIF(applino, '0'), '0') as applino
                        FROM {$leadTable}
                        WHERE (empcode IS NULL OR empcode = '0')
                        {$waitCondition}
                        ORDER BY log_timestamp DESC NULLS LAST
                        LIMIT " . (int)$countForThis . "
                        FOR UPDATE SKIP LOCKED
                    ),

                    updated_leads AS (
                        UPDATE {$leadTable} l
                        SET empcode = :emp1, allocated_at = :now1, log_userid = :user1
                        FROM unallocated u
                        WHERE l.phoneno = u.phoneno
                        RETURNING l.phoneno, COALESCE(NULLIF(l.applino, '0'), '0') as applino
                    ),
                    inserted AS (
                        INSERT INTO crm.telecaller_leads (applino, phoneno, crmid, empcode, leadcount, assigndatetime, log_userid, log_ipaddress, log_timestamp)
                        SELECT 
                            ul.applino,
                            CAST(ul.phoneno AS TEXT),
                            '0',
                            :emp2,
                            :curr_max + ROW_NUMBER() OVER (),
                            :now2,
                            :user2,
                            :ip,
                            :now3
                        FROM updated_leads ul
                        ON CONFLICT (applino, phoneno) DO UPDATE SET
                            empcode = EXCLUDED.empcode,
                            leadcount = EXCLUDED.leadcount,
                            assigndatetime = EXCLUDED.assigndatetime,
                            log_userid = EXCLUDED.log_userid,
                            log_ipaddress = EXCLUDED.log_ipaddress,
                            log_timestamp = EXCLUDED.log_timestamp
                        RETURNING phoneno, applino
                    )
                    SELECT 
                        COUNT(*)::int as total_allocated,
                        COALESCE(
                            (SELECT json_agg(sub.lead_ref) 
                             FROM (SELECT COALESCE(NULLIF(applino, '0'), phoneno) as lead_ref FROM inserted LIMIT 50) sub),
                            '[]'::json
                        )::text as sample_leads
                    FROM inserted;
                ";

                              $params = [
                    'emp1' => $targetEmpCode,
                    'now1' => $now,
                    'user1' => $logUser,
                    'emp2' => $targetEmpCode,
                    'curr_max' => $currMax,
                    'now2' => $now,
                    'user2' => $logUser,
                    'ip' => $ipAddress,
                    'now3' => $now,
                ];
                if ($cutoff !== null) {
                    $params['cutoff'] = $cutoff;
                }

                $res = DB::selectOne($sql, $params);


                $actualAllocated = (int) ($res->total_allocated ?? 0);
                if ($actualAllocated > 0) {
                    $allocatedCount += $actualAllocated;
                    $newBucketCount = ($targetTelecaller->assigned_count ?? 0) + $actualAllocated;
                    $perTelecallerSummary[$targetName] = [
                        'empcode' => $targetEmpCode,
                        'allocated_now' => $actualAllocated,
                        'total_in_bucket' => $newBucketCount,
                        'bucket_remaining' => max(0, self::MAX_BUCKET_CAPACITY - $newBucketCount),
                        'is_full' => $newBucketCount >= self::MAX_BUCKET_CAPACITY,
                    ];
                    if (count($allocatedApplis) < 50 && !empty($res->sample_leads)) {
                        $samples = json_decode($res->sample_leads, true) ?: [];
                        foreach ($samples as $sRef) {
                            if (count($allocatedApplis) >= 50) break;
                            $allocatedApplis[] = (string) $sRef;
                        }
                    }
                }
            }

            // Strictly update the round-robin pointer to the exact telecaller who received the final lead
            if ($allocatedCount > 0 && $nextCalculatedLastEmpCode) {
                $lastAllocatedEmpCode = $nextCalculatedLastEmpCode;
                Cache::forever($cacheKey, $lastAllocatedEmpCode);
            }

            DB::commit();

            $numFilled = count($perTelecallerSummary);
            return [
                'success' => true,
                'message' => "Successfully auto-allocated " . number_format($allocatedCount) . " leads across {$numFilled} telecaller(s) in sequential round-robin.",
                'count' => $allocatedCount,
                'allocated_applis' => $allocatedApplis,
                'summary' => $perTelecallerSummary,
                'last_empcode' => $lastAllocatedEmpCode,
                'metrics' => self::getMetrics(),
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('TelecallerService autoAllocateRoundRobin error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to auto-allocate leads: ' . $e->getMessage(),
                'count' => 0,
            ];
        }
    }

    /**
     * Log a telecaller action strictly into crm.telecaller_leads_tasks via Eloquent.
     *
     * @param array $params
     * @return array
     */
    public static function logLeadTask(array $params): array
    {
        $applino = trim((string) ($params['applino'] ?? ''));
        $phoneno = trim((string) ($params['phoneno'] ?? ''));
        $empCode = trim((string) ($params['empcode'] ?? auth()->user()?->usercode ?? ''));
        $stageName = trim((string) ($params['stage_name'] ?? 'Calling & Verification'));
        $remark = trim((string) ($params['stage_remark'] ?? ''));
        $callPerson = trim((string) ($params['stage_callperson'] ?? ''));
        $logUser = trim((string) ($params['log_userid'] ?? auth()->user()?->usercode ?? 'SYSTEM'));
        $ip = trim((string) ($params['log_ipaddress'] ?? request()->ip() ?? '127.0.0.1'));

        $student = null;
        if ($applino !== '' && $applino !== '0') {
            $student = CrmStudentRegistration::where('applinano', $applino)->first();
        }
        if (!$student && $phoneno !== '' && $phoneno !== '0') {
            $student = CrmStudentRegistration::where('phoneno', $phoneno)->first();
        }

        if ($student) {
            if ($applino === '' || $applino === '0') {
                $applino = (string) ($student->applinano ?: '0');
            }
            if ($phoneno === '' || $phoneno === '0') {
                $phoneno = (string) ($student->phoneno ?: '0');
            }
            if ($callPerson === '' && !empty($student->name)) {
                $callPerson = (string) $student->name;
            }
        }

        // Resolve existing parent record in crm.telecaller_leads (required by fk_tasks_lead) without creating/updating it
        $lead = null;
        if ($applino !== '' && $phoneno !== '') {
            $lead = TelecallerLead::where('applino', $applino)
                ->where('phoneno', $phoneno)
                ->first();
        }
        if (!$lead && $phoneno !== '' && $phoneno !== '0') {
            $lead = TelecallerLead::where('phoneno', $phoneno)->first();
        }
        if (!$lead && $applino !== '' && $applino !== '0') {
            $lead = TelecallerLead::where('applino', $applino)->first();
        }

        if (!$lead) {
            return [
                'success' => false,
                'message' => 'Lead must be assigned in telecaller_leads before logging a telecaller action.',
            ];
        }

        $now = now();
        $callTime = $now;
        if (!empty($params['stage_calltime'])) {
            try {
                $callTime = \Carbon\Carbon::parse($params['stage_calltime']);
            } catch (\Throwable $e) {
                $callTime = $now;
            }
        }

        $taskApplino = (string) $lead->applino;
        $taskPhoneno = (string) $lead->phoneno;

        // Resolve crmid strictly from crm.student_personal_info; use '0' if student has not filled personal info yet
        $personalCrmId = null;
        if ($taskApplino !== '' && $taskApplino !== '0') {
            $personalCrmId = StudentPersonalInfo::where('applino', $taskApplino)->value('crmid');
        }
        if (empty($personalCrmId) && $taskPhoneno !== '' && $taskPhoneno !== '0') {
            $personalCrmId = StudentPersonalInfo::where('phoneno', $taskPhoneno)->value('crmid');
        }
        $taskCrmId = !empty($personalCrmId) ? (string) $personalCrmId : '0';

        $taskEmpCode = $empCode !== '' ? $empCode : (string) ($lead->empcode ?: '0');
        $callDuration = trim((string) ($params['stage_call_duration'] ?? $params['call_duration'] ?? ''));

        $task = TelecallerLeadTask::create([
            'applino' => $taskApplino,
            'phoneno' => $taskPhoneno,
            'crmid' => $taskCrmId,
            'empcode' => $taskEmpCode,
            'stage_name' => $stageName,
            'stage_calltime' => $callTime,
            'stage_call_duration' => $callDuration !== '' ? $callDuration : null,
            'stage_remark' => $remark,
            'stage_callperson' => $callPerson ?: 'Student / Candidate',
            'log_userid' => $logUser,
            'log_ipaddress' => $ip,
            'log_timestamp' => $now,
        ]);

        return [
            'success' => true,
            'message' => 'Task logged successfully.',
            'task_id' => $task->leadtaskid,
        ];
    }

    /**
     * Get summary metrics for leads allocation via Eloquent.
     */
    public static function getMetrics(bool $isBulk = false): array
    {
        $totalRegistered = 0;
        $totalAllocated = 0;
        $totalTasks = 0;
        $unallocated = 0;
        $leadModel = $isBulk ? BulkLead::class : Lead::class;

        try {
            $totalLeads = $leadModel::count();
            if ($totalLeads > 0) {
                $totalAllocated = $leadModel::whereNotNull('empcode')->where('empcode', '<>', '0')->count();
                $unallocated = $leadModel::where(function ($q) {
                    $q->whereNull('empcode')->orWhere('empcode', '0');
                })->count();
                $totalRegistered = $totalLeads;
            } elseif (!$isBulk) {
                $totalRegistered = CrmStudentRegistration::count();
                $totalAllocated = TelecallerLead::count();
                $unallocated = max(0, $totalRegistered - $totalAllocated);
            }
            $totalTasks = TelecallerLeadTask::count();
        } catch (\Throwable $e) {
            Log::error('TelecallerService getMetrics error: ' . $e->getMessage());
        }

        return [
            'total_registered' => $totalRegistered,
            'total_allocated' => $totalAllocated,
            'unallocated' => $unallocated,
            'total_tasks' => $totalTasks,
        ];
    }

    /**
     * Determine candidate stage based on completed admission milestones:
     * 1. Application number not created & not assigned -> 'New Lead'
     * 2. Application number not created & assigned -> 'Telecaller Stage'
     * 3. Registration form completed (crm.student_registration) -> 'Register Form completed'
     * 4. Personal profile completed (crm.student_personal_info) -> 'Personal Details completed'
     * 5. Academic info completed (crm.student_academic_details) -> 'Academic Info completed'
     * 6. Document upload completed (crm.student_uploads) -> 'Document Upload completed'
     * 7. Fee payment completed (finance.paydetails / receiptdetails) -> 'Fee Payment completed'
     * 8. Exam slot booking completed (finance.exam_schedule - non-PhD only) -> 'Exam Slot Booking completed'
     */
    public static function determineLeadStage(
        ?string $applino,
        ?string $empcode,
        ?string $stage1 = null,
        ?string $stage2 = null,
        ?string $stage3 = null,
        ?string $stage4 = null,
        ?string $stage5 = null,
        bool $isPhd = false
    ): string {
        $hasAppli = !empty($applino) && $applino !== '0';
        $isAssigned = !empty($empcode) && $empcode !== '0';

        if (!$hasAppli && !$isAssigned) {
            return 'New Lead';
        }

        if (!$hasAppli && $isAssigned) {
            return 'Telecaller Stage';
        }

        // Non-PhD candidates have Step 5 as Exam Slot Booking
        if (!$isPhd && in_array(strtolower((string) $stage5), ['completed', 'approved'], true)) {
            return 'Exam Slot Booking completed';
        }

        // Step 4 is Fee Payment
        if (in_array(strtolower((string) $stage4), ['paid', 'completed', 'approved'], true) || in_array(strtolower((string) $stage1), ['paid'], true)) {
            return 'Fee Payment completed';
        }

        // Step 3 is Document Upload
        if (in_array(strtolower((string) $stage3), ['completed', 'approved'], true)) {
            return 'Document Upload completed';
        }

        // Step 2 is Academic Details
        if (in_array(strtolower((string) $stage2), ['completed', 'approved'], true)) {
            return 'Academic Info completed';
        }

        // Step 1 is Personal Profile
        if (in_array(strtolower((string) $stage1), ['completed', 'approved'], true)) {
            return 'Personal Details completed';
        }

        return 'Register Form completed';
    }

    /**
     * Badge visual styling for each lead stage.
     */
    public static function getStageBadgeStyle(string $stage): array
    {
        return match (strtolower(trim($stage))) {
            'new lead' => ['bg' => '#f1f5f9', 'color' => '#475569', 'border' => '#cbd5e1', 'icon' => ''],
            'telecaller stage' => ['bg' => '#fef3c7', 'color' => '#b45309', 'border' => '#fde68a', 'icon' => ''],
            'register form', 'register form completed', 'registration form completed' => ['bg' => '#e0e7ff', 'color' => '#3730a3', 'border' => '#c7d2fe', 'icon' => ''],
            'personal details', 'personal details completed', 'personal profile completed' => ['bg' => '#eff6ff', 'color' => '#1d4ed8', 'border' => '#bfdbfe', 'icon' => ''],
            'academic info', 'academic info completed', 'academic details', 'academic details completed' => ['bg' => '#f3e8ff', 'color' => '#7e22ce', 'border' => '#e9d5ff', 'icon' => ''],
            'document upload', 'document upload completed' => ['bg' => '#fef9c3', 'color' => '#854d0e', 'border' => '#fef08a', 'icon' => ''],
            'payment stage', 'payment stage completed', 'fee payment', 'fee payment completed' => ['bg' => '#ecfdf5', 'color' => '#065f46', 'border' => '#a7f3d0', 'icon' => ''],
            'exam slot booking', 'exam slot booking completed', 'slot booking completed' => ['bg' => '#f0fdf4', 'color' => '#15803d', 'border' => '#86efac', 'icon' => ''],
            default => ['bg' => '#f8fafc', 'color' => '#334155', 'border' => '#e2e8f0', 'icon' => ''],
        };
    }

    /**
     * Default stage dropdown permissions (Telecaller Stage is always enabled by default).
     *
     * @return array<string, bool>
     */
    public static function defaultAllowedStages(bool $isPhd = false): array
    {
        $stages = [
            'Telecaller Stage' => true,
            'Register Form completed' => false,
            'Personal Details completed' => false,
            'Academic Info completed' => false,
            'Document Upload completed' => false,
            'Fee Payment completed' => false,
        ];

        if (!$isPhd) {
            $stages['Exam Slot Booking completed'] = false;
        }

        // Backwards compatibility aliases
        $stages['Payment Stage completed'] = false;
        $stages['Academic Details completed'] = false;

        return $stages;
    }

    /**
     * Resolve the displayed Current Step from the student's completed tables and the telecaller's latest selected stage.
     *
     * @param  array<string, bool>  $allowedStages
     */
    public static function resolveCurrentStep(
        ?string $empcode,
        array $allowedStages,
        ?string $lastTaskStage = null,
        bool $isPhd = false
    ): string {
        $ranks = [
            'New Lead' => 0,
            'Telecaller Stage' => 1,
            'Register Form completed' => 2,
            'Personal Details completed' => 3,
            'Academic Info completed' => 4,
            'Academic Details completed' => 4,
            'Document Upload completed' => 5,
            'Fee Payment completed' => 6,
            'Payment Stage completed' => 6,
            'Exam Slot Booking completed' => 7,
        ];

        $aliases = [
            'Register Form' => 'Register Form completed',
            'Register Form completed' => 'Register Form completed',
            'Registration Form' => 'Register Form completed',
            'Registration Form completed' => 'Register Form completed',

            'Personal Details' => 'Personal Details completed',
            'Personal Details completed' => 'Personal Details completed',
            'Personal Profile' => 'Personal Details completed',
            'Personal Profile completed' => 'Personal Details completed',

            'Academic Details' => 'Academic Info completed',
            'Academic Details completed' => 'Academic Info completed',
            'Academic Info' => 'Academic Info completed',
            'Academic Info completed' => 'Academic Info completed',

            'Document Upload' => 'Document Upload completed',
            'Document Upload completed' => 'Document Upload completed',
            'Document upload' => 'Document Upload completed',
            'Document upload completed' => 'Document Upload completed',

            'Payment Stage' => 'Fee Payment completed',
            'Payment Stage completed' => 'Fee Payment completed',
            'Fee Payment' => 'Fee Payment completed',
            'Fee Payment completed' => 'Fee Payment completed',

            'Exam Slot Booking' => 'Exam Slot Booking completed',
            'Exam Slot Booking completed' => 'Exam Slot Booking completed',
            'Slot Booking' => 'Exam Slot Booking completed',
            'Slot Booking completed' => 'Exam Slot Booking completed',
        ];

        $studentStep = 'New Lead';
        if (!$isPhd && !empty($allowedStages['Exam Slot Booking completed'])) {
            $studentStep = 'Exam Slot Booking completed';
        } elseif (!empty($allowedStages['Fee Payment completed']) || !empty($allowedStages['Payment Stage completed'])) {
            $studentStep = 'Fee Payment completed';
        } elseif (!empty($allowedStages['Document Upload completed'])) {
            $studentStep = 'Document Upload completed';
        } elseif (!empty($allowedStages['Academic Info completed']) || !empty($allowedStages['Academic Details completed'])) {
            $studentStep = 'Academic Info completed';
        } elseif (!empty($allowedStages['Personal Details completed'])) {
            $studentStep = 'Personal Details completed';
        } elseif (!empty($allowedStages['Register Form completed'])) {
            $studentStep = 'Register Form completed';
        } elseif (!empty($empcode) && $empcode !== '0') {
            $studentStep = 'Telecaller Stage';
        }

        $taskStage = trim((string) $lastTaskStage);
        if (isset($aliases[$taskStage])) {
            $taskStage = $aliases[$taskStage];
        }

        if ($isPhd && $taskStage === 'Exam Slot Booking completed') {
            $taskStage = 'Fee Payment completed';
        }

        if ($taskStage !== '' && isset($ranks[$taskStage])) {
            $isTaskStageEligible = ($taskStage === 'Telecaller Stage') || !empty($allowedStages[$taskStage]);
            if ($isTaskStageEligible && $ranks[$taskStage] >= $ranks[$studentStep]) {
                return $taskStage;
            }
        }

        return $studentStep;
    }

    /**
     * Batch-compute selectable action modal stages keyed by application number.
     * Checks dedicated database tables for each stage:
     * - crm.student_registration (Registration)
     * - crm.student_personal_info (Personal Profile)
     * - crm.student_academic_details (Academic Info)
     * - crm.student_uploads (Document Upload)
     * - finance.paydetails / receiptdetails (Fee Payment)
     * - finance.exam_schedule (Exam Slot Booking - non-PhD only)
     *
     * @param  array<int, string|null>  $applinos
     * @return array<string, array<string, bool>>
     */
    public static function getStageEligibilityMap(array $applinos): array
    {
        $clean = array_values(array_unique(array_filter(
            array_map(fn ($v) => trim((string) $v), $applinos),
            fn (string $v) => $v !== '' && $v !== '0' && !str_starts_with($v, 'APP')
        )));

        if (empty($clean)) {
            return [];
        }

        // 1. Registration Table (crm.student_registration)
               $students = CrmStudentRegistration::whereIn('applinano', $clean)
            ->get()
            ->keyBy('applinano');

        // 2. Personal Details Table (crm.student_personal_info - only when gender is filled, not pre-populated shell)
        $personalSet = StudentPersonalInfo::whereIn('applino', $clean)
            ->whereNotNull('gender')
            ->where('gender', '!=', '')
            ->pluck('applino')
            ->mapWithKeys(fn ($v) => [(string) $v => true])
            ->all();

        // 3. Academic Details Table (crm.student_academic_details - only when school/college is filled)
        $academicSet = StudentAcademicDetail::whereIn('applino', $clean)
            ->where(function ($q) {
                $q->where(function ($q1) {
                    $q1->whereNotNull('tenth_school_name')->where('tenth_school_name', '!=', '');
                })->orWhere(function ($q2) {
                    $q2->whereNotNull('pu2_college_name')->where('pu2_college_name', '!=', '');
                });
            })
            ->pluck('applino')
            ->mapWithKeys(fn ($v) => [(string) $v => true])
            ->all();





        // 4. Document Uploads Table (crm.student_uploads)
        $uploadSet = StudentUpload::whereIn('applino', $clean)
            ->pluck('applino')
            ->mapWithKeys(fn ($v) => [(string) $v => true])
            ->all();

        // 5. Fee Payment (finance.receiptdetails & finance.paydetails)
        $receiptSet = ReceiptDetail::whereIn('applino', $clean)
            ->pluck('applino')
            ->mapWithKeys(fn ($v) => [(string) $v => true])
            ->all();

        $paySet = PayDetail::whereIn('applino', $clean)
            ->where('txnstatus', 'success')
            ->pluck('applino')
            ->mapWithKeys(fn ($v) => [(string) $v => true])
            ->all();

        // 6. Exam Slot Booking Table (finance.exam_schedule)
        $examSet = ExamSchedule::whereIn('applino', $clean)
            ->pluck('applino')
            ->mapWithKeys(fn ($v) => [(string) $v => true])
            ->all();

        $map = [];
        foreach ($clean as $app) {
            $student = $students[$app] ?? null;
            $progText = strtoupper(trim((string)($student?->programlevel ?? $student?->program_name ?? '')));
            $crmIdText = strtoupper(trim((string)($student?->crmid ?? '')));
            $isPhd = str_contains($progText, 'PHD') || str_contains($progText, 'PH.D') || str_contains($progText, 'DOCTOR') || str_starts_with($crmIdText, 'PHD');

            $isReg = isset($students[$app]);
            $hasPersonal = isset($personalSet[$app]) || in_array(strtolower($student?->stage1 ?? ''), ['completed', 'approved', 'paid']);
            $hasAcademic = isset($academicSet[$app]) || in_array(strtolower($student?->stage2 ?? ''), ['completed', 'approved', 'paid']);
            $hasUploads = isset($uploadSet[$app]) || in_array(strtolower($student?->stage3 ?? ''), ['completed', 'approved', 'paid']);
            $hasPayment = isset($receiptSet[$app]) || isset($paySet[$app]) || in_array(strtolower($student?->stage4 ?? ''), ['paid', 'completed', 'approved']) || in_array(strtolower($student?->stage1 ?? ''), ['paid']);
            $hasExam = !$isPhd && (isset($examSet[$app]) || in_array(strtolower($student?->stage5 ?? ''), ['completed', 'approved']));

            $stages = [
                'Telecaller Stage' => true,
                'Register Form completed' => $isReg,
                'Personal Details completed' => $hasPersonal,
                'Academic Info completed' => $hasAcademic,
                'Document Upload completed' => $hasUploads,
                'Fee Payment completed' => $hasPayment,
            ];

            if (!$isPhd) {
                $stages['Exam Slot Booking completed'] = $hasExam;
            }

            // Backwards-compatibility aliases
            $stages['Payment Stage completed'] = $hasPayment;
            $stages['Academic Details completed'] = $hasAcademic;
            $stages['is_phd'] = $isPhd;

            $map[$app] = $stages;
        }

        return $map;
    }

    /**
     * Resolve selectable action modal stages for a single application number.
     *
     * @return array<string, bool>
     */
    public static function getAllowedStagesForLead(?string $applino, bool $isPhd = false): array
    {
        $app = trim((string) $applino);
        if ($app === '' || $app === '0' || str_starts_with($app, 'APP')) {
            return self::defaultAllowedStages($isPhd);
        }

               $map = self::getStageEligibilityMap([$app]);

        return $map[$app] ?? self::defaultAllowedStages($isPhd);
    }

    /**
     * Collect deduplicated allocated lead keys (phone/applino) per employee using pure Eloquent.
     *
     * @param  array<int, string>  $empCodes
     * @return array<string, array{count: int, phones: array<string, bool>, applinos: array<string, bool>, items: array<string, array<string, mixed>>}>
     */
    protected static function collectAllocatedLeadsForEmployees(array $empCodes, bool $isBulk = false): array
    {
        $cleanCodes = array_values(array_unique(array_filter(array_map(fn ($c) => trim((string) $c), $empCodes))));
        if (empty($cleanCodes)) {
            return [];
        
                }

        $allocatedByEmp = [];

        $mergeRow = function (string $empCode, ?string $phone, ?string $applino, ?string $crmid = null, ?string $status = null, ?string $allocatedAt = null, int $sortTs = 0) use (&$allocatedByEmp): void {
            $code = trim($empCode);
            $ph = trim((string) $phone);
            $app = trim((string) $applino);
            $key = $ph !== '' ? 'P:' . $ph : ($app !== '' ? 'A:' . $app : '');          



            if ($code === '' || $key === '') {
                return;
            
            
              }

            if (!isset($allocatedByEmp[$code])) {
                $allocatedByEmp[$code] = [
                    'count'               => 0,
                    'phones'              => [],
                    'applinos'            => [],
                    'items'               => [],
                    'latest_allocated_at' => null,
                    'latest_allocated_ts' => 0,
                ];
            }

            if ($allocatedAt !== null && $sortTs >= ($allocatedByEmp[$code]['latest_allocated_ts'] ?? 0)) {
                $allocatedByEmp[$code]['latest_allocated_ts'] = $sortTs;
                $allocatedByEmp[$code]['latest_allocated_at'] = $allocatedAt;
            }

            if (!isset($allocatedByEmp[$code]['items'][$key])) {
                $allocatedByEmp[$code]['count']++;
                $allocatedByEmp[$code]['items'][$key] = [
                    'phoneno'      => $ph,
                    'applino'      => ($app !== '' && $app !== '0' && !str_starts_with($app, 'APP')) ? $app : '',
                    'crmid'        => trim((string) $crmid),
                    'phnostatus'   => trim((string) $status),
                    'allocated_at' => $allocatedAt,
                    'sort_ts'      => $sortTs,
                ];
            } else {
                if ($allocatedByEmp[$code]['items'][$key]['applino'] === '' && $app !== '' && $app !== '0' && !str_starts_with($app, 'APP')) {
                    $allocatedByEmp[$code]['items'][$key]['applino'] = $app;




                }
                if ($allocatedByEmp[$code]['items'][$key]['crmid'] === '' && !empty($crmid)) {
                    $allocatedByEmp[$code]['items'][$key]['crmid'] = trim((string) $crmid);
              
                                    }
                if ($allocatedByEmp[$code]['items'][$key]['phnostatus'] === '' && !empty($status)) {
                    $allocatedByEmp[$code]['items'][$key]['phnostatus'] = trim((string) $status);
                }
                if ($sortTs > ($allocatedByEmp[$code]['items'][$key]['sort_ts'] ?? 0)) {
                    $allocatedByEmp[$code]['items'][$key]['sort_ts'] = $sortTs;
                }
            }

            if ($ph !== '') {
                $allocatedByEmp[$code]['phones'][$ph] = true;





            }
            if ($app !== '' && $app !== '0' && !str_starts_with($app, 'APP')) {
                $allocatedByEmp[$code]['applinos'][$app] = true;
           
                       }
        };

        $leadModel = $isBulk ? BulkLead::class : Lead::class;
        $leadRows = $leadModel::whereIn('empcode', $cleanCodes)
            ->select(['empcode', 'phoneno', 'applino', 'phnostatus', 'allocated_at', 'log_timestamp'])
            ->orderByDesc('allocated_at')
            ->orderByDesc('log_timestamp')
            ->get();

        foreach ($leadRows as $lead) {
            $ts = $lead->allocated_at?->getTimestamp() ?? $lead->log_timestamp?->getTimestamp() ?? 0;
            $mergeRow(
                (string) $lead->empcode,
                (string) ($lead->phoneno ?? ''),
                (string) ($lead->applino ?? ''),
                null,
                (string) ($lead->phnostatus ?? ''),
                $lead->allocated_at ? $lead->allocated_at->format('d M Y, h:i A') : null,
                $ts
            );
        }

        $tcRows = TelecallerLead::whereIn('empcode', $cleanCodes)
            ->select(['empcode', 'phoneno', 'applino', 'crmid', 'assigndatetime', 'log_timestamp'])
            ->orderByDesc('assigndatetime')
            ->orderByDesc('log_timestamp')
            ->get();

        foreach ($tcRows as $tc) {
            $ts = $tc->assigndatetime?->getTimestamp() ?? $tc->log_timestamp?->getTimestamp() ?? 0;
            $mergeRow(
                (string) $tc->empcode,
                (string) ($tc->phoneno ?? ''),
                (string) ($tc->applino ?? ''),
                (string) ($tc->crmid ?? ''),
                null,
                $tc->assigndatetime ? $tc->assigndatetime->format('d M Y, h:i A') : null,
                $ts
            );
        }

        return $allocatedByEmp;
    }

    /**
     * Map a counsellor task stage_name to a funnel column key.
     */
    protected static function classifyTaskStageKey(?string $stageName): ?string
    {
        $s = strtolower(trim((string) $stageName));
        if ($s === '') {
            return null;
        }
        if (str_contains($s, 'register')) {
            return 'registration';
        }
        if (str_contains($s, 'personal')) {
            return 'pers';
        }
        if (str_contains($s, 'academic')) {
            return 'acad';
        }
        if (str_contains($s, 'document')) {
            return 'docs';
        }
        if (str_contains($s, 'fee') || str_contains($s, 'payment')) {
            return 'fee';
        }
        if (str_contains($s, 'exam') || str_contains($s, 'slot')) {
            return 'exam_slot';
        }
        return null;
    }

    /**
     * Build per-counsellor lead allocation and stage completion summary counts.
     *
     * return array{rows: array<int, array<string, mixed>>, totals: array<string, int>}      
          */
    public static function getCounsellorStageSummary(int $roleId = 0, string $search = '', bool $isBulk = false): array
    {
        $telecallers = self::getTelecallers($isBulk)
            ->sortBy('emp_code', SORT_NATURAL)
            ->values();

        if ($search !== '') {
            $needle = mb_strtolower(trim($search));
            $telecallers = $telecallers->filter(function ($tc) use ($needle) {
                $name = mb_strtolower((string) ($tc->full_name ?? ''));
                $code = mb_strtolower((string) ($tc->emp_code ?? ''));
                return str_contains($name, $needle) || str_contains($code, $needle);
            
                        })->values();
        }

        $totals = [
            'counsellors'            => $telecallers->count(),
            'leads_allocated'        => 0,
            'registration'           => 0,
            'registration_contacted' => 0,
            'pers'                   => 0,
            'pers_contacted'         => 0,
            'acad'                   => 0,
            'acad_contacted'         => 0,
            'docs'                   => 0,
            'docs_contacted'         => 0,
            'fee'                    => 0,
            'fee_contacted'          => 0,
            'exam_slot'              => 0,
            'exam_slot_contacted'    => 0,
            'coupons_used'           => 0,
        ];

        if ($telecallers->isEmpty()) {
            return ['rows' => [], 'totals' => $totals];





        }

        $empCodes = $telecallers->pluck('emp_code')
            ->map(fn ($c) => trim((string) $c))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $allocatedByEmp = self::collectAllocatedLeadsForEmployees($empCodes, $isBulk);

        $allPhones = [];
        $allLeadApplinos = [];
        foreach ($allocatedByEmp as $empData) {
            foreach (array_keys($empData['phones']) as $ph) {
                $allPhones[$ph] = true;
            }
            foreach (array_keys($empData['applinos']) as $app) {
                $allLeadApplinos[$app] = true;
            }
        }

        $phoneToApplinos = [];
        $matchedApplinos = [];

        $phoneList = array_keys($allPhones);
        $applinoList = array_keys($allLeadApplinos);

        if (!empty($phoneList) || !empty($applinoList)) {
            $regQuery = CrmStudentRegistration::query()
                ->forRole($roleId)
                ->select(['applinano', 'phoneno']);

            $regQuery->where(function ($q) use ($phoneList, $applinoList) {
                if (!empty($phoneList)) {
                    $q->whereIn('phoneno', $phoneList);
                }
                if (!empty($applinoList)) {
                    if (!empty($phoneList)) {
                        $q->orWhereIn('applinano', $applinoList);
                    } else {
                        $q->whereIn('applinano', $applinoList);
                    }
                }
            });

            foreach ($regQuery->get() as $reg) {
                $app = trim((string) ($reg->applinano ?? ''));
                $ph = trim((string) ($reg->phoneno ?? ''));
                if ($app === '') {
                    continue;
                }
                $matchedApplinos[$app] = true;
                if ($ph !== '') {
                    $phoneToApplinos[$ph][$app] = true;
                }
            }
        }

        $allMatchedApplinoList = array_keys($matchedApplinos);
        $stageMap = self::getStageEligibilityMap($allMatchedApplinoList);

        $couponsUsedSet = [];
        if (!empty($allMatchedApplinoList)) {
            try {
                $couponRows = \Modules\Finance\Models\CouponInfoPersonal::whereIn('applino', $allMatchedApplinoList)
                    ->select(['applino', 'coupstatus'])
                    ->get();

                foreach ($couponRows as $cRow) {
                    if (strtoupper(trim((string) ($cRow->coupstatus ?? ''))) === 'USED') {
                        $couponsUsedSet[trim((string) $cRow->applino)] = true;
                    }
                }
            } catch (\Throwable $e) {
               
            
                         Log::warning('Unable to query used coupons for counsellor summary: ' . $e->getMessage());
            }
        }

        // Bulk-load counsellor task contacts per employee & stage via pure Eloquent
        $contactedByEmp = [];
        if (!empty($empCodes)) {
            try {
                $taskRows = TelecallerLeadTask::whereIn('empcode', $empCodes)
                    ->select(['empcode', 'applino', 'phoneno', 'stage_name'])
                    ->get();

                foreach ($taskRows as $tRow) {
                    $stageKey = self::classifyTaskStageKey($tRow->stage_name);
                    if ($stageKey === null) {
                        continue;
                    }
                    $tEmp = trim((string) ($tRow->empcode ?? ''));
                    $tApp = trim((string) ($tRow->applino ?? ''));
                    $tPh  = trim((string) ($tRow->phoneno ?? ''));
                    $leadRef = ($tApp !== '' && $tApp !== '0' && !str_starts_with($tApp, 'APP'))
                        ? ('A:' . $tApp)
                        : ($tPh !== '' ? ('P:' . $tPh) : '');
                    if ($tEmp !== '' && $leadRef !== '') {
                        $contactedByEmp[$tEmp][$stageKey][$leadRef] = true;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Unable to query counsellor contacted tasks: ' . $e->getMessage());
            }
        }

        $rows = [];
        foreach ($telecallers as $tc) {
            $code = trim((string) ($tc->emp_code ?? ''));
            $empData = $allocatedByEmp[$code] ?? ['count' => 0, 'phones' => [], 'applinos' => []];





            $empApplinos = [];
            foreach (array_keys($empData['phones']) as $ph) {
                if (isset($phoneToApplinos[$ph])) {
                    foreach (array_keys($phoneToApplinos[$ph]) as $app) {
                        $empApplinos[$app] = true;
                    }
                }
            }
            foreach (array_keys($empData['applinos']) as $app) {
                if (isset($matchedApplinos[$app])) {
                    $empApplinos[$app] = true;
                }
            }

            $regCount = count($empApplinos);
            $persCount = 0;
            $acadCount = 0;
            $docsCount = 0;
            $feeCount = 0;
            $examCount = 0;
            $couponCount = 0;

            foreach (array_keys($empApplinos) as $app) {
                $stages = $stageMap[$app] ?? null;
                if ($stages) {
                    if (!empty($stages['Personal Details completed'])) {
                        $persCount++;
                    }
                    if (!empty($stages['Academic Info completed'])) {
                        $acadCount++;
                    }
                    if (!empty($stages['Document Upload completed'])) {
                        $docsCount++;
                    }
                    if (!empty($stages['Fee Payment completed'])) {
                        $feeCount++;
                    }
                    if (!empty($stages['Exam Slot Booking completed'])) {
                        $examCount++;
                    }
                }
                if (isset($couponsUsedSet[$app])) {
                    $couponCount++;
                
                
                  
                }
            }

            $allocated = (int) $empData['count'];
            $empContacts = $contactedByEmp[$code] ?? [];
            $regContacted  = count($empContacts['registration'] ?? []);
            $persContacted = count($empContacts['pers'] ?? []);
            $acadContacted = count($empContacts['acad'] ?? []);
            $docsContacted = count($empContacts['docs'] ?? []);
            $feeContacted  = count($empContacts['fee'] ?? []);
            $examContacted = count($empContacts['exam_slot'] ?? []);

            $rows[] = [
                'emp_code'               => $code,
                'full_name'              => (string) ($tc->full_name ?? $code),
                'latest_allocated_at'    => (string) ($empData['latest_allocated_at'] ?? '-'),
                'leads_allocated'        => $allocated,
                'registration'           => $regCount,
                'registration_contacted' => $regContacted,
                'pers'                   => $persCount,
                'pers_contacted'         => $persContacted,
                'acad'                   => $acadCount,
                'acad_contacted'         => $acadContacted,
                'docs'                   => $docsCount,
                'docs_contacted'         => $docsContacted,
                'fee'                    => $feeCount,
                'fee_contacted'          => $feeContacted,
                'exam_slot'              => $examCount,
                'exam_slot_contacted'    => $examContacted,
                'coupons_used'           => $couponCount,
            ];

            $totals['leads_allocated']        += $allocated;
            $totals['registration']           += $regCount;
            $totals['registration_contacted'] += $regContacted;
            $totals['pers']                   += $persCount;
            $totals['pers_contacted']         += $persContacted;
            $totals['acad']                   += $acadCount;
            $totals['acad_contacted']         += $acadContacted;
            $totals['docs']                   += $docsCount;
            $totals['docs_contacted']         += $docsContacted;
            $totals['fee']                    += $feeCount;
            $totals['fee_contacted']          += $feeContacted;
            $totals['exam_slot']              += $examCount;
            $totals['exam_slot_contacted']    += $examContacted;
            $totals['coupons_used']           += $couponCount;
        }

        return ['rows' => $rows, 'totals' => $totals];
    }

    /**
     * Fetch student/lead drilldown items + all counsellor task details for a given employee, metric & viewMode.
     *
     * return array<int, array<string, mixed>>
     */
    public static function getCounsellorMetricDetails(string $empCode, string $metric, int $roleId = 0, string $viewMode = 'completed', bool $isBulk = false): array
    {
        $cleanCode = trim($empCode);
        if ($cleanCode === '') {
            return [];
        }

        $allocatedByEmp = self::collectAllocatedLeadsForEmployees([$cleanCode], $isBulk);
        $empData = $allocatedByEmp[$cleanCode] ?? ['count' => 0, 'phones' => [], 'applinos' => [], 'items' => []];

        $phoneList = array_keys($empData['phones']);
        $applinoList = array_keys($empData['applinos']);






        $regByPhone = [];
        $regByApp = [];
        $allApplinos = [];

   

        if (!empty($phoneList) || !empty($applinoList)) {
            $regQuery = CrmStudentRegistration::query()
                ->forRole($roleId)
                ->select(['applinano', 'crmid', 'name', 'phoneno', 'programlevel', 'std_status', 'remarks', 'log_timestamp'])
                ->orderByDesc('log_timestamp')
                ->orderByDesc('applinano');

            $regQuery->where(function ($q) use ($phoneList, $applinoList) {
                if (!empty($phoneList)) {
                    $q->whereIn('phoneno', $phoneList);




                }
                if (!empty($applinoList)) {
                    if (!empty($phoneList)) {
                        $q->orWhereIn('applinano', $applinoList);
                    } else {
                        $q->whereIn('applinano', $applinoList);
                    }
                }
            });

            foreach ($regQuery->get() as $reg) {
                $app = trim((string) ($reg->applinano ?? ''));
                $ph = trim((string) ($reg->phoneno ?? ''));
                if ($app === '') {
                    continue;
                }
                $regByApp[$app] = $reg;
                $allApplinos[$app] = true;
                if ($ph !== '') {
                    $regByPhone[$ph][] = $reg;
                }
            }
        }

        $allAppList = array_keys($allApplinos);
        $stageMap = self::getStageEligibilityMap($allAppList);

        $couponsByApp = [];
        if (!empty($allAppList)) {
            try {
                $couponRows = \Modules\Finance\Models\CouponInfoPersonal::whereIn('applino', $allAppList)
                    ->select(['applino', 'couponsno', 'coupstatus', 'discountamount'])
                    ->get();

                foreach ($couponRows as $cRow) {
                    if (strtoupper(trim((string) ($cRow->coupstatus ?? ''))) === 'USED') {
                        $couponsByApp[trim((string) $cRow->applino)] = [
                            'code'   => (string) ($cRow->couponsno ?? ''),
                            'amount' => (float) ($cRow->discountamount ?? 0),
                        ];
                    }
              
              
                  
                }
            } catch (\Throwable $e) {}
        }

        // Load ALL counsellor task entries for this employee from crm.telecaller_leads_tasks via Eloquent
        $tasksByApp = [];
        $tasksByPhone = [];
        $allTasks = TelecallerLeadTask::where('empcode', $cleanCode)
            ->orderByDesc('leadtaskid')
            ->get();

        foreach ($allTasks as $task) {
            $tApp = trim((string) ($task->applino ?? ''));
            $tPh = trim((string) ($task->phoneno ?? ''));
            if ($tApp !== '' && $tApp !== '0' && !str_starts_with($tApp, 'APP')) {
                $tasksByApp[$tApp][] = $task;
            }
            if ($tPh !== '') {
                $tasksByPhone[$tPh][] = $task;
            }
        }

        $formatTaskEntry = function (TelecallerLeadTask $t): array {
            return [
                'stage_name'    => (string) ($t->stage_name ?: '-'),
                'call_person'   => (string) ($t->stage_callperson ?: '-'),
                'call_time'     => $t->stage_calltime ? $t->stage_calltime->format('d M Y, h:i A') : '-',
                'call_duration' => (string) ($t->stage_call_duration ?: '-'),
                'remark'        => (string) ($t->stage_remark ?: '-'),
                'logged_at'     => $t->log_timestamp ? $t->log_timestamp->format('d M Y, h:i A') : '-',
                'logged_by'     => (string) ($t->log_userid ?: '-'),
            ];
        };

        $buildCounsellorPayload = function (array $taskList, ?CrmStudentRegistration $reg = null, string $leadStatus = '') use ($formatTaskEntry): array {
            $formattedList = array_map($formatTaskEntry, $taskList);
            $latest = $formattedList[0] ?? [
                'stage_name'    => (string) ($reg?->std_status ?? ($leadStatus !== '' ? $leadStatus : '-')),
                'call_person'   => '-',
                'call_time'     => '-',
                'call_duration' => '-',
                'remark'        => (string) ($reg?->remarks ?? '-'),
                'logged_at'     => '-',
                'logged_by'     => '-',
            ];

            return [
                'latest' => $latest,
                'tasks'  => $formattedList,
            ];
        };

        $items = [];
        if ($viewMode === 'contacted') {
            $grouped = [];
            foreach ($allTasks as $task) {
                if (self::classifyTaskStageKey($task->stage_name) !== $metric) {
                    continue;
                }
                $tApp = trim((string) ($task->applino ?? ''));
                $tPh  = trim((string) ($task->phoneno ?? ''));
                $validApp = ($tApp !== '' && $tApp !== '0' && !str_starts_with($tApp, 'APP')) ? $tApp : '';
                $leadRef = $validApp !== '' ? ('A:' . $validApp) : ($tPh !== '' ? ('P:' . $tPh) : '');
                if ($leadRef === '') {
                    continue;
                }
                if (!isset($grouped[$leadRef])) {
                    $reg = ($validApp !== '' && isset($regByApp[$validApp]))
                        ? $regByApp[$validApp]
                        : ($tPh !== '' && isset($regByPhone[$tPh][0]) ? $regByPhone[$tPh][0] : null);
                    $resolvedApp = $reg ? trim((string) $reg->applinano) : $validApp;
                    $resolvedPh  = $tPh !== '' ? $tPh : (string) ($reg?->phoneno ?? '-');
                    $grouped[$leadRef] = [
                        'name'       => (string) ($reg?->name ?: 'Unregistered Lead'),
                        'reg_no'     => $resolvedApp !== '' ? $resolvedApp : '-',
                        'vsat_id'    => (string) ($reg?->crmid ?: ($task->crmid ?: '-')),
                        'mobile'     => $resolvedPh !== '' ? $resolvedPh : '-',
                        'program'    => (string) ($reg?->programlevel ?: '-'),
                        'coupon'     => $couponsByApp[$resolvedApp]['code'] ?? '-',
                        'task_objs'  => [],
                        'reg'        => $reg,
                    ];
                }
                $grouped[$leadRef]['task_objs'][] = $task;
            }

            foreach ($grouped as $g) {
                $payload = $buildCounsellorPayload($g['task_objs'], $g['reg']);
                $items[] = [
                    'name'              => $g['name'],
                    'reg_no'            => $g['reg_no'],
                    'vsat_id'           => $g['vsat_id'],
                    'mobile'            => $g['mobile'],
                    'program'           => $g['program'],
                    'coupon'            => $g['coupon'],
                    'counsellor'        => $payload['latest'],
                    'counsellor_tasks'  => $payload['tasks'],
                ];
            }

            return $items;
        }

        if ($metric === 'allocated') {
            foreach ($empData['items'] as $leadItem) {
                $ph = $leadItem['phoneno'];
                $app = $leadItem['applino'];
                $reg = ($app !== '' && isset($regByApp[$app])) ? $regByApp[$app] : ($regByPhone[$ph][0] ?? null);
                $resolvedApp = $reg ? trim((string) $reg->applinano) : $app;
                $taskList = ($resolvedApp !== '' && isset($tasksByApp[$resolvedApp]))
                    ? $tasksByApp[$resolvedApp]
                    : ($tasksByPhone[$ph] ?? []);

                $regTs = ($reg && !empty($reg->log_timestamp)) ? strtotime((string) $reg->log_timestamp) : 0;
                $sortTs = max((int) ($leadItem['sort_ts'] ?? 0), (int) $regTs);

                $payload = $buildCounsellorPayload($taskList, $reg, $leadItem['phnostatus']);
                $items[] = [
                    'name'             => (string) ($reg?->name ?: 'Unregistered Lead'),
                    'allocated_at'     => (string) ($leadItem['allocated_at'] ?: '-'),
                    'reg_no'           => $resolvedApp !== '' ? $resolvedApp : '-',
                    'vsat_id'          => (string) ($reg?->crmid ?: ($leadItem['crmid'] !== '' ? $leadItem['crmid'] : '-')),
                    'mobile'           => $ph !== '' ? $ph : (string) ($reg?->phoneno ?? '-'),
                    'program'          => (string) ($reg?->programlevel ?: '-'),
                    'coupon'           => $couponsByApp[$resolvedApp]['code'] ?? '-',
                    'counsellor'       => $payload['latest'],
                    'counsellor_tasks' => $payload['tasks'],
                    '_sort_ts'         => $sortTs,
                ];
            }

            usort($items, fn (array $a, array $b) => ($b['_sort_ts'] <=> $a['_sort_ts']) ?: strcmp($b['reg_no'], $a['reg_no']));
            foreach ($items as &$it) {
                unset($it['_sort_ts']);
            }
            unset($it);

            return $items;
        }

        $stageKeyMap = [




            'pers'      => 'Personal Details completed',
            'acad'      => 'Academic Info completed',
            'docs'      => 'Document Upload completed',
            'fee'       => 'Fee Payment completed',
            'exam_slot' => 'Exam Slot Booking completed',
        ];

        $empApplinos = [];
        foreach ($phoneList as $ph) {
            if (isset($regByPhone[$ph])) {
                foreach ($regByPhone[$ph] as $reg) {
                    $empApplinos[trim((string) $reg->applinano)] = $reg;
                }
            }
        }
        foreach ($applinoList as $app) {
            if (isset($regByApp[$app])) {
                $empApplinos[$app] = $regByApp[$app];
            }
        }

        foreach ($empApplinos as $app => $reg) {
            $stages = $stageMap[$app] ?? [];
            $include = match ($metric) {
                'registration' => true,
                'coupons_used' => isset($couponsByApp[$app]),
                default        => isset($stageKeyMap[$metric]) && !empty($stages[$stageKeyMap[$metric]]),
            };

            if (!$include) {
              
            
                          continue;
            }

            $ph = trim((string) ($reg->phoneno ?? ''));
            $taskList = $tasksByApp[$app] ?? ($ph !== '' ? ($tasksByPhone[$ph] ?? []) : []);
            $payload = $buildCounsellorPayload($taskList, $reg);

            $regTs = !empty($reg->log_timestamp) ? (int) strtotime((string) $reg->log_timestamp) : 0;

            $items[] = [
                'name'             => (string) ($reg->name ?: '-'),
                'reg_no'           => $app,
                'vsat_id'          => (string) ($reg->crmid ?: '-'),
                'mobile'           => $ph !== '' ? $ph : '-',
                'program'          => (string) ($reg->programlevel ?: '-'),
                'coupon'           => $couponsByApp[$app]['code'] ?? '-',
                'counsellor'       => $payload['latest'],
                'counsellor_tasks' => $payload['tasks'],
                '_sort_ts'         => $regTs,
            ];
        }

        usort($items, fn (array $a, array $b) => ($b['_sort_ts'] <=> $a['_sort_ts']) ?: strcmp($b['reg_no'], $a['reg_no']));
        foreach ($items as &$it) {
            unset($it['_sort_ts']);
        }
        unset($it);

        return $items;
    }
}



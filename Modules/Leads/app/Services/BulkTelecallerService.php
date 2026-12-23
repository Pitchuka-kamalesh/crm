<?php

namespace Modules\Leads\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Auth\Models\Employee;
use Modules\Auth\Models\RoleAssigned;
use Modules\Auth\Services\RoleService;
use Modules\Crm\Models\CrmStudentRegistration;
use Modules\Finance\Models\CouponInfoPersonal;
use Modules\Leads\Models\BulkLead;
use Modules\Leads\Models\TelecallerLead;
use Modules\Leads\Models\TelecallerLeadTask;

class BulkTelecallerService
{
    public const MAX_BUCKET_CAPACITY = 10000;
    private const RR_POINTER_KEY = 'bulk_auto_allocate_last_empcode';

    /**
     * Get list of active Bulk Counsellors (Role 8) via Eloquent.
     */
    public static function getTelecallers(): Collection
    {
        try {
            $bulkRoleId = RoleService::bulkCounsellorRoleId();
            if ($bulkRoleId === null) {
                return collect();
            }

            $codes = RoleAssigned::where('roles_role_id', $bulkRoleId)
                ->pluck('emp_id')
                ->filter()
                ->unique();

            $query = Employee::query();
            if ($codes->isNotEmpty()) {
                $query->where(function ($q) use ($codes, $bulkRoleId) {
                    $q->whereIn('emp_code', $codes)
                        ->orWhere('role_id', $bulkRoleId);
                });
            } else {
                $query->where('role_id', $bulkRoleId);
            }

            return $query->orderBy('emp_code', 'asc')->orderBy('full_name', 'asc')->get();
        } catch (\Throwable $e) {
            Log::error('Error fetching bulk counsellors: ' . $e->getMessage());
            return collect();
        }
    }

    /**
     * Get all active Bulk Counsellors enriched with 10K bucket capacity stats.
     */
    public static function getTelecallersWithBucketStats(): Collection
    {
        try {
            BulkLead::ensureTableExists();
            $telecallers = self::getTelecallers()->sortBy('emp_code', SORT_NATURAL)->values();
            if ($telecallers->isEmpty()) {
                return collect();
            }

            $empCodes = $telecallers->pluck('emp_code')
                ->map(fn ($c) => trim((string) $c))
                ->filter()
                ->unique()
                ->values()
                ->all();

            $bulkCounts = BulkLead::whereIn('empcode', $empCodes)
                ->groupBy('empcode')
                ->selectRaw('empcode, count(*) as total')
                ->pluck('total', 'empcode')
                ->all();

            foreach ($telecallers as $tc) {
                $code = trim((string) $tc->emp_code);
                $assigned = (int) ($bulkCounts[$code] ?? 0);

                $tc->assigned_count = $assigned;
                $tc->bucket_max = self::MAX_BUCKET_CAPACITY;
                $tc->bucket_remaining = max(0, self::MAX_BUCKET_CAPACITY - $assigned);
                $tc->is_bucket_full = $assigned >= self::MAX_BUCKET_CAPACITY;
                $tc->bucket_percentage = min(100, round(($assigned / self::MAX_BUCKET_CAPACITY) * 100, 1));
            }

            return $telecallers;
        } catch (\Throwable $e) {
            Log::error('Error fetching bulk counsellors with bucket stats: ' . $e->getMessage());
            return self::getTelecallers();
        }
    }

    /**
     * Get 10K bucket statistics for a single Bulk Counsellor.
     */
    public static function getEmployeeBucketStats(string $empCode): array
    {
        $empCode = trim($empCode);
        $assigned = 0;
        try {
            BulkLead::ensureTableExists();
            $assigned = BulkLead::where('empcode', $empCode)->count();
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
     * Allocate one or multiple bulk leads from crm.bulkleads using Eloquent + transaction lock.
     */
    public static function allocateLeads(array $params): array
    {
        @ini_set('max_execution_time', '300');
        @set_time_limit(300);

        BulkLead::ensureTableExists();

        $empCode = trim((string) ($params['empcode'] ?? ''));
        $allotMode = trim((string) ($params['allot_mode'] ?? 'single'));
        $stageName = trim((string) ($params['stage_name'] ?? 'Stage 1: Calling & Verification'));
        $stageRemark = trim((string) ($params['stage_remark'] ?? 'Bulk lead assigned to counsellor'));
        $logUser = trim((string) ($params['log_userid'] ?? auth()->user()?->usercode ?? 'SYSTEM'));
        $ipAddress = trim((string) ($params['log_ipaddress'] ?? request()->ip() ?? '127.0.0.1'));

        if ($empCode === '') {
            return ['success' => false, 'message' => 'Please select a valid bulk counsellor employee.'];
        }

        $employee = Employee::where('emp_code', $empCode)->first();
        $employeeName = $employee ? $employee->full_name : $empCode;

        $bucketStats = self::getEmployeeBucketStats($empCode);
        if ($bucketStats['is_bucket_full']) {
            return [
                'success' => false,
                'message' => "{$employeeName} ({$empCode}) has reached the maximum bucket limit of " . number_format(self::MAX_BUCKET_CAPACITY) . " leads.",
                'bucket_stats' => $bucketStats,
            ];
        }

        $remainingCap = $bucketStats['bucket_remaining'];

        try {
            $allocatedCount = DB::transaction(function () use (
                $params,
                $allotMode,
                $empCode,
                $employeeName,
                $stageName,
                $stageRemark,
                $logUser,
                $ipAddress,
                $remainingCap
            ): int {
                $now = now();

                if ($allotMode === 'single') {
                    $phoneno = trim((string) ($params['phoneno'] ?? ''));
                    $applinano = trim((string) ($params['applinano'] ?? '0'));
                    if ($phoneno === '' && ($applinano === '' || $applinano === '0')) {
                        throw new \InvalidArgumentException('No phone number or application number provided.');
                    }

                    $query = BulkLead::query()->lockForUpdate();
                    if ($phoneno !== '') {
                        $cleanPhone = preg_replace('/\D/', '', $phoneno);
                        $query->where('phoneno', (int) $cleanPhone);
                    } else {
                        $query->where('applino', (int) $applinano);
                    }

                    $leads = $query->limit(1)->get();
                } else {
                    $takeCount = $remainingCap;
                    if ($allotMode === 'custom') {
                        $requested = (int) ($params['allot_count'] ?? 0);
                        if ($requested <= 0) {
                            throw new \InvalidArgumentException('Please specify a valid number of leads to allocate.');
                        }
                        $takeCount = min($requested, $remainingCap);
                    }

                    $leads = BulkLead::unallocated()
                        ->orderByDesc('log_timestamp')
                        ->lockForUpdate()
                        ->limit($takeCount)
                        ->get();
                }

                if ($leads->isEmpty()) {
                    return 0;
                }

                $phones = $leads->pluck('phoneno')->all();
                BulkLead::whereIn('phoneno', $phones)->update([
                    'empcode' => $empCode,
                    'allocated_at' => $now,
                    'log_userid' => $logUser,
                    'log_ipaddress' => $ipAddress,
                ]);

                $existingPhones = TelecallerLead::where('empcode', $empCode)
                    ->whereIn('phoneno', array_map('strval', $phones))
                    ->pluck('phoneno')
                    ->map(fn ($p) => (string) $p)
                    ->flip();

                $maxLeadCount = (int) TelecallerLead::where('empcode', $empCode)->max('leadcount');
                $tcInsert = [];
                $taskInsert = [];

                foreach ($leads as $lead) {
                    $phStr = (string) $lead->phoneno;
                    $appStr = !empty($lead->applino) ? (string) $lead->applino : '0';

                    if (!$existingPhones->has($phStr)) {
                        $maxLeadCount++;
                        $tcInsert[] = [
                            'applino' => $appStr,
                            'phoneno' => $phStr,
                            'crmid' => '0',
                            'empcode' => $empCode,
                            'leadcount' => $maxLeadCount,
                            'assigndatetime' => $now,
                            'log_userid' => $logUser,
                            'log_ipaddress' => $ipAddress,
                            'log_timestamp' => $now,
                        ];
                    }

                    $taskInsert[] = [
                        'applino' => $appStr,
                        'phoneno' => $phStr,
                        'empcode' => $empCode,
                        'stage_name' => $stageName,
                        'stage_callperson' => $employeeName,
                        'stage_calltime' => $now,
                        'stage_remark' => $stageRemark,
                        'log_userid' => $logUser,
                        'log_ipaddress' => $ipAddress,
                        'log_timestamp' => $now,
                    ];
                }

                foreach (array_chunk($tcInsert, 500) as $chunk) {
                    TelecallerLead::insert($chunk);
                }
                foreach (array_chunk($taskInsert, 500) as $chunk) {
                    TelecallerLeadTask::insert($chunk);
                }

                return $leads->count();
            });
        } catch (\InvalidArgumentException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        } catch (\Throwable $e) {
            Log::error('Bulk allocation failed: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to allocate bulk leads: ' . $e->getMessage()];
        }

        if ($allocatedCount === 0) {
            return [
                'success' => false,
                'message' => 'No unallocated bulk leads available.',
                'bucket_stats' => self::getEmployeeBucketStats($empCode),
            ];
        }

        return [
            'success' => true,
            'message' => "Successfully allocated {$allocatedCount} bulk lead(s) to {$employeeName} ({$empCode}).",
            'count' => $allocatedCount,
            'bucket_stats' => self::getEmployeeBucketStats($empCode),
        ];
    }

    /**
     * Eloquent query for unallocated bulk leads eligible for auto-allocation.
     */
    public static function eligibleLeadsQuery(?int $minWaitMinutes = null)
    {
        BulkLead::ensureTableExists();
        $query = BulkLead::unallocated();

        if ($minWaitMinutes !== null && $minWaitMinutes > 0) {
            $query->whereNotNull('log_timestamp')
                ->whereRaw("log_timestamp <= NOW() - (CAST(? AS integer) * INTERVAL '1 minute')", [$minWaitMinutes]);
        }

        return $query;
    }

    /**
     * Last Bulk Counsellor empcode that received a round-robin lead.
     */
    protected static function lastRoundRobinEmpCode(): ?string
    {
        $last = Cache::get(self::RR_POINTER_KEY);
        if (!empty($last)) {
            return (string) $last;
        }

        try {
            $last = BulkLead::allocated()
                ->orderByDesc('allocated_at')
                ->orderByDesc('log_timestamp')
                ->value('empcode');
            return $last ? (string) $last : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Determine the next Bulk Counsellor in Round-Robin order.
     */
    public static function getNextTelecallerInfo(): array
    {
        $telecallers = self::getTelecallersWithBucketStats();
        if ($telecallers->isEmpty()) {
            return [
                'found' => false,
                'next_empcode' => null,
                'next_name' => 'No Active Bulk Counsellors',
                'assigned_count' => 0,
                'bucket_remaining' => 0,
            ];
        }

        $eligible = $telecallers->filter(fn ($tc) => !$tc->is_bucket_full)->values();
        if ($eligible->isEmpty()) {
            return [
                'found' => false,
                'next_empcode' => null,
                'next_name' => 'All Buckets Full (10K Cap)',
                'assigned_count' => 0,
                'bucket_remaining' => 0,
            ];
        }

        $lastEmpCode = self::lastRoundRobinEmpCode();
        $nextIndex = 0;

        if (!empty($lastEmpCode)) {
            $foundIdx = $eligible->search(fn ($tc) => trim((string) $tc->emp_code) === trim((string) $lastEmpCode));
            if ($foundIdx !== false) {
                $nextIndex = ($foundIdx + 1) % $eligible->count();
            }
        }

        $next = $eligible->get($nextIndex);
        return [
            'found' => true,
            'next_empcode' => trim((string) $next->emp_code),
            'next_name' => $next->full_name ?? $next->emp_code,
            'assigned_count' => $next->assigned_count ?? 0,
            'bucket_remaining' => $next->bucket_remaining ?? self::MAX_BUCKET_CAPACITY,
        ];
    }

    /**
     * Automatically distribute unallocated bulk leads via Round-Robin using Eloquent.
     */
    public static function autoAllocateRoundRobin(
        int $count,
        ?string $logUser = null,
        ?string $ipAddress = null,
        ?int $minWaitMinutes = null
    ): array {
        $telecallers = self::getTelecallersWithBucketStats()
            ->filter(fn ($tc) => !$tc->is_bucket_full)
            ->values();

        if ($telecallers->isEmpty()) {
            return ['success' => false, 'message' => 'No active bulk counsellors with available bucket capacity.'];
        }

        $totalAvailable = self::eligibleLeadsQuery($minWaitMinutes)->count();
        if ($totalAvailable <= 0) {
            return ['success' => false, 'message' => 'No unallocated bulk leads available.'];
        }

        $toAllocate = min($count, $totalAvailable);
        $empList = $telecallers->values();
        $empCount = $empList->count();
        $lastEmp = self::lastRoundRobinEmpCode();
        $startIndex = 0;
        if (!empty($lastEmp)) {
            $idx = $empList->search(fn ($tc) => trim((string) $tc->emp_code) === trim((string) $lastEmp));
            if ($idx !== false) {
                $startIndex = ($idx + 1) % $empCount;
            }
        }

        // Split $toAllocate evenly across $empCount starting from $startIndex
        $base = intdiv($toAllocate, $empCount);
        $rem = $toAllocate % $empCount;
        $totalDone = 0;
        $lastAssignedEmp = $lastEmp;

        for ($i = 0; $i < $empCount; $i++) {
            $slice = $base + ($i < $rem ? 1 : 0);
            if ($slice <= 0) {
                continue;
            }
            $tc = $empList->get(($startIndex + $i) % $empCount);
            $code = trim((string) $tc->emp_code);
            $res = self::allocateLeads([
                'empcode' => $code,
                'allot_mode' => 'custom',
                'allot_count' => $slice,
                'stage_name' => 'Stage 1: Calling & Verification',
                'stage_remark' => 'Auto-allocated via Bulk Round-Robin',
                'log_userid' => $logUser ?? 'AUTO_RR',
                'log_ipaddress' => $ipAddress ?? '127.0.0.1',
            ]);
            if (!empty($res['success'])) {
                $totalDone += (int) ($res['count'] ?? 0);
                $lastAssignedEmp = $code;
            }
        }

        if (!empty($lastAssignedEmp)) {
            Cache::forever(self::RR_POINTER_KEY, $lastAssignedEmp);
        }

        return [
            'success' => $totalDone > 0,
            'count' => $totalDone,
            'message' => $totalDone > 0
                ? "Auto-allocated {$totalDone} bulk lead(s) across {$empCount} bulk counsellor(s)."
                : 'No bulk leads were allocated.',
        ];
    }

    /**
     * Summary metrics for crm.bulkleads.
     */
    public static function getMetrics(): array
    {
        try {
            BulkLead::ensureTableExists();
            $totalLeads = BulkLead::count();
            $totalAllocated = BulkLead::allocated()->count();
            $unallocated = max(0, $totalLeads - $totalAllocated);
            $totalTasks = TelecallerLeadTask::count();

            return [
                'total_leads' => $totalLeads,
                'total_allocated' => $totalAllocated,
                'unallocated' => $unallocated,
                'total_tasks' => $totalTasks,
            ];
        } catch (\Throwable $e) {
            return [
                'total_leads' => 0,
                'total_allocated' => 0,
                'unallocated' => 0,
                'total_tasks' => 0,
            ];
        }
    }

    /**
     * Collect allocated bulk leads for a list of Bulk Counsellor empcodes via Eloquent.
     */
    protected static function collectAllocatedLeadsForEmployees(array $empCodes): array
    {
        $cleanCodes = array_values(array_unique(array_filter(array_map(fn ($c) => trim((string) $c), $empCodes))));
        if (empty($cleanCodes)) {
            return [];
        }

        $allocatedByEmp = [];
        $rows = BulkLead::whereIn('empcode', $cleanCodes)
            ->select(['empcode', 'phoneno', 'applino', 'phnostatus', 'allocated_at', 'log_timestamp'])
            ->orderByDesc('allocated_at')
            ->orderByDesc('log_timestamp')
            ->get();

        foreach ($rows as $lead) {
            $code = trim((string) $lead->empcode);
            $ph = trim((string) ($lead->phoneno ?? ''));
            $app = trim((string) ($lead->applino ?? ''));
            $key = $ph !== '' ? 'P:' . $ph : ($app !== '' ? 'A:' . $app : '');
            if ($code === '' || $key === '') {
                continue;
            }

            if (!isset($allocatedByEmp[$code])) {
                $allocatedByEmp[$code] = [
                    'count' => 0,
                    'phones' => [],
                    'applinos' => [],
                    'items' => [],
                    'latest_allocated_at' => null,
                    'latest_allocated_ts' => 0,
                ];
            }

            $ts = $lead->allocated_at?->getTimestamp() ?? $lead->log_timestamp?->getTimestamp() ?? 0;
            $allocatedAt = $lead->allocated_at ? $lead->allocated_at->format('d M Y, h:i A') : null;

            if ($allocatedAt !== null && $ts >= $allocatedByEmp[$code]['latest_allocated_ts']) {
                $allocatedByEmp[$code]['latest_allocated_ts'] = $ts;
                $allocatedByEmp[$code]['latest_allocated_at'] = $allocatedAt;
            }

            if (!isset($allocatedByEmp[$code]['items'][$key])) {
                $allocatedByEmp[$code]['count']++;
                $allocatedByEmp[$code]['items'][$key] = [
                    'phoneno' => $ph,
                    'applino' => ($app !== '' && $app !== '0' && !str_starts_with($app, 'APP')) ? $app : '',
                    'crmid' => '',
                    'phnostatus' => trim((string) ($lead->phnostatus ?? '')),
                    'allocated_at' => $allocatedAt,
                    'sort_ts' => $ts,
                ];
            }

            if ($ph !== '') {
                $allocatedByEmp[$code]['phones'][$ph] = true;
            }
            if ($app !== '' && $app !== '0' && !str_starts_with($app, 'APP')) {
                $allocatedByEmp[$code]['applinos'][$app] = true;
            }
        }

        return $allocatedByEmp;
    }

    /**
     * Counsellor-wise stage completion summary for Bulk Counsellors (Role 8).
     */
    public static function getCounsellorStageSummary(int $roleId = 0, string $search = ''): array
    {
        $telecallers = self::getTelecallers()->sortBy('emp_code', SORT_NATURAL)->values();

        if ($search !== '') {
            $needle = mb_strtolower(trim($search));
            $telecallers = $telecallers->filter(function ($tc) use ($needle) {
                return str_contains(mb_strtolower((string) ($tc->full_name ?? '')), $needle)
                    || str_contains(mb_strtolower((string) ($tc->emp_code ?? '')), $needle);
            })->values();
        }

        $totals = [
            'counsellors' => $telecallers->count(),
            'leads_allocated' => 0,
            'registration' => 0,
            'registration_contacted' => 0,
            'pers' => 0,
            'pers_contacted' => 0,
            'acad' => 0,
            'acad_contacted' => 0,
            'docs' => 0,
            'docs_contacted' => 0,
            'fee' => 0,
            'fee_contacted' => 0,
            'exam_slot' => 0,
            'exam_slot_contacted' => 0,
            'coupons_used' => 0,
        ];

        if ($telecallers->isEmpty()) {
            return ['rows' => [], 'totals' => $totals];
        }

        $empCodes = $telecallers->pluck('emp_code')->map(fn ($c) => trim((string) $c))->filter()->unique()->values()->all();
        $allocatedByEmp = self::collectAllocatedLeadsForEmployees($empCodes);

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
        $stageMap = TelecallerService::getStageEligibilityMap($allMatchedApplinoList);

        $couponsUsedSet = [];
        if (!empty($allMatchedApplinoList)) {
            try {
                $couponRows = CouponInfoPersonal::whereIn('applino', $allMatchedApplinoList)
                    ->select(['applino', 'coupstatus'])
                    ->get();
                foreach ($couponRows as $cRow) {
                    if (strtoupper(trim((string) ($cRow->coupstatus ?? ''))) === 'USED') {
                        $couponsUsedSet[trim((string) $cRow->applino)] = true;
                    }
                }
            } catch (\Throwable $e) {}
        }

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
                    $tPh = trim((string) ($tRow->phoneno ?? ''));
                    $leadRef = ($tApp !== '' && $tApp !== '0' && !str_starts_with($tApp, 'APP'))
                        ? ('A:' . $tApp)
                        : ($tPh !== '' ? ('P:' . $tPh) : '');
                    if ($tEmp !== '' && $leadRef !== '') {
                        $contactedByEmp[$tEmp][$stageKey][$leadRef] = true;
                    }
                }
            } catch (\Throwable $e) {}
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
            $regContacted = count($empContacts['registration'] ?? []);
            $persContacted = count($empContacts['pers'] ?? []);
            $acadContacted = count($empContacts['acad'] ?? []);
            $docsContacted = count($empContacts['docs'] ?? []);
            $feeContacted = count($empContacts['fee'] ?? []);
            $examContacted = count($empContacts['exam_slot'] ?? []);

            $rows[] = [
                'emp_code' => $code,
                'full_name' => (string) ($tc->full_name ?? $code),
                'latest_allocated_at' => (string) ($empData['latest_allocated_at'] ?? '-'),
                'leads_allocated' => $allocated,
                'registration' => $regCount,
                'registration_contacted' => $regContacted,
                'pers' => $persCount,
                'pers_contacted' => $persContacted,
                'acad' => $acadCount,
                'acad_contacted' => $acadContacted,
                'docs' => $docsCount,
                'docs_contacted' => $docsContacted,
                'fee' => $feeCount,
                'fee_contacted' => $feeContacted,
                'exam_slot' => $examCount,
                'exam_slot_contacted' => $examContacted,
                'coupons_used' => $couponCount,
            ];

            $totals['leads_allocated'] += $allocated;
            $totals['registration'] += $regCount;
            $totals['registration_contacted'] += $regContacted;
            $totals['pers'] += $persCount;
            $totals['pers_contacted'] += $persContacted;
            $totals['acad'] += $acadCount;
            $totals['acad_contacted'] += $acadContacted;
            $totals['docs'] += $docsCount;
            $totals['docs_contacted'] += $docsContacted;
            $totals['fee'] += $feeCount;
            $totals['fee_contacted'] += $feeContacted;
            $totals['exam_slot'] += $examCount;
            $totals['exam_slot_contacted'] += $examContacted;
            $totals['coupons_used'] += $couponCount;
        }

        return ['rows' => $rows, 'totals' => $totals];
    }

    /**
     * Drilldown items for a Bulk Counsellor metric/viewMode.
     */
    public static function getCounsellorMetricDetails(string $empCode, string $metric, int $roleId = 0, string $viewMode = 'completed'): array
    {
        $cleanCode = trim($empCode);
        if ($cleanCode === '') {
            return [];
        }

        $allocatedByEmp = self::collectAllocatedLeadsForEmployees([$cleanCode]);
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
        $stageMap = TelecallerService::getStageEligibilityMap($allAppList);

        $couponsByApp = [];
        if (!empty($allAppList)) {
            try {
                $couponRows = CouponInfoPersonal::whereIn('applino', $allAppList)
                    ->select(['applino', 'couponsno', 'coupstatus', 'discountamount'])
                    ->get();
                foreach ($couponRows as $cRow) {
                    if (strtoupper(trim((string) ($cRow->coupstatus ?? ''))) === 'USED') {
                        $couponsByApp[trim((string) $cRow->applino)] = [
                            'code' => (string) ($cRow->couponsno ?? ''),
                            'amount' => (float) ($cRow->discountamount ?? 0),
                        ];
                    }
                }
            } catch (\Throwable $e) {}
        }

        $tasksByApp = [];
        $tasksByPhone = [];
        $allTasks = TelecallerLeadTask::where('empcode', $cleanCode)->orderByDesc('leadtaskid')->get();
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

        $formatTaskEntry = fn (TelecallerLeadTask $t): array => [
            'stage_name' => (string) ($t->stage_name ?: '-'),
            'call_person' => (string) ($t->stage_callperson ?: '-'),
            'call_time' => $t->stage_calltime ? $t->stage_calltime->format('d M Y, h:i A') : '-',
            'call_duration' => (string) ($t->stage_call_duration ?: '-'),
            'remark' => (string) ($t->stage_remark ?: '-'),
            'logged_at' => $t->log_timestamp ? $t->log_timestamp->format('d M Y, h:i A') : '-',
            'logged_by' => (string) ($t->log_userid ?: '-'),
        ];

        $buildCounsellorPayload = function (array $taskList, ?CrmStudentRegistration $reg = null, string $leadStatus = '') use ($formatTaskEntry): array {
            $formattedList = array_map($formatTaskEntry, $taskList);
            $latest = $formattedList[0] ?? [
                'stage_name' => (string) ($reg?->std_status ?? ($leadStatus !== '' ? $leadStatus : '-')),
                'call_person' => '-',
                'call_time' => '-',
                'call_duration' => '-',
                'remark' => (string) ($reg?->remarks ?? '-'),
                'logged_at' => '-',
                'logged_by' => '-',
            ];
            return ['latest' => $latest, 'tasks' => $formattedList];
        };

        $items = [];
        if ($viewMode === 'contacted') {
            $grouped = [];
            foreach ($allTasks as $task) {
                if (self::classifyTaskStageKey($task->stage_name) !== $metric) {
                    continue;
                }
                $tApp = trim((string) ($task->applino ?? ''));
                $tPh = trim((string) ($task->phoneno ?? ''));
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
                    $resolvedPh = $tPh !== '' ? $tPh : ($reg ? trim((string) ($reg->phoneno ?? '')) : '');
                    $grouped[$leadRef] = [
                        'phoneno' => $resolvedPh !== '' ? $resolvedPh : '-',
                        'applinano' => $resolvedApp !== '' ? $resolvedApp : '-',
                        'crmid' => $reg ? trim((string) ($reg->crmid ?? '')) : '',
                        'name' => $reg ? (string) ($reg->name ?? '-') : '-',
                        'programlevel' => $reg ? (string) ($reg->programlevel ?? '-') : '-',
                        'std_status' => $reg ? (string) ($reg->std_status ?? '-') : '-',
                        'coupon_code' => $resolvedApp !== '' && isset($couponsByApp[$resolvedApp]) ? $couponsByApp[$resolvedApp]['code'] : '',
                        'allocated_at' => '-',
                        'tasks' => [],
                        'sort_ts' => $task->log_timestamp?->getTimestamp() ?? 0,
                    ];
                }
                $grouped[$leadRef]['tasks'][] = $task;
            }
            foreach ($grouped as $g) {
                $payload = $buildCounsellorPayload($g['tasks']);
                $g['counsellor'] = $payload;
                unset($g['tasks']);
                $items[] = $g;
            }
            usort($items, fn ($a, $b) => ($b['sort_ts'] ?? 0) <=> ($a['sort_ts'] ?? 0));
            return $items;
        }

        foreach ($empData['items'] as $leadItem) {
            $ph = $leadItem['phoneno'];
            $app = $leadItem['applino'];
            $reg = ($app !== '' && isset($regByApp[$app])) ? $regByApp[$app] : ($ph !== '' && isset($regByPhone[$ph][0]) ? $regByPhone[$ph][0] : null);
            $resolvedApp = $reg ? trim((string) $reg->applinano) : $app;
            $stages = $resolvedApp !== '' ? ($stageMap[$resolvedApp] ?? null) : null;

            $matches = match ($metric) {
                'leads_allocated' => true,
                'registration' => $reg !== null,
                'pers' => !empty($stages['Personal Details completed']),
                'acad' => !empty($stages['Academic Info completed']),
                'docs' => !empty($stages['Document Upload completed']),
                'fee' => !empty($stages['Fee Payment completed']),
                'exam_slot' => !empty($stages['Exam Slot Booking completed']),
                'coupons_used' => $resolvedApp !== '' && isset($couponsByApp[$resolvedApp]),
                default => false,
            };

            if ($viewMode === 'pending' && $metric !== 'leads_allocated') {
                $matches = !$matches;
            }
            if (!$matches) {
                continue;
            }

            $taskList = [];
            if ($resolvedApp !== '' && isset($tasksByApp[$resolvedApp])) {
                $taskList = $tasksByApp[$resolvedApp];
            } elseif ($ph !== '' && isset($tasksByPhone[$ph])) {
                $taskList = $tasksByPhone[$ph];
            }

            $items[] = [
                'phoneno' => $ph !== '' ? $ph : ($reg ? (string) ($reg->phoneno ?? '-') : '-'),
                'applinano' => $resolvedApp !== '' ? $resolvedApp : '-',
                'crmid' => $reg ? trim((string) ($reg->crmid ?? '')) : ($leadItem['crmid'] ?? ''),
                'name' => $reg ? (string) ($reg->name ?? '-') : '-',
                'programlevel' => $reg ? (string) ($reg->programlevel ?? '-') : '-',
                'std_status' => $reg ? (string) ($reg->std_status ?? '-') : ($leadItem['phnostatus'] ?: '-'),
                'coupon_code' => $resolvedApp !== '' && isset($couponsByApp[$resolvedApp]) ? $couponsByApp[$resolvedApp]['code'] : '',
                'allocated_at' => $leadItem['allocated_at'] ?? '-',
                'counsellor' => $buildCounsellorPayload($taskList, $reg, (string) ($leadItem['phnostatus'] ?? '')),
                'sort_ts' => $leadItem['sort_ts'] ?? 0,
            ];
        }

        usort($items, fn ($a, $b) => ($b['sort_ts'] ?? 0) <=> ($a['sort_ts'] ?? 0));
        return $items;
    }

    protected static function classifyTaskStageKey(?string $stageName): ?string
    {
        $s = strtolower(trim((string) $stageName));
        if ($s === '') {
            return null;
        }
        if (str_contains($s, 'registration')) {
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
}

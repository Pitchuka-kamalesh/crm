<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DeanDashboardController extends Controller
{
    /**
     * Display the Dean Executive Dashboard (/dean/dashboard, role_id = 3).
     */
    public function deanDashboard(Request $request): View
    {
        $user = Auth::user();
        $roleId = $user ? (int) $user->getActiveRoleId() : 3;
        $roleName = $user ? $user->role_label : 'DEAN';

        // 1. Leads Metrics
        $totalLeads = 0;
        $allocatedLeads = 0;
        $unallocatedLeads = 0;
        try {
            $totalLeads = \Modules\Leads\Models\Lead::count();
            $unallocatedLeads = \Modules\Leads\Models\Lead::where(function ($q) {
                $q->whereNull('empcode')->orWhere('empcode', '0')->orWhere('empcode', '');
            })->count();
            $allocatedLeads = max(0, $totalLeads - $unallocatedLeads);
        } catch (\Throwable $e) {}

        // 2. Application & Funnel Stage Metrics
        $totalRegistered = 0;
        $personalCompleted = 0;
        $academicCompleted = 0;
        $docsCompleted = 0;
        $feePaidCount = 0;
        $examBookedCount = 0;
        $totalRevenue = 0.0;
        $couponsUsed = 0;

        try {
            $totalRegistered = \App\Models\CrmStudentRegistration::count();
            $personalCompleted = \App\Models\StudentPersonalInfo::count();
            $academicCompleted = \App\Models\StudentAcademicDetail::count();
            $docsCompleted = DB::table('crm.student_uploads')->distinct('applino')->count('applino');

            $paidApplinos = collect();
            try {
                $paidApplinos = $paidApplinos->merge(
                    \App\Models\CrmStudentRegistration::where('stage4', 'paid')->pluck('applinano')
                );
            } catch (\Throwable $e) {}
            try {
                $paidRows = DB::table('finance.paydetails')
                    ->whereRaw("LOWER(COALESCE(txnstatus, '')) IN ('success', 'paid', 'captured', '')")
                    ->get(['applino', 'paidamount']);
                $paidApplinos = $paidApplinos->merge($paidRows->pluck('applino'));
                $totalRevenue = (float) $paidRows->sum('paidamount');
            } catch (\Throwable $e) {}
            try {
                $paidApplinos = $paidApplinos->merge(DB::table('finance.receiptdetails')->pluck('applino'));
            } catch (\Throwable $e) {}
            $feePaidCount = $paidApplinos->filter()->unique()->count();

            $examBookedCount = \App\Models\ExamSchedule::count();
            $couponsUsed = DB::table('finance.couponinfo_personal')
                ->whereRaw("UPPER(COALESCE(coupstatus, '')) = 'USED'")
                ->count();
        } catch (\Throwable $e) {}

        // 2b. Level-wise Funnel Stage Metrics (All, UG, PG, Ph.D)
        $paidSetAll = isset($paidApplinos) ? $paidApplinos->filter()->unique()->flip() : collect();
        $computeLevelFunnel = function (array $applinoList) use ($paidSetAll): array {
            if (empty($applinoList)) {
                return ['registered' => 0, 'personal' => 0, 'academic' => 0, 'docs' => 0, 'fee_paid' => 0, 'exam_booked' => 0];
            }
            return [
                'registered' => count($applinoList),
                'personal' => \App\Models\StudentPersonalInfo::whereIn('applino', $applinoList)->distinct('applino')->count('applino'),
                'academic' => \App\Models\StudentAcademicDetail::whereIn('applino', $applinoList)->distinct('applino')->count('applino'),
                'docs' => DB::table('crm.student_uploads')->whereIn('applino', $applinoList)->distinct('applino')->count('applino'),
                'fee_paid' => collect($applinoList)->filter(fn ($a) => $paidSetAll->has($a))->count(),
                'exam_booked' => \App\Models\ExamSchedule::whereIn('applino', $applinoList)->distinct('applino')->count('applino'),
            ];
        };

        $funnelByScope = [
            'all' => [
                'registered' => $totalRegistered,
                'personal' => $personalCompleted,
                'academic' => $academicCompleted,
                'docs' => $docsCompleted,
                'fee_paid' => $feePaidCount,
                'exam_booked' => $examBookedCount,
            ],
            'ug' => ['registered' => 0, 'personal' => 0, 'academic' => 0, 'docs' => 0, 'fee_paid' => 0, 'exam_booked' => 0],
            'pg' => ['registered' => 0, 'personal' => 0, 'academic' => 0, 'docs' => 0, 'fee_paid' => 0, 'exam_booked' => 0],
            'phd' => ['registered' => 0, 'personal' => 0, 'academic' => 0, 'docs' => 0, 'fee_paid' => 0, 'exam_booked' => 0],
        ];
        try {
            $phdIds = \Modules\Crm\Models\CrmStudentRegistration::PHD_PROGRAM_IDS;
            $ugApplinos = \App\Models\CrmStudentRegistration::whereRaw("UPPER(COALESCE(programlevel, '')) = 'UG'")
                ->pluck('applinano')->filter()->unique()->values()->all();
            $pgApplinos = \App\Models\CrmStudentRegistration::whereRaw("UPPER(COALESCE(programlevel, '')) = 'PG'")
                ->pluck('applinano')->filter()->unique()->values()->all();
            $phdApplinos = \App\Models\CrmStudentRegistration::where(function ($q) use ($phdIds) {
                $q->whereIn('programid', $phdIds)
                    ->orWhereRaw("UPPER(COALESCE(programlevel, '')) IN ('PHD', 'DOCTORAL')");
            })->pluck('applinano')->filter()->unique()->values()->all();

            $funnelByScope['ug'] = $computeLevelFunnel($ugApplinos);
            $funnelByScope['pg'] = $computeLevelFunnel($pgApplinos);
            $funnelByScope['phd'] = $computeLevelFunnel($phdApplinos);
        } catch (\Throwable $e) {}

        // 3. Program-wise Breakdown
        $programStats = collect();
        try {
            $examApplinos = DB::table('finance.exam_schedule')->pluck('applino')->flip();
            $paidSet = isset($paidApplinos) ? $paidApplinos->filter()->unique()->flip() : collect();
            $regsByProgram = \App\Models\CrmStudentRegistration::with('program')
                ->get(['applinano', 'programid', 'programlevel', 'campuscode'])
                ->groupBy(fn ($r) => $r->program?->program_short_name ?: ($r->programlevel ?: 'Other'));

            $programStats = $regsByProgram->map(function ($items, $progName) use ($paidSet, $examApplinos) {
                $regCount = $items->count();
                $paidCount = $items->filter(fn ($i) => $paidSet->has($i->applinano))->count();
                $examCount = $items->filter(fn ($i) => $examApplinos->has($i->applinano))->count();
                return [
                    'program' => $progName,
                    'registered' => $regCount,
                    'fee_paid' => $paidCount,
                    'exam_booked' => $examCount,
                ];
            })->sortByDesc('registered')->values();
        } catch (\Throwable $e) {}

        // 4. Campus-wise Breakdown
        $campusStats = collect();
        try {
            $campusMap = \App\Models\Campus::pluck('campus_short_name', 'campus_code');
            $campusStats = DB::table('crm.student_registration')
                ->selectRaw("COALESCE(NULLIF(TRIM(campuscode), ''), 'Main') as code, COUNT(*) as total")
                ->groupBy('code')
                ->orderByDesc('total')
                ->get()
                ->map(fn ($row) => [
                    'campus' => $campusMap[$row->code] ?? $row->code,
                    'total' => (int) $row->total,
                ]);
        } catch (\Throwable $e) {}

        // 5. Recent Registrations
        $recentRegistrations = collect();
        try {
            $recentRegistrations = \App\Models\CrmStudentRegistration::with(['program', 'branch'])
                ->orderByDesc('log_timestamp')
                ->limit(8)
                ->get();
        } catch (\Throwable $e) {}

        // 6. Active Telecallers Count & All Telecallers/Counsellors (for chart)
        $telecallerCount = 0;
        $topTelecallers = collect();
        try {
            $summary = \Modules\Leads\Services\TelecallerService::getCounsellorStageSummary($roleId, '');
            $telecallerCount = (int) ($summary['totals']['counsellors'] ?? 0);
            $topTelecallers = collect($summary['rows'] ?? [])
                ->sortByDesc('registration')
                ->values();
        } catch (\Throwable $e) {}

        // 6b. Top Branches Distribution (for Polar Area chart, replacing duplicate funnel radar)
        $branchStats = collect();
        try {
            $branchStats = \App\Models\CrmStudentRegistration::with('branch')
                ->get(['applinano', 'branchid'])
                ->groupBy(fn ($r) => $r->branch?->branch_short_name ?: ($r->branch?->branch_long_name ?: 'Other'))
                ->map(fn ($items, $name) => ['branch' => $name, 'total' => $items->count()])
                ->sortByDesc('total')
                ->take(8)
                ->values();
        } catch (\Throwable $e) {}

        // 7. Daily Registrations Trend (last 1 year, grouped by date for 15D / 1M / 6M / 1Y switcher)
        $dailyTrend = collect();
        try {
            $sinceDate = \Carbon\Carbon::now()->subYear()->startOfDay()->format('Y-m-d H:i:s');
            $timestamps = DB::table('crm.student_registration')
                ->whereNotNull('log_timestamp')
                ->where('log_timestamp', '>=', $sinceDate)
                ->orderBy('log_timestamp', 'asc')
                ->pluck('log_timestamp');

            $groupedDays = [];
            foreach ($timestamps as $ts) {
                try {
                    $c = \Carbon\Carbon::parse($ts);
                    $dt = $c->format('Y-m-d');
                    if (!isset($groupedDays[$dt])) {
                        $groupedDays[$dt] = [
                            'dt' => $dt,
                            'label' => $c->format('d M'),
                            'month_label' => $c->format('M Y'),
                            'total' => 0,
                        ];
                    }
                    $groupedDays[$dt]['total']++;
                } catch (\Throwable $e) {}
            }
            $dailyTrend = collect(array_values($groupedDays));
        } catch (\Throwable $e) {}

        // 8. Geographic Heat Maps: India States, Andhra Pradesh Districts, Telangana Districts
        $stateMapData = [];
        try {
            $stateAliases = [
                'Delhi' => 'NCT of Delhi',
                'New Delhi' => 'NCT of Delhi',
                'Arunachal Pradesh' => 'Arunanchal Pradesh',
                'Andaman and Nicobar Islands' => 'Andaman & Nicobar Island',
                'Andaman & Nicobar Islands' => 'Andaman & Nicobar Island',
                'Dadra and Nagar Haveli' => 'Dadara & Nagar Havelli',
                'Daman and Diu' => 'Daman & Diu',
                'Orissa' => 'Odisha',
                'Jammu and Kashmir' => 'Jammu & Kashmir',
            ];
            $rawStates = DB::table('crm.student_registration as r')
                ->leftJoin('crm.states as s', 's.state_id', '=', 'r.stateid')
                ->selectRaw("COALESCE(NULLIF(TRIM(s.state_name), ''), 'Unknown') as state_name, COUNT(*) as total")
                ->groupBy('s.state_name')
                ->get();

            $stateCounts = [];
            foreach ($rawStates as $rs) {
                $stName = trim((string) $rs->state_name);
                if ($stName === '' || $stName === 'Unknown') {
                    continue;
                }
                $stName = $stateAliases[$stName] ?? $stName;
                $stateCounts[$stName] = ($stateCounts[$stName] ?? 0) + (int) $rs->total;
            }
            foreach ($stateCounts as $name => $val) {
                $stateMapData[] = ['name' => $name, 'value' => $val];
            }
        } catch (\Throwable $e) {}

        $apDistrictData = [];
        $tsDistrictData = [];
        try {
            $districtLookup = DB::table('crm.district')->pluck('DISTRICT_NAME', 'DISTRICT_ID');
            $apAliases = [
                'Prakasam (Ongole)' => 'Prakasam',
                'NTR (Vijayawada)' => 'NTR',
                'Dr. B.R. Ambedkar Konaseema' => 'Konaseema',
                'YSR Kadapa' => 'YSR',
                'Kadapa' => 'YSR',
                'Anantapur' => 'Anantapuramu',
                'Nellore' => 'Sri Potti Sriramulu Nellore',
                'SPSR Nellore' => 'Sri Potti Sriramulu Nellore',
                'Alluri Sitharama Raju (Paderu)' => 'Alluri Sitharama Raju',
            ];
            $tsAliases = [
                'Medchal-Malkajgiri' => 'Medchal Malkajgiri',
                'Medchal' => 'Medchal Malkajgiri',
                'Warangal' => 'Warangal Urban',
                'Hanamkonda' => 'Warangal Urban',
                'Hanumakonda' => 'Warangal Urban',
                'Rangareddy' => 'Ranga Reddy',
                'Komaram Bheem Asifabad' => 'Komaram Bheem',
                'Kumuram Bheem Asifabad' => 'Komaram Bheem',
            ];

            $rawDistricts = DB::table('crm.student_personal_info')
                ->selectRaw("TRIM(COALESCE(state, '')) as state_name, TRIM(COALESCE(district, '')) as dist_val, COUNT(*) as total")
                ->groupByRaw("TRIM(COALESCE(state, '')), TRIM(COALESCE(district, ''))")
                ->get();

            $apCounts = [];
            $tsCounts = [];
            foreach ($rawDistricts as $rd) {
                $dName = $rd->dist_val;
                if ($dName === '') {
                    continue;
                }
                if (is_numeric($dName) && isset($districtLookup[(int) $dName])) {
                    $dName = trim((string) $districtLookup[(int) $dName]);
                }

                $stLower = strtolower($rd->state_name);
                if (str_contains($stLower, 'andhra')) {
                    $norm = $apAliases[$dName] ?? preg_replace('/\s*\([^)]*\)$/', '', $dName);
                    $apCounts[$norm] = ($apCounts[$norm] ?? 0) + (int) $rd->total;
                } elseif (str_contains($stLower, 'telangana')) {
                    $norm = $tsAliases[$dName] ?? preg_replace('/\s*\([^)]*\)$/', '', $dName);
                    $tsCounts[$norm] = ($tsCounts[$norm] ?? 0) + (int) $rd->total;
                }
            }
            foreach ($apCounts as $name => $val) {
                $apDistrictData[] = ['name' => $name, 'value' => $val];
            }
            foreach ($tsCounts as $name => $val) {
                $tsDistrictData[] = ['name' => $name, 'value' => $val];
            }
        } catch (\Throwable $e) {}

        return view('crm::dean-dashboard', compact(
            'user',
            'roleId',
            'roleName',
            'totalLeads',
            'allocatedLeads',
            'unallocatedLeads',
            'totalRegistered',
            'personalCompleted',
            'academicCompleted',
            'docsCompleted',
            'feePaidCount',
            'examBookedCount',
            'funnelByScope',
            'totalRevenue',
            'couponsUsed',
            'programStats',
            'campusStats',
            'telecallerCount',
            'topTelecallers',
            'branchStats',
            'dailyTrend',
            'stateMapData',
            'apDistrictData',
            'tsDistrictData'
        ));
    }
}

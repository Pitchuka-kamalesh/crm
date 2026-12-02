<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Crm\Models\Branch;
use Modules\Crm\Models\Campus;
use Modules\Crm\Models\Program;
use Modules\Crm\Models\CrmStudentRegistration;
use Modules\Crm\Models\StudentRegistration;
use Modules\Finance\Models\Coupous as CouponInfo;
use Modules\Finance\Models\CouponInfoPersonal;
use Modules\Finance\Services\CouponService;
use Modules\Finance\Models\PayDetail;
use Modules\Finance\Models\ReceiptDetail;
use Modules\Leads\Models\Lead;
use Modules\Leads\Models\TelecallerLead;
use Modules\Leads\Models\TelecallerLeadTask;
use Modules\Auth\Models\Employee;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\MenuAccessRole;
use Modules\Sms\Models\CommunicationLog;
use Modules\Auth\Services\RoleService;
use Modules\Leads\Services\TelecallerService;
use Modules\Crm\Services\CrmIdService;
use Modules\Crm\Services\KpiAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Support\Facades\Log;

class CrmController extends Controller
{
    /**
     * Display the CRM Landing Dashboard for CRM DEAN, CRM Incharge, and Staff.
     */
    public function index(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        $user = Auth::user();

        $roleId = $user ? $user->getActiveRoleId() : RoleService::defaultStaffRoleId();

        $roleName = $user ? $user->role_label : 'CRM Official';

        $currentRoute = $request->route() ? $request->route()->getName() : '';
        $activeTab = $request->query('tab');
        if (!$activeTab) {
            if ($request->is('*discountcoupon*')) {
                return redirect()->route('crm.discountcoupon', ['tab' => 'discountcoupon']);
            }
            if ($request->is('*coupoungenration*') || $request->is('*percoupongen*') || $request->is('*couponinfo*')) {
                $activeTab = 'couponinfo';
            } elseif ($request->is('*crmdatatracking*') || $request->is('*datatracking*')) {
                $activeTab = 'stdsearch';
            } elseif ($request->is('*telecallerkpi*')) {
                $activeTab = 'telecallerkpi';
            } elseif ($request->is('*leadskpi*')) {
                $activeTab = 'leadskpi';
            } elseif ($request->is('*studentkpi*')) {
                $activeTab = 'studentkpi';
            } else {
                $activeTab = match ($currentRoute) {
                    'crm.stddata', 'crm.enquirylist' => 'stddata',
                    'crm.stdsearch', 'crm.registerlist', 'crm.crmdatatracking' => 'stdsearch',
                    'crm.couponinfo', 'crm.coupoungenration', 'crm.percoupongen' => 'couponinfo',
                    'crm.discountcoupon' => 'discountcoupon',
                    'crm.employeelist' => 'employeelist',
                    'kpi.telecallerkpi' => 'telecallerkpi',
                    'kpi.leadskpi' => 'leadskpi',
                    'kpi.index', 'kpi.studentkpi' => 'studentkpi',
                    default => 'stddata', // Default to Student Data (Enquiries) instead of overview dashboard
                };
            }
        }
        if ($activeTab === 'kpi' || $activeTab === 'studentkpi') {
            if (\Modules\Auth\Services\RoleService::isTelecaller($roleId)) {
                return redirect()->route('kpi.telecallerkpi', ['tab' => 'telecallerkpi']);
            }
            return redirect()->route('kpi.studentkpi', ['tab' => 'studentkpi']);
        }
        if ($activeTab === 'telecallerkpi') {
            return redirect()->route('kpi.telecallerkpi', ['tab' => 'telecallerkpi']);
        }
        if ($activeTab === 'leadskpi') {
            if (\Modules\Auth\Services\RoleService::isTelecaller($roleId)) {
                return redirect()->route('kpi.telecallerkpi', ['tab' => 'telecallerkpi']);
            }
            return redirect()->route('kpi.leadskpi', ['tab' => 'leadskpi']);
        }

        // Summary counts from Eloquent Models (Read-Only)
        $totalCrmRegistrations = 0;
        try {
            $totalCrmRegistrations = RoleService::applyPhdScope(CrmStudentRegistration::query(), $roleId)->count();
        } catch (\Throwable $e) {}

        $totalAdmRegistrations = 0;
        if (!RoleService::isPhdIncharge($roleId)) {
            try {
                $totalAdmRegistrations = StudentRegistration::count();
            } catch (\Throwable $e) {}
        }

        $totalApplications = max($totalCrmRegistrations, $totalAdmRegistrations);

        $totalCommunications = 0;
        try {
            $totalCommunications = CommunicationLog::count();
        } catch (\Throwable $e) {}

        $totalPrograms = 0;
        try {
            $totalPrograms = RoleService::isPhdIncharge($roleId)
                ? Program::whereIn('program_id', RoleService::PHD_PROGRAM_IDS)->count()
                : Program::count();
        } catch (\Throwable $e) {}

        $totalBranches = 0;
        try {
            $totalBranches = Branch::count();
        } catch (\Throwable $e) {}

        $totalCampuses = 0;
        try {
            $totalCampuses = Campus::count();
        } catch (\Throwable $e) {}

        // Recent student registrations
        $recentStudents = collect();
        try {
            $recentStudents = RoleService::applyPhdScope(CrmStudentRegistration::query(), $roleId)
                ->latest('log_timestamp')
                ->take(10)
                ->get();
        } catch (\Throwable $e) {}

        if ($recentStudents->isEmpty() && !RoleService::isPhdIncharge($roleId)) {
            try {
                $recentStudents = StudentRegistration::latest('log_timestamp')
                    ->take(10)
                    ->get();
            } catch (\Throwable $e) {}
        }

        // Search and full student data for stddata & stdsearch views
        $searchQuery = trim($request->input('q', ''));
        $filterPhone = trim($request->input('phone', ''));
        $filterStatus = trim($request->input('status', ''));
        $filterDate = trim($request->input('date', ''));

        // Ensure student CRM IDs are synchronized with branch-wise unique numbers
        try {
            CrmIdService::syncAllStudentCrmIds();
        } catch (\Throwable $e) {}

        $allStudents = collect();
        // 1. Fetch from crm.student_registration (Core CRM table)
        try {
            $crmQuery = CrmStudentRegistration::with([
                'program', 'branch', 'campus', 'state', 'country',
                'personalInfo', 'academicDetails', 'payDetail', 'uploads', 'examSchedule'
            ]);
            RoleService::applyPhdScope($crmQuery, $roleId);
            if ($activeTab === 'couponinfo') {
                $crmQuery->has('personalInfo')
                    ->where(function ($q) {
                        $q->whereNull('programlevel')
                            ->orWhere(function ($sub) {
                                $sub->whereRaw('UPPER(programlevel) NOT LIKE ?', ['%PHD%'])
                                    ->whereRaw('UPPER(programlevel) NOT LIKE ?', ['%DOCTOR%']);
                            });
                    })
                    ->where(function ($q) {
                        $q->whereNull('crmid')
                            ->orWhereRaw('UPPER(crmid) NOT LIKE ?', ['PHD%']);
                    });
            }
            if ($searchQuery) {
                $crmQuery->where(function ($q) use ($searchQuery) {
                    $q->where('name', 'like', "%{$searchQuery}%")
                        ->orWhere('applinano', 'like', "%{$searchQuery}%")
                        ->orWhere('phoneno', 'like', "%{$searchQuery}%")
                        ->orWhere('crmid', 'like', "%{$searchQuery}%");
                });
            }
            if ($filterPhone) {
                $crmQuery->where('phoneno', 'like', "%{$filterPhone}%");
            }
            if ($filterStatus && strtolower($filterStatus) !== 'all') {
                $crmQuery->where('std_status', 'like', "%{$filterStatus}%");
            }
            if ($filterDate) {
                $crmQuery->whereDate('log_timestamp', $filterDate);
            }
            $allStudents = $crmQuery->latest('log_timestamp')->take(100)->get();

            if ($activeTab === 'couponinfo') {
                $allStudents = $allStudents->filter(function ($s) {
                    if (empty($s->personalInfo)) return false;
                    $level = strtoupper(trim((string)($s->programlevel ?? '')));
                    $crmid = strtoupper(trim((string)($s->crmid ?? '')));
                    $pName = strtoupper(trim((string)($s->program?->program_name ?? '')));
                    $pShort = strtoupper(trim((string)($s->program?->program_short_name ?? '')));
                    return !str_contains($level, 'PHD') &&
                           !str_contains($level, 'DOCTOR') &&
                           !str_starts_with($crmid, 'PHD') &&
                           !str_contains($pName, 'PHD') &&
                           !str_contains($pShort, 'PHD') &&
                           !str_contains($pName, 'DOCTOR');
                })->values();
            }
        } catch (\Throwable $e) {}

        // 2. If CRM table has no records matching filters, check admissions.student_registrations (not for Role 7 PhD scope)
        if ($allStudents->isEmpty() && !RoleService::isPhdIncharge($roleId)) {
            try {
                $query = StudentRegistration::query();
                if ($searchQuery) {
                    $query->where(function ($q) use ($searchQuery) {
                        $q->where('student_name', 'like', "%{$searchQuery}%")
                            ->orWhere('application_no', 'like', "%{$searchQuery}%")
                            ->orWhere('mobile', 'like', "%{$searchQuery}%")
                            ->orWhere('register_no', 'like', "%{$searchQuery}%");
                    });
                }
                if ($filterPhone) {
                    $query->where('mobile', 'like', "%{$filterPhone}%");
                }
                if ($filterStatus && strtolower($filterStatus) !== 'all') {
                    $query->where('std_status', 'like', "%{$filterStatus}%");
                }
                if ($filterDate) {
                    $query->whereDate('log_timestamp', $filterDate);
                }
                $allStudents = $query->latest('log_timestamp')->take(100)->get();
            } catch (\Throwable $e) {}
        }

        // Distinct available statuses for Enquiry list filter dropdown
        $availableStatuses = collect(['Applied', 'Registered', 'Verified', 'Pending', 'Fee Paid', 'Callback']);
        try {
            $crmDbStatuses = CrmStudentRegistration::whereNotNull('std_status')->distinct()->pluck('std_status');
            $availableStatuses = $availableStatuses->merge($crmDbStatuses);
        } catch (\Throwable $e) {}
        try {
            $dbStatuses = StudentRegistration::whereNotNull('std_status')->distinct()->pluck('std_status');
            $availableStatuses = $availableStatuses->merge($dbStatuses);
        } catch (\Throwable $e) {}
        $availableStatuses = $availableStatuses->unique()->filter()->values();

        // Campuses and Programs for Employee / Dean views
        $campuses = collect();
        try {
            $campuses = Campus::all();
        } catch (\Throwable $e) {}

        $programs = collect();
        try {
            $programs = Program::orderBy('program_level')->get();
        } catch (\Throwable $e) {}

        $branches = collect();
        try {
            $branches = Branch::take(50)->get();
        } catch (\Throwable $e) {}

        // Available roles for UI role switcher (strictly user's assigned roles from DB)
        $availableRoles = collect();
        try {
            $userAssigned = RoleService::getAssignedRoles($user->usercode);
            $availableRoles = !empty($userAssigned)
                ? collect($userAssigned)->map(fn($r) => (object)['role_id' => (int)$r['role_id'], 'role_name' => $r['role_name']])
                : Role::where('role_id', $roleId)->get();
        } catch (\Throwable $e) {}

        // Role-based assigned menus from master.menu_access_roles (with crm fallback)
        $roleMenus = collect();
        try {
            $roleMenus = MenuAccessRole::forRole($roleId);
        } catch (\Throwable $e) {}

        // Available employees for enquiry allotment & Telecallers
        $employees = collect();
        $telecallers = collect();
        try {
            $telecallers = TelecallerService::getTelecallers();
            $employees = Employee::where('is_active', 1)->orderBy('full_name')->get();
            if ($employees->isEmpty()) {
                $employees = $telecallers->isNotEmpty() ? $telecallers : Employee::all();
            }
        } catch (\Throwable $e) {}

        // Database-backed lead assignments from crm.telecaller_leads via Eloquent
        $dbAllocations = collect();
        try {
            $dbAllocations = TelecallerLead::with('employee')
                ->get()
                ->map(function ($l) {
                    $l->emp_name = $l->employee?->full_name ?? $l->empcode;
                    return $l;
                })
                ->keyBy('applino');
        } catch (\Throwable $e) {}

        $unallocatedLeadsCount = max(0, $totalApplications - $dbAllocations->count());

        // Session-backed lead assignments fallback
        $leadAssignments = session()->get('lead_assignments', []);
        foreach ($dbAllocations as $appli => $alloc) {
            $leadAssignments[$appli] = [
                'employee' => $alloc->emp_name ?? $alloc->empcode,
                'empcode' => $alloc->empcode,
                'leadcount' => $alloc->leadcount ?? 1,
                'mode' => 'Assigned',
                'allotted_at' => $alloc->assigndatetime ? date('d M Y, h:i A', strtotime($alloc->assigndatetime)) : date('d M Y, h:i A'),
            ];
        }

        // Fetch coupon batches (DEFAULT only from finance.couponinfo)
        $couponBatches = CouponInfo::where('coupontype', 'DEFAULT')->orderBy('id', 'asc')->get();
        $activeDefaultCoupon = CouponService::getActiveDefaultCoupon();
        // Fetch personal coupons strictly from finance.couponinfo_personal
        CouponService::ensurePersonalCouponsSynced();
        $personalCoupons = CouponInfoPersonal::all();
        $personalCouponsByAppli = $personalCoupons->filter(fn($c) => !empty($c->applino))->keyBy('applino');
        $payDetails = PayDetail::all()->keyBy('applino');

        $receiptDetails = collect();
        try {
            $receiptDetails = ReceiptDetail::all()->keyBy('applino');
        } catch (\Throwable $e) {}

        $kpiService = app(KpiAnalyticsService::class);
        $paidAppNos = $kpiService->getVerifiedPaidAppNumbers();

        // Eloquent KPI Metrics (Computed via KpiAnalyticsService)
        $studentKpi = $kpiService->getStudentKpiMetrics();
        $kpiTotal = $studentKpi['kpiTotal'];
        $kpiStage1Profile = $studentKpi['kpiStage1Profile'];
        $kpiStage2Academic = $studentKpi['kpiStage2Academic'];
        $kpiStage3Docs = $studentKpi['kpiStage3Docs'];
        $kpiStage4Fee = $studentKpi['kpiStage4Fee'];
        $kpiStage5Slot = $studentKpi['kpiStage5Slot'];
        $kpiStage1Paid = $studentKpi['kpiStage1Paid'];
        $kpiStage2Done = $studentKpi['kpiStage2Done'];
        $kpiStage3Done = $studentKpi['kpiStage3Done'];
        $kpiStage4Done = $studentKpi['kpiStage4Done'];
        $kpiStage5Done = $studentKpi['kpiStage5Done'];
        $kpiBranchDistribution = $studentKpi['kpiBranchDistribution'];

        $telecallerKpi = $kpiService->getTelecallerKpiMetrics();
        $totalTelecallerLeads = $telecallerKpi['totalTelecallerLeads'];
        $telecallerStats = $telecallerKpi['telecallerStats'];

        $leadsKpi = $kpiService->getLeadsKpiMetrics();
        $totalRawLeads = $leadsKpi['totalRawLeads'];

        return view('crm::index', compact(
            'user',
            'roleId',
            'roleName',
            'activeTab',
            'totalApplications',
            'totalCommunications',
            'totalPrograms',
            'totalBranches',
            'totalCampuses',
            'recentStudents',
            'allStudents',
            'campuses',
            'programs',
            'branches',
            'availableRoles',
            'roleMenus',
            'searchQuery',
            'filterPhone',
            'filterStatus',
            'filterDate',
            'availableStatuses',
            'employees',
            'telecallers',
            'dbAllocations',
            'unallocatedLeadsCount',
            'leadAssignments',
            'couponBatches',
            'activeDefaultCoupon',
            'personalCoupons',
            'personalCouponsByAppli',
            'payDetails',
            'receiptDetails',
            'paidAppNos',
            'kpiTotal',
            'kpiStage1Profile',
            'kpiStage2Academic',
            'kpiStage3Docs',
            'kpiStage4Fee',
            'kpiStage5Slot',
            'kpiStage1Paid',
            'kpiStage2Done',
            'kpiStage3Done',
            'kpiStage4Done',
            'kpiStage5Done',
            'kpiBranchDistribution',
            'totalTelecallerLeads',
            'telecallerStats',
            'totalRawLeads'
        ));
    }

    /**
     * Generate personal coupon for a student based on application number.
     * Extracts last 8 digits (e.g. 61106333 from 20261106333) and registers the discount.
     */
    public function generatePersonalCoupon(Request $request): \Illuminate\Http\RedirectResponse
    {
        return (new \Modules\Finance\Http\Controllers\CoupounController())->generatePersonalCoupon($request);
    }

    /**
     * Allot admission enquiries to a telecaller employee.
     * Persists into crm.telecaller_leads.
     */
    public function allotLeads(Request $request)
    {
        $employeeCode = trim($request->input('employee_code', ''));
        $employeeName = trim($request->input('employee_name', ''));
        $allotMode = trim($request->input('allot_mode', 'single'));
        $appliNo = trim($request->input('application_no', ''));
        $phoneNo = trim($request->input('phone_no', ''));
        $date = trim($request->input('allot_date', ''));
        $count = (int)$request->input('allot_count', 0);
        $stageName = trim($request->input('stage_name', 'Stage 1: Calling & Verification'));
        $stageRemark = trim($request->input('stage_remark', 'Lead assigned to telecaller by CRM Incharge'));

        // If employee_code not directly passed, lookup by name
        if (empty($employeeCode) && !empty($employeeName)) {
            $matchedEmp = Employee::where('full_name', $employeeName)->first();
            if ($matchedEmp) {
                $employeeCode = $matchedEmp->emp_code;
            } else {
                // Check if employeeName has code in parentheses e.g. "Ganesh kumar (03434)"
                if (preg_match('/\((\w+)\)/', $employeeName, $m)) {
                    $employeeCode = $m[1];
                }
            }
        }

        if (empty($employeeCode)) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Please select a valid telecaller employee'], 422);
            }
            return redirect()->back()->with('error', 'Please select a valid telecaller employee');
        }

        $user = Auth::user();
        $crmId = $user ? $user->usercode : 'SYSTEM';

        // Call TelecallerService
        $allocResult = TelecallerService::allocateLeads([
            'empcode' => $employeeCode,
            'crmid' => $crmId,
            'allot_mode' => $allotMode,
            'applino' => $appliNo,
            'phoneno' => $phoneNo,
            'allot_date' => $date,
            'allot_count' => $count,
            'stage_name' => $stageName,
            'stage_remark' => $stageRemark,
            'log_userid' => $crmId,
            'log_ipaddress' => $request->ip() ?: '127.0.0.1',
        ]);

        if (!$allocResult['success']) {
            if ($request->wantsJson()) {
                return response()->json($allocResult, 422);
            }
            return redirect()->back()->with('error', $allocResult['message']);
        }

        // Keep session updated for immediate reactive UI compatibility
        $assignments = session()->get('lead_assignments', []);
        $allottedAt = now()->format('d M Y, h:i A');
        $resolvedEmpName = $allocResult['employee_name'] ?? $employeeName;

        if (!empty($allocResult['applications'])) {
            foreach ($allocResult['applications'] as $app) {
                $assignments[$app] = [
                    'employee' => $resolvedEmpName,
                    'empcode' => $employeeCode,
                    'mode' => ucfirst($allotMode),
                    'allotted_at' => $allottedAt,
                ];
            }
        }

        session()->put('lead_assignments', $assignments);

        if ($request->wantsJson()) {
            return response()->json(array_merge($allocResult, [
                'employee' => $resolvedEmpName,
                'empcode' => $employeeCode,
                'mode' => $allotMode,
                'allotted_at' => $allottedAt,
                'assignments' => $assignments,
            ]));
        }

        return redirect()->back()->with('status', $allocResult['message']);
    }

    // Resource API stubs
    public function create() { return view('crm::create'); }
    public function store(Request $request) { return response()->json(['success' => true]); }
    public function show($id) { return view('crm::show'); }
    public function edit($id) { return view('crm::edit'); }
    public function update(Request $request, $id) { return response()->json(['success' => true]); }
    public function destroy($id) { return response()->json(['success' => true]); }
}

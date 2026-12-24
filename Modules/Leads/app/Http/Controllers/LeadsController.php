<?php

namespace Modules\Leads\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Crm\Models\CrmStudentRegistration;
use Modules\Crm\Models\Program;
use Modules\Crm\Models\StudentRegistration;
use Modules\Leads\Models\Lead;
use Modules\Leads\Models\TelecallerLead;
use Modules\Leads\Models\TelecallerLeadTask;
use Modules\Auth\Models\Employee;
use Modules\Auth\Models\MenuAccessRole;
use Modules\Auth\Models\Role;
use Modules\Auth\Services\RoleService;
use Modules\Leads\Services\TelecallerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Leads\Models\BulkLead;
use Modules\Leads\Models\BulkCounsellorAttendance;
use Modules\Leads\Services\BulkTelecallerService;



class LeadsController extends Controller
{
    /**
     * Determine whether the current request/user is operating in Bulk Leads / Bulk Counsellor (role 8) mode.
     */
    protected function isBulkContext(Request $request, ?int $roleId = null): bool
    {
        if ($request->is('bulkleads*')) {
            return true;
        }
        $effectiveRole = $roleId ?? (Auth::user() ? (int) Auth::user()->getActiveRoleId() : 0);
        return RoleService::isBulkCounsellor($effectiveRole);
    }

    /**
     * Display the Leads Calling & Allocation Dashboard.
     */


    public function index(Request $request): View
    {
       
            $user = Auth::user();
        $roleId = $user ? $user->getActiveRoleId() : RoleService::telecallerRoleId();
        $roleName = $user ? $user->role_label : 'Tele Caller';
        $isBulk = $this->isBulkContext($request, (int) $roleId);
        $routePrefix = $isBulk ? 'bulkleads' : 'leads';
        if ($isBulk) {
            BulkLead::ensureTableExists();
        }
        $leadModel = $isBulk ? BulkLead::class : Lead::class;
        $leadTable = $isBulk ? 'crm.bulkleads' : 'crm.leads';

        $currentRoute = $request->route() ? $request->route()->getName() : '';
        $activeTab = $request->query('tab');
        if (!$activeTab) {
            $activeTab = match ($currentRoute) {
                'leads.allocation', 'bulkleads.allocation' => 'allocation',
                'leads.upload', 'bulkleads.upload' => 'upload',
                'leads.input' => 'input',
                'leads.allotted', 'bulkleads.allotted' => 'allotted',
                default => (str_contains($request->path(), 'leadsupload') ? 'upload' : ((RoleService::isTelecaller($roleId) || RoleService::isBulkCounsellor($roleId)) ? 'allotted' : ($isBulk ? 'allocation' : 'input'))),
            };
        }





        // Fetch students / leads from database using Eloquent
        $searchQuery = trim($request->input('q', ''));
        $statusFilter = $request->input('status', 'all');
        $callerFilter = $request->input('caller', 'all');
    
                $allocStatusFilter = $request->input('alloc_status', 'all');
        $programFilter = $request->input('program', 'all');

        $totalLeadsCount = $leadModel::count();
        $normalLeadsCount = 0;
        if ($isBulk) {
            $bulkLeadsCount = $totalLeadsCount;
        } else {
            try {
                $normalLeadsCount = Lead::where(function ($q) {
                    $q->whereIn('log_userid', ['PORTAL', 'SELF_REGISTER', 'AUTOSAVE', 'MANUAL'])


                  ->orWhereNotNull('applino')

          ->orWhere('phnostatus', '!=', 'New Lead');
                })->count();
            } catch (\Throwable $e) {}
            $bulkLeadsCount = BulkLead::count();
        }
        $maxPageLimit = max(100, $totalLeadsCount);

        $perPage = (int) $request->input('per_page', 25);

                  
                 



        if ($perPage < 1) {
            $perPage = 25;
        } elseif ($perPage > $maxPageLimit) {
            $perPage = $maxPageLimit; // Allow limit up to total size of leads table
        }

        $studentMap = collect();
        $phoneStudentMap = collect();
        $leadModelMap = collect();
        $recentUploadedFiles = collect();

        if ($activeTab === 'upload') {
            try {
                $recentUploadedFiles = \Modules\Leads\Models\LeadsUpload::query()
                    ->orderByDesc('id')
                    ->limit(50)
                    ->get();
            } catch (\Throwable $e) {
                $historyPath = storage_path('app/leads_uploads_history.json');
                if (file_exists($historyPath)) {
                    $raw = @json_decode(file_get_contents($historyPath), true);
                    if (is_array($raw)) {
                        $recentUploadedFiles = collect($raw);
                    }
                }
            }
       
                  }

        if ($activeTab === 'allocation') {
            // Sourced directly from crm.leads or crm.bulkleads
            $leadsQuery = $leadModel::query();

            if ($searchQuery) {
                $leadsQuery->where(function ($q) use ($searchQuery) {


                $q->whereRaw("CAST(phoneno AS TEXT) LIKE ?", ["%{$searchQuery}%"])
                      ->orWhere('empcode', 'like', "%{$searchQuery}%");
                });
            }

            if ($callerFilter && $callerFilter !== 'all') {
              
            

                            $leadsQuery->where('empcode', $callerFilter);
            }

            $scheduledRows = \App\Models\ExamSchedule::select(['phoneno', 'applino'])->get();
            $scheduledPhones = $scheduledRows->pluck('phoneno')
                ->map(fn ($p) => (int) preg_replace('/\D/', '', (string) $p))
                ->filter(fn ($p) => $p > 0)
                ->unique()
                ->values()
                ->all();
            $scheduledApplis = $scheduledRows->pluck('applino')
                ->map(fn ($a) => (int) preg_replace('/\D/', '', (string) $a))
                ->filter(fn ($a) => $a > 0)
                ->unique()
                ->values()
                ->all();

            $applyCompletedFilter = function ($query) use ($scheduledPhones, $scheduledApplis): void {
                if (empty($scheduledPhones) && empty($scheduledApplis)) {
                    $query->whereNull('phoneno');
                    return;
                }
                $query->where(function ($sub) use ($scheduledPhones, $scheduledApplis) {
                    if (!empty($scheduledPhones)) {
                        $sub->whereIn('phoneno', $scheduledPhones);
                    }
                    if (!empty($scheduledApplis)) {
                        if (!empty($scheduledPhones)) {
                            $sub->orWhereIn('applino', $scheduledApplis);
                        } else {
                            $sub->whereIn('applino', $scheduledApplis);
                        }
                    }
                });
            };

            $applyNotCompletedFilter = function ($query) use ($scheduledPhones, $scheduledApplis): void {
                if (!empty($scheduledPhones)) {
                    $query->whereNotIn('phoneno', $scheduledPhones);
                }
                if (!empty($scheduledApplis)) {
                    $query->where(function ($sub) use ($scheduledApplis) {
                        $sub->whereNull('applino')
                            ->orWhere('applino', 0)
                            ->orWhereNotIn('applino', $scheduledApplis);
                    });
                }
            };

            if ($allocStatusFilter === 'allocated') {
                $leadsQuery->whereNotNull('empcode')
                    ->where('empcode', '<>', '0');
                $applyNotCompletedFilter($leadsQuery);
            } elseif ($allocStatusFilter === 'unallocated') {
                $leadsQuery->where(function ($q) {
                    $q->whereNull('empcode')->orWhere('empcode', '0');
                });
                $applyNotCompletedFilter($leadsQuery);
            } elseif ($allocStatusFilter === 'completed') {
                $applyCompletedFilter($leadsQuery);
            }

            // Ordering: unallocated first, then allocated, newest first
            $leads = $leadsQuery
                ->orderByRaw("CASE WHEN empcode IS NULL OR empcode = '0' THEN 0 ELSE 1 END ASC")
                ->orderByDesc('log_timestamp')
                ->orderByDesc('enquirydate')
                ->paginate($perPage)
                ->withQueryString();
        } elseif ($activeTab === 'allotted') {
            // Strict telecaller isolation: telecaller can ONLY view their own allocated leads
            $isTelecaller = RoleService::isTelecaller($roleId) || RoleService::isBulkCounsellor($roleId);
            $telecallerEmpCode = ($isTelecaller || empty($callerFilter) || $callerFilter === 'all') 
                ? ($user?->usercode ?? '') 
                : $callerFilter;

            if ($isTelecaller) {

             
            
           $telecallerEmpCode = $user?->usercode ?? '';
            }

            // Sync any leads allocated in crm.leads / crm.bulkleads to this telecaller that might be missing from crm.telecaller_leads
            if (!empty($telecallerEmpCode)) {
                $existingPhones = TelecallerLead::where('empcode', $telecallerEmpCode)
                    ->pluck('phoneno')



                    ->filter()


                      ->map(fn($p) => (int) $p)
                    ->toArray();

                $missingLeads = $leadModel::where('empcode', $telecallerEmpCode)
                    ->when(!empty($existingPhones), fn($q) => $q->whereNotIn('phoneno', $existingPhones))
                    ->get();





                $maxSyncLeadCount = (int) TelecallerLead::where('empcode', $telecallerEmpCode)->max('leadcount');
                foreach ($missingLeads as $ml) {
                    try {
                        $maxSyncLeadCount++;
                        TelecallerLead::create([
                            'applino' => !empty($ml->applino) ? (string) $ml->applino : '0',
                            'phoneno' => (string) $ml->phoneno,
                            'crmid'   => '0',
                            'empcode' => $telecallerEmpCode,
                            'leadcount' => $maxSyncLeadCount,
                            'assigndatetime' => $ml->allocated_at ?? now(),
                            'log_userid' => 'AUTO_SYNC',
                            'log_timestamp' => now(),
                        ]);
                    } catch (\Throwable $e) {}
               
               
             }
            }

            if ($isBulk) {
                $bulkQuery = BulkLead::where('empcode', $telecallerEmpCode);

                if ($searchQuery) {
                    $bulkQuery->where(function ($q) use ($searchQuery) {
                        $q->whereRaw("CAST(phoneno AS TEXT) LIKE ?", ["%{$searchQuery}%"])
                          ->orWhereRaw("CAST(applino AS TEXT) LIKE ?", ["%{$searchQuery}%"]);
                    });
                }

                $leads = $bulkQuery
                    ->orderByDesc('allocated_at')
                    ->orderByDesc('log_timestamp')
                    ->paginate($perPage)
                    ->withQueryString();

                $pagePhonesStr = $leads->getCollection()
                    ->pluck('phoneno')
                    ->map(fn ($p) => (string) $p)
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                $regByPhone = !empty($pagePhonesStr)
                    ? CrmStudentRegistration::whereIn('phoneno', $pagePhonesStr)
                        ->get(['applinano', 'phoneno', 'name', 'programlevel', 'stage1', 'stage2', 'stage3', 'stage4', 'stage5', 'remarks'])
                        ->keyBy(fn ($r) => (string) $r->phoneno)
                    : collect();

                $persByPhone = !empty($pagePhonesStr)
                    ? \Modules\Dashboards\Models\StudentPersonalInfo::whereIn('phoneno', $pagePhonesStr)
                        ->get(['phoneno', 'crmid'])
                        ->keyBy(fn ($p) => (string) $p->phoneno)
                    : collect();

                $leads->getCollection()->transform(function ($row) use ($regByPhone, $persByPhone) {
                    $ph = (string) $row->phoneno;
                    $reg = $regByPhone->get($ph);
                    $pers = $persByPhone->get($ph);

                    $row->assigndatetime = $row->allocated_at;
                    $row->lead_log_timestamp = $row->log_timestamp;
                    $row->lead_enquirydate = $row->enquirydate;
                    $row->lead_allocated_at = $row->allocated_at;
                    $row->student_name = $reg?->name;
                    $row->student_applinano = $reg?->applinano;
                    $row->student_program = $reg?->programlevel;
                    $row->student_stage1 = $reg?->stage1;
                    $row->student_stage2 = $reg?->stage2;
                    $row->student_stage3 = $reg?->stage3;
                    $row->student_stage4 = $reg?->stage4;
                    $row->student_stage5 = $reg?->stage5;
                    $row->student_remarks = $reg?->remarks;
                    $row->personal_crmid = $pers?->crmid;
                    $row->crmid = $pers?->crmid ?? '0';
                    return $row;
                });
            } else {
                $allottedQuery = TelecallerLead::where('crm.telecaller_leads.empcode', $telecallerEmpCode)
                    ->leftJoin('crm.student_registration', function ($join) {
                        $join->on('crm.student_registration.phoneno', '=', 'crm.telecaller_leads.phoneno');
                    })
                    ->leftJoin('crm.student_personal_info', function ($join) {
                        $join->on('crm.student_personal_info.phoneno', '=', 'crm.telecaller_leads.phoneno');
                    })
                    ->select([
                        'crm.telecaller_leads.*',
                        'crm.student_registration.name as student_name',
                        'crm.student_registration.applinano as student_applinano',
                        'crm.student_registration.programlevel as student_program',
                        'crm.student_registration.stage1 as student_stage1',
                        'crm.student_registration.stage2 as student_stage2',
                        'crm.student_registration.stage3 as student_stage3',
                        'crm.student_registration.stage4 as student_stage4',
                        'crm.student_registration.stage5 as student_stage5',
                        'crm.student_registration.remarks as student_remarks',
                        'crm.student_personal_info.crmid as personal_crmid',
                    ]);

                if (RoleService::isPhdIncharge($roleId)) {
                    $allottedQuery->whereIn('crm.student_registration.programid', CrmStudentRegistration::PHD_PROGRAM_IDS);
                }

                if ($searchQuery) {
                    $allottedQuery->where(function ($q) use ($searchQuery) {
                        $q->where('crm.telecaller_leads.phoneno', 'like', "%{$searchQuery}%")
                          ->orWhere('crm.telecaller_leads.applino', 'like', "%{$searchQuery}%")
                          ->orWhere('crm.telecaller_leads.crmid', 'like', "%{$searchQuery}%")
                          ->orWhere('crm.student_registration.name', 'ilike', "%{$searchQuery}%");
                    });
                }

                $leads = $allottedQuery
                    ->orderByDesc('crm.telecaller_leads.assigndatetime')
                    ->orderByDesc('crm.telecaller_leads.log_timestamp')
                    ->paginate($perPage)
                    ->withQueryString();

                $pagePhonesInt = $leads->getCollection()
                    ->pluck('phoneno')
                    ->map(fn ($p) => (int) preg_replace('/\D/', '', (string) $p))
                    ->filter(fn ($p) => $p > 0)
                    ->unique()
                    ->values()
                    ->all();

                if (!empty($pagePhonesInt)) {
                    $leadTimestamps = $leadModel::whereIn('phoneno', $pagePhonesInt)
                        ->get(['phoneno', 'log_timestamp', 'enquirydate', 'allocated_at'])
                        ->keyBy(fn ($item) => (string) $item->phoneno);

                    $leads->getCollection()->transform(function ($row) use ($leadTimestamps) {
                        $match = $leadTimestamps->get((string) $row->phoneno);
                        $row->lead_log_timestamp = $match?->log_timestamp;
                        $row->lead_enquirydate = $match?->enquirydate;
                        $row->lead_allocated_at = $match?->allocated_at;
                        return $row;
                    });
                }
            }
        } else {
            $allocatedApplis = TelecallerLead::pluck('applino');






            $leadsQuery = CrmStudentRegistration::with(['program', 'branch', 'campus', 'state', 'country'])->forRole($roleId);

            if ($searchQuery) {
                $leadsQuery->where(function ($q) use ($searchQuery) {
                    $q->where('name', 'ilike', "%{$searchQuery}%")
                      ->orWhere('phoneno', 'ilike', "%{$searchQuery}%")
                      ->orWhere('applinano', 'ilike', "%{$searchQuery}%")
                      ->orWhere('crmid', 'ilike', "%{$searchQuery}%")
                      ->orWhere('emailid', 'ilike', "%{$searchQuery}%");
                });
            }
            if ($statusFilter && $statusFilter !== 'all') {
                $sf = strtolower($statusFilter);
                if ($sf === 'telecaller' || $sf === 'telecaller stage') {
                    $leadsQuery->whereIn('applinano', $allocatedApplis);
                } elseif ($sf === 'register' || $sf === 'register form') {
                    $leadsQuery->whereNotIn('applinano', $allocatedApplis);
                } elseif ($sf === 'payment' || $sf === 'payment stage' || $sf === 'not paid stage' || $sf === 'stage1') {
                    $leadsQuery->where(function ($q) {
                        $q->whereNull('stage1')->orWhere('stage1', '!=', 'paid');
                    });
                } elseif ($sf === 'personal' || $sf === 'personal details' || $sf === 'stage2') {
                    $leadsQuery->where('stage1', 'paid')
                               ->where(function ($q) {
                                   $q->whereNull('stage2')->orWhere('stage2', '!=', 'completed');
                               });
                } elseif ($sf === 'academic' || $sf === 'academic details' || $sf === 'stage3') {
                    $leadsQuery->where('stage2', 'completed')
                               ->where(function ($q) {
                                   $q->whereNull('stage3')->orWhere('stage3', '!=', 'completed');
                               });
                } elseif (in_array($sf, ['stage4','stage5','step1','step2','step3','step4','step5'])) {
                    $col = str_replace('step', 'stage', $sf);
                    $leadsQuery->whereIn($col, ['completed', 'paid', 'approved', 'in_progress', 'active']);
                } else {
                    $leadsQuery->where('std_status', $statusFilter);
                }
            }

            if ($activeTab === 'input') {
                // On Lead input tab, reflect the entire dataset with optional allocation/telecaller/program filters
                if ($allocStatusFilter === 'allocated') {
                    $leadsQuery->whereIn('applinano', $allocatedApplis);
                } elseif ($allocStatusFilter === 'unallocated' && $allocatedApplis->isNotEmpty()) {
                    $leadsQuery->whereNotIn('applinano', $allocatedApplis);
                }

                if ($callerFilter && $callerFilter !== 'all') {
                    $callerApplis = TelecallerLead::where('empcode', $callerFilter)->pluck('applino');
                    $leadsQuery->whereIn('applinano', $callerApplis);
                }
            }

            if ($programFilter && $programFilter !== 'all') {
                $leadsQuery->where('program_id', $programFilter);
            }

            // If logged in as Tele Caller and on allotted tab, show assigned leads or all if not assigned
            if (RoleService::isTelecaller($roleId) && $activeTab === 'allotted' && $user) {
                $assignedApplis = TelecallerLead::where('empcode', $user->usercode)->pluck('applino');
                if ($assignedApplis->isNotEmpty()) {
                    $leadsQuery->whereIn('applinano', $assignedApplis);
                }
            }


            // Records per page with query strings preserved
            $leads = $leadsQuery->orderBy('log_timestamp', 'desc')->paginate($perPage)->withQueryString();

            // If CRM student registration is empty, fallback to crm.leads / crm.bulkleads only when viewing full input without filters
            if ($leads->isEmpty() && !$searchQuery && $statusFilter === 'all' && $allocStatusFilter === 'all' && $callerFilter === 'all' && $programFilter === 'all') {
                $rawLeadsQuery = $leadModel::query();
                $leads = $rawLeadsQuery->orderBy('log_timestamp', 'desc')->paginate($perPage)->withQueryString();
            }
        }

        // Metrics from TelecallerService / BulkTelecallerService
        $metrics = $isBulk ? BulkTelecallerService::getMetrics() : TelecallerService::getMetrics();
        $totalAllotted = $metrics['total_allocated'];
        $unallocatedCount = $metrics['unallocated'];
        $totalTasksCount = $metrics['total_tasks'];




        $callsMadeToday = $totalTasksCount;
        $followupsScheduled = CrmStudentRegistration::forRole($roleId)->where('std_status', 'Follow-up')->count();
        $converted = CrmStudentRegistration::forRole($roleId)->whereIn('std_status', ['Fee Paid', 'Registered'])->count();

        // DB allocations and page-scoped latest tasks from crm.telecaller_leads / crm.telecaller_leads_tasks
        $dbAllocations = collect();
        $latestTasks = collect();

        $latestStageTasksByPhone = collect();
        $latestStageTasksByAppli = collect();
        $examScheduledPhones = collect();
        $examScheduledApplis = collect();
        try {
            $examScheduledPhones = \App\Models\ExamSchedule::pluck('phoneno')
                ->filter()
                ->map(fn($p) => (string) preg_replace('/\D/', '', $p))
                ->filter()
                ->unique()
                ->values();
            $examScheduledApplis = \App\Models\ExamSchedule::pluck('applino')
                ->filter()
                ->map(fn($a) => (string) trim($a))
                ->filter()
                ->unique()
                ->values();
        } catch (\Throwable $e) {}
        try {
            $dbAllocations = TelecallerLead::with('employee')
                ->get()
                ->map(function ($l) {
                    $l->emp_name = $l->employee?->full_name ?? $l->empcode;
                    return $l;
                })
                ->keyBy('applino');
        } catch (\Throwable $e) {}

        // Compute per-lead stage dropdown eligibility and latest telecaller stage task in batch for the current page
        $stageEligibilityMap = [];
        $studentByAppli = collect();
        $studentByPhone = collect();
        $latestTaskByPhone = collect();
        $latestTaskByAppli = collect();
        $personalCouponsByAppli = collect();
        $activeDefaultCoupon = \Modules\Finance\Services\CouponService::getActiveDefaultCoupon();
        $activeCounsellerCoupons = \Modules\Finance\Services\CouponService::getAvailableCounsellerCoupons();

        if ($activeTab !== 'allocation') {
            $pageApplinos = $leads->getCollection()->flatMap(function ($lead) {
                return [
                    $lead->student_applinano ?? null,
                    $lead->applinano ?? null,
                    $lead->applino ?? null,
                ];
            })->all();
            $stageEligibilityMap = TelecallerService::getStageEligibilityMap($pageApplinos);

            try {
                $pagePhones = $leads->getCollection()
                    ->pluck('phoneno')
                    ->filter()
                    ->map(fn ($p) => (string) $p)
                    ->unique()
                    ->values()
                    ->all();
                $cleanApplinos = array_values(array_unique(array_filter(
                    array_map(fn ($v) => trim((string) $v), $pageApplinos),
                    fn (string $v) => $v !== '' && $v !== '0'
                )));

                if (!empty($cleanApplinos) || !empty($pagePhones)) {
                    $pageStudents = CrmStudentRegistration::with([
                        'personalInfo', 'academicDetails', 'payDetail', 'uploads', 'examSchedule', 'program', 'branch', 'campus', 'receipt'
                    ])->where(function ($q) use ($cleanApplinos, $pagePhones) {
                        if (!empty($cleanApplinos)) {
                            $q->whereIn('applinano', $cleanApplinos);
                        }
                        if (!empty($pagePhones)) {
                            $q->orWhereIn('phoneno', $pagePhones);
                        }
                    })->get();

                    $studentByAppli = $pageStudents->keyBy('applinano');
                    $studentByPhone = $pageStudents->keyBy('phoneno');

                    $allPageApplinos = array_values(array_unique(array_filter(array_merge(
                        $cleanApplinos,
                        $pageStudents->pluck('applinano')->filter()->map(fn ($v) => trim((string) $v))->all()
                    ))));
                    if (!empty($allPageApplinos)) {
                        \Modules\Finance\Services\CouponService::ensurePersonalCouponsSynced();
                        $personalCouponsByAppli = \Modules\Finance\Models\CouponInfoPersonal::whereIn('applino', $allPageApplinos)
                            ->orderByRaw("CASE WHEN coupstatus = 'ACTIVE' THEN 0 WHEN coupstatus = 'USED' THEN 1 ELSE 2 END")
                            ->orderBy('id', 'desc')
                            ->get()
                            ->unique('applino')
                            ->keyBy('applino');
                    }
                }

                if (!empty($pagePhones) || !empty($cleanApplinos)) {
                    $pageTasks = TelecallerLeadTask::where(function ($q) use ($pagePhones, $cleanApplinos) {
                            if (!empty($pagePhones)) {
                                $q->whereIn('phoneno', $pagePhones);
                            }
                            if (!empty($cleanApplinos)) {
                                $q->orWhereIn('applino', $cleanApplinos);
                            }
                        })
                        ->orderBy('leadtaskid', 'desc')
                        ->get();

                    $latestTasks = $pageTasks->groupBy('applino');

                    $stageNames = ['Telecaller Stage', 'Register Form', 'Register Form completed', 'Payment Stage', 'Payment Stage completed', 'Fee Payment completed', 'Personal Details', 'Personal Details completed', 'Academic Details', 'Academic Info completed'];
                    $stageTasks = $pageTasks->filter(fn ($t) => in_array(trim((string) $t->stage_name), $stageNames, true));

                    $latestStageTasksByPhone = $stageTasks
                        ->filter(fn ($t) => !empty($t->phoneno))
                        ->unique('phoneno')
                        ->keyBy('phoneno');

                    $latestStageTasksByAppli = $stageTasks
                        ->filter(fn ($t) => !empty($t->applino) && $t->applino !== '0')
                        ->unique('applino')
                        ->keyBy('applino');

                    $latestTaskByPhone = $pageTasks->filter(fn ($t) => !empty($t->phoneno))->unique('phoneno')->keyBy('phoneno');
                    $latestTaskByAppli = $pageTasks->filter(fn ($t) => !empty($t->applino) && $t->applino !== '0')->unique('applino')->keyBy('applino');
                }
            } catch (\Throwable $e) {}
        }

        // If AJAX request (Live Search / Filtering), return the table rows partial
        if ($request->ajax()) {
            return view('leads::partials.leads_table', compact(
                'leads',
                'dbAllocations',
                'latestTasks',
                'latestStageTasksByPhone',
                'latestStageTasksByAppli',
                'latestTaskByPhone',
                'latestTaskByAppli',
                'studentByAppli',
                'studentByPhone',
                'personalCouponsByAppli',
                'activeDefaultCoupon',
                'activeCounsellerCoupons',
                'activeTab',
                'stageEligibilityMap',
                'examScheduledPhones',
                'examScheduledApplis'
          
                       ));
        }

        // Telecallers list (Role 4 or Role 8 for bulkleads) with bucket stats
        $telecallers = $isBulk
            ? BulkTelecallerService::getTelecallersWithBucketStats()
            : TelecallerService::getTelecallersWithBucketStats();
        $maxBucketLimit = TelecallerService::MAX_BUCKET_CAPACITY;
        $totalBucketCapacity = $telecallers->count() * $maxBucketLimit;
        $totalCurrentAssigned = $telecallers->sum('assigned_count');




        $totalRemainingBucketCapacity = max(0, $totalBucketCapacity - $totalCurrentAssigned);

        $availablePrograms = Program::orderBy('program_short_name')->get();

        // Available roles for switcher (strictly user's assigned roles from DB)
        $userAssigned = RoleService::getAssignedRoles($user->usercode);
        $availableRoles = !empty($userAssigned)
            ? collect($userAssigned)->map(fn($r) => (object)['role_id' => (int)$r['role_id'], 'role_name' => $r['role_name']])
            : Role::where('role_id', $roleId)->get();

        
        
              // Role-based assigned menus from master.menu_access_roles (with crm fallback)
        $roleMenus = MenuAccessRole::forRole($roleId);

        $nextTelecallerInfo = $isBulk
            ? BulkTelecallerService::getNextTelecallerInfo()
            : TelecallerService::getNextTelecallerInfo();

        return view('leads::index', compact(
            'user',
            'roleId',
            'roleName',
            'isBulk',
            'routePrefix',
            'activeTab',
            'leads',
            'totalAllotted',




            'unallocatedCount',
            'totalTasksCount',
            'callsMadeToday',
            'followupsScheduled',
            'converted',
            'telecallers',
            'totalBucketCapacity',
            'totalCurrentAssigned',
            'totalRemainingBucketCapacity',
            'maxBucketLimit',
            'dbAllocations',
            'latestTasks',
            'latestStageTasksByPhone',
            'latestStageTasksByAppli',
            'latestTaskByPhone',
            'latestTaskByAppli',
            'studentByAppli',
            'studentByPhone',
            'personalCouponsByAppli',
            'activeDefaultCoupon',
            'activeCounsellerCoupons',
            'stageEligibilityMap',
            'availablePrograms',
            'availableRoles',
            'roleMenus',
            'searchQuery',
            'statusFilter',
            'callerFilter',
            'allocStatusFilter',
            'programFilter',
            'perPage',
            'maxPageLimit',
            'totalLeadsCount',
            'bulkLeadsCount',
            'normalLeadsCount',
            'studentMap',
            'phoneStudentMap',
            'leadModelMap',
            'recentUploadedFiles',
            'examScheduledPhones',
            'examScheduledApplis',
            'nextTelecallerInfo'
        ));
    }

    /**
     * Store a newly inputted lead directly from Lead input tab into crm.student_registration.
     */
    public function storeLeadInput(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phoneno' => ['required', 'string', 'regex:/^[0-9]{10}$/'],
            'emailid' => ['nullable', 'email', 'max:150'],
            'program_id' => ['required', 'integer'],
            'empcode' => ['nullable', 'string', 'max:50'],
        ]);

        $phone = trim($request->input('phoneno'));
        $existing = CrmStudentRegistration::where('phoneno', $phone)->first();
        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => "A lead with mobile +91 {$phone} already exists (App #{$existing->applinano}).",
            ], 422);
        }

        $nextAppNo = CrmStudentRegistration::generateNextApplicationNumber();
        $nextId = (CrmStudentRegistration::max('id') ?? 0) + 1;
        $programId = (int) $request->input('program_id');
        $prog = Program::find($programId);

        $student = CrmStudentRegistration::create([
            'id' => $nextId,
            'applinano' => $nextAppNo,
            'phoneno' => $phone,
            'name' => trim($request->input('name')),
            'emailid' => trim((string) $request->input('emailid', '')) ?: null,
            'program_id' => $programId,
            'programlevel' => $prog?->program_short_name ?? null,
            'campus_id' => 1,
            'std_status' => 'Interested',
            'stage1' => 'not_paid',
            'stage2' => 'locked',
            'stage3' => 'locked',
            'stage4' => 'locked',
            'stage5' => 'locked',
            'log_userid' => auth()->user()?->usercode ?? 'SYSTEM',
            'log_ipaddress' => $request->ip() ?: '127.0.0.1',
            'log_timestamp' => now(),
        ]);

        $crmId = \App\Services\CrmIdService::generateForStudent($student);

        $empCode = trim((string) $request->input('empcode', ''));
        if ($empCode !== '') {
            TelecallerService::allocateLeads([
                'empcode' => $empCode,
                'allot_mode' => 'single',
                'applino' => $student->applinano,
                'phoneno' => $student->phoneno,
                'stage_name' => 'Stage 1: Calling & Verification',
                'stage_remark' => 'Assigned directly on Lead input',
                'log_userid' => auth()->user()?->usercode ?? 'SYSTEM',
                'log_ipaddress' => $request->ip() ?: '127.0.0.1',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => "Lead [{$student->name}] added successfully (App #{$student->applinano}, CRM ID: {$crmId}).",
        ]);
    }

    /**
     * Update Stage Status (Stage 1 to 5) for a student registration from Telecaller wizard.
     */
    public function updateStage(Request $request, string $applinano)
    {
        $request->validate([
            'stage' => ['nullable', 'string'],
            'status' => ['nullable', 'string'],
            'stage_name' => ['nullable', 'string', 'max:255'],
            'stage_calltime' => ['nullable', 'string', 'max:60'],
           
                       'stage_callperson' => ['nullable', 'string', 'max:255'],
            'call_duration' => ['nullable', 'string', 'max:50'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'followup_date' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $stageCol = $request->input('stage');


        $stageStatus = $request->input('status', 'completed');
        $customStageName = trim((string) $request->input('stage_name', ''));
        if ($customStageName === '' && $stageCol) {
            $customStageName = strtoupper($stageCol) . ' (' . ucfirst($stageStatus) . ')';
        }
        if ($customStageName === '') {
            $customStageName = 'Telecaller Stage';
        }

        $callTime = trim((string) $request->input('stage_calltime', ''));
      
                $callPerson = trim((string) $request->input('stage_callperson', ''));
        $callDuration = trim((string) $request->input('call_duration', ''));
        $remarks = trim((string) $request->input('remarks', ''));
        $followupDate = trim((string) $request->input('followup_date', ''));

        if (str_starts_with($remarks, 'Call Me Later') && $followupDate === '') {
            return response()->json([
                'success' => false,
                'message' => 'Please select today or a future date for "Call Me Later".',
            ], 422);
        }

        $fullRemark = $remarks ?: ('Stage status updated to ' . $customStageName);



        $user = auth()->user();
        $roleId = $user ? $user->getActiveRoleId() : RoleService::telecallerRoleId();
        $cleanTarget = str_replace('APP', '', $applinano);

        // Strict telecaller isolation: telecaller can ONLY touch their own allocated leads
        if (RoleService::isTelecaller($roleId) && $user) {
            $empCode = $user->usercode;
            $isAllocated = TelecallerLead::where('empcode', $empCode)
                ->where(function ($q) use ($applinano, $cleanTarget) {
                    $q->where('applino', $applinano)
                      ->orWhere('phoneno', $cleanTarget)
                      ->orWhere('phoneno', $applinano);
                })
                ->exists();

            if (!$isAllocated) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. This student lead is not allocated to you.'
                ], 403);
            }
        }

        $telecallerLead = TelecallerLead::where('applino', $applinano)
            ->orWhere('phoneno', $cleanTarget)
            ->orWhere('phoneno', $applinano)
            ->first();

        $student = CrmStudentRegistration::where('applinano', $applinano)
            ->orWhere('phoneno', $cleanTarget)
            ->first();

        $tApplino = $telecallerLead?->applino ?: ($student?->applinano ?: $applinano);
        $tPhoneno = $telecallerLead?->phoneno ?: ($student?->phoneno ?: $cleanTarget);
        $tEmpcode = $telecallerLead?->empcode ?: (auth()->user()?->usercode ?? '');

        $validationAppli = ($student?->applinano && $student->applinano !== '0')
            ? (string) $student->applinano
            : (string) $tApplino;
        $progText = strtoupper(trim((string)($student?->programlevel ?? $student?->program_name ?? '')));
        $crmIdText = strtoupper(trim((string)($student?->crmid ?? '')));
        $isPhd = str_contains($progText, 'PHD') || str_contains($progText, 'PH.D') || str_contains($progText, 'DOCTOR') || str_starts_with($crmIdText, 'PHD');

        $allowedStages = TelecallerService::getAllowedStagesForLead($validationAppli, $isPhd);
        if ($isPhd && $customStageName === 'Exam Slot Booking completed') {
            return response()->json([
                'success' => false,
                'message' => "Exam Slot Booking is not applicable for PhD students.",
            ], 422);
        }
        if (array_key_exists($customStageName, $allowedStages) && !$allowedStages[$customStageName]) {
            return response()->json([
                'success' => false,
                'message' => "Cannot select '{$customStageName}': student record was not found in the required table.",
            ], 422);
        }

        // Record telecaller stage action strictly in crm.telecaller_leads_tasks
        try {
            $taskRes = TelecallerService::logLeadTask([
                'applino' => $tApplino,
                'phoneno' => $tPhoneno,
                'empcode' => $tEmpcode,
                'stage_name' => $customStageName,
               
                               'stage_calltime' => $callTime ?: now(),
                'stage_call_duration' => $callDuration,
                'stage_remark' => $fullRemark,
                'followup_date' => $followupDate !== '' ? $followupDate : null,
                'stage_callperson' => $callPerson ?: ($student?->name ?: 'Student / Candidate'),
                'log_userid' => auth()->user()?->usercode ?? 'SYSTEM',
                'log_ipaddress' => $request->ip() ?: '127.0.0.1',

            
                ]);
        } catch (\Throwable $e) {
            \Log::warning('[LeadsController] Failed to log lead task: ' . $e->getMessage());
            $taskRes = ['success' => false, 'message' => 'Failed to log telecaller task.'];
        }

        if (!($taskRes['success'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => $taskRes['message'] ?? 'Failed to save telecaller task.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $customStageName . ' saved successfully',
            'stage_name' => $customStageName,
            'status' => $stageStatus,
            'remarks' => $fullRemark,
        ]);
    }

    /**
     * Update Lead Call Status / Disposition (recorded strictly in crm.telecaller_leads_tasks).
     */
    public function updateStatus(Request $request, string $applinano)
    {
        $request->validate([
            'status' => ['required', 'string', 'max:50'],
        ]);

        $status = $request->input('status');

        $user = auth()->user();
        $roleId = $user ? $user->getActiveRoleId() : RoleService::telecallerRoleId();
        $cleanTarget = str_replace('APP', '', $applinano);

        $student = CrmStudentRegistration::where('applinano', $applinano)
            ->orWhere('phoneno', $cleanTarget)
            ->first();

        // Strict telecaller isolation: telecaller can ONLY touch their own allocated leads
        if (RoleService::isTelecaller($roleId) && $user) {
            $empCode = $user->usercode;
            $isAllocated = TelecallerLead::where('empcode', $empCode)
                ->where(function ($q) use ($applinano, $cleanTarget, $student) {
                    $q->where('applino', $applinano)
                      ->orWhere('phoneno', $student?->phoneno ?? $cleanTarget)
                      ->orWhere('phoneno', $applinano);
                })
                ->exists();

            if (!$isAllocated) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. This student lead is not allocated to you.'
                ], 403);
            }
        }

        $telecallerLead = TelecallerLead::where('applino', $applinano)
            ->orWhere('phoneno', $cleanTarget)
            ->orWhere('phoneno', $applinano)
            ->first();

        $tApplino = $telecallerLead?->applino ?: ($student?->applinano ?: '0');
        $tPhoneno = $telecallerLead?->phoneno ?: ($student?->phoneno ?: $cleanTarget);
        $tEmpcode = $telecallerLead?->empcode ?: ($user?->usercode ?? '');

        // Record status update action strictly in crm.telecaller_leads_tasks
        try {
            $taskRes = TelecallerService::logLeadTask([
                'applino' => $tApplino,
                'phoneno' => $tPhoneno,
                'empcode' => $tEmpcode,
                'stage_name' => 'Call Status: ' . $status,
                'stage_remark' => 'Lead call status updated to ' . $status,
                'stage_callperson' => $student?->name ?: 'Student / Candidate',
                'log_userid' => $user?->usercode ?? 'SYSTEM',
                'log_ipaddress' => $request->ip() ?: '127.0.0.1',
            ]);
        } catch (\Throwable $e) {
            \Log::warning('[LeadsController] Failed to log status task: ' . $e->getMessage());
            $taskRes = ['success' => false, 'message' => 'Failed to log lead status task.'];
        }

        if (!($taskRes['success'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => $taskRes['message'] ?? 'Failed to log lead status task.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Lead status updated to ' . $status,
            'status' => $status,
        ]);
    }

    /**
     * Allocate leads to a telecaller from the Leads Incharge allocation screen.
     * Persists into crm.telecaller_leads and updates crm.leads.
     */
    public function allocate(Request $request)
    {
        @ini_set('max_execution_time', '300');
        @set_time_limit(300);
        
        @ini_set('memory_limit', '1024M');

        try {
            $isBulk = $this->isBulkContext($request);
            $allocParams = [
                'empcode' => $request->input('empcode'),
                'crmid' => auth()->user()?->usercode ?? 'SYSTEM',
                'allot_mode' => $request->input('allot_mode', 'selected'),

                
                'applino' => $request->input('applino'),
                'phoneno' => $request->input('phoneno'),
                'lead_keys' => $request->input('lead_keys', []),
                'allot_count' => $request->input('allot_count', 25),
                'allot_date' => $request->input('allot_date'),
                'stage_name' => $request->input('stage_name', 'Stage 1: Calling & Verification'),
                
               'stage_remark' => $request->input('stage_remark', 'Allocated via Leads Incharge allocation portal'),
                'log_userid' => auth()->user()?->usercode ?? 'SYSTEM',
                'log_ipaddress' => $request->ip() ?: '127.0.0.1',
            ];
            $res = $isBulk
                ? BulkTelecallerService::allocateLeads($allocParams)
                : TelecallerService::allocateLeads($allocParams);

            if ($request->wantsJson()) {
                return response()->json($res, $res['success'] ? 200 : 422);




            }

            return redirect()->back()->with($res['success'] ? 'status' : 'error', $res['message']);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('LeadsController allocate error: ' . $e->getMessage());
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Allocation failed: ' . $e->getMessage(),
                ], 500);
            }
            return redirect()->back()->with('error', 'Allocation failed: ' . $e->getMessage());
        }
    }

    /**
     * Auto-allocate leads sequentially across active telecallers in round-robin order.
     */
    public function autoAllocate(Request $request)
    {
        @ini_set('max_execution_time', '300');
        @set_time_limit(300);
       
       
         @ini_set('memory_limit', '1024M');

        try {
            $isBulk = $this->isBulkContext($request);
            $count = (int) $request->input('count', 0);
            $res = $isBulk
                ? BulkTelecallerService::autoAllocateRoundRobin(
                    $count,
                    auth()->user()?->usercode ?? 'SYSTEM',
                    $request->ip() ?: '127.0.0.1',
                    null
                )
                : TelecallerService::autoAllocateRoundRobin(
                    $count,
                    auth()->user()?->usercode ?? 'SYSTEM',
                    $request->ip() ?: '127.0.0.1',
                    null
                );

            if ($request->wantsJson() || $request->ajax()) {




                return response()->json($res, $res['success'] ? 200 : 422);
            }

            return redirect()->back()->with($res['success'] ? 'status' : 'error', $res['message']);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('LeadsController autoAllocate error: ' . $e->getMessage());
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Auto allocation failed: ' . $e->getMessage(),
                ], 500);
            }
            return redirect()->back()->with('error', 'Auto allocation failed: ' . $e->getMessage());
        }
    }

    /**
     * Automatically allocate unallocated queue leads across telecallers in ASC round-robin sequence (15s automated loop).
     */
    public function autoAllocateQueue(Request $request): \Illuminate\Http\JsonResponse
    {
        @ini_set('max_execution_time', '300');
        @set_time_limit(300);
      
                @ini_set('memory_limit', '1024M');

        try {
            $isBulk = $this->isBulkContext($request);
            $leadModel = $isBulk ? BulkLead::class : Lead::class;
            $unallocatedCount = $leadModel::where(function ($q) {
                $q->whereNull('empcode')->orWhere('empcode', '0');
            })->count();



            if ($unallocatedCount <= 0) {
                return response()->json([
                    'success' => true,
                    
                                    'allocated_count' => 0,
                    'unallocated_count' => 0,
                    'message' => 'No unallocated leads pending in queue.',
                    'metrics' => $isBulk ? BulkTelecallerService::getMetrics() : TelecallerService::getMetrics(),
                    'telecallers' => $isBulk ? BulkTelecallerService::getTelecallersWithBucketStats() : TelecallerService::getTelecallersWithBucketStats(),
                ]);
            }





            // In the 15-second background loop, allocate incoming batch (up to 100 leads per tick to keep web requests ultra-fast)
            $batchSize = (int) $request->input('batch_size', 100);
           
           
                      $countToTake = min($unallocatedCount, $batchSize);

            // Execute ASC round-robin allocation for pending unallocated leads
            $res = $isBulk
                ? BulkTelecallerService::autoAllocateRoundRobin(
                    $countToTake,
                    auth()->user()?->usercode ?? 'AUTO_15S',
                    $request->ip() ?: '127.0.0.1',
                    null
                )
                : TelecallerService::autoAllocateRoundRobin(
                    $countToTake,
                    auth()->user()?->usercode ?? 'AUTO_15S',
                    $request->ip() ?: '127.0.0.1',
                    null
                );

            $res['allocated_count'] = (int) ($res['count'] ?? 0);
            $res['unallocated_count'] = $leadModel::where(function ($q) {
                $q->whereNull('empcode')->orWhere('empcode', '0');
            })->count();
            $res['telecallers'] = $isBulk ? BulkTelecallerService::getTelecallersWithBucketStats() : TelecallerService::getTelecallersWithBucketStats();







            return response()->json($res);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('LeadsController autoAllocateQueue error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Auto queue allocation failed: ' . $e->getMessage(),
                'allocated_count' => 0,
            ], 500);
        }
    }

    /**
     * Directly log a telecaller task / note for a lead.
     */
    public function logTask(Request $request)
    {
        $res = TelecallerService::logLeadTask([
            'applino' => $request->input('applino'),
            'phoneno' => $request->input('phoneno'),
            
            'empcode' => $request->input('empcode') ?: (auth()->user()?->usercode ?? ''),
            'stage_name' => $request->input('stage_name', 'Telecaller Follow-up'),
            'stage_remark' => $request->input('stage_remark', ''),
            'followup_date' => $request->input('followup_date'),
            'stage_callperson' => $request->input('stage_callperson', ''),
            'log_userid' => auth()->user()?->usercode ?? 'SYSTEM',
            'log_ipaddress' => $request->ip() ?: '127.0.0.1',


        ]);

        return response()->json($res, $res['success'] ? 200 : 422);
    }

    // Resource API stubs
    public function create() { return view('leads::create'); }

    public function store(Request $request) { return response()->json(['success' => true]); }
    public function show($id) { return view('leads::show'); }
    public function edit($id) { return view('leads::edit'); }
    public function update(Request $request, $id) { return response()->json(['success' => true]); }

    public function applyCounsellerCoupon(Request $request, string $applinano): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'coupon_id' => ['nullable', 'integer'],
        ]);

        $user = auth()->user();
        $roleId = $user ? $user->getActiveRoleId() : RoleService::telecallerRoleId();
        $cleanTarget = str_replace('APP', '', trim($applinano));

        if (RoleService::isTelecaller($roleId) && $user) {
            $empCode = $user->usercode;
            $studentForPhone = CrmStudentRegistration::where('applinano', $cleanTarget)->first();
            $stdPhone = $studentForPhone?->phoneno;

            $isAllocated = TelecallerLead::where('empcode', $empCode)
                ->where(function ($q) use ($applinano, $cleanTarget, $stdPhone) {
                    $q->where('applino', $applinano)
                      ->orWhere('applino', $cleanTarget)
                      ->orWhere('phoneno', $cleanTarget);
                    if (!empty($stdPhone)) {
                        $q->orWhere('phoneno', $stdPhone);
                    }
                })
                ->exists();

            if (!$isAllocated) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. This student lead is not allocated to you.',
                ], 403);
            }
        }

        $couponId = $request->filled('coupon_id') ? (int) $request->input('coupon_id') : null;
        $counsellerId = (string) ($user?->usercode ?? 'SYSTEM');
        $res = \Modules\Finance\Services\CouponService::assignCounsellerCouponToStudent(
            $cleanTarget,
            $couponId,
            $counsellerId,
            $request->ip() ?: '127.0.0.1'
        );

        return response()->json($res, $res['success'] ? 200 : 422);
    }

    /**
     * Remove an assigned Counseller Coupon from an unpaid student.
     */
    public function removeCounsellerCoupon(Request $request, string $applinano): \Illuminate\Http\JsonResponse
    {
        $user = auth()->user();
        $roleId = $user ? $user->getActiveRoleId() : RoleService::telecallerRoleId();
        $cleanTarget = str_replace('APP', '', trim($applinano));

        if (RoleService::isTelecaller($roleId) && $user) {
            $empCode = $user->usercode;
            $studentForPhone = CrmStudentRegistration::where('applinano', $cleanTarget)->first();
            $stdPhone = $studentForPhone?->phoneno;

            $isAllocated = TelecallerLead::where('empcode', $empCode)
                ->where(function ($q) use ($applinano, $cleanTarget, $stdPhone) {
                    $q->where('applino', $applinano)
                      ->orWhere('applino', $cleanTarget)
                      ->orWhere('phoneno', $cleanTarget);
                    if (!empty($stdPhone)) {
                        $q->orWhere('phoneno', $stdPhone);
                    }
                })
                ->exists();

            if (!$isAllocated) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. This student lead is not allocated to you.',
                ], 403);
            }
        }

        $res = \Modules\Finance\Services\CouponService::removeCounsellerCouponFromStudent($cleanTarget);
        return response()->json($res, $res['success'] ? 200 : 422);
    }

    /**
     * Fetch previous telecaller task history from crm.telecaller_leads_tasks for a lead.
     */
    public function taskHistory(Request $request, string $applinano): \Illuminate\Http\JsonResponse
    {
        $cleanAppli = trim(str_replace('APP', '', $applinano));

        $phone = trim((string) $request->query('phone', ''));
        $user = auth()->user();
        $roleId = $user ? $user->getActiveRoleId() : null;

        if (RoleService::isTelecaller($roleId) && $user) {
            $empCode = $user->usercode;
            $isAllocated = TelecallerLead::where('empcode', $empCode)
                ->where(function ($q) use ($cleanAppli, $phone) {
                    if ($cleanAppli !== '' && $cleanAppli !== '0') {
                        $q->where('applino', $cleanAppli)->orWhere('phoneno', $cleanAppli);
                    }
                    if ($phone !== '' && $phone !== '0') {
                        $q->orWhere('phoneno', $phone);
                    }
                })
                ->exists();

            if (!$isAllocated) {
                return response()->json([
                    'success' => false,
                    'history' => [],
                    'message' => 'Unauthorized.',
                ], 403);
            }
        }

        $query = TelecallerLeadTask::query();
        $hasFilter = false;
        $query->where(function ($q) use ($cleanAppli, $phone, &$hasFilter) {
            if ($phone !== '' && $phone !== '0') {
                $q->orWhere('phoneno', $phone);
                $hasFilter = true;
            }
            if ($cleanAppli !== '' && $cleanAppli !== '0') {
                $q->orWhere('applino', $cleanAppli);
                if (!$phone) {
                    $q->orWhere('phoneno', $cleanAppli);
                }
                $hasFilter = true;
            }
        });

        if (!$hasFilter) {
            return response()->json(['success' => true, 'history' => []]);
        }

        $tasks = $query->orderBy('leadtaskid', 'desc')
            ->limit(25)
            ->get([
                'leadtaskid',
                'stage_name',
                'stage_calltime',
                'stage_call_duration',
                'stage_callperson',
                'stage_remark',
                'empcode',
                'log_timestamp',
            ])
            ->map(function ($t) {
                $callTime = $t->stage_calltime
                    ? $t->stage_calltime->format('d-m-Y h:i A')
                    : ($t->log_timestamp ? $t->log_timestamp->format('d-m-Y h:i A') : '');

                return [
                    'id' => $t->leadtaskid,
                    'stage_name' => $t->stage_name ?: 'Telecaller Stage',
                    'stage_calltime' => $callTime,
                    'stage_call_duration' => $t->stage_call_duration ?: '-',
                    'stage_callperson' => $t->stage_callperson ?: '-',
                    'stage_remark' => $t->stage_remark ?: '',
                    'empcode' => $t->empcode ?: '',
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'history' => $tasks,
        ]);
    }

    /**
     * Download sample Excel/CSV template with a single Mobile Number column.
     */
    public function downloadSample()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="leads_sample_template.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Mobile Number']);
            $samples = ['9848881423', '9848556993', '9848482805', '9848389668', '9848179887', '9440151948', '9912996788'];
            foreach ($samples as $phone) {
                fputcsv($handle, [$phone]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Handle bulk upload of Excel/CSV file containing only a mobile numbers column.
     * Validates, cleans, deduplicates, and bulk inserts into crm.leads.
     */
    public function uploadExcel(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'leads_file' => 'required|file|max:20480',
        ], [
            'leads_file.required' => 'Please select an Excel (.xlsx, .xls) or CSV file to upload.',
            'leads_file.file' => 'The uploaded file is not valid.',
            'leads_file.max' => 'The file size cannot exceed 20MB.',
        ]);

        if ($validator->fails()) {
            $msg = $validator->errors()->first();
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->route('leads.upload', ['tab' => 'upload'])
                ->withErrors($validator)
                ->with('upload_error', $msg);
        }

        $file = $request->file('leads_file');
        $ext = strtolower($file->getClientOriginalExtension());

        if (!in_array($ext, ['csv', 'txt', 'xlsx', 'xls'])) {
            $msg = 'Invalid file type. Please upload an Excel (.xlsx, .xls) or CSV file.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->route('leads.upload', ['tab' => 'upload'])
                ->with('upload_error', $msg);
        }

        $parsedPhones = $this->parsePhonesFromFile($file->getRealPath(), $ext);

        if (empty($parsedPhones)) {
            $msg = 'No valid 10-digit mobile numbers found in the uploaded file. Please ensure mobile numbers start with 6, 7, 8, or 9.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->route('leads.upload', ['tab' => 'upload'])
                ->with('upload_error', $msg);
        }

        $totalFound = count($parsedPhones);
        
               $uniquePhonesInFile = array_values(array_unique($parsedPhones));
        $internalDuplicates = $totalFound - count($uniquePhonesInFile);

        BulkLead::ensureTableExists();

        // Query existing phone numbers in crm.bulkleads in chunks (bulk uploads go ONLY to crm.bulkleads)
        $existingPhones = [];
        foreach (array_chunk($uniquePhonesInFile, 1000) as $chunk) {
            $found = BulkLead::whereIn('phoneno', array_map('intval', $chunk))
                ->pluck('phoneno')
                ->map(fn($p) => (string) $p)
                ->toArray();




            $existingPhones = array_merge($existingPhones, $found);
        }
        $existingMap = array_flip($existingPhones);

        $newPhones = [];
        $dbDuplicates = 0;
        foreach ($uniquePhonesInFile as $phone) {
            if (isset($existingMap[$phone])) {
                $dbDuplicates++;
            } else {
                $newPhones[] = $phone;
            }
        }

        $insertedCount = 0;
        $currentUser = Auth::user();
        $userCode = $currentUser?->usercode ?? 'SYSTEM';
        $ip = $request->ip() ?? '127.0.0.1';
        $now = now();
        $today = $now->toDateString();

        if (!empty($newPhones)) {
            $recordsToInsert = [];
            foreach ($newPhones as $phone) {
                $recordsToInsert[] = [
                    'phoneno' => (int) $phone,
                    'phnostatus' => 'New Lead',
                    'enquirydate' => $today,
                    'empcode' => '0',
                    'applino' => null,
                    'allocated_at' => null,
                    'log_userid' => $userCode,
                    'log_ipaddress' => $ip,
                    'log_timestamp' => $now,
                ];
           
                         }

            foreach (array_chunk($recordsToInsert, 500) as $chunk) {
                BulkLead::insertOrIgnore($chunk);
                $insertedCount += count($chunk);
            }
        }



        $totalDuplicates = ($dbDuplicates + $internalDuplicates);
        $summary = [
            'total_rows' => $totalFound,
            'inserted_count' => $insertedCount,
            'db_duplicates' => $dbDuplicates,
            'internal_duplicates' => $internalDuplicates,
            'total_duplicates' => $totalDuplicates,
        ];

        $fileSizeStr = round($file->getSize() / 1024, 1) . ' KB';
        $uploadedAtFormatted = now()->format('d M Y, h:i A');

        // 1. Record file upload in dedicated crm.leads_upload database table
        $uploadId = null;
        try {
            $dbUpload = \Modules\Leads\Models\LeadsUpload::create([
                'file_name' => $file->getClientOriginalName(),
                'file_size' => $fileSizeStr,
                'total_records' => $totalFound,
                'new_leads_added' => $insertedCount,
                'duplicates_skipped' => $totalDuplicates,
                'upload_status' => 'Completed',
                'uploaded_by' => $userCode,
                'upload_date_time' => now(),
            ]);
            $uploadId = $dbUpload?->id;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('[LeadsUpload] DB insertion failed: ' . $e->getMessage());
        }

        $fileRecord = [
            'id' => $uploadId ? (string) $uploadId : ('up_' . time()),
            'file_name' => $file->getClientOriginalName(),
            'filename' => $file->getClientOriginalName(),
            'file_size' => $fileSizeStr,
            'filesize' => $fileSizeStr,
            'total_records' => $totalFound,
            'new_leads_added' => $insertedCount,
            'inserted_count' => $insertedCount,
            'duplicates_skipped' => $totalDuplicates,
            'duplicates_count' => $totalDuplicates,
            'upload_status' => 'Completed',
            'status' => 'Completed',
            'uploaded_by' => $userCode,
            'upload_date_time' => $uploadedAtFormatted,
            'uploaded_at' => $uploadedAtFormatted,
        ];

        // 2. Secondary backup in JSON history
        try {
            $historyPath = storage_path('app/leads_uploads_history.json');
            $history = [];
            if (file_exists($historyPath)) {
                $raw = @json_decode(file_get_contents($historyPath), true);
                if (is_array($raw)) $history = $raw;
            }
            array_unshift($history, $fileRecord);
            $history = array_slice($history, 0, 50);
            
            
                       @file_put_contents($historyPath, json_encode($history, JSON_PRETTY_PRINT));
        } catch (\Throwable $e) {}

        $successMessage = "File '{$file->getClientOriginalName()}' uploaded successfully! {$insertedCount} new leads were added to crm.bulkleads.";

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([



                'success' => true,
                'message' => $successMessage,
                'summary' => $summary,
                'file_record' => $fileRecord,
            ]);
        }

        return redirect()->route('leads.upload', ['tab' => 'upload'])
            ->with('upload_status', 'success')
            ->with('upload_filename', $file->getClientOriginalName())
            ->with('upload_summary', $summary)
            ->with('upload_success', $successMessage);
    }

    /**
     * Parse 10-digit mobile numbers from CSV, TXT, or XLSX file.
     */
    protected function parsePhonesFromFile(string $filePath, string $ext): array
    {
        $phones = [];
        $ext = strtolower($ext);

        if ($ext === 'csv' || $ext === 'txt') {
            if (($handle = fopen($filePath, 'r')) !== false) {
                while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                    if (empty($row)) continue;
                    foreach ($row as $colVal) {
                        $cleaned = $this->cleanPhoneNumber((string) $colVal);
                        if ($cleaned) {
                            $phones[] = $cleaned;
                            break;
                        }
                    }
                }
                fclose($handle);
            }
        } elseif ($ext === 'xlsx') {
            $zip = new \ZipArchive();
            if ($zip->open($filePath) === true) {
                $sharedStrings = [];
                if (($xmlIndex = $zip->locateName('xl/sharedStrings.xml')) !== false) {
                    $xmlData = $zip->getFromIndex($xmlIndex);
                    $sxml = simplexml_load_string($xmlData);
                    if ($sxml && isset($sxml->si)) {
                        foreach ($sxml->si as $si) {
                            if (isset($si->t)) {
                                $sharedStrings[] = (string) $si->t;
                            } elseif (isset($si->r)) {
                                $fullText = '';
                                foreach ($si->r as $r) {
                                    $fullText .= (string) ($r->t ?? '');
                                }
                                $sharedStrings[] = $fullText;
                            } else {
                                $sharedStrings[] = strip_tags($si->asXML());
                            }
                        }
                    }
                }

                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $stat = $zip->statIndex($i);
                    if (preg_match('#xl/worksheets/sheet\d+\.xml#i', $stat['name'])) {
                        $sheetData = $zip->getFromIndex($i);
                        $sheetXml = simplexml_load_string($sheetData);
                        if ($sheetXml && isset($sheetXml->sheetData->row)) {
                            foreach ($sheetXml->sheetData->row as $row) {
                                foreach ($row->c as $cell) {
                                    $type = (string) ($cell['t'] ?? '');
                                    $val = (string) ($cell->v ?? '');
                                    if ($type === 's' && isset($sharedStrings[(int) $val])) {
                                        $val = $sharedStrings[(int) $val];
                                    } elseif ($type === 'inlineStr' && isset($cell->is)) {
                                        $val = strip_tags($cell->is->asXML());
                                    }
                                    $cleaned = $this->cleanPhoneNumber($val);
                                    if ($cleaned) {
                                        $phones[] = $cleaned;
                                        break;
                                    }
                                }
                            }
                        }
                        break;
                    }
                }
                $zip->close();
            }
        }

        if (empty($phones) && file_exists($filePath)) {
            $content = @file_get_contents($filePath);
            if (!empty($content)) {
                if (preg_match_all('/\b([6-9]\d{9})\b/', $content, $matches)) {
                    foreach ($matches[1] as $candidate) {
                        $cleaned = $this->cleanPhoneNumber($candidate);
                        if ($cleaned) {
                            $phones[] = $cleaned;
                        }
                    }
                }
            }
        }

        return $phones;
    }

    /**
     * Clean and validate a single phone number candidate.
     */
    protected function cleanPhoneNumber(?string $raw): ?string
    {
        if ($raw === null) return null;
        $str = trim($raw);
        if ($str === '') return null;

        $lower = strtolower($str);
        if (in_array($lower, ['mobile', 'phone', 'contact', 'mobile number', 'phone number', 'phoneno', 'mobile_no', 'phone_no', 'cell', 'mobile_number', 'contact_number'])) {
            return null;
        }

        if (stripos($str, 'E+') !== false || stripos($str, '.') !== false) {
            $num = (float) $str;
            if ($num > 0) {
                $str = sprintf('%.0f', $num);
            }
        }

        $digits = preg_replace('/\D/', '', $str);

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if (strlen($digits) === 10 && in_array($digits[0], ['6', '7', '8', '9'])) {
            return $digits;
        }

        return null;
    }

    /**
     * Download Leads Directory Report as Excel (CSV) or PDF.
     * Supports filtering by: all, allocated, unallocated.
     */
    public function downloadReport(Request $request)
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $format = strtolower((string) $request->input('format', 'excel'));
        $statuses = (array) $request->input('status', ['all']);

        // Flatten any array or comma-separated status strings
        $selectedStatuses = [];
        foreach ($statuses as $s) {
            foreach (explode(',', (string) $s) as $sub) {
                $sub = trim(strtolower($sub));
                if ($sub !== '') {
                    $selectedStatuses[] = $sub;
                }
            }
        }

        $isAll = empty($selectedStatuses) 
            || in_array('all', $selectedStatuses, true) 
            || (in_array('allocated', $selectedStatuses, true) && in_array('unallocated', $selectedStatuses, true));
        
        
                  $onlyAllocated = !$isAll && in_array('allocated', $selectedStatuses, true);
        $onlyUnallocated = !$isAll && in_array('unallocated', $selectedStatuses, true);

        $isBulk = $this->isBulkContext($request);
        $leadModel = $isBulk ? BulkLead::class : Lead::class;
        $query = $leadModel::query();

        if ($onlyAllocated) {
            $query->whereNotNull('empcode')->where('empcode', '<>', '0');



        } elseif ($onlyUnallocated) {
            $query->where(function ($q) {
                $q->whereNull('empcode')->orWhere('empcode', '0');
            });
        }

        // Fetch telecaller names from employees table directly without full table scan
        $employeeMap = [];
        try {
            $employeeMap = \App\Models\Employee::pluck('full_name', 'emp_code')->all();
        } catch (\Throwable $e) {}

        $statusSlug = $onlyAllocated ? 'allocated' : ($onlyUnallocated ? 'unallocated' : 'all');
        $statusLabel = $onlyAllocated ? 'Allocated Leads' : ($onlyUnallocated ? 'Not Allocated Leads' : 'All Leads');
        $dateStr = date('Y-m-d_His');

        if ($format === 'pdf') {
            $totalCount = (clone $query)->count();
            // DomPDF renders up to 300 rows reliably without hitting memory limits
            $pdfLeads = (clone $query)->orderBy('log_timestamp', 'desc')->limit(300)->get();
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('leads::reports.leads_pdf', [
                'leads' => $pdfLeads,
                'employeeMap' => $employeeMap,
                'statusLabel' => $statusLabel,
                'totalCount' => $totalCount,
                'generatedAt' => date('d-M-Y H:i:s'),
            ])->setPaper('a4', 'landscape');

            return $pdf->download("leads_{$statusSlug}_{$dateStr}.pdf");
        }

        // Default: Excel (.csv stream with UTF-8 BOM for Microsoft Excel) via cursor for 0-memory footprint
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"leads_{$statusSlug}_{$dateStr}.csv\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($query, $employeeMap) {
            $handle = fopen('php://output', 'w');
            // Write UTF-8 BOM so Excel opens it with proper encoding
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'S.No',
                'Phone Number',
                'Upload / Enquiry Timestamp',
                'Emp Code',
                'Telecaller Name',
                'Allocated Timestamp',
                'Status',
            ]);

            $sno = 1;
            foreach ($query->orderBy('log_timestamp', 'desc')->cursor() as $lead) {
                $isAlloc = !empty($lead->empcode) && (string) $lead->empcode !== '0';
                $empCodeStr = $isAlloc ? (string) $lead->empcode : '0';
                $telecallerName = $isAlloc ? ($employeeMap[$lead->empcode] ?? $lead->empcode) : 'Unallocated';
                $ts = !empty($lead->log_timestamp)
                    ? ($lead->log_timestamp instanceof \DateTimeInterface ? $lead->log_timestamp->format('Y-m-d H:i:s') : (string) $lead->log_timestamp)
                    : (!empty($lead->enquirydate) ? (string) $lead->enquirydate : '-');
                $allocTs = $isAlloc && !empty($lead->allocated_at)
                    ? ($lead->allocated_at instanceof \DateTimeInterface ? $lead->allocated_at->format('Y-m-d H:i:s') : (string) $lead->allocated_at)
                    : ($isAlloc ? '-' : '0');
                $statusStr = $isAlloc ? 'Allocated' : 'Not Allocated';

                fputcsv($handle, [
                    $sno++,
                    (string) $lead->phoneno,
                    $ts,
                    $empCodeStr,
                    $telecallerName,
                    $allocTs,
                    $statusStr,
                ]);
            }

            fclose($handle);
        };

       
        return response()->stream($callback, 200, $headers);
    }

    /**
     * Display per-counsellor lead allocation and stage completion summary (/leads/leadsdetails).
     */
    public function leadsDetails(Request $request): View
    {
        $user = Auth::user();
       
               $roleId = $user ? (int) $user->getActiveRoleId() : (int) RoleService::telecallerRoleId();
        $roleName = $user ? $user->role_label : 'Tele Caller';
        $search = trim((string) $request->input('q', ''));
        $isBulk = $this->isBulkContext($request, $roleId);
        $routePrefix = $isBulk ? 'bulkleads' : 'leads';

        $summary = $isBulk
            ? BulkTelecallerService::getCounsellorStageSummary($roleId, $search)
            : TelecallerService::getCounsellorStageSummary($roleId, $search);

        return view('leads::leadsdetails', [
            'user'        => $user,
            'roleId'      => $roleId,
            'roleName'    => $roleName,
            'isBulk'      => $isBulk,
            'routePrefix' => $routePrefix,
            'roleMenus'   => MenuAccessRole::forRole($roleId),
            'search'      => $search,
            'counsellors' => $summary['rows'],
            'totals'      => $summary['totals'],
        ]);
    }




    /**
     * Return JSON drilldown list of students/leads & counsellor-filled details for a specific metric & mode.
     */
    public function leadsDetailsItems(Request $request, string $empcode): \Illuminate\Http\JsonResponse
    {
        $user = Auth::user();
        $roleId = $user ? (int) $user->getActiveRoleId() : (int) RoleService::telecallerRoleId();
        $metric = trim((string) $request->query('metric', 'allocated'));
        $mode = trim((string) $request->query('mode', 'completed'));

        $allowedMetrics = ['allocated', 'registration', 'pers', 'acad', 'docs', 'fee', 'exam_slot', 'coupons_used'];
        if (!in_array($metric, $allowedMetrics, true)) {
            $metric = 'allocated';
        }
        if (!in_array($mode, ['completed', 'contacted'], true)) {
           
        
                  $mode = 'completed';
        }

        $isBulk = $this->isBulkContext($request, $roleId);
        $items = $isBulk
            ? BulkTelecallerService::getCounsellorMetricDetails($empcode, $metric, $roleId, $mode)
            : TelecallerService::getCounsellorMetricDetails($empcode, $metric, $roleId, $mode);

        return response()->json([
            'success' => true,



            'empcode' => $empcode,
            'metric'  => $metric,
            'mode'    => $mode,
            'count'   => count($items),
            'items'   => $items,
        ]);
    }

    /**
     * Export the drilldown modal list (completed or counsellor-contacted) to CSV.
     */
    public function exportLeadsDetailsItems(Request $request, string $empcode)
    {
        $user = Auth::user();
        $roleId = $user ? (int) $user->getActiveRoleId() : (int) RoleService::telecallerRoleId();
        $metric = trim((string) $request->query('metric', 'allocated'));
        $mode = trim((string) $request->query('mode', 'completed'));

        $allowedMetrics = ['allocated', 'registration', 'pers', 'acad', 'docs', 'fee', 'exam_slot', 'coupons_used'];
        if (!in_array($metric, $allowedMetrics, true)) {
            $metric = 'allocated';
        }
        if (!in_array($mode, ['completed', 'contacted'], true)) {
           
                  
        $mode = 'completed';
        }

        $isBulk = $this->isBulkContext($request, $roleId);
        $items = $isBulk
            ? BulkTelecallerService::getCounsellorMetricDetails($empcode, $metric, $roleId, $mode)
            : TelecallerService::getCounsellorMetricDetails($empcode, $metric, $roleId, $mode);
        $fileName = 'Counsellor_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $empcode) . "_{$metric}_{$mode}_" . date('Y-m-d_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        return response()->stream(function () use ($items, $metric) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            $secondColTitle = ($metric === 'allocated') ? 'Allocated Time' : 'Student Name';
            fputcsv($handle, [
                'S.No',
                $secondColTitle,
                'Reg Number',
                'VSAT ID',
                'Mobile Number',
                'Program',
                'Coupon',
                'Stage Name',
                'Call Person',
                'Call Time',
                'Call Duration',
                'Counsellor Remark',
                'Logged At',
                'All Counsellor Logs',
            ]);

            $sno = 1;
            foreach ($items as $item) {
                $c = $item['counsellor'] ?? [];
                $allLogs = array_map(function ($t) {
                    return '[' . ($t['logged_at'] ?? '-') . '] ' . ($t['stage_name'] ?? '-') . ' | ' . ($t['call_person'] ?? '-') . ' | ' . ($t['remark'] ?? '-');
                }, $item['counsellor_tasks'] ?? []);

                $secondColVal = ($metric === 'allocated') ? ($item['allocated_at'] ?? '-') : ($item['name'] ?? '-');
                fputcsv($handle, [
                    $sno++,
                    $secondColVal,
                    $item['reg_no'] ?? '-',
                    $item['vsat_id'] ?? '-',
                    $item['mobile'] ?? '-',
                    $item['program'] ?? '-',
                    $item['coupon'] ?? '-',
                    $c['stage_name'] ?? '-',
                    $c['call_person'] ?? '-',
                    $c['call_time'] ?? '-',
                    $c['call_duration'] ?? '-',
                    $c['remark'] ?? '-',
                    $c['logged_at'] ?? '-',
                    implode(' || ', $allLogs),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Export per-counsellor lead allocation and stage completion summary to CSV.
     */
    public function exportLeadsDetails(Request $request)




    {
        
   
            $user = Auth::user();
        $roleId = $user ? (int) $user->getActiveRoleId() : (int) RoleService::telecallerRoleId();
        $search = trim((string) $request->input('q', ''));
        $isBulk = $this->isBulkContext($request, $roleId);

        $summary = $isBulk
            ? BulkTelecallerService::getCounsellorStageSummary($roleId, $search)
            : TelecallerService::getCounsellorStageSummary($roleId, $search);
        $fileName = 'Counsellor_Leads_Details_' . date('Y-m-d_His') . '.csv';

        $headers = [



            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        return response()->stream(function () use ($summary) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

                       fputcsv($handle, [
                'S.No',
                'Counsellor Name',
                'Emp Code',
                'Allocated Time',
                'Leads Allocated',
                'Registration',
                'Pers',
                'Acad',

                'Docs',
                'Fee',
                'Exam Slot',
                'Coupons Used',
            ]);

            $sno = 1;
            foreach ($summary['rows'] as $row) {
                    fputcsv($handle, [
                    $sno++,
                    $row['full_name'],
                    $row['emp_code'],
                    $row['latest_allocated_at'] ?? '-',
                    $row['leads_allocated'],
                    $row['registration'],
                    $row['pers'],
                    $row['acad'],

                    $row['docs'],
                    $row['fee'],
                    $row['exam_slot'],
                    $row['coupons_used'],
                ]);
            }

            $t = $summary['totals'];
           fputcsv($handle, [
                '',
                'TOTAL (' . $t['counsellors'] . ' Counsellors)',
                '',
                '',
                $t['leads_allocated'],
                $t['registration'],
                $t['pers'],
                $t['acad'],
                $t['docs'],
                $t['fee'],
                $t['exam_slot'],
                $t['coupons_used'],
            ]);

            fclose($handle);
        }, 200, $headers);
    }

   
   
    public function destroy($id) { return response()->json(['success' => true]); }

    private function ensureBulkAttendanceTable(): void
    {
        try {
            DB::statement('CREATE SCHEMA IF NOT EXISTS crm');
            DB::statement("
                CREATE TABLE IF NOT EXISTS crm.bulk_counsellor_attendance (
                    id SERIAL PRIMARY KEY,
                    attendance_date DATE NOT NULL,
                    emp_code VARCHAR(50) NOT NULL,
                    emp_name VARCHAR(150),
                    is_present BOOLEAN NOT NULL DEFAULT true,
                    leads_allocated_count INTEGER NOT NULL DEFAULT 0,
                    marked_by VARCHAR(50),
                    marked_ip VARCHAR(50),
                    marked_at TIMESTAMP DEFAULT NOW(),
                    CONSTRAINT uq_bulk_counsellor_att_date_emp UNIQUE (attendance_date, emp_code)
                )
            ");
        } catch (\Throwable $e) {}
    }

    /**
     * Display Bulk Counsellor Attendance page (/bulkleads/attendance).
     */
    public function bulkAttendance(Request $request): View
    {
        $this->ensureBulkAttendanceTable();
        BulkLead::ensureTableExists();

        $user = Auth::user();
        $roleId = $user ? (int) $user->getActiveRoleId() : 6;
        $selectedDate = now()->toDateString();

        $counsellors = BulkTelecallerService::getTelecallers()
            ->sortBy('emp_code', SORT_NATURAL)
            ->values();

        $todayAttendance = BulkCounsellorAttendance::whereDate('attendance_date', $selectedDate)
            ->get()
            ->keyBy('emp_code');

        $bulkCounts = [];
        try {
            $bulkCounts = BulkLead::whereIn('empcode', $counsellors->pluck('emp_code')->all())
                ->pluck('empcode')
                ->countBy()
                ->all();
        } catch (\Throwable $e) {}

        $unallocatedBulkCount = 0;
        try {
            $unallocatedBulkCount = BulkLead::unallocated()->count();
        } catch (\Throwable $e) {}

        $recentHistory = collect();
        try {
            $recentHistory = BulkCounsellorAttendance::orderByDesc('attendance_date')
                ->orderByDesc('marked_at')
                ->limit(30)
                ->get();
        } catch (\Throwable $e) {}

        $roleMenus = MenuAccessRole::forRole($roleId);

        return view('leads::bulk-attendance', compact(
            'user',
            'roleId',
            'roleMenus',
            'selectedDate',
            'counsellors',
            'todayAttendance',
            'bulkCounts',
            'unallocatedBulkCount',
            'recentHistory'
        ));
    }

    /**
     * Save Bulk Counsellor attendance and allocate 100 bulk leads to each present counsellor.
     */
    public function saveBulkAttendance(Request $request): \Illuminate\Http\JsonResponse
    {
        $this->ensureBulkAttendanceTable();




        BulkLead::ensureTableExists();

        $date = now()->toDateString();

        $rawPerCounsellor = $request->input('per_counsellor_count', 100);
        if (is_string($rawPerCounsellor)) {
            $rawPerCounsellor = trim($rawPerCounsellor);
        }
        if ($rawPerCounsellor === '' || $rawPerCounsellor === null || !ctype_digit((string) $rawPerCounsellor) || (int) $rawPerCounsellor < 1 || (int) $rawPerCounsellor > 1000) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter a valid number of leads (1 to 1000) per counsellor.',
            ], 422);
        }
        $requestedPerCounsellor = (int) $rawPerCounsellor;

        $presentCodes = array_map(
            fn ($c) => trim((string) $c),
           
                       (array) $request->input('present_codes', [])
        );

        $counsellors = BulkTelecallerService::getTelecallers()
            ->sortBy('emp_code', SORT_NATURAL)
            ->values();


        if ($counsellors->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No active Bulk Counsellors (Role 8) found.',
           
                        ], 422);
        }

        $existingRows = BulkCounsellorAttendance::whereDate('attendance_date', $date)
            ->get()
            ->keyBy('emp_code');





        // Determine newly marked present counsellors (not yet locked today)
        $newlyPresentCodes = [];
        foreach ($counsellors as $c) {
            $empCode = trim((string) $c->emp_code);
            if ($existingRows->has($empCode)) {
                continue;
            }
            if (in_array($empCode, $presentCodes, true)) {
                $newlyPresentCodes[] = $empCode;
            }
        }

        // Compute fair-split targets: if available unallocated bulk leads < (present * requested),
        // split available leads evenly across present counsellors (e.g. 620 / 6 => 104, 104, 103, 103, 103, 103).
        $newlyPresentCount = count($newlyPresentCodes);
        $unallocatedAvailable = BulkLead::unallocated()->count();
        $totalRequested = $newlyPresentCount * $requestedPerCounsellor;
        $wasSplitEvenly = false;
        $perCounsellorTargets = [];

        if ($newlyPresentCount > 0) {
            if ($unallocatedAvailable >= $totalRequested) {
                foreach ($newlyPresentCodes as $code) {
                    $perCounsellorTargets[$code] = $requestedPerCounsellor;
                }
            } else {
                $wasSplitEvenly = true;
                $base = intdiv($unallocatedAvailable, $newlyPresentCount);
                $remainder = $unallocatedAvailable % $newlyPresentCount;
                foreach ($newlyPresentCodes as $idx => $code) {
                    $perCounsellorTargets[$code] = $base + ($idx < $remainder ? 1 : 0);
                }
            }
        }

        $userCode = Auth::user()?->usercode ?? 'SYSTEM';
        $ip = $request->ip() ?: '127.0.0.1';
        $now = now();

        $presentCount = 0;
        $totalAllocatedNow = 0;
        $markedNowCount = 0;
        $skippedLockedCount = 0;
        $details = [];

        foreach ($counsellors as $c) {
            $empCode = trim((string) $c->emp_code);
            $empName = trim((string) ($c->full_name ?? $empCode));

            // DEO can only mark a person once per day
            if ($existingRows->has($empCode)) {
                $existing = $existingRows->get($empCode);
                if (!empty($existing->is_present)) {
                    $presentCount++;
                }
                $skippedLockedCount++;
                continue;
            }

            $isPresent = in_array($empCode, $presentCodes, true);
            if ($isPresent) {
                $presentCount++;
            }

           $allocatedNow = 0;
            $targetCount = $isPresent ? (int) ($perCounsellorTargets[$empCode] ?? 0) : 0;
            if ($isPresent && $targetCount > 0) {
                $allocRes = BulkTelecallerService::allocateLeads([
                    'empcode' => $empCode,
                    'allot_mode' => 'custom',
                    'allot_count' => $targetCount,
                    'stage_name' => 'Stage 1: Calling & Verification',
                    
                    
               'stage_remark' => "Auto-allocated {$targetCount} bulk leads on attendance ({$date})",
                    'log_userid' => $userCode,
                    'log_ipaddress' => $ip,
                ]);

                if (!empty($allocRes['success'])) {
                    $allocatedNow = (int) ($allocRes['count'] ?? 0);



                    $totalAllocatedNow += $allocatedNow;
            
                    }
            }

            BulkCounsellorAttendance::create([
                'attendance_date' => $date,
                'emp_code' => $empCode,
                'emp_name' => $empName,

                'is_present' => $isPresent,
                'leads_allocated_count' => $allocatedNow,
                'marked_by' => $userCode,
                'marked_ip' => $ip,
                'marked_at' => $now,
            ]);
            $markedNowCount++;

            $details[] = [
                'emp_code' => $empCode,
                'is_present' => $isPresent,
                'allocated_now' => $allocatedNow,
                'leads_allocated_count' => $allocatedNow,
            ];
        }

        if ($markedNowCount === 0 && $skippedLockedCount > 0) {
            return response()->json([
                'success' => false,
                'message' => "Attendance for today ({$date}) is already marked and locked for all counsellors.",
            ], 422);
        }

        $remainingUnallocated = BulkLead::unallocated()->count();
        $summaryMessage = $wasSplitEvenly && $newlyPresentCount > 0
            ? "Attendance marked for {$markedNowCount} counsellor(s) on {$date}: {$totalAllocatedNow} bulk leads split evenly across {$newlyPresentCount} present counsellor(s) (requested {$requestedPerCounsellor}/each, available {$unallocatedAvailable})."
            : "Attendance marked for {$markedNowCount} counsellor(s) on {$date}: {$totalAllocatedNow} bulk leads allocated ({$requestedPerCounsellor} per present counsellor).";

        return response()->json([
            'success' => true,
            'date' => $date,
            'present_count' => $presentCount,
            'requested_per_counsellor' => $requestedPerCounsellor,
            'was_split_evenly' => $wasSplitEvenly,
            'total_allocated_now' => $totalAllocatedNow,
            'unallocated_remaining' => $remainingUnallocated,
            'details' => $details,
           
                   'message' => $summaryMessage,
        ]);
    }

    /**
     * Display date-wise follow-ups and total student call history for the logged-in counsellor.
     */
    public function followupsHistory(Request $request): View
    {
        $user = Auth::user();
        $roleId = $user ? (int) $user->getActiveRoleId() : (int) RoleService::telecallerRoleId();
        $roleName = $user ? $user->role_label : 'Counsellor';
        $isBulk = $this->isBulkContext($request, $roleId);
        $routePrefix = $isBulk ? 'bulkleads' : 'leads';

        $empCode = trim((string) ($user?->usercode ?? ''));
        $selectedDate = trim((string) $request->query('date', ''));
        $mode = trim((string) $request->query('mode', 'all'));
        $search = trim((string) $request->query('q', ''));
        $today = now()->toDateString();

        $baseQuery = TelecallerLeadTask::query()
            ->when($empCode !== '', fn ($q) => $q->where('empcode', $empCode));

        $totalHistoryCount = (clone $baseQuery)->count();
        $uniqueStudentsCount = (clone $baseQuery)->distinct('phoneno')->count('phoneno');
        $todayFollowupsCount = (clone $baseQuery)->whereDate('followup_date', $today)->count();
        $upcomingFollowupsCount = (clone $baseQuery)->whereDate('followup_date', '>', $today)->count();

        $dateCounts = (clone $baseQuery)
            ->whereNotNull('followup_date')
            ->orderBy('followup_date', 'asc')
            ->pluck('followup_date')
            ->map(fn ($d) => \Carbon\Carbon::parse($d)->toDateString())
            ->countBy()
            ->all();

        $tasksQuery = (clone $baseQuery)
            ->when($selectedDate !== '', fn ($q) => $q->whereDate('followup_date', $selectedDate))
            ->when($selectedDate === '' && $mode === 'today', fn ($q) => $q->whereDate('followup_date', $today))
            ->when($selectedDate === '' && $mode === 'upcoming', fn ($q) => $q->whereDate('followup_date', '>=', $today))
            ->when($selectedDate === '' && $mode === 'scheduled', fn ($q) => $q->whereNotNull('followup_date'))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('phoneno', 'like', "%{$search}%")
                        ->orWhere('applino', 'like', "%{$search}%")
                        ->orWhere('stage_remark', 'ilike', "%{$search}%")
                        ->orWhere('stage_name', 'ilike', "%{$search}%");
                });
            })
            ->orderByRaw('followup_date IS NULL ASC')
            ->orderBy('followup_date', 'asc')
            ->orderByDesc('log_timestamp');

        $tasks = $tasksQuery->paginate(30)->withQueryString();

        $pagePhones = $tasks->getCollection()->pluck('phoneno')->filter()->unique()->values()->all();
        $pageApplis = $tasks->getCollection()->pluck('applino')->filter(fn ($a) => $a !== '' && $a !== '0')->unique()->values()->all();

        $studentsByPhone = collect();
        $studentsByAppli = collect();
        if (!empty($pagePhones) || !empty($pageApplis)) {
            $students = CrmStudentRegistration::query()
                ->where(function ($q) use ($pagePhones, $pageApplis) {
                    if (!empty($pagePhones)) {
                        $q->whereIn('phoneno', $pagePhones);
                    }
                    if (!empty($pageApplis)) {
                        if (!empty($pagePhones)) {
                            $q->orWhereIn('applinano', $pageApplis);
                        } else {
                            $q->whereIn('applinano', $pageApplis);
                        }
                    }
                })
                ->get(['applinano', 'phoneno', 'name', 'programlevel', 'std_status']);

            $studentsByPhone = $students->keyBy(fn ($s) => (string) $s->phoneno);
            $studentsByAppli = $students->keyBy(fn ($s) => (string) $s->applinano);
        }

        $userAssigned = $user ? RoleService::getAssignedRoles($user->usercode) : [];
        $availableRoles = !empty($userAssigned)
            ? collect($userAssigned)->map(fn ($r) => (object) ['role_id' => (int) $r['role_id'], 'role_name' => $r['role_name']])
            : Role::where('role_id', $roleId)->get();

        $roleMenus = MenuAccessRole::forRole($roleId);

        return view('leads::followups', compact(
            'user',
            'roleId',
            'roleName',
            'isBulk',
            'routePrefix',
            'availableRoles',
            'roleMenus',
            'selectedDate',
            'mode',
            'search',
            'today',
            'totalHistoryCount',
            'uniqueStudentsCount',
            'todayFollowupsCount',
            'upcomingFollowupsCount',
            'dateCounts',
            'tasks',
            'studentsByPhone',
            'studentsByAppli'
        ));
    }
}



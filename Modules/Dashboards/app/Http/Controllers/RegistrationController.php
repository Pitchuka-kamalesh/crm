<?php

namespace Modules\Dashboards\Http\Controllers;

use App\Http\Controllers\Controller;

use App\Models\Branch;
use App\Models\Campus;
use App\Models\Country;
use App\Models\CrmStudentRegistration;
use App\Models\District;
use App\Models\Lead;
use App\Models\LoginOtp;
use App\Models\Program;
use App\Models\State;
use App\Models\TelecallerLead;
use App\Models\TelecallerLeadTask;
use App\Models\User;
use Modules\Sms\Services\SmsService;
use Modules\Sms\Services\WhatsAppService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    /**
     * Show the Official Vignan Application Form.
     */
    public function show(Request $request): View
    {
        $prefilledPhone = $request->query('phone') ?? session('verified_phone', '9912996788');
        if ($prefilledPhone) {
            $prefilledPhone = preg_replace('/\D/', '', $prefilledPhone);
            if (strlen($prefilledPhone) > 10) {
                $prefilledPhone = substr($prefilledPhone, -10);
            }
        }

        $campuses = Campus::where('is_active', true)
            ->select('campus_id', 'campus_code', 'campus_short_name', 'campus_long_name')
            ->orderBy('campus_id')
            ->get();

        $countries = Country::select('country_id', 'country_code', 'country_name', 'country_phonecode')
            ->orderBy('country_id')
            ->get();

        $states = State::select('state_id', 'state_code', 'state_name', 'country_id')
            ->orderBy('state_name')
            ->get();

       $districts = District::select('DISTRICT_ID', 'DISTRICT_CODE', 'DISTRICT_NAME', 'STATE_ID', 'COUNTRY_ID')
            ->orderBy('DISTRICT_NAME')
            ->get();

        $programs = Program::select('program_id', 'campus_id', 'program_level', 'program_short_name', 'program_long_name')
            ->orderBy('program_level')
            ->orderBy('program_id')
            ->get();

        $branches = Branch::where('lock_status', 0)
            ->select('branch_id', 'program_id', 'branch_short_name', 'branch_long_name', 'lock_status')
            ->orderBy('branch_long_name')
            ->get();

        $viewName = view()->exists('dashboards::register') ? 'dashboards::register' : 'auth.register';
        return view($viewName, compact('campuses', 'countries', 'states', 'districts', 'programs', 'branches', 'prefilledPhone'));
    }

    /**
     * Store new student registration into crm.student_registration & admissions.
     */
    public function store(
        Request $request,
       
       
         WhatsAppService $whatsAppService,
        SmsService $smsService
    ): RedirectResponse {
        $request->validate([
            'applicant_name'  => ['nullable', 'string', 'max:150'],
            'name'            => ['nullable', 'string', 'max:150'],
            'email'           => ['nullable', 'email', 'max:150'],
            'mobile'          => ['required', 'string'],
            'campus_id'       => ['required'],
            'country_id'      => ['nullable', 'integer'],
            'state_id'        => ['nullable'],
            'district_id'     => ['nullable'],
            'program_level'   => ['required', 'string', 'in:UG,PG,Doctoral,PhD'],
            'progid'          => ['required', 'integer'],
            'branch_id'       => ['nullable', 'integer'],
            'ableto'          => ['nullable'],
            'referee_by'      => ['required'],
            'referee_empcode' => ['nullable', 'string', 'max:50'],
        ], [
            'referee_by.required' => 'Please select how you were referred (Referee By).',
        ]);

        $allowedRefOptions = [
            'via advertisement',
            'via @google search(by own)',
            
            'via Conseller / Telecaller',
        ];
        $refRaw = $request->input('referee_by');
        $refList = is_array($refRaw)
            ? array_values(array_intersect(array_map('trim', $refRaw), $allowedRefOptions))
            : (in_array(trim((string) $refRaw), $allowedRefOptions, true) ? [trim((string) $refRaw)] : []);

        if (empty($refList)) {
            return back()->withInput()->withErrors([
                'referee_by' => 'Please select a valid Referee By option.',
            ]);
        
        
                    }

        $needsCounseller = in_array('via Conseller / Telecaller', $refList, true);
        $needsEmployee   = in_array('via Emp vtstr', $refList, true);
        $enteredCode     = trim((string) $request->input('referee_empcode', ''));
        $validatedEmpCode = null;

        if (($needsCounseller || $needsEmployee) && $enteredCode !== '') {
            $mode = $needsCounseller ? 'counseller' : 'employee';
            $check = self::checkRefereeEmployee($enteredCode, $mode);
            if ($check['valid']) {
                $validatedEmpCode = $check['emp_code'];
            }
        }

        // Save entered empcode in student_registration even if not found; only allocate on leads when validated
        $regEmpCode = $validatedEmpCode ?? ($enteredCode !== '' ? $enteredCode : null);

        $refBy = implode(', ', $refList);

        $applicantName = trim($request->input('applicant_name') ?: $request->input('name') ?: 'Applicant');
        $rawMobile = (string)($request->input('mobile') ?: $request->input('phone') ?: '');





        $cleanMobile = preg_replace('/\D/', '', $rawMobile);
        if (str_starts_with($cleanMobile, '91') && strlen($cleanMobile) > 10) {



            $cleanMobile = substr($cleanMobile, -10);
        }
        if (strlen($cleanMobile) > 10) {
            $cleanMobile = substr($cleanMobile, -10);
        }

        if (empty($cleanMobile) || strlen($cleanMobile) !== 10) {
            return back()->withInput()->withErrors([
                'mobile' => 'Mobile number must contain exactly 10 digits.',
            ]);
        }

        if (!in_array($cleanMobile[0], ['6', '7', '8', '9'])) {
            return back()->withInput()->withErrors([
                'mobile' => 'Mobile number must start with 6, 7, 8, or 9.',
            ]);
        }
        $email = trim($request->input('email') ?: ($cleanMobile . '@student.vignan.ac.in'));
        $defaultPassword = 'password';

        // Campus info
        $campus = Campus::where('campus_id', $request->campus_id)->first();
        $campusCode = $campus ? $campus->campus_code : 'VDM';
        $campusName = $campus ? $campus->campus_short_name : 'Vignan Main Campus (Vadlamudi)';

        $countryId = (int) $request->input('country_id', 1);
        $stateId = (int) $request->input('state_id', 1);
        $districtId = $request->input('district_id');

        $countryName = 'India';
        if ($countryId) {
            $cModel = Country::where('country_id', $countryId)->first();
            if ($cModel) {
                $countryName = $cModel->country_name;
            }
        }

        $stateName = 'Andhra Pradesh';
        if ($stateId) {
            $sModel = State::where('state_id', $stateId)->first();
            if ($sModel) {
                $stateName = $sModel->state_name;
            }
        }

        $districtName = null;
        if (!empty($districtId)) {
            $dModel = District::where('DISTRICT_ID', (int) $districtId)->first();
            if ($dModel) {
                $districtName = $dModel->DISTRICT_NAME;
            }
        }

        $progLevel = $request->input('program_level', 'UG');
        $dbProgLevel = ($progLevel === 'Doctoral') ? 'PhD' : $progLevel;
        $progId = (int) $request->progid;
        $branchId = $request->filled('branch_id') ? (int) $request->branch_id : null;
        $ableTo = $request->boolean('ableto', true);

        // Program and branch names for notifications
        $programName = Program::where('program_id', $progId)
            ->value('program_long_name') ?? 'Bachelor / Master Program';

        $branchName = 'General Core';
        if ($branchId) {
            $branchName = Branch::where('branch_id', $branchId)
                ->value('branch_long_name') ?? 'General Core';
        }

        // 1. Check if student registration already exists for this phone number
        $crmRecord = null;
        try {
            $crmRecord = CrmStudentRegistration::where('phoneno', $cleanMobile)->first();
        } catch (\Throwable $e) {}

        $appliNano = null;
        if ($crmRecord && !empty($crmRecord->applinano) && $crmRecord->applinano !== '0') {
            // Check if this applinano is already taken in master.login by a different phone number
            $conflictUser = User::where('usercode', (string) $crmRecord->applinano)
                ->where('phnno', '!=', $cleanMobile)
                ->exists();
            if (!$conflictUser) {
                $appliNano = (string) $crmRecord->applinano;
            }
        }

        if (!$appliNano) {
            // Generate 10-digit application number starting from 2027000001
            $appliNano = CrmStudentRegistration::generateNextApplicationNumber();
        }

        // 2. Insert or update crm.student_registration via Eloquent (guarantees single record per student)
        try {
            if ($crmRecord) {
                $crmRecord->update([
                    'applinano'    => $appliNano,
                    'name'         => $applicantName,
                    'emailid'      => $email,
                    'campuscode'   => $campusCode,
                    'countryid'    => $countryId,
                    'stateid'      => $stateId,
                    'programlevel' => $dbProgLevel,
                    
                     'programid'    => $progId,
                    
                    
                     'branchid'     => $branchId,
                    'ableto'       => $ableTo,
                    'std_status'   => 'Applied',
                    'referedby'    => $refBy,
                    'empcode'      => $regEmpCode,
                    'log_userid'   => 'SELF_REGISTER',
                    'log_ipaddress'=> $request->ip(),
                    'log_timestamp'=> now(),
                ]);




            } else {
                $crmRecord = CrmStudentRegistration::create([
                    'applinano'    => $appliNano,
                    'name'         => $applicantName,
                    'phoneno'      => $cleanMobile,
                    'emailid'      => $email,
                    'campuscode'   => $campusCode,
                    'countryid'    => $countryId,
                    'stateid'      => $stateId,
                    'programlevel' => $dbProgLevel,
                    'programid'    => $progId,
                    
                    
                     'branchid'     => $branchId,
                    'ableto'       => $ableTo,
                    'std_status'   => 'Applied',
                    'referedby'    => $refBy,
                    'empcode'      => $regEmpCode,
                    'stage1'       => 'NA',
                    'stage2'       => 'NA',
                    'stage3'       => 'NA',
                    'stage4'       => 'NA',

                    
                    'stage5'       => 'NA',
                    'stage6'       => 'NA',
                    'stage7'       => 'NA',
                    'stage8'       => 'NA',
                    'log_userid'   => 'SELF_REGISTER',
                    'log_ipaddress'=> $request->ip(),
                    'log_timestamp'=> now(),
                ]);
            }
        } catch (Exception $e) {
            Log::error('[RegistrationController] CrmStudentRegistration error: ' . $e->getMessage());
        }

        // 3. In master.login: use phone number as unique, and replace user code zero with generated code
        $user = User::where('phnno', $cleanMobile)->first();
        if ($user) {
            $user->update([
                'usercode'       => $appliNano, // Replaces '0' with the generated code!
                'personalmail'   => $email,
                'officialmail'   => $email,
                'user_type'      => 1, // Student Candidate
                'role_id'        => 5, // Student role
                'campus_id'      => (string) $request->campus_id,
                'is_active'      => true,
                'log_ipaddress'  => $request->ip(),
                'log_timestamp'  => now(),
            ]);
        } else {
            $user = User::create([
                'usercode'       => $appliNano,
                'phnno'          => $cleanMobile,
                'personalmail'   => $email,
                'officialmail'   => $email,
                'user_type'      => 1,
                'role_id'        => 5,
                'campus_id'      => (string) $request->campus_id,
                'is_active'      => true,
                'pwd'            => bcrypt($defaultPassword),
                'log_ipaddress'  => $request->ip(),
                'log_timestamp'  => now(),
            ]);
        }

        // Sync master.login_otp usercode if it was zero or unlinked
        try {
            LoginOtp::where('identifier', $cleanMobile)
                ->where(function ($q) {
                    $q->where('usercode', '0')
                      ->orWhereNull('usercode')
                      ->orWhere('usercode', '');
                })
                ->update(['usercode' => (string) $appliNano]);
        } catch (\Throwable $e) {
            Log::warning('[RegistrationController] OTP sync error: ' . $e->getMessage());
        }

        // 3b. Sync lead entry into crm.leads (preserve fixed log_timestamp from first entry)
        try {
          
                    $phoneInt = (int) $cleanMobile;
            $applinoInt = is_numeric($appliNano) ? (int) $appliNano : null;
            $existingLead = Lead::where('phoneno', $phoneInt)->first();
            if ($existingLead) {
                $leadUpdates = [
                    'applino'       => $applinoInt,
                    'phnostatus'    => 'Registered',
                    'log_userid'    => 'SELF_REGISTER',
                    'log_ipaddress' => $request->ip() ?? '127.0.0.1',
                    // log_timestamp is fixed from when lead entered first time; do NOT overwrite!
                ];
                if ($validatedEmpCode !== null) {
                    $leadUpdates['empcode'] = $validatedEmpCode;
                    $leadUpdates['allocated_at'] = now();
                }
                $existingLead->update($leadUpdates);
            } else {
                Lead::create([
                    'phoneno'       => $phoneInt,
                    'applino'       => $applinoInt,
                    'phnostatus'    => 'Registered',
                    'enquirydate'   => now()->toDateString(),
                    'empcode'       => $validatedEmpCode ?? '0',
                    'allocated_at'  => $validatedEmpCode !== null ? now() : null,
                    'log_userid'    => 'SELF_REGISTER',
                    'log_ipaddress' => $request->ip() ?? '127.0.0.1',
                    'log_timestamp' => now(), // Initial entry timestamp
                ]);
            }

            // Reuse existing allocation pipeline to assign the lead into crm.leads & crm.telecaller_leads
            if ($validatedEmpCode !== null) {
                \Modules\Leads\Services\TelecallerService::allocateLeads([
                    'empcode'       => $validatedEmpCode,
                    'allot_mode'    => 'single',
                    'phoneno'       => $cleanMobile,
                    'applino'       => (string) $appliNano,
                    'log_userid'    => 'SELF_REGISTER',
                    'log_ipaddress' => $request->ip() ?? '127.0.0.1',
                ]);
            }
        } catch (\Throwable $e) {
            Log::info('[RegistrationController] Lead sync notice: ' . $e->getMessage());
        }





        // 3c. Pre-populate Student Personal Info & Academic Details with selected Country, State, District
        try {
            $personalCrmId = $crmRecord?->crmid;
            if (!$personalCrmId || $personalCrmId === '0') {
                $personalCrmId = \App\Services\CrmIdService::generateForStudent($crmRecord);
                if ($crmRecord && $personalCrmId) {
                    $crmRecord->update(['crmid' => $personalCrmId]);
                }
            }

            // Sync Personal Info with registered Country, State, District
            $existingPersonal = \Modules\Dashboards\Models\StudentPersonalInfo::where('applino', (string) $appliNano)->first()
                ?? (!empty($cleanMobile) ? \Modules\Dashboards\Models\StudentPersonalInfo::where('phoneno', (string) $cleanMobile)->first() : null);

            if ($existingPersonal) {
                $personalUpdates = [];
                if (empty($existingPersonal->country)) {
                    $personalUpdates['country'] = $countryName;
                }
                if (empty($existingPersonal->state) || $existingPersonal->state === 'Andhra Pradesh') {
                    $personalUpdates['state'] = $stateName;
                }
             
                                
                               if ((empty($existingPersonal->district) || $existingPersonal->district === 'Guntur') && $districtName) {
                    $personalUpdates['district'] = $districtName;
                }
                $personalUpdates['referedby'] = $refBy;
                $personalUpdates['referedempcode'] = $regEmpCode;
                if (!empty($personalUpdates)) {
                    $existingPersonal->update($personalUpdates);
                }
            } else {




                \Modules\Dashboards\Models\StudentPersonalInfo::create([
                    'crmid'          => $personalCrmId ?: '0',
                    'applino'        => (string) $appliNano,
                   
                 'phoneno'        => (string) $cleanMobile,
                   
                 
               'country'        => $countryName,
                    'state'          => $stateName,
                    'district'       => $districtName ?? '',
                    'referedby'      => $refBy,
                    'referedempcode' => $regEmpCode,
                    'terms_accepted' => 'no',
                    'log_userid'     => 'SELF_REGISTER',
                    'log_ipaddress'  => $request->ip() ?? '127.0.0.1',
                    'log_timestamp'  => now(),


                ]);
            }

            // Sync Academic Details with registered State and District for 10th & 12th
            $existingAcademic = \Modules\Dashboards\Models\StudentAcademicDetail::where('applino', (string) $appliNano)->first()
                ?? (!empty($cleanMobile) ? \Modules\Dashboards\Models\StudentAcademicDetail::where('phoneno', (string) $cleanMobile)->first() : null);

            if ($existingAcademic) {
                $academicUpdates = [];
                if (empty($existingAcademic->tenth_school_state) || $existingAcademic->tenth_school_state === 'Andhra Pradesh') {
                    $academicUpdates['tenth_school_state'] = $stateName;
                }
                if ((empty($existingAcademic->tenth_school_district) || $existingAcademic->tenth_school_district === 'Guntur') && $districtName) {
                    $academicUpdates['tenth_school_district'] = $districtName;
                }
                if (empty($existingAcademic->pu2_college_state) || $existingAcademic->pu2_college_state === 'Andhra Pradesh') {
                    $academicUpdates['pu2_college_state'] = $stateName;
                }
                if ((empty($existingAcademic->pu2_college_district) || $existingAcademic->pu2_college_district === 'Guntur') && $districtName) {
                    $academicUpdates['pu2_college_district'] = $districtName;
                }
                if (!empty($academicUpdates)) {
                    $existingAcademic->update($academicUpdates);
                }
            } else {
                \Modules\Dashboards\Models\StudentAcademicDetail::create([
                    'crmid'                 => $personalCrmId ?: '0',
                    'applino'               => (string) $appliNano,
                    'phoneno'               => (string) $cleanMobile,
                    'progmid'               => $progId,
                    'branchid'              => $branchId,
                    'tenth_school_state'    => $stateName,
                    'tenth_school_district' => $districtName ?? '',
                    'pu2_college_state'     => $stateName,
                    'pu2_college_district'  => $districtName ?? '',
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('[RegistrationController] Prefill personal/academic error: ' . $e->getMessage());
        }

        // 3c. Fill / update application number in crm.telecaller_leads table
        try {
            $cleanMobileStr = (string) $cleanMobile;
            $appliNanoStr = (string) $appliNano;
            $personalCrmId = \App\Models\StudentPersonalInfo::query()
                ->where(function ($q) use ($appliNanoStr, $cleanMobileStr) {
                    $q->where('applino', $appliNanoStr)
                      ->orWhere('phoneno', $cleanMobileStr);
                })
                ->whereNotNull('crmid')
                ->where('crmid', '!=', '')
                ->where('crmid', '!=', '0')
                ->value('crmid');
            $studentCrmId = $personalCrmId ? (string) $personalCrmId : '0';

            // Check if there is an existing telecaller_leads record for this student's phone
            $existingTcLead = \Modules\Leads\Models\TelecallerLead::query()
                ->where('phoneno', $cleanMobileStr)
                ->first();

            if ($existingTcLead) {
                // If a record already exists with the new applino, ensure crmid is up-to-date and clean up any placeholder '0' row
                $hasNewAppli = \Modules\Leads\Models\TelecallerLead::query()
                    ->where('applino', $appliNanoStr)
                    ->where('phoneno', $cleanMobileStr)
                    ->exists();

                if ($hasNewAppli) {
                    \Modules\Leads\Models\TelecallerLead::query()
                        ->where('applino', $appliNanoStr)
                        ->where('phoneno', $cleanMobileStr)
                        ->update([
                            'crmid'         => $studentCrmId,
                            'log_timestamp' => now(),
                        ]);

                    // Remove placeholder row if present
                    \Modules\Leads\Models\TelecallerLead::query()
                        ->where('applino', '0')
                        ->where('phoneno', $cleanMobileStr)
                        ->delete();
                } else {
                    // Update the application number from '0' to newly generated $appliNano
                    \Modules\Leads\Models\TelecallerLead::query()
                        ->where('phoneno', $cleanMobileStr)
                        ->where(function ($q) {
                            $q->where('applino', '0')
                              ->orWhereNull('applino')
                              ->orWhere('applino', '');
                        })
                        ->update([
                            'applino'       => $appliNanoStr,
                            'crmid'         => $studentCrmId,
                            'log_timestamp' => now(),
                        ]);
                }

                // Sync tasks in crm.telecaller_leads_tasks
                \Modules\Leads\Models\TelecallerLeadTask::query()
                    ->where('phoneno', $cleanMobileStr)
                    ->where(function ($q) {
                        $q->where('applino', '0')
                          ->orWhereNull('applino')
                          ->orWhere('applino', '');
                    })
                    ->update([
                        'applino'       => $appliNanoStr,
                        'crmid'         => $studentCrmId,
                        'log_timestamp' => now(),
                    ]);
            }
        } catch (\Throwable $e) {
            Log::warning('[RegistrationController] Telecaller leads sync error: ' . $e->getMessage());
        }

        // 4. Dispatch WhatsApp & SMS (if configured)
        try {
            $whatsAppService->sendAdmissionInfo(
                phone: $cleanMobile,
                candidateName: $applicantName,
                applicationId: $appliNano,
                programName: $programName,
                contactInfo: 'admissions@vignan.ac.in / 0863-2344700',
                user: $applicantName,
                registerNo: $appliNano,
                ip: $request->ip()
            );

           $regStageMsg = "Hello {$applicantName} (App ID: {$appliNano}), Welcome to V-SAT 2027 Admission Portal! Please log in to complete your Personal Details: https://vucrm.vumoodle.in/";
            $whatsAppService->sendStageUpdate(
                phone: $cleanMobile,
                stageMessage: $regStageMsg,
                candidateName: $applicantName,
                applicationId: $appliNano,
                ip: $request->ip()
            );



        } catch (Exception $e) {
            Log::info('[RegistrationController] WhatsApp notice: ' . $e->getMessage());
        }

        try {
            $smsService->sendAdmissionSms(
                phone: $cleanMobile,
                name: $applicantName,
                program: $programName,
                branch: $branchName,
                campus: $campusName,
                applicationNo: $appliNano
            );
        } catch (Exception $e) {
            Log::info('[RegistrationController] SMS notice: ' . $e->getMessage());
        }

        // 5. Authenticate candidate & redirect to dashboard
        Auth::login($user);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }
        session()->forget('verified_phone');

        return redirect()->route('dashboards.index')
            ->with('status', "Congratulations {$applicantName}! Your Application (#{$appliNano}) has been saved successfully.");
    }

    /**
     * API to fetch branches for a program.
     */
    public function getBranches(int $programId): JsonResponse
    {
        $branches = Branch::where('program_id', $programId)
            ->where('lock_status', 0)
            ->select('branch_id', 'branch_code', 'branch_short_name', 'branch_long_name')
            ->orderBy('branch_long_name')
            ->get();

        return response()->json([
            'success'  => true,
            'branches' => $branches,
        ]);
    }

    /**
     * API to dynamically fetch districts for a selected state from crm.district.
     */
    public function getDistricts(int $stateId): JsonResponse
    {
        $districts = District::where('STATE_ID', $stateId)
            ->where('LOCK_STATUS', 0)
            ->select('DISTRICT_ID', 'DISTRICT_CODE', 'DISTRICT_NAME', 'STATE_ID')
            ->orderBy('DISTRICT_NAME')
            ->get();

        return response()->json([
            'success'   => true,
            'districts' => $districts,
        ]);
    }

    /**
     * Automatically save/update student field on blur/change without user notification.
     */
    public function autosave(Request $request): JsonResponse
    {
        $cleanMobile = preg_replace('/\D/', '', $request->input('mobile') ?: (Auth::user()?->phnno ?? session('verified_phone', '')));
        if (str_starts_with($cleanMobile, '91') && strlen($cleanMobile) > 10) {
            $cleanMobile = substr($cleanMobile, -10);
        }
        if (strlen($cleanMobile) > 10) {
            $cleanMobile = substr($cleanMobile, -10);
        }

        if (empty($cleanMobile) || strlen($cleanMobile) !== 10 || !in_array($cleanMobile[0], ['6', '7', '8', '9'])) {
            return response()->json(['success' => false, 'message' => 'Valid 10-digit mobile number starting with 6, 7, 8, or 9 required'], 422);
        }

        $fieldName = (string) $request->input('field', '');
        $fieldValue = $request->input('value');

        $data = $request->except(['_token', 'mobile', 'field', 'value']);
        if (!empty($fieldName)) {
            $data[$fieldName] = $fieldValue;
        }

        // 1. Detect or create in crm.leads
        try {
            Lead::firstOrCreate(
                ['phoneno' => (int)$cleanMobile],
                [
                    'phnostatus' => 'Registration in progress',
                    'enquirydate' => now()->toDateString(),
                    'log_userid' => 'AUTOSAVE',
                    'log_ipaddress' => $request->ip(),
                    'log_timestamp' => now(),
                ]
            );
        } catch (\Throwable $e) {}

        // 2. Only update crm.student_registration if an official record already exists
        try {
            $crmStudent = CrmStudentRegistration::where('phoneno', $cleanMobile)->first();
            if ($crmStudent) {
                $crmUpdates = [];
                if (isset($data['applicant_name']) || isset($data['name'])) {
                    $crmUpdates['name'] = trim($data['applicant_name'] ?? $data['name']);
                }
                if (isset($data['email'])) {
                    $crmUpdates['emailid'] = trim($data['email']);
                }
                if (isset($data['campus_id'])) {
                    $cmp = Campus::where('campus_id', $data['campus_id'])->first();
                    if ($cmp) $crmUpdates['campuscode'] = $cmp->campus_code;
                }
                if (isset($data['country_id'])) {
                    $crmUpdates['countryid'] = (int)$data['country_id'];
                }
                if (isset($data['state_id'])) {
                    $crmUpdates['stateid'] = (int)$data['state_id'];
                }
                if (isset($data['program_level'])) {
                    $crmUpdates['programlevel'] = ($data['program_level'] === 'Doctoral') ? 'PhD' : $data['program_level'];
                }
                if (isset($data['progid'])) {
                    $crmUpdates['programid'] = (int)$data['progid'];
                }
                if (isset($data['branch_id'])) {
                    $crmUpdates['branchid'] = (int)$data['branch_id'];
                }
                if (!empty($crmUpdates)) {
                    $crmUpdates['log_ipaddress'] = $request->ip();
                    $crmUpdates['log_timestamp'] = now();
                    $crmStudent->update($crmUpdates);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('[Autosave] crm.student_registration error: ' . $e->getMessage());
                }

        return response()->json(['success' => true]);
    }

    /**
     * AJAX endpoint to validate an employee or Role 4 Counseller code on /register.
     */
    public function validateRefereeEmployee(Request $request): JsonResponse
    {
        $code = trim((string) $request->query('code', ''));
        $mode = trim((string) $request->query('mode', 'employee'));
        $result = self::checkRefereeEmployee($code, $mode);

        return response()->json($result);
    }

    /**
     * Validate entered employee code against master.employees (and Role 4 when mode = counseller).
     *
     * @return array{valid: bool, emp_code: ?string, full_name: ?string, message: string}
     */
    public static function checkRefereeEmployee(string $code, string $mode = 'employee'): array
    {
        $cleanCode = trim($code);
        if ($cleanCode === '') {
            return [
                'valid'     => false,
                'emp_code'  => null,
                'full_name' => null,
                'message'   => 'Please enter an Employee / Counseller Code.',
            ];
        }

        $emp = \Modules\Auth\Models\Employee::where('emp_code', $cleanCode)->first();
        if (!$emp) {
            return [
                'valid'     => false,
                'emp_code'  => null,
                'full_name' => null,
                'message'   => "Employee code '{$cleanCode}' was not found. Please enter a valid employee code.",
            ];
        }

        if ($mode === 'counseller') {
            $counsellerRoleId = \Modules\Auth\Services\RoleService::telecallerRoleId();
            $hasRole4 = ((int) ($emp->role_id ?? 0) === $counsellerRoleId)
                || \Modules\Auth\Models\RoleAssigned::where('emp_id', $cleanCode)
                    ->where('roles_role_id', $counsellerRoleId)
                    ->exists();

            if (!$hasRole4) {
                return [
                    'valid'     => false,
                    'emp_code'  => null,
                    'full_name' => (string) ($emp->full_name ?? ''),
                    'message'   => "Employee '{$cleanCode}' is not a Role 4 Counseller / Telecaller.",
                ];
            }
        }

        return [
            'valid'     => true,
            'emp_code'  => (string) $emp->emp_code,
            'full_name' => (string) ($emp->full_name ?? $emp->emp_code),
            'message'   => 'Verified: ' . (string) ($emp->full_name ?? $emp->emp_code) . ' (' . $emp->emp_code . ')',
        ];
    }
}


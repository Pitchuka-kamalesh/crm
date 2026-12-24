<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Auth\Models\Employee;
use Modules\Auth\Models\MenuAccessRole;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\RoleAssigned;
use Modules\Auth\Services\RoleService;
use PhpOffice\PhpSpreadsheet\IOFactory;

class RoleUploadController extends Controller
{
    /**
     * Display Staff & Role Creation / Bulk Upload page (/crm/role-upload).
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $roleId = $user ? (int) $user->getActiveRoleId() : 2;
        $roleName = $user ? $user->role_label : 'CRM Incharge';

        $roles = Role::where('role_status', 1)
            ->where('role_id', '!=', 5) // Exclude student role
            ->orderBy('role_id')
            ->get();

        $employees = Employee::with(['role'])
            ->orderByDesc('log_timestamp')
            ->limit(60)
            ->get();

        $empCodes = $employees->pluck('emp_code')->all();
        $assignedByEmp = [];
        if (!empty($empCodes)) {
            $assignedRows = RoleAssigned::with('role')
                ->whereIn('emp_id', $empCodes)
                ->get();
            foreach ($assignedRows as $ar) {
                $code = trim((string) $ar->emp_id);
                $rName = $ar->role?->role_name ?? ('Role ' . $ar->roles_role_id);
                $assignedByEmp[$code][] = $rName;
            }
        }

        $userAssigned = $user ? RoleService::getAssignedRoles($user->usercode) : [];
        $availableRoles = !empty($userAssigned)
            ? collect($userAssigned)->map(fn ($r) => (object) ['role_id' => (int) $r['role_id'], 'role_name' => $r['role_name']])
            : Role::where('role_id', $roleId)->get();
        $roleMenus = MenuAccessRole::forRole($roleId);

        return view('crm::role-upload', compact(
            'user',
            'roleId',
            'roleName',
            'availableRoles',
            'roleMenus',
            'roles',
            'employees',
            'assignedByEmp'
        ));
    }

    /**
     * Create or update a single employee, login record, and assigned role(s).
     */
    public function storeSingle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'emp_code' => ['required', 'string', 'max:50'],
            'full_name' => ['required', 'string', 'max:150'],
            'phone_primary' => ['required', 'string', 'regex:/^[0-9]{10}$/'],
            'ofc_mailid' => ['nullable', 'email', 'max:150'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer', 'exists:Modules\Auth\Models\Role,role_id'],
        ], [
            'phone_primary.regex' => 'Phone number must be exactly 10 digits.',
            'role_ids.required' => 'Please select at least one role.',
        ]);

        $actor = Auth::user()?->usercode ?? 'SYSTEM';
        $ip = $request->ip() ?: '127.0.0.1';
        $roleIds = array_values(array_unique(array_map('intval', $validated['role_ids'])));

        $this->upsertStaffWithRoles(
            empCode: trim($validated['emp_code']),
            fullName: trim($validated['full_name']),
            phone: trim($validated['phone_primary']),
            email: isset($validated['ofc_mailid']) ? trim((string) $validated['ofc_mailid']) : '',
            roleIds: $roleIds,
            actor: $actor,
            ip: $ip
        );

        return redirect()->route('crm.roleUpload')
            ->with('status', "Created/updated {$validated['full_name']} ({$validated['emp_code']}) with " . count($roleIds) . " role(s).");
    }

    /**
     * Bulk upload CSV/Excel of staff and roles.
     */
    public function storeBulk(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240'],
            'default_role_ids' => ['nullable', 'array'],
            'default_role_ids.*' => ['integer', 'exists:Modules\Auth\Models\Role,role_id'],
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $rows = [];

        if (in_array($ext, ['csv', 'txt'], true)) {
            if (($handle = fopen($file->getRealPath(), 'r')) !== false) {
                while (($data = fgetcsv($handle)) !== false) {
                    $rows[] = $data;
                }
                fclose($handle);
            }
        } else {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        }

        if (count($rows) < 2) {
            return back()->with('error', 'Uploaded file has no data rows.');
        }

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
        $colIdx = [
            'emp_code' => array_search('emp_code', $header, true),
            'full_name' => array_search('full_name', $header, true),
            'phone_primary' => array_search('phone_primary', $header, true),
            'ofc_mailid' => array_search('ofc_mailid', $header, true),
            'role_ids' => array_search('role_ids', $header, true),
        ];

        if ($colIdx['emp_code'] === false || $colIdx['full_name'] === false || $colIdx['phone_primary'] === false) {
            return back()->with('error', 'CSV/Excel header must include: emp_code, full_name, phone_primary (and optional ofc_mailid, role_ids).');
        }

        $defaultRoles = array_values(array_unique(array_map('intval', (array) $request->input('default_role_ids', []))));
        $validRoleIds = Role::where('role_status', 1)->pluck('role_id')->map(fn ($r) => (int) $r)->all();
        $actor = Auth::user()?->usercode ?? 'SYSTEM';
        $ip = $request->ip() ?: '127.0.0.1';

        $createdCount = 0;
        $skippedCount = 0;

        foreach (array_slice($rows, 1) as $row) {
            $empCode = trim((string) ($row[$colIdx['emp_code']] ?? ''));
            $fullName = trim((string) ($row[$colIdx['full_name']] ?? ''));
            $phoneRaw = preg_replace('/\D/', '', (string) ($row[$colIdx['phone_primary']] ?? ''));
            $phone = strlen($phoneRaw) >= 10 ? substr($phoneRaw, -10) : '';
            $email = ($colIdx['ofc_mailid'] !== false) ? trim((string) ($row[$colIdx['ofc_mailid']] ?? '')) : '';

            $rowRoles = [];
            if ($colIdx['role_ids'] !== false && !empty($row[$colIdx['role_ids']])) {
                foreach (preg_split('/[|,;]+/', (string) $row[$colIdx['role_ids']]) as $part) {
                    $rid = (int) trim($part);
                    if ($rid > 0 && in_array($rid, $validRoleIds, true)) {
                        $rowRoles[] = $rid;
                    }
                }
            }
            if (empty($rowRoles)) {
                $rowRoles = $defaultRoles;
            }

            if ($empCode === '' || $fullName === '' || strlen($phone) !== 10 || empty($rowRoles)) {
                $skippedCount++;
                continue;
            }

            $this->upsertStaffWithRoles($empCode, $fullName, $phone, $email, array_values(array_unique($rowRoles)), $actor, $ip);
            $createdCount++;
        }

        return redirect()->route('crm.roleUpload')
            ->with('status', "Bulk upload complete: {$createdCount} staff record(s) created/updated, {$skippedCount} skipped.");
    }

    /**
     * Download sample CSV template for staff & role upload.
     */
    public function downloadSample()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="staff_roles_sample.csv"',
        ];

        return response()->stream(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['emp_code', 'full_name', 'phone_primary', 'ofc_mailid', 'role_ids']);
            fputcsv($out, ['99101', 'Sample Counsellor', '9876543210', 'sample1@vignan.ac.in', '4']);
            fputcsv($out, ['99102', 'Sample Bulk Counsellor', '9876543211', 'sample2@vignan.ac.in', '8']);
            fputcsv($out, ['99103', 'Sample Multi Role', '9876543212', 'sample3@vignan.ac.in', '4,8']);
            fclose($out);
        }, 200, $headers);
    }

    private function upsertStaffWithRoles(
        string $empCode,
        string $fullName,
        string $phone,
        string $email,
        array $roleIds,
        string $actor,
        string $ip
    ): void {
        $primaryRoleId = $roleIds[0];
        $now = now();

        DB::transaction(function () use ($empCode, $fullName, $phone, $email, $roleIds, $primaryRoleId, $actor, $ip, $now): void {
            Employee::updateOrCreate(
                ['emp_code' => $empCode],
                [
                    'full_name' => $fullName,
                    'ofc_mailid' => $email !== '' ? $email : null,
                    'phone_primary' => $phone,
                    'campus_id' => '1',
                    'role_id' => $primaryRoleId,
                    'is_active' => true,
                    'log_userid' => $actor,
                    'log_ipaddress' => $ip,
                    'log_timestamp' => $now,
                ]
            );

            User::updateOrCreate(
                ['usercode' => $empCode],
                [
                    'phnno' => $phone,
                    'officialmail' => $email !== '' ? $email : null,
                    'user_type' => 2,
                    'role_id' => $primaryRoleId,
                    'campus_id' => '1',
                    'is_active' => true,
                    'lock_status' => 0,
                    'log_userid' => $actor,
                    'log_ipaddress' => $ip,
                    'log_timestamp' => $now,
                ]
            );

            foreach ($roleIds as $rid) {
                $exists = RoleAssigned::where('emp_id', $empCode)
                    ->where('roles_role_id', $rid)
                    ->exists();
                if (!$exists) {
                    RoleAssigned::create([
                        'emp_id' => $empCode,
                        'campus_id' => 1,
                        'roles_role_id' => $rid,
                        'start_date' => $now,
                        'log_userid' => $actor,
                        'log_ipaddress' => $ip,
                        'log_timestamp' => $now,
                    ]);
                }
            }
        });
    }
}

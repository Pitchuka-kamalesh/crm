<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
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
            'role_ids.*' => ['integer', 'exists:master.roles,role_id'],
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
            'default_role_ids.*' => ['integer', 'exists:master.roles,role_id'],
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
        } elseif (class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getRealPath());
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        } elseif ($ext === 'xlsx') {
            $rows = $this->parseXlsxRows($file->getRealPath());
        } else {
            return back()->with('error', 'Legacy .xls files require PhpSpreadsheet. Please upload a .csv or .xlsx file.');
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

    /**
     * Native XLSX reader using ZipArchive when PhpSpreadsheet is not installed.
     */
    private function parseXlsxRows(string $filePath): array
    {
        $rows = [];
        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            return $rows;
        }

        $sharedStrings = [];
        if (($idx = $zip->locateName('xl/sharedStrings.xml')) !== false) {
            $sxml = @simplexml_load_string($zip->getFromIndex($idx));
            if ($sxml && isset($sxml->si)) {
                foreach ($sxml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $text = '';
                        foreach ($si->r as $r) {
                            $text .= (string) ($r->t ?? '');
                        }
                        $sharedStrings[] = $text;
                    } else {
                        $sharedStrings[] = strip_tags($si->asXML());
                    }
                }
            }
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if (!preg_match('#xl/worksheets/sheet\d+\.xml#i', $stat['name'])) {
                continue;
            }
            $sheetXml = @simplexml_load_string($zip->getFromIndex($i));
            if ($sheetXml && isset($sheetXml->sheetData->row)) {
                foreach ($sheetXml->sheetData->row as $row) {
                    $rowVals = [];
                    foreach ($row->c as $cell) {
                        $ref = (string) ($cell['r'] ?? '');
                        $colLetters = preg_replace('/[^A-Z]/i', '', $ref);
                        $colIndex = 0;
                        if ($colLetters !== '') {
                            $upper = strtoupper($colLetters);
                            for ($k = 0; $k < strlen($upper); $k++) {
                                $colIndex = $colIndex * 26 + (ord($upper[$k]) - 64);
                            }
                            $colIndex -= 1;
                        } else {
                            $colIndex = count($rowVals);
                        }

                        $type = (string) ($cell['t'] ?? '');
                        $val = (string) ($cell->v ?? '');
                        if ($type === 's' && isset($sharedStrings[(int) $val])) {
                            $val = $sharedStrings[(int) $val];
                        } elseif ($type === 'inlineStr' && isset($cell->is)) {
                            $val = strip_tags($cell->is->asXML());
                        }
                        $rowVals[$colIndex] = $val;
                    }
                    if (!empty($rowVals)) {
                        ksort($rowVals);
                        $maxKey = max(array_keys($rowVals));
                        $dense = [];
                        for ($c = 0; $c <= $maxKey; $c++) {
                            $dense[] = $rowVals[$c] ?? '';
                        }
                        $rows[] = $dense;
                    }
                }
            }
            break;
        }

        $zip->close();
        return $rows;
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

{{--
    resources/views/application-form.blade.php
    Official Vignan University Admission Information Form.
    A4 single-page layout with balanced spacing for B.Tech candidates.
--}}
@php
    if (empty($logo) || !str_starts_with((string)$logo, 'data:image')) {
        $logoCandidates = [
            public_path('images/vignan_logo.jpeg'),
            base_path('public/images/vignan_logo.jpeg'),
            __DIR__ . '/../../../../../public/images/vignan_logo.jpeg',
            public_path('images/vignan-banner-logo.jpg'),
            base_path('public/images/vignan-banner-logo.jpg'),
            __DIR__ . '/../../../../../public/images/vignan-banner-logo.jpg',
        ];
        foreach ($logoCandidates as $cand) {
            if (!empty($cand) && is_file($cand)) {
                $ext = strtolower(pathinfo($cand, PATHINFO_EXTENSION));
                $mime = ($ext === 'png') ? 'image/png' : 'image/jpeg';
                $cnt = @file_get_contents($cand);
                if (!empty($cnt)) {
                    $logo = 'data:' . $mime . ';base64,' . base64_encode($cnt);
                    break;
                }
            }
        }
    }
    $logo = $logo ?? asset('images/vignan_logo.jpeg');

    $progUpper = strtoupper(trim((string)($student->program ?? '')));
    $levelUpper = strtoupper(trim((string)($student->degree_level ?? '')));
    $crmUpper = strtoupper(trim((string)($student->student_id ?? '')));
    $isPhd = $levelUpper === 'PHD'
        || $levelUpper === 'DOCTORAL'
        || str_contains($progUpper, 'PHD')
        || str_contains($progUpper, 'PH.D')
        || str_contains($progUpper, 'DOCTOR')
        || str_starts_with($crmUpper, 'PHD');

    $isPg = !$isPhd && (
        $levelUpper === 'MTECH'
        || $levelUpper === 'PG'
        || str_contains($progUpper, 'M.TECH')
        || str_contains($progUpper, 'MTECH')
        || str_contains($progUpper, 'MASTER')
        || str_contains($progUpper, 'MBA')
        || str_contains($progUpper, 'MCA')
    );

    $isBtech = !$isPg && !$isPhd;

    $dob = 'N/A';
    if (!empty($student->dob) && $student->dob !== '-') {
        try {
            $dob = \Carbon\Carbon::parse($student->dob)->format('d M Y');
        } catch (\Throwable $e) {
            $dob = (string) $student->dob;
        }
    }
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Application Form - {{ $student->name ?? 'Candidate' }}</title>
<style>
    @page {
        size: A4 portrait;
        margin: {{ $isBtech ? '7mm 8mm 6mm 8mm' : '5mm 6mm 4mm 6mm' }};
    }
    *, *::before, *::after {
        box-sizing: border-box;
    }
    html, body {
        margin: 0;
        padding: 0;
        width: 100%;
        background: {{ !empty($isPdf) ? '#ffffff' : '#f1f5f9' }};
        font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
        color: #1B2430;
        font-size: {{ $isBtech ? '10.5px' : '10px' }};
        line-height: 1.35;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .page-wrap {
        width: 100%;
        max-width: 200mm;
        margin: {{ !empty($isPdf) ? '0 auto' : '10px auto' }};
        background: #ffffff;
        border: {{ !empty($isPdf) ? 'none' : '1px solid #cbd5e1' }};
        box-shadow: {{ !empty($isPdf) ? 'none' : '0 8px 24px rgba(15,23,42,0.08)' }};
        border-radius: {{ !empty($isPdf) ? '0' : '6px' }};
        overflow: hidden;
        page-break-inside: avoid;
        page-break-after: avoid;
    }
    table {
        border-collapse: collapse;
        width: 100%;
    }
    .sec-card {
        background: #ffffff;
        border: 1px solid #E3E8EF;
        border-radius: 8px;
        padding: {{ $isBtech ? '8px 12px' : '6px 9px' }};
        box-sizing: border-box;
    }
    .sec-title {
        margin: 0 0 {{ $isBtech ? '6px' : '4px' }};
        padding: 1px 0 2px 7px;
        font-size: 11.5px;
        font-weight: 800;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        color: #0F2A4A;
        border-left: 3.5px solid #1E7BD8;
        border-bottom: 1px solid #E3E8EF;
        line-height: 1.25;
    }
    .check-icon {
        font-family: 'DejaVu Sans', sans-serif;
        font-weight: bold;
    }
    @media print {
        @page {
            size: A4 portrait;
            margin: {{ $isBtech ? '7mm 8mm 6mm 8mm' : '5mm 6mm 4mm 6mm' }};
        }
        body {
            background: #ffffff !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .toolbar {
            display: none !important;
        }
        .page-wrap {
            margin: 0 !important;
            padding: 0 !important;
            max-width: 100% !important;
            border: none !important;
            box-shadow: none !important;
            border-radius: 0 !important;
            page-break-inside: avoid !important;
        }
        .doc-attachment-page {
            margin: 0 !important;
            padding: 0 !important;
            max-width: 100% !important;
            border: none !important;
            box-shadow: none !important;
            border-radius: 0 !important;
            page-break-before: always !important;
            break-before: page !important;
            page-break-inside: avoid !important;
        }
        .no-print {
            display: none !important;
        }
    }
    .doc-attachment-page {
        max-width: 780px;
        margin: 18px auto 0 auto;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        box-shadow: 0 4px 18px rgba(15, 42, 74, 0.08);
        overflow: hidden;
        page-break-before: always;
        break-before: page;
        page-break-inside: avoid;
    }
</style>
</head>
<body>

@if(empty($isPdf))
<div class="toolbar" style="background:#0F2A4A; padding:8px 16px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 8px rgba(0,0,0,0.15);">
    <div style="color:#ffffff; font-weight:800; font-size:12.5px; display:flex; align-items:center;">
        Application Form &bull; {{ $student->name }} (ID: {{ $student->student_id }})
    </div>
    <div style="display:flex; gap:8px;">
        <a href="{{ request('from') ?: (url()->previous() ?: route('crm.stdsearch', ['tab' => 'stdsearch'])) }}" style="background:#334155; color:#ffffff; text-decoration:none; padding:5px 14px; border-radius:6px; font-weight:700; font-size:11px; display:inline-flex; align-items:center; border:1px solid rgba(255,255,255,0.25);">
            Back
        </a>
        <button type="button" onclick="window.print()" style="background:#ffffff; color:#0F2A4A; border:none; padding:5px 14px; border-radius:6px; font-weight:700; font-size:11px; cursor:pointer;">
            Print Form
        </button>
        <a href="{{ $downloadUrl ?? route('application.download', $student->id) }}" style="background:#2563eb; color:#ffffff; text-decoration:none; padding:5px 14px; border-radius:6px; font-weight:700; font-size:11px; display:inline-flex; align-items:center;">
            Download PDF
        </a>
    </div>
</div>
@endif

@if($isPhd)
@php
    $uploadedKeys = array_keys((array)($student->uploaded_files ?? []));
    $hasTenth = in_array('marksheet10', $uploadedKeys);
    $hasInter = in_array('marksheet12', $uploadedKeys);
    $hasUg = in_array('btech', $uploadedKeys) || in_array('ug_cmm', $uploadedKeys);
    $hasPg = in_array('mtech', $uploadedKeys) || in_array('pg', $uploadedKeys) || in_array('pg1_cmm', $uploadedKeys) || in_array('pg1_pc', $uploadedKeys) || in_array('pg2_cmm', $uploadedKeys) || in_array('pg2_pc', $uploadedKeys);
    $hasExp = in_array('experience', $uploadedKeys);
    $hasId = in_array('aadhaar', $uploadedKeys);
    $hasPhoto = in_array('photo', $uploadedKeys) || !empty($student->photo_path);

    $campusesList = \App\Models\Campus::where('is_active', true)->orWhereNull('is_active')->orderBy('campus_id')->get();
    if ($campusesList->isEmpty()) {
        $campusesList = collect([
            (object)['campus_id' => 1, 'campus_short_name' => 'Vignan Main Campus', 'campus_code' => 'VDM']
        ]);
    }
    $chkBox = fn(bool $checked) => $checked ? '&#9745;' : '&#9744;';
    $acadYearFull = \Modules\Crm\Models\CrmStudentRegistration::getAcademicYearInfo()['academic_year_full'];
@endphp
<style>
    .phd-page {
        max-width: 780px;
        margin: 12px auto;
        background: #ffffff;
        border: 1px solid #cfcdc7;
        padding: 18px 22px;
        font-family: Helvetica, Arial, sans-serif;
        font-size: 10.5px;
        line-height: 1.4;
        color: #1d1d1f;
    }
    .phd-h2 {
        background: #1e3a8a;
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
        margin: 12px 0 6px 0;
        padding: 5px 9px;
    }
    .phd-field-lbl {
        font-size: 9.5px;
        font-weight: 700;
        color: #1d1d1f;
        margin-bottom: 2px;
    }
    .phd-field-val {
        background: #fafaf8;
        border: 1px solid #cfcdc7;
        padding: 4px 7px;
        font-size: 10px;
        color: #1d1d1f;
    }
    .phd-tbl {
        width: 100%;
        border-collapse: collapse;
        margin-top: 4px;
    }
    .phd-tbl th, .phd-tbl td {
        border: 1px solid #cfcdc7;
        padding: 4px 6px;
        font-size: 9.5px;
        text-align: left;
        vertical-align: middle;
    }
    .phd-tbl th {
        background: #fafaf8;
        font-weight: 700;
    }
    .phd-chk {
        font-family: 'DejaVu Sans', sans-serif;
        font-size: 11px;
        margin-right: 2px;
    }
    @media print {
        .phd-page {
            margin: 0 !important;
            border: none !important;
            max-width: 100% !important;
            padding: 8px 10px !important;
        }
    }
</style>

<div class="phd-page">
    {{-- Header --}}
    <table style="width: 100%; border-collapse: collapse; border-bottom: 2px solid #1e3a8a; padding-bottom: 8px;">
        <tr>
            <td style="vertical-align: top; padding-bottom: 8px;">
                <table style="border-collapse: collapse;">
                    <tr>
                        <td style="vertical-align: middle; padding-right: 10px;">
                            <img src="{{ $logo }}" alt="Vignan's Logo" style="height: 52px; max-width: 72px;">
                        </td>
                        <td style="vertical-align: middle;">
                            <div style="font-size: 15px; font-weight: 800; color: #1e3a8a; line-height: 1.15;">
                                Vignan&#8217;s Foundation for Science, Technology &amp; Research
                            </div>
                            <div style="font-size: 9.5px; color: #5d5d63; margin-top: 2px;">(Deemed to be University)</div>
                        </td>
                    </tr>
                </table>
                <div style="font-size: 13px; font-weight: 800; color: #8c1c2e; margin-top: 6px;">Admission Information Form</div>
                <div style="font-size: 10.5px; font-weight: 700; color: #1d1d1f; margin-top: 2px;">Doctor of Philosophy (Ph.D.) Programme</div>
                <div style="font-size: 9.5px; margin-top: 5px; color: #1d1d1f;">
                    <span style="color: #5d5d63; font-weight: 700;">Admission year:</span> <strong>{{ $acadYearFull }}</strong>
                    &nbsp;&nbsp;&bull;&nbsp;&nbsp;
                    <span style="color: #5d5d63; font-weight: 700;">Application No.:</span> <strong>{{ $student->id }}</strong>
                    &nbsp;&nbsp;&bull;&nbsp;&nbsp;
                    <span style="color: #5d5d63; font-weight: 700;">CRM ID:</span> <strong>{{ $student->student_id }}</strong>
                </div>
            </td>
            <td style="width: 96px; text-align: right; vertical-align: top; padding-bottom: 8px;">
                <div style="width: 86px; height: 106px; border: 1px dashed #5d5d63; background: #fafaf8; text-align: center; overflow: hidden; margin-left: auto;">
                    @if(!empty($student->photo_path))
                        <img src="{{ $student->photo_path }}" alt="Candidate Photo" style="width: 86px; height: 106px; object-fit: cover; display: block;">
                    @else
                        <div style="padding-top: 34px; font-size: 8.5px; color: #5d5d63; line-height: 1.3;">Passport-size<br>colour photograph</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    {{-- 1. Personal Details --}}
    <div class="phd-h2">1 &nbsp;Personal details</div>
    <table style="width: 100%; border-collapse: separate; border-spacing: 6px 5px;">
        <tr>
            <td colspan="2">
                <div class="phd-field-lbl">Name of the candidate <span style="color:#8c1c2e;">*</span></div>
                <div class="phd-field-val" style="font-weight: 700;">{{ strtoupper($student->name ?: '-') }}</div>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <div class="phd-field-lbl">Father&#8217;s / Guardian&#8217;s name</div>
                <div class="phd-field-val">{{ strtoupper($student->father_name ?: ($student->parent_name ?: '-')) }}</div>
            </td>
        </tr>
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <div class="phd-field-lbl">Gender <span style="color:#8c1c2e;">*</span></div>
                <div style="padding: 3px 0; font-size: 10px;">
                    <span class="phd-chk">{!! $chkBox(strtolower($student->gender ?? '') === 'male') !!}</span> Male &nbsp;&nbsp;
                    <span class="phd-chk">{!! $chkBox(strtolower($student->gender ?? '') === 'female') !!}</span> Female &nbsp;&nbsp;
                    <span class="phd-chk">{!! $chkBox(!in_array(strtolower($student->gender ?? ''), ['male','female']) && !empty($student->gender) && $student->gender !== '-') !!}</span> Other
                </div>
            </td>
            <td style="width: 50%; vertical-align: top;">
                <div class="phd-field-lbl">Date of birth <span style="color:#8c1c2e;">*</span></div>
                <div class="phd-field-val">{{ $dob }}</div>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <div class="phd-field-lbl">Category</div>
                <div style="padding: 3px 0; font-size: 10px;">
                    <span class="phd-chk">{!! $chkBox(in_array(strtoupper($student->category ?? ''), ['GENERAL', 'OC', 'OPEN'])) !!}</span> General &nbsp;&nbsp;
                    <span class="phd-chk">{!! $chkBox(str_contains(strtoupper($student->category ?? ''), 'OBC') || str_contains(strtoupper($student->category ?? ''), 'BC')) !!}</span> OBC &nbsp;&nbsp;
                    <span class="phd-chk">{!! $chkBox(strtoupper($student->category ?? '') === 'SC') !!}</span> SC &nbsp;&nbsp;
                    <span class="phd-chk">{!! $chkBox(strtoupper($student->category ?? '') === 'ST') !!}</span> ST &nbsp;&nbsp;
                    <span class="phd-chk">{!! $chkBox(in_array(strtoupper($student->category ?? ''), ['PWD', 'PH', 'OTHER'])) !!}</span> PwD / Other
                </div>
            </td>
        </tr>
        <tr>
            <td style="width: 50%;">
                <div class="phd-field-lbl">Mobile no. <span style="color:#8c1c2e;">*</span></div>
                <div class="phd-field-val">{{ $student->phone ?: '-' }}</div>
            </td>
            <td style="width: 50%;">
                <div class="phd-field-lbl">Parent&#8217;s mobile <span style="color:#8c1c2e;">*</span></div>
                <div class="phd-field-val">{{ $student->father_phone ?: ($student->parent_phone ?: '-') }}</div>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <div class="phd-field-lbl">Email ID <span style="color:#8c1c2e;">*</span></div>
                <div class="phd-field-val">{{ $student->email ?: '-' }}</div>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <div class="phd-field-lbl">Address for communication</div>
                <div class="phd-field-val">{{ $student->address ?: '-' }}</div>
            </td>
        </tr>
        <tr>
            <td style="width: 50%;">
                <div class="phd-field-lbl">City / District</div>
                <div class="phd-field-val">{{ trim(($student->city !== '-' ? $student->city : '') . ($student->district !== '-' ? ', ' . $student->district : '')) ?: '-' }}</div>
            </td>
            <td style="width: 50%;">
                <div class="phd-field-lbl">State / PIN code</div>
                <div class="phd-field-val">{{ trim(($student->state !== '-' ? $student->state : '') . ($student->pincode !== '-' ? ' - ' . $student->pincode : '')) ?: '-' }}</div>
            </td>
        </tr>
    </table>

    {{-- 2. Programme Details --}}
    <div class="phd-h2">2 &nbsp;Programme details</div>
    <table style="width: 100%; border-collapse: separate; border-spacing: 6px 5px;">
        <tr>
            <td colspan="2">
                <div class="phd-field-lbl">Name of the specialization in Ph.D. programme <span style="color:#8c1c2e;">*</span></div>
                <div class="phd-field-val" style="font-weight: 700;">{{ $student->branch !== '-' ? $student->branch : ($student->program !== '-' ? $student->program : '-') }}</div>
            </td>
        </tr>
        <tr>
            <td style="width: 50%;">
                <div class="phd-field-lbl">VSAT / CRM ID</div>
                <div class="phd-field-val">{{ $student->student_id ?: '-' }}</div>
            </td>
            <td style="width: 50%;">
                <div class="phd-field-lbl">Research area</div>
                <div class="phd-field-val">{{ $student->program !== '-' ? $student->program : ($student->branch !== '-' ? $student->branch : '-') }}</div>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <div class="phd-field-lbl">Campus preference <span style="color:#8c1c2e;">*</span></div>
                <div style="padding: 3px 0; font-size: 10px;">
                    @foreach($campusesList as $c)
                        @php
                            $cShort = $c->campus_short_name ?: $c->campus_code;
                            $isSelectedCampus = (string)($student->campus_id ?? '') === (string)$c->campus_id
                                || (!empty($student->campus) && (str_contains(strtolower($student->campus), strtolower($cShort)) || str_contains(strtolower($student->campus), strtolower($c->campus_code ?? ''))))
                                || ($loop->first && empty($student->campus));
                        @endphp
                        <span class="phd-chk">{!! $chkBox($isSelectedCampus) !!}</span> {{ $cShort }} &nbsp;&nbsp;&nbsp;
                    @endforeach
                </div>
            </td>
        </tr>
    </table>

    {{-- 3. Academic Qualifications --}}
    <div class="phd-h2">3 &nbsp;Academic qualifications</div>
    <div class="phd-field-lbl" style="margin-top: 4px;">School education</div>
    <table class="phd-tbl">
        <thead>
            <tr><th>Examination</th><th>Board / School</th><th>Year of passing</th><th>Total marks</th><th>Marks obtained</th><th>Percentage</th></tr>
        </thead>
        <tbody>
            <tr>
                <td style="font-weight: 700; background: #fafaf8;">SSC</td>
                <td>{{ $student->academic->ssc_board !== '-' ? $student->academic->ssc_board : ($student->academic->ssc_school !== '-' ? $student->academic->ssc_school : '-') }}</td>
                <td>{{ $student->academic->ssc_year ?: '-' }}</td>
                <td>{{ $student->academic->ssc_marks_conducted ?: '-' }}</td>
                <td>{{ $student->academic->ssc_marks_earned ?: '-' }}</td>
                <td style="font-weight: 700; color: #1f6b3a;">{{ $student->academic->ssc_percentage ?: '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: 700; background: #fafaf8;">Intermediate</td>
                <td>{{ $student->academic->inter_board !== '-' ? $student->academic->inter_board : ($student->academic->inter_college !== '-' ? $student->academic->inter_college : '-') }}</td>
                <td>{{ $student->academic->inter_year ?: '-' }}</td>
                <td>{{ $student->academic->inter_marks_conducted ?: '-' }}</td>
                <td>{{ $student->academic->inter_marks_earned ?: '-' }}</td>
                <td style="font-weight: 700; color: #1f6b3a;">{{ $student->academic->inter_percentage ?: '-' }}</td>
            </tr>
        </tbody>
    </table>

    <div class="phd-field-lbl" style="margin-top: 8px;">UG &amp; PG programme details</div>
    <table class="phd-tbl">
        <thead>
            <tr><th>Programme</th><th>Programme with specialization</th><th>College / University</th><th>Year</th><th>Division / Status</th><th>% of marks</th><th>Mode of study</th></tr>
        </thead>
        <tbody>
            <tr>
                <td style="font-weight: 700; background: #fafaf8;">UG programme<br><span style="font-weight:400; color:#5d5d63; font-size:8.5px;">(weightage: 20%)</span></td>
                <td>B.Tech / Degree</td>
                <td>{{ $student->academic->ug_college !== '-' ? $student->academic->ug_college : ($student->academic->ug_board !== '-' ? $student->academic->ug_board : '-') }}</td>
                <td>{{ $student->academic->ug_year ?: '-' }}</td>
                <td>{{ $student->academic->ug_status ?: '-' }}</td>
                <td style="font-weight: 700; color: #1f6b3a;">{{ $student->academic->ug_percentage ?: '-' }}</td>
                <td>Regular</td>
            </tr>
            <tr>
                <td style="font-weight: 700; background: #fafaf8;">PG programme<br><span style="font-weight:400; color:#5d5d63; font-size:8.5px;">(weightage: 30%)</span></td>
                <td>M.Tech / Master&#8217;s</td>
                <td>{{ $student->academic->pg_college !== '-' ? $student->academic->pg_college : ($student->academic->pg_board !== '-' ? $student->academic->pg_board : '-') }}</td>
                <td>{{ $student->academic->pg_year ?: '-' }}</td>
                <td>{{ $student->academic->pg_status ?: '-' }}</td>
                <td style="font-weight: 700; color: #1f6b3a;">{{ $student->academic->pg_percentage ?: '-' }}</td>
                <td>{{ $student->academic->pg_study_type ?? 'Regular' }}</td>
            </tr>
            @if(!empty($student->academic->pg2_college) && $student->academic->pg2_college !== '-')
            <tr>
                <td style="font-weight: 700; background: #fafaf8;">PG programme 2</td>
                <td>Master&#8217;s (Additional)</td>
                <td>{{ $student->academic->pg2_college }}</td>
                <td>{{ $student->academic->pg2_year ?: '-' }}</td>
                <td>{{ $student->academic->pg2_status ?: '-' }}</td>
                <td style="font-weight: 700; color: #1f6b3a;">{{ $student->academic->pg2_percentage ?: '-' }}</td>
                <td>{{ $student->academic->pg2_study_type ?? 'Regular' }}</td>
            </tr>
            @endif
        </tbody>
    </table>

    {{-- 4. Enclosures Checklist --}}
    <div class="phd-h2">4 &nbsp;Enclosures checklist</div>
    <table style="width: 100%; border-collapse: collapse; font-size: 9.5px;">
        <tr>
            <td style="width: 50%; padding: 2px 4px;"><span class="phd-chk">{!! $chkBox($hasTenth) !!}</span> SSC / 10th marks memo</td>
            <td style="width: 50%; padding: 2px 4px;"><span class="phd-chk">{!! $chkBox($hasInter) !!}</span> Intermediate / 10+2 marks memo</td>
        </tr>
        <tr>
            <td style="padding: 2px 4px;"><span class="phd-chk">{!! $chkBox($hasUg) !!}</span> UG degree certificate &amp; marks memos</td>
            <td style="padding: 2px 4px;"><span class="phd-chk">{!! $chkBox($hasPg) !!}</span> PG degree certificate &amp; marks memos</td>
        </tr>
        <tr>
            <td style="padding: 2px 4px;"><span class="phd-chk">{!! $chkBox(false) !!}</span> GATE / CSIR / NET / CAT score card (if any)</td>
            <td style="padding: 2px 4px;"><span class="phd-chk">{!! $chkBox($hasExp) !!}</span> Experience certificate(s) (if any)</td>
        </tr>
        <tr>
            <td style="padding: 2px 4px;"><span class="phd-chk">{!! $chkBox(false) !!}</span> Publication proofs (if any)</td>
            <td style="padding: 2px 4px;"><span class="phd-chk">{!! $chkBox($student->category !== 'General' && $student->category !== 'OC' && $student->category !== '-') !!}</span> Caste / category certificate (if applicable)</td>
        </tr>
        <tr>
            <td style="padding: 2px 4px;"><span class="phd-chk">{!! $chkBox($hasId) !!}</span> Photo ID proof (Aadhaar / Passport etc.)</td>
            <td style="padding: 2px 4px;"><span class="phd-chk">{!! $chkBox($hasPhoto) !!}</span> Passport-size photographs</td>
        </tr>
    </table>

    {{-- 5. Declaration --}}
    <div class="phd-h2">5 &nbsp;Declaration by the candidate</div>
    <div style="border: 1px solid #cfcdc7; background: #fafaf8; padding: 8px 10px; font-size: 9.5px; line-height: 1.45;">
        I hereby declare that all the information furnished in this form is true and correct to the best of my knowledge and belief. I understand that any false information or suppression of facts will lead to the cancellation of my candidature / admission. I have read the eligibility criteria and admission procedure given at the end of this form and agree to abide by the rules and regulations of VFSTR.
        <div style="margin-top: 5px; font-weight: 700;">
            <span class="phd-chk">&#9745;</span> I agree to the declaration
        </div>
    </div>
    <table style="width: 100%; border-collapse: separate; border-spacing: 6px 5px; margin-top: 4px;">
        <tr>
            <td style="width: 33.33%;">
                <div class="phd-field-lbl">Place</div>
                <div class="phd-field-val">{{ $student->city !== '-' ? $student->city : ($student->district !== '-' ? $student->district : 'Guntur') }}</div>
            </td>
            <td style="width: 33.33%;">
                <div class="phd-field-lbl">Date</div>
                <div class="phd-field-val">{{ $student->applied_at ?: now()->format('d/m/Y') }}</div>
            </td>
            <td style="width: 33.33%;">
                <div class="phd-field-lbl">Signature of the candidate</div>
                <div class="phd-field-val">{{ $student->name }}</div>
            </td>
        </tr>
    </table>

    {{-- Eligibility & Admission Procedure --}}
    <div class="phd-h2">Eligibility criteria</div>
    <div style="font-size: 9px; line-height: 1.45; color: #1d1d1f;">
        <strong>Engineering streams:</strong> Full-time scholar: first class in both B.Tech and M.Tech, with scholarship. Part-time scholar: as per UGC rules, subject to written test and interview by VFSTR.<br>
        <strong>General qualification norms:</strong> Minimum 55% in post-graduation as per UGC rules (relaxable by 5% for SC / ST / OBC). Minimum 60% aggregate in qualifying degree.<br>
        <strong>Law &amp; Pharmaceutical sciences:</strong> LL.B. + regular full-time LL.M. (min 55%), or first class in B.Pharmacy &amp; M.Pharmacy / Pharm.D. (UGC NET / SET / GPAT preferred).
    </div>

    <div class="phd-h2">Admission procedure &amp; Selection weightage</div>
    <div style="font-size: 9px; line-height: 1.45;">
        <table class="phd-tbl" style="text-align: center; margin-bottom: 6px;">
            <tr>
                <th style="text-align:center;">UG degree<br><strong>20%</strong></th>
                <th style="text-align:center;">PG degree<br><strong>30%</strong></th>
                <th style="text-align:center;">Experience<br><strong>5%</strong></th>
                <th style="text-align:center;">Publications<br><strong>5%</strong></th>
                <th style="text-align:center;">Written test<br><strong>15%</strong></th>
                <th style="text-align:center;">Interview<br><strong>25%</strong></th>
                <th style="text-align:center; background:#eff6ff; color:#1e3a8a;">Total<br><strong>100%</strong></th>
            </tr>
        </table>
    </div>

    {{-- Office Use Only --}}
    <div style="margin-top: 8px; border: 1.5px dashed #cfcdc7; padding: 6px 10px 8px;">
        <div class="phd-h2" style="margin: 0 0 6px 0;">For office use only &#8211; Department verification</div>
        <table class="phd-tbl">
            <thead>
                <tr><th>Component</th><th>Basis of scoring</th><th>Max. marks</th><th>Marks awarded</th></tr>
            </thead>
            <tbody>
                <tr><td style="font-weight:700; background:#fafaf8;">UG degree details</td><td>Academic performance (% marks) &amp; institution last attended</td><td>20</td><td>_____</td></tr>
                <tr><td style="font-weight:700; background:#fafaf8;">PG degree details</td><td>Academic performance (% marks) &amp; institution last attended</td><td>30</td><td>_____</td></tr>
                <tr><td style="font-weight:700; background:#fafaf8;">Experience</td><td>1 mark for each year of experience</td><td>5</td><td>_____</td></tr>
                <tr><td style="font-weight:700; background:#fafaf8;">Publications</td><td>2 marks / journal paper &amp; 1 mark / conference paper</td><td>5</td><td>_____</td></tr>
                <tr><td colspan="2" style="font-weight:700; background:#fafaf8;">Total marks out of 60</td><td style="font-weight:700;">60</td><td>_____</td></tr>
                <tr><td style="font-weight:700; background:#fafaf8;">Written test</td><td>Exempted for GATE / CSIR / NET / CAT qualified candidates</td><td>15</td><td>_____</td></tr>
                <tr><td style="font-weight:700; background:#fafaf8;">Interview</td><td>Conducted by the department</td><td>25</td><td>_____</td></tr>
                <tr><td colspan="2" style="font-weight:700; background:#fafaf8;">Grand total (selection score)</td><td style="font-weight:700;">100</td><td>_____</td></tr>
            </tbody>
        </table>
        <div style="margin-top: 6px; font-size: 9px; color: #5d5d63;">
            Selection committee: BoR (Chairman) &middot; Head of the Department (Member) &middot; School Dean (Member) &middot; Dean R&amp;D (Member)
        </div>
    </div>
</div>
@else
<div class="page-wrap">

    {{-- Form Header Banner --}}
    <table style="width: 100%; border-collapse: collapse; background: #1DA1F2; border-bottom: 3.5px solid #2E5A97;">
        <tr>
            <td style="padding: {{ $isBtech ? '12px 18px' : '10px 16px' }}; vertical-align: middle; width: 50%;">
                <div style="background: #ffffff; border-radius: 6px; padding: 4px 10px; display: inline-block;">
                    <img src="{{ $logo }}" alt="Vignan's Logo" style="height: {{ $isBtech ? '48px' : '44px' }}; max-width: 200px; object-fit: contain; display: block;">
                </div>
                <div style="color: #F0F9FF; font-size: 8.5px; padding-top: 5px; letter-spacing: 0.2px;">
                    Application date: {{ ($student->applied_at ?? null) ?? now()->format('d/m/Y') }} &nbsp;|&nbsp; admissions.vignan.ac.in
                </div>
            </td>
            <td style="padding: {{ $isBtech ? '12px 18px' : '10px 16px' }}; vertical-align: middle; width: 50%; text-align: right;">
                <div style="color: #ffffff; font-size: {{ $isBtech ? '18px' : '17px' }}; font-weight: 800; letter-spacing: 0.5px;">APPLICATION FORM</div>
                <div style="color: #F0F9FF; font-size: 9.5px; line-height: 1.4; margin-top: 3px;">
                    University Admission Application<br>
                    Please read all details carefully before signing
                </div>
            </td>
        </tr>
    </table>

    <div style="padding: 0 10px 6px 10px;">

        {{-- Profile Strip --}}
        <div style="background: #ffffff; border: 1px solid #E3E8EF; border-radius: 8px; margin-top: -10px; overflow: hidden; position: relative; z-index: 2;">
            <table style="width: 100%; border-collapse: collapse; border: none; background: transparent;">
                <tr>
                    <td style="padding: {{ $isBtech ? '8px 12px' : '6px 10px' }}; width: 56px; vertical-align: middle;">
                        @if(!empty($student->photo_path))
                            <div style="width: 48px; height: 60px; border: 1px solid #cbd5e1; border-radius: 4px; overflow: hidden; background: #ffffff;">
                                <img src="{{ $student->photo_path }}" alt="Photo" style="width: 48px; height: 60px; object-fit: cover; display: block;">
                            </div>
                        @else
                            <div style="width: 48px; height: 60px; border: 1px solid #cbd5e1; background: #F8FAFC; text-align: center; font-size: 6.5px; color: #64748b; line-height: 1.3; padding-top: 15px; font-weight: 700; border-radius: 4px;">
                                AFFIX<br>PASSPORT<br>PHOTO
                            </div>
                        @endif
                    </td>
                    <td style="padding: {{ $isBtech ? '8px 12px' : '6px 10px' }}; vertical-align: middle;">
                        <div style="font-size: {{ $isBtech ? '14.5px' : '13.5px' }}; font-weight: 800; color: #0f172a; text-transform: uppercase; line-height: 1.2;">{{ $student->name }}</div>
                        <div style="color: #64748b; font-size: {{ $isBtech ? '10px' : '9.5px' }}; line-height: 1.45; margin-top: 3px;">
                            {{ $student->email }} &nbsp;|&nbsp; {{ $student->phone }}<br>
                            Applicant ID: <strong style="color: #0F2A4A;">{{ $student->student_id }}</strong> (App #: {{ $student->id }})
                        </div>
                    </td>
                    <td style="padding: {{ $isBtech ? '8px 12px' : '6px 10px' }}; vertical-align: middle; text-align: right;">
                        @if(!empty($student->is_paid))
                            <span style="display: inline-block; font-size: 8.5px; font-weight: 800; padding: 4px 10px; border-radius: 6px; color: #12875B; background: #E2F5EC; border: 1px solid #a7f3d0;">
                                PAYMENT {{ strtoupper($student->payment_status ?? 'COMPLETED') }}
                            </span>
                        @else
                            <span style="display: inline-block; font-size: 8.5px; font-weight: 800; padding: 4px 10px; border-radius: 6px; color: #b45309; background: #fef3c7; border: 1px solid #fde68a;">
                                PAYMENT PENDING
                            </span>
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        {{-- Allotment & Examination Schedule Bar --}}
        <table style="width: 100%; border-collapse: collapse; background: #ffffff; border: 1px solid #E3E8EF; border-radius: 8px; margin-top: {{ $isBtech ? '8px' : '5px' }};">
            <tr>
                <td style="padding: {{ $isBtech ? '7px 10px' : '5px 8px' }}; width: 33.33%; vertical-align: top;">
                    <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Allotted Program</div>
                    <div style="font-size: {{ $isBtech ? '11.5px' : '11px' }}; font-weight: 800; color: #0F2A4A; margin-top: 1px;">
                        {{ $student->program ?: 'B.Tech - Bachelor of Technology' }}
                    </div>
                    @if(!empty($student->branch))
                        <div style="font-size: 9.5px; color: #1E7BD8; font-weight: 700;">{{ $student->branch }}</div>
                    @endif
                </td>
                <td style="padding: {{ $isBtech ? '7px 10px' : '5px 8px' }}; width: 33.33%; vertical-align: top; border-left: 1px solid #E3E8EF;">
                    <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Allotted Campus</div>
                    <div style="font-size: {{ $isBtech ? '11.5px' : '11px' }}; font-weight: 800; color: #0F2A4A; margin-top: 1px;">
                        {{ $student->campus ?: 'Vignan Main Campus (Vadlamudi)' }}
                    </div>
                    <div style="font-size: 9.5px; color: #12875B; font-weight: 700;">Provisional Allotment Confirmed</div>
                </td>
                <td style="padding: {{ $isBtech ? '7px 10px' : '5px 8px' }}; width: 33.33%; vertical-align: top; border-left: 1px solid #E3E8EF;">
                    @if(($student->degree_level ?? '') !== 'phd')
                        <div>
                            <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Booked Entrance Exam Slot</div>
                            <div style="font-size: {{ $isBtech ? '11.5px' : '11px' }}; font-weight: 800; color: #0F2A4A; margin-top: 1px;">
                                {{ $student->exam_date ?: 'Stage 5 Scheduled' }}
                            </div>
                            <div style="font-size: 9.5px; color: #B25E09; font-weight: 700;">{{ $student->exam_slot ?: 'Session Assigned' }}</div>
                        </div>
                    @else
                        <div>
                            <div style="font-size: 8.5px; font-weight: 700; color: #64748b; text-transform: uppercase;">Entrance Examination</div>
                            <div style="font-size: {{ $isBtech ? '11.5px' : '11px' }}; font-weight: 800; color: #0F2A4A; margin-top: 1px;">
                                Exempted / Direct Ph.D
                            </div>
                            <div style="font-size: 9.5px; color: #12875B; font-weight: 700;">Departmental Evaluation</div>
                        </div>
                    @endif
                </td>
            </tr>
        </table>

        {{-- 2-Column: Personal Information & Address Information --}}
        <table style="width: 100%; border-collapse: collapse; margin-top: {{ $isBtech ? '8px' : '5px' }};">
            <tr>
                <td style="width: 50%; padding-right: 4px; vertical-align: top;">
                    {{-- 1. PERSONAL & PARENT INFORMATION --}}
                    <div class="sec-card">
                        <div class="sec-title">1. Candidate &amp; Parent Details</div>
                        <table style="width: 100%; border-collapse: collapse; font-size: {{ $isBtech ? '10.5px' : '10px' }};">
                            <tr><td style="width: 38%; color: #64748b; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">Candidate Name</td><td style="font-size: {{ $isBtech ? '12px' : '11.5px' }}; font-weight: 800; text-transform: uppercase; color: #0f172a; border-bottom: 1px solid #E3E8EF; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">{{ $student->name ?: 'N/A' }}</td></tr>
                            <tr><td style="color: #64748b; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">Father / Parent</td><td style="font-weight: 700; color: #0f172a; border-bottom: 1px solid #E3E8EF; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">{{ $student->parent_name ?: ($student->father_name ?: 'N/A') }}</td></tr>
                            <tr><td style="color: #64748b; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">Parent Contact</td><td style="font-weight: 700; color: #0f172a; border-bottom: 1px solid #E3E8EF; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">{{ $student->parent_phone ?: ($student->father_phone ?: 'N/A') }}</td></tr>
                            <tr><td style="color: #64748b; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">Candidate Phone</td><td style="font-weight: 700; color: #0f172a; border-bottom: 1px solid #E3E8EF; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">{{ $student->phone ?: 'N/A' }}</td></tr>
                            <tr><td style="color: #64748b; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">Email ID</td><td style="font-weight: 700; color: #0f172a; border-bottom: 1px solid #E3E8EF; padding: {{ $isBtech ? '3px 0' : '2px 0' }}; word-break: break-all;">{{ $student->email ?: 'N/A' }}</td></tr>
                            <tr><td style="color: #64748b; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">Date of Birth</td><td style="font-weight: 700; color: #0f172a; border-bottom: 1px solid #E3E8EF; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">{{ $dob }}</td></tr>
                            <tr><td style="color: #64748b; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">Gender</td><td style="font-weight: 700; color: #0f172a; border-bottom: 1px solid #E3E8EF; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">{{ $student->gender ?: 'N/A' }}</td></tr>
                            <tr><td style="color: #64748b; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">Category</td><td style="font-weight: 700; color: #0f172a; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">{{ $student->category ?: 'General' }}</td></tr>
                        </table>
                    </div>
                </td>
                <td style="width: 50%; padding-left: 4px; vertical-align: top;">
                    {{-- 2. ADDRESS INFORMATION --}}
                    <div class="sec-card">
                        <div class="sec-title">2. Permanent &amp; Contact Address</div>
                        <table style="width: 100%; border-collapse: collapse; font-size: {{ $isBtech ? '10.5px' : '10px' }};">
                            <tr><td style="width: 38%; color: #64748b; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">Door / Street</td><td style="font-weight: 700; color: #0f172a; border-bottom: 1px solid #E3E8EF; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">{{ $student->street ?: 'N/A' }}</td></tr>
                            <tr><td style="color: #64748b; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">Mandal / City</td><td style="font-weight: 700; color: #0f172a; border-bottom: 1px solid #E3E8EF; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">{{ $student->city ?: 'N/A' }}</td></tr>
                            <tr><td style="color: #64748b; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">District</td><td style="font-weight: 700; color: #0f172a; border-bottom: 1px solid #E3E8EF; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">{{ $student->district ?: 'N/A' }}</td></tr>
                            <tr><td style="color: #64748b; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">State</td><td style="font-weight: 700; color: #0f172a; border-bottom: 1px solid #E3E8EF; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">{{ $student->state ?: 'N/A' }}</td></tr>
                            <tr><td style="color: #64748b; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">Country</td><td style="font-weight: 700; color: #0f172a; border-bottom: 1px solid #E3E8EF; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">{{ $student->country ?: 'India' }}</td></tr>
                            <tr><td style="color: #64748b; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">PIN Code</td><td style="font-weight: 700; color: #0f172a; border-bottom: 1px solid #E3E8EF; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">{{ $student->pincode ?: 'N/A' }}</td></tr>
                            <tr><td style="color: #64748b; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">Admission Ref</td><td style="font-weight: 700; color: #0f172a; border-bottom: 1px solid #E3E8EF; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">#{{ $student->id }}</td></tr>
                            <tr><td style="color: #64748b; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">Student CRM ID</td><td style="font-weight: 700; color: #0f172a; padding: {{ $isBtech ? '3px 0' : '2px 0' }};">{{ $student->student_id ?: 'N/A' }}</td></tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        {{-- 3. QUALIFYING ACADEMIC RECORDS (FULL WIDTH TABLE) --}}
        <div class="sec-card" style="margin-top: {{ $isBtech ? '8px' : '5px' }};">
            <div class="sec-title">
                3. Qualifying Academic Qualifications (10th SSC &amp; 12th Intermediate{{ !empty($student->academic->ug_college) && $student->academic->ug_college !== '-' ? ', Undergraduate' : '' }}{{ !empty($student->academic->pg_college) && $student->academic->pg_college !== '-' ? ' &amp; Postgraduate' : '' }})
            </div>
            <table style="width: 100%; border-collapse: collapse; font-size: {{ $isBtech ? '10.5px' : '10px' }};">
                <thead>
                    <tr style="background: #F8FAFC; border-bottom: 1.5px solid #E2E8F0; text-align: left; color: #475569; font-weight: 800; font-size: 9.5px;">
                        <th style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; width: 17%;">Standard / Level</th>
                        <th style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; width: 26%;">School / College Name</th>
                        <th style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; width: 18%;">Board / University</th>
                        <th style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; width: 13%; text-align: center; font-weight: 800; color: #0F2A4A;">Group / Stream</th>
                        <th style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; width: 8%; text-align: center;">Year</th>
                        <th style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; width: 10%;">Roll / Hall Ticket</th>
                        <th style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; width: 8%; text-align: right;">Percentage</th>
                    </tr>
                </thead>
                <tbody>
                    {{-- 10th Standard --}}
                    <tr style="border-bottom: 1px solid #E3E8EF;">
                        <td style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; font-weight: 800; color: #0F2A4A;">
                            <span style="display: inline-block; background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; border-radius: 4px; padding: 2px 6px; font-size: 9px;">
                                10th Standard (SSC)
                            </span>
                        </td>
                        <td style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; font-weight: 700; color: #1e293b;">
                            {{ (!empty($student->academic->ssc_school) && $student->academic->ssc_school !== '-') ? $student->academic->ssc_school : '-' }}
                        </td>
                        <td style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; color: #475569;">
                            {{ (!empty($student->academic->ssc_board) && $student->academic->ssc_board !== '-') ? $student->academic->ssc_board : '-' }}
                        </td>
                        <td style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; text-align: center; color: #64748b; font-weight: 700;">-</td>
                        <td style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; text-align: center; font-weight: 700; color: #0F2A4A;">
                            {{ (!empty($student->academic->ssc_year) && $student->academic->ssc_year !== '-') ? $student->academic->ssc_year : '-' }}
                        </td>
                        <td style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; font-weight: 700; color: #0F2A4A;">
                            {{ (!empty($student->academic->ssc_roll) && $student->academic->ssc_roll !== '-') ? $student->academic->ssc_roll : '-' }}
                        </td>
                        <td style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; text-align: right; font-weight: 800; color: #16a34a;">
                            {{ (!empty($student->academic->ssc_percentage) && $student->academic->ssc_percentage !== 'N/A' && $student->academic->ssc_percentage !== '-') ? $student->academic->ssc_percentage : '-' }}
                        </td>
                    </tr>

                    {{-- 12th / Intermediate --}}
                    <tr style="{{ ((!empty($student->academic->ug_college) && $student->academic->ug_college !== '-') || ($student->degree_level ?? '') === 'mtech' || ($student->degree_level ?? '') === 'phd') ? 'border-bottom: 1px solid #E3E8EF;' : '' }}">
                        <td style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; font-weight: 800; color: #0F2A4A;">
                            <span style="display: inline-block; background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; border-radius: 4px; padding: 2px 6px; font-size: 9px;">
                                12th / Inter (10+2)
                            </span>
                        </td>
                        <td style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; font-weight: 700; color: #1e293b;">
                            {{ (!empty($student->academic->inter_college) && $student->academic->inter_college !== '-') ? $student->academic->inter_college : '-' }}
                        </td>
                        <td style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; color: #475569;">
                            {{ (!empty($student->academic->inter_board) && $student->academic->inter_board !== '-') ? $student->academic->inter_board : '-' }}
                        </td>
                        <td style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; text-align: center; font-weight: 800; color: #0F2A4A;">
                            {{ (!empty($student->academic->inter_group) && $student->academic->inter_group !== '-') ? $student->academic->inter_group : '-' }}
                        </td>
                        <td style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; text-align: center; font-weight: 700; color: #0F2A4A;">
                            {{ (!empty($student->academic->inter_year) && $student->academic->inter_year !== '-') ? $student->academic->inter_year : '-' }}
                        </td>
                        <td style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; font-weight: 700; color: #0F2A4A;">
                            {{ (!empty($student->academic->inter_roll) && $student->academic->inter_roll !== '-') ? $student->academic->inter_roll : '-' }}
                        </td>
                        <td style="padding: {{ $isBtech ? '5px 7px' : '3px 5px' }}; text-align: right; font-weight: 800; color: #16a34a;">
                            {{ (!empty($student->academic->inter_percentage) && $student->academic->inter_percentage !== 'N/A' && $student->academic->inter_percentage !== '-') ? $student->academic->inter_percentage : '-' }}
                        </td>
                    </tr>

                    {{-- Undergraduate (UG / Degree / B.Tech) --}}
                    @if((!empty($student->academic->ug_college) && $student->academic->ug_college !== '-') || ($student->degree_level ?? '') === 'mtech' || ($student->degree_level ?? '') === 'phd')
                    <tr style="{{ ((!empty($student->academic->pg_college) && $student->academic->pg_college !== '-') || ($student->degree_level ?? '') === 'phd') ? 'border-bottom: 1px solid #E3E8EF;' : '' }}">
                        <td style="padding: 4px 6px; font-weight: 800; color: #0F2A4A;">
                            <span style="display: inline-block; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; border-radius: 3px; padding: 1px 5px; font-size: 8.5px;">
                                Undergraduate (UG)
                            </span>
                        </td>
                        <td style="padding: 4px 6px; font-weight: 700; color: #1e293b;">
                            {{ (!empty($student->academic->ug_college) && $student->academic->ug_college !== '-') ? $student->academic->ug_college : '-' }}
                        </td>
                        <td style="padding: 4px 6px; color: #475569;">
                            {{ (!empty($student->academic->ug_board) && $student->academic->ug_board !== '-') ? $student->academic->ug_board : '-' }}
                        </td>
                        <td style="padding: 4px 6px; text-align: center; color: #64748b; font-weight: 700;">-</td>
                        <td style="padding: 4px 6px; text-align: center; font-weight: 700; color: #0F2A4A;">
                            {{ (!empty($student->academic->ug_year) && $student->academic->ug_year !== '-') ? $student->academic->ug_year : '-' }}
                        </td>
                        <td style="padding: 4px 6px; font-weight: 700; color: #0F2A4A;">
                            {{ (!empty($student->academic->ug_roll) && $student->academic->ug_roll !== '-') ? $student->academic->ug_roll : '-' }}
                        </td>
                        <td style="padding: 4px 6px; text-align: right; font-weight: 800; color: #16a34a;">
                            {{ (!empty($student->academic->ug_percentage) && $student->academic->ug_percentage !== 'N/A' && $student->academic->ug_percentage !== '-') ? $student->academic->ug_percentage : '-' }}
                        </td>
                    </tr>
                    @endif

                    {{-- Postgraduate 1 (PG 1 / Master's / M.Tech) --}}
                    @if((!empty($student->academic->pg_college) && $student->academic->pg_college !== '-') || ($student->degree_level ?? '') === 'phd')
                    <tr style="{{ ((!empty($student->academic->pg2_college) && $student->academic->pg2_college !== '-') || ($student->degree_level ?? '') === 'phd') ? 'border-bottom: 1px solid #E3E8EF;' : '' }}">
                        <td style="padding: 4px 6px; font-weight: 800; color: #0F2A4A;">
                            <span style="display: inline-block; background: #faf5ff; color: #7e22ce; border: 1px solid #e9d5ff; border-radius: 3px; padding: 1px 5px; font-size: 8.5px;">
                                Postgraduate 1
                            </span>
                        </td>
                        <td style="padding: 4px 6px; font-weight: 700; color: #1e293b;">
                            {{ (!empty($student->academic->pg_college) && $student->academic->pg_college !== '-') ? $student->academic->pg_college : '-' }}
                        </td>
                        <td style="padding: 4px 6px; color: #475569;">
                            {{ (!empty($student->academic->pg_board) && $student->academic->pg_board !== '-') ? $student->academic->pg_board : '-' }}
                        </td>
                        <td style="padding: 4px 6px; text-align: center; color: #64748b; font-weight: 700;">-</td>
                        <td style="padding: 4px 6px; text-align: center; font-weight: 700; color: #0F2A4A;">
                            {{ (!empty($student->academic->pg_year) && $student->academic->pg_year !== '-') ? $student->academic->pg_year : '-' }}
                        </td>
                        <td style="padding: 4px 6px; font-weight: 700; color: #0F2A4A;">
                            {{ (!empty($student->academic->pg_roll) && $student->academic->pg_roll !== '-') ? $student->academic->pg_roll : '-' }}
                        </td>
                        <td style="padding: 4px 6px; text-align: right; font-weight: 800; color: #16a34a;">
                            {{ (!empty($student->academic->pg_percentage) && $student->academic->pg_percentage !== 'N/A' && $student->academic->pg_percentage !== '-') ? $student->academic->pg_percentage : '-' }}
                        </td>
                    </tr>
                    @endif

                    {{-- Postgraduate 2 (PG 2 / Ph.D) --}}
                    @if((!empty($student->academic->pg2_college) && $student->academic->pg2_college !== '-') || ($student->degree_level ?? '') === 'phd')
                    <tr>
                        <td style="padding: 4px 6px; font-weight: 800; color: #0F2A4A;">
                            <span style="display: inline-block; background: #faf5ff; color: #7e22ce; border: 1px solid #e9d5ff; border-radius: 3px; padding: 1px 5px; font-size: 8.5px;">
                                Postgraduate 2
                            </span>
                        </td>
                        <td style="padding: 4px 6px; font-weight: 700; color: #1e293b;">
                            {{ (!empty($student->academic->pg2_college) && $student->academic->pg2_college !== '-') ? $student->academic->pg2_college : '-' }}
                        </td>
                        <td style="padding: 4px 6px; color: #475569;">
                            {{ (!empty($student->academic->pg2_board) && $student->academic->pg2_board !== '-') ? $student->academic->pg2_board : '-' }}
                        </td>
                        <td style="padding: 4px 6px; text-align: center; color: #64748b; font-weight: 700;">-</td>
                        <td style="padding: 4px 6px; text-align: center; font-weight: 700; color: #0F2A4A;">
                            {{ (!empty($student->academic->pg2_year) && $student->academic->pg2_year !== '-') ? $student->academic->pg2_year : '-' }}
                        </td>
                        <td style="padding: 4px 6px; font-weight: 700; color: #0F2A4A;">
                            {{ (!empty($student->academic->pg2_roll) && $student->academic->pg2_roll !== '-') ? $student->academic->pg2_roll : '-' }}
                        </td>
                        <td style="padding: 4px 6px; text-align: right; font-weight: 800; color: #16a34a;">
                            {{ (!empty($student->academic->pg2_percentage) && $student->academic->pg2_percentage !== 'N/A' && $student->academic->pg2_percentage !== '-') ? $student->academic->pg2_percentage : '-' }}
                        </td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>

        {{-- 2-Column: 4. Payment Information & 5. Verification Checklist --}}
        <table style="width: 100%; border-collapse: collapse; margin-top: {{ $isBtech ? '8px' : '5px' }};">
            <tr>
                <td style="width: 50%; padding-right: 4px; vertical-align: top;">
                    {{-- 4. PAYMENT INFORMATION --}}
                    <div class="sec-card">
                        <div class="sec-title">4. Application Fee</div>
                        <table style="width: 100%; border-collapse: collapse; font-size: {{ $isBtech ? '10.5px' : '10px' }};">
                            <tr><td style="width: 38%; color: #6B778A; padding: {{ $isBtech ? '3.5px 0' : '2px 0' }};">Paid Amount</td><td style="font-weight: 800; border-bottom: 1px solid #E3E8EF; padding: {{ $isBtech ? '3.5px 0' : '2px 0' }}; color: #15803d; font-size: {{ $isBtech ? '12px' : '11.5px' }};">{{ (!empty($student->payment_amount) && $student->payment_amount > 0) ? ('INR ' . number_format((float) $student->payment_amount)) : '-' }}</td></tr>
                            <tr><td style="color: #6B778A; padding: {{ $isBtech ? '3.5px 0' : '2px 0' }};">Payment Gateway</td><td style="font-weight: 700; color: #0f172a; border-bottom: 1px solid #E3E8EF; padding: {{ $isBtech ? '3.5px 0' : '2px 0' }};">{{ (!empty($student->payment_method) && $student->payment_method !== '-') ? $student->payment_method : '-' }}</td></tr>
                            <tr><td style="color: #6B778A; padding: {{ $isBtech ? '3.5px 0' : '2px 0' }};">Transaction Ref</td><td style="font-weight: 700; color: #0f172a; border-bottom: 1px solid #E3E8EF; padding: {{ $isBtech ? '3.5px 0' : '2px 0' }}; font-size: 9.5px; word-break: break-all;">{{ (!empty($student->transaction_id) && $student->transaction_id !== '-') ? $student->transaction_id : '-' }}</td></tr>
                            <tr><td style="color: #6B778A; padding: {{ $isBtech ? '3.5px 0' : '2px 0' }};">Accounts Status</td>
                                <td style="font-weight: 700; padding: {{ $isBtech ? '3.5px 0' : '2px 0' }};">
                                    @if(!empty($student->is_paid))
                                        <span style="display: inline-block; font-size: 8.5px; font-weight: 800; padding: 2.5px 8px; border-radius: 6px; color: #12875B; background: #E2F5EC; border: 1px solid #a7f3d0;">
                                            <span class="check-icon">&#10003;</span> {{ strtoupper($student->payment_status ?? 'COMPLETED') }} &amp; VERIFIED
                                        </span>
                                    @else
                                        <span style="display: inline-block; font-size: 8.5px; font-weight: 800; padding: 2.5px 8px; border-radius: 6px; color: #b45309; background: #fef3c7; border: 1px solid #fde68a;">
                                            PAYMENT PENDING
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                </td>
                <td style="width: 50%; padding-left: 4px; vertical-align: top;">
                    {{-- 5. DOCUMENTS UPLOAD SUMMARY --}}
                    <div class="sec-card">
                        <div class="sec-title">5. Document Verification Status</div>
                        @php
                            $onlyUploadedDocs = [];
                            $allDocsMeta = [
                                'marksheet10'   => '10th Marksheet',
                                'marksheet12'   => '12th Marksheet',
                                'btech'         => 'B.Tech / UG Memo',
                                'mtech'         => 'M.Tech / PG Memo',
                                'pg1_cmm'       => 'PG 1 CMM Memo',
                                'pg1_pc'        => 'PG 1 PC / OD',
                                'pg2_cmm'       => 'PG 2 CMM Memo',
                                'pg2_pc'        => 'PG 2 PC / OD',
                                'experience'    => 'Work Experience',
                                'aadhaar'       => 'Aadhaar Card',
                                'photo'         => 'Photo',
                                'tc'            => 'Transfer Cert.',
                                'study_conduct' => 'Study & Conduct',
                            ];
                            $stUploadedFiles = (array)($student->uploaded_files ?? []);
                            $stDocuments = (array)($student->documents ?? []);

                            // For UG / B.Tech, only show Aadhaar and Photo in the verification summary
                            if (!empty($isBtech)) {
                                $allowedBtechKeys = ['aadhaar', 'photo'];
                                $stUploadedFiles = array_intersect_key($stUploadedFiles, array_flip($allowedBtechKeys));
                                $stDocuments = array_intersect_key($stDocuments, array_flip($allowedBtechKeys));
                            }

                            foreach($stUploadedFiles as $uKey => $uData) {
                                if (!empty($uData['path']) || !empty($uData['url']) || !empty($uData['filename'])) {
                                    $uExt = strtoupper($uData['ext'] ?? pathinfo($uData['filename'] ?? '', PATHINFO_EXTENSION) ?: 'VERIFIED');
                                    $onlyUploadedDocs[$uKey] = [
                                        'label' => $uData['title'] ?? ($allDocsMeta[$uKey] ?? ucwords(str_replace('_', ' ', $uKey))),
                                        'ext' => $uExt,
                                    ];
                                }
                            }
                            foreach($stDocuments as $dKey => $dExt) {
                                if (!empty($dExt) && !isset($onlyUploadedDocs[$dKey])) {
                                    $cleanDExt = strtoupper(str_replace(['image/', 'application/'], '', $dExt));
                                    $onlyUploadedDocs[$dKey] = [
                                        'label' => $allDocsMeta[$dKey] ?? ucwords(str_replace('_', ' ', $dKey)),
                                        'ext' => $cleanDExt ?: 'VERIFIED',
                                    ];
                                }
                            }
                        @endphp
                        @if(empty($onlyUploadedDocs))
                            <div style="padding: {{ $isBtech ? '16px 8px' : '8px' }}; font-size: 9.5px; color: #64748b; font-style: italic; text-align: center;">
                                No documents uploaded yet.
                            </div>
                        @else
                            <table style="width: 100%; border-collapse: collapse;">
                                @foreach(array_chunk($onlyUploadedDocs, 2, true) as $dRow)
                                    <tr>
                                        @foreach($dRow as $dKey => $dInfo)
                                            <td style="width: 50%; padding: 2px;">
                                                <div style="border-radius: 4px; padding: {{ $isBtech ? '3px 7px' : '2px 6px' }}; font-size: 9px; font-weight: 700; display: flex; align-items: center; justify-content: space-between; background: #E2F5EC; color: #1B2430; border: 1px solid #a7f3d0;">
                                                    <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">{{ $dInfo['label'] }}</span>
                                                    <small style="color: #12875B; font-weight: 800; margin-left: 4px;"><span class="check-icon">&#10003;</span> {{ $dInfo['ext'] }}</small>
                                                </div>
                                            </td>
                                        @endforeach
                                        @if(count($dRow) === 1)
                                            <td style="width: 50%; padding: 2px;"></td>
                                        @endif
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        {{-- Instructions & Declaration (Matches Portal Preview) --}}
        <div style="background: #FFF8EA; border: 1px solid #F2DDB0; border-left: 3.5px solid #B25E09; border-radius: 6px; padding: {{ $isBtech ? '8px 12px' : '5px 9px' }}; margin-top: {{ $isBtech ? '9px' : '5px' }}; font-size: {{ $isBtech ? '8.5px' : '8px' }}; line-height: 1.45; color: #1B2430;">
            <strong style="color: #B25E09; letter-spacing: 0.3px;">INSTRUCTIONS &amp; DECLARATION</strong>
            <ul style="margin: 3px 0 0; padding-left: 14px;">
                <li>This is a submitted application form for your admission to Vignan University.</li>
                <li>For more details, phone: +91 863 2344700, 7799 427 427, Website: https://vignan.ac.in/admissions. For all information, discussions, and clarifications, please contact the Admissions Office at Vignan University.</li>
                <li>I hereby declare that all entries made in this application are authentic and true to the best of my knowledge.</li>
            </ul>
        </div>

        {{-- Signatures --}}
        <table style="width: 100%; border-collapse: collapse; margin-top: {{ $isBtech ? '22px' : '10px' }};">
            <tr>
                <td style="width: 33.33%; text-align: center; padding: 0 10px; color: #6B778A; font-size: 9px;">
                    <div style="border-top: 1px solid #6B778A; padding-top: 4px; font-weight: 700;">Signature of Parent / Guardian</div>
                </td>
                <td style="width: 33.33%; text-align: center; padding: 0 10px; color: #6B778A; font-size: 9px;">
                    <div style="border-top: 1px solid #6B778A; padding-top: 4px; font-weight: 700;">Date: {{ date('d/m/Y') }}</div>
                </td>
                <td style="width: 33.33%; text-align: center; padding: 0 10px; color: #6B778A; font-size: 9px;">
                    <div style="border-top: 1px solid #6B778A; padding-top: 4px; font-weight: 700;">Signature of Candidate</div>
                </td>
            </tr>
        </table>

        {{-- For Office Use Only --}}
        <div style="border: 1px solid #cbd5e1; background: #f8fafc; border-radius: 6px; padding: {{ $isBtech ? '6px 10px' : '4px 8px' }}; margin-top: {{ $isBtech ? '10px' : '5px' }}; font-size: {{ $isBtech ? '8.5px' : '8px' }}; color: #64748b;">
            <strong style="font-size: 8px; letter-spacing: 0.3px; display: block; margin-bottom: 3px; color: #0f172a;">FOR OFFICE USE ONLY &bull; UNIVERSITY ADMISSIONS DIRECTORATE</strong>
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="width: 33.33%;">Application No.: <strong>{{ $student->id }}</strong></td>
                    <td style="width: 33.33%;">Verification Officer: ________________</td>
                    <td style="width: 33.33%;">Approval Seal &amp; Date: _________</td>
                </tr>
            </table>
        </div>

        {{-- Footer --}}
        <div style="text-align: center; font-size: 8px; color: #6B778A; margin-top: {{ $isBtech ? '8px' : '4px' }};">
            Vignan's Foundation for Science, Technology &amp; Research (Deemed to be University) &nbsp;|&nbsp; https://admissions.vignan.ac.in
        </div>

    </div>
</div>
@endif

{{-- ATTACHED UPLOADED DOCUMENTS AT BOTTOM (Visible in Preview, Print Form, and Download PDF) --}}
@php
    $attachList = [];
    $rawAttached = (array)($student->uploaded_files ?? []);
    if (!empty($isBtech)) {
        $rawAttached = array_intersect_key($rawAttached, array_flip(['aadhaar', 'photo']));
    }
    foreach ($rawAttached as $aKey => $aItem) {
        if (!empty($aItem['path']) || !empty($aItem['abs_path']) || !empty($aItem['url'])) {
            $attachList[$aKey] = $aItem;
        }
    }
    $attachTotal = count($attachList);
    $attachIdx = 0;
@endphp

@if($attachTotal > 0)
    @foreach($attachList as $aKey => $aItem)
        @php
            $attachIdx++;
            $aExt = strtolower($aItem['ext'] ?? pathinfo($aItem['filename'] ?? '', PATHINFO_EXTENSION) ?: 'file');
            $aFileName = $aItem['filename'] ?? basename((string)($aItem['path'] ?? 'document'));
            $aTitle = $aItem['title'] ?? ($allDocsMeta[$aKey] ?? ucwords(str_replace('_', ' ', $aKey)));
            $aUrl = $aItem['url'] ?? (!empty($aItem['rel_path']) ? asset($aItem['rel_path']) : '');
            $aAbs = $aItem['abs_path'] ?? (is_file((string)($aItem['path'] ?? '')) ? $aItem['path'] : '');
            $isImg = in_array($aExt, ['jpg', 'jpeg', 'png', 'webp', 'gif']) || !empty($aItem['is_image']);
            $isPdfDoc = ($aExt === 'pdf');

            $imgDataUri = '';
            if ($isImg && !empty($aAbs) && is_file($aAbs)) {
                $rawBytes = @file_get_contents($aAbs);
                if (!empty($rawBytes)) {
                    $imgMime = match ($aExt) {
                        'png' => 'image/png',
                        'webp' => 'image/webp',
                        'gif' => 'image/gif',
                        default => 'image/jpeg',
                    };
                    $imgDataUri = 'data:' . $imgMime . ';base64,' . base64_encode($rawBytes);
                }
            }
            $imgSrc = $imgDataUri ?: $aUrl;
        @endphp

        <div class="doc-attachment-page">
            <div style="background: #0F2A4A; color: #ffffff; padding: 10px 14px; border-bottom: 3px solid #1E7BD8;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="vertical-align: middle;">
                            <div style="font-size: 8.5px; font-weight: 700; color: #93c5fd; text-transform: uppercase; letter-spacing: 0.4px;">
                                ATTACHED APPLICATION DOCUMENT &bull; ATTACHMENT {{ $attachIdx }} OF {{ $attachTotal }}
                            </div>
                            <div style="font-size: 13px; font-weight: 800; color: #ffffff; margin-top: 2px;">
                                {{ $aTitle }}
                            </div>
                            <div style="font-size: 9.5px; color: #e2e8f0; margin-top: 2px;">
                                File: <strong>{{ $aFileName }}</strong> ({{ strtoupper($aExt) }}) &bull; Application No: <strong>{{ $student->id }}</strong> &bull; Candidate: <strong>{{ $student->name }}</strong>
                            </div>
                        </td>
                        @if(empty($isPdf) && !empty($aUrl))
                        <td class="no-print" style="text-align: right; vertical-align: middle; white-space: nowrap;">
                            <a href="{{ $aUrl }}" target="_blank" style="background: #ffffff; color: #0F2A4A; text-decoration: none; padding: 4px 10px; border-radius: 4px; font-size: 10px; font-weight: 700; margin-right: 4px;">Open</a>
                            <a href="{{ $aUrl }}" download="{{ $aFileName }}" style="background: #16a34a; color: #ffffff; text-decoration: none; padding: 4px 10px; border-radius: 4px; font-size: 10px; font-weight: 700;">Download</a>
                        </td>
                        @endif
                    </tr>
                </table>
            </div>

            <div style="padding: 14px; text-align: center; background: #f8fafc;">
                @if($isImg && !empty($imgSrc))
                    <div style="background: #ffffff; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; display: inline-block;">
                        <img src="{{ $imgSrc }}" alt="{{ $aTitle }}" style="max-width: 100%; max-height: 220mm; width: auto; height: auto; display: block; margin: 0 auto;">
                    </div>
                @elseif($isPdfDoc)
                    @if(empty($isPdf) && !empty($aUrl))
                        <iframe class="no-print" src="{{ $aUrl }}#toolbar=0" style="width: 100%; height: 780px; border: 1px solid #cbd5e1; border-radius: 6px; background: #ffffff;"></iframe>
                    @endif
                    <div style="background: #ffffff; border: 1px dashed #94a3b8; border-radius: 6px; padding: 14px; margin-top: 8px; text-align: center; font-size: 10.5px; color: #334155;">
                        <strong>PDF Document Attached:</strong> {{ $aFileName }} &nbsp;|&nbsp; Status: <strong style="color: #15803d;">Verified &amp; Uploaded</strong>
                        @if(!empty($aUrl))
                            <div style="margin-top: 4px; font-size: 9.5px; color: #1e40af; word-break: break-all;">{{ $aUrl }}</div>
                        @endif
                    </div>
                @else
                    <div style="background: #ffffff; border: 1px dashed #94a3b8; border-radius: 6px; padding: 18px; font-size: 10.5px; color: #334155;">
                        <strong>Document Attached:</strong> {{ $aFileName }} ({{ strtoupper($aExt) }})
                    </div>
                @endif
            </div>
        </div>
    @endforeach
@endif

@if (!empty($autoPrint) || request()->has('print'))
<script>
    window.addEventListener('load', function() {
        setTimeout(function() {
            window.print();
        }, 300);
    });
</script>
@endif
</body>
</html>

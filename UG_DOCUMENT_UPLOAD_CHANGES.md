# UG / B.Tech Document Upload Streamlining Guide

This guide outlines exactly where and what code to modify to streamline document uploads for **UG / B.Tech** applicants while keeping all documents intact for **PG (M.Tech, MBA, MCA, etc.)** and **Ph.D** candidates.

---

## 1. Summary of Changes

### For UG / B.Tech Candidates:
Only **2 documents** will be requested:
1. **Candidate Aadhaar Card** (`aadhaar`)
2. **Passport Size Photograph** (`photo`)

### Documents Removed for UG / B.Tech only:
1. ~~10th SSC Marks Memo~~ (`marksheet10`)
2. ~~12th Intermediate / Diploma Memo~~ (`marksheet12`)
3. ~~Work Experience Letter / Certificate~~ (`experience`)
4. ~~Transfer Certificate (TC)~~ (`tc`)
5. ~~Study & Conduct Certificate~~ (`study_conduct`)

> [!NOTE]
> For **M.Tech / PG** and **Ph.D**, all relevant academic memos, degree certificates, experience letters, and conduct certificates remain untouched and required as configured.

---

## 2. File Modification Details

### File 1: Applicant Portal Document Upload View
**Path**: `crm/Modules/Dashboards/resources/views/index.blade.php`

#### A. Document Definitions Array (`$docDefinitions` around line 4122)

**Location**: Search for `// Document Definitions` or `$docDefinitions = [` inside Stage 3.

**Current (Old) Code**:
```php
    'marksheet10' => [
        'icon' => '📜',
        'title' => '10th SSC Marks Memo',
        'sub' => 'Class X original certificate or DigiLocker attested copy',
        'levels' => 'btech mtech phd',
        'is_common' => false,
        'is_required' => false,
    ],
    'marksheet12' => [
        'icon' => '📑',
        'title' => '12th Intermediate / Diploma Memo',
        'sub' => 'Short memo or internet copy with principal attestation',
        'levels' => 'btech mtech phd',
        'is_common' => false,
        'is_required' => false,
    ],
    ...
    'experience' => [
        'icon' => '💼',
        'title' => 'Work Experience Letter / Certificate',
        'sub' => 'Service certificate or work experience letter (Optional)',
        'levels' => 'btech mtech phd',
        'is_common' => false,
        'is_required' => false,
    ],
    'aadhaar' => [
        'icon' => '🪪',
        'title' => 'Candidate Aadhaar Card',
        'sub' => 'Government proof of identity & native address',
        'levels' => 'btech mtech phd',
        'is_common' => true,
        'is_required' => false,
    ],
    'photo' => [
        'icon' => '🖼️',
        'title' => 'Passport Size Photograph',
        'sub' => 'Recent studio color photo with white background',
        'levels' => 'btech mtech phd',
        'is_common' => true,
        'is_required' => false,
    ],
    'tc' => [
        'icon' => '🏛️',
        'title' => 'Transfer Certificate (TC)',
        'sub' => 'Original TC from last attended Junior College / School',
        'levels' => 'btech mtech phd',
        'is_common' => true,
        'is_required' => false,
    ],
    'study_conduct' => [
        'icon' => '📋',
        'title' => 'Study & Conduct Certificate',
        'sub' => 'Bonafide certificate covering Class VI to Qualifying Exam',
        'levels' => 'btech mtech phd',
        'is_common' => true,
        'is_required' => false,
    ],
```

**Updated (New) Code**:
Remove `'btech'` from `'levels'` for the 5 specified documents:
```php
    'marksheet10' => [
        'icon' => '📜',
        'title' => '10th SSC Marks Memo',
        'sub' => 'Class X original certificate or DigiLocker attested copy',
        'levels' => 'mtech phd', // <-- 'btech' removed
        'is_common' => false,
        'is_required' => false,
    ],
    'marksheet12' => [
        'icon' => '📑',
        'title' => '12th Intermediate / Diploma Memo',
        'sub' => 'Short memo or internet copy with principal attestation',
        'levels' => 'mtech phd', // <-- 'btech' removed
        'is_common' => false,
        'is_required' => false,
    ],
    ...
    'experience' => [
        'icon' => '💼',
        'title' => 'Work Experience Letter / Certificate',
        'sub' => 'Service certificate or work experience letter (Optional)',
        'levels' => 'mtech phd', // <-- 'btech' removed
        'is_common' => false,
        'is_required' => false,
    ],
    'aadhaar' => [
        'icon' => '🪪',
        'title' => 'Candidate Aadhaar Card',
        'sub' => 'Government proof of identity & native address',
        'levels' => 'btech mtech phd', // <-- Keep btech
        'is_common' => true,
        'is_required' => false,
    ],
    'photo' => [
        'icon' => '🖼️',
        'title' => 'Passport Size Photograph',
        'sub' => 'Recent studio color photo with white background',
        'levels' => 'btech mtech phd', // <-- Keep btech
        'is_common' => true,
        'is_required' => false,
    ],
    'tc' => [
        'icon' => '🏛️',
        'title' => 'Transfer Certificate (TC)',
        'sub' => 'Original TC from last attended Junior College / School',
        'levels' => 'mtech phd', // <-- 'btech' removed
        'is_common' => true,
        'is_required' => false,
    ],
    'study_conduct' => [
        'icon' => '📋',
        'title' => 'Study & Conduct Certificate',
        'sub' => 'Bonafide certificate covering Class VI to Qualifying Exam',
        'levels' => 'mtech phd', // <-- 'btech' removed
        'is_common' => true,
        'is_required' => false,
    ],
```

---

#### B. Stage 3 Slots Config for Read-Only / Summary Card (`$stage3SlotsConfig` around line 5670)

**Location**: Search for `$stage3SlotsConfig = [` inside the applicant status card section.

**Current (Old) Code**:
```php
    $stage3SlotsConfig = [
        'marksheet10' => [
            'title' => '10th SSC Marks Memo',
            'levels' => ['btech', 'mtech', 'phd'],
            'required' => false,
            'desc' => 'Class X secondary academic certificate',
        ],
        'marksheet12' => [
            'title' => '12th Intermediate / Diploma Memo',
            'levels' => ['btech', 'mtech', 'phd'],
            'required' => false,
            'desc' => 'Class XII / Intermediate (10+2) marks memo',
        ],
        ...
        'experience' => [
            'title' => 'Work Experience Letter / Certificate',
            'levels' => ['btech', 'mtech', 'phd'],
            'required' => false,
            'desc' => 'Service certificate or work experience letter',
        ],
        'aadhaar' => [
            'title' => 'Candidate Aadhaar Card',
            'levels' => ['btech', 'mtech', 'phd'],
            'required' => false,
            'desc' => 'Government identity and native address proof',
        ],
        'photo' => [
            'title' => 'Passport Size Photograph',
            'levels' => ['btech', 'mtech', 'phd'],
            'required' => false,
            'desc' => 'Color passport photograph with white background',
        ],
        'tc' => [
            'title' => 'Transfer Certificate (TC)',
            'levels' => ['btech', 'mtech', 'phd'],
            'required' => false,
            'desc' => 'Transfer certificate issued by last attended institution',
        ],
        'study_conduct' => [
            'title' => 'Study & Conduct Certificate',
            'levels' => ['btech', 'mtech', 'phd'],
            'required' => false,
            'desc' => 'Bonafide and study conduct certificate',
        ],
    ];
```

**Updated (New) Code**:
```php
    $stage3SlotsConfig = [
        'marksheet10' => [
            'title' => '10th SSC Marks Memo',
            'levels' => ['mtech', 'phd'], // <-- 'btech' removed
            'required' => false,
            'desc' => 'Class X secondary academic certificate',
        ],
        'marksheet12' => [
            'title' => '12th Intermediate / Diploma Memo',
            'levels' => ['mtech', 'phd'], // <-- 'btech' removed
            'required' => false,
            'desc' => 'Class XII / Intermediate (10+2) marks memo',
        ],
        ...
        'experience' => [
            'title' => 'Work Experience Letter / Certificate',
            'levels' => ['mtech', 'phd'], // <-- 'btech' removed
            'required' => false,
            'desc' => 'Service certificate or work experience letter',
        ],
        'aadhaar' => [
            'title' => 'Candidate Aadhaar Card',
            'levels' => ['btech', 'mtech', 'phd'], // <-- Keep btech
            'required' => false,
            'desc' => 'Government identity and native address proof',
        ],
        'photo' => [
            'title' => 'Passport Size Photograph',
            'levels' => ['btech', 'mtech', 'phd'], // <-- Keep btech
            'required' => false,
            'desc' => 'Color passport photograph with white background',
        ],
        'tc' => [
            'title' => 'Transfer Certificate (TC)',
            'levels' => ['mtech', 'phd'], // <-- 'btech' removed
            'required' => false,
            'desc' => 'Transfer certificate issued by last attended institution',
        ],
        'study_conduct' => [
            'title' => 'Study & Conduct Certificate',
            'levels' => ['mtech', 'phd'], // <-- 'btech' removed
            'required' => false,
            'desc' => 'Bonafide and study conduct certificate',
        ],
    ];
```

---

### File 2: Application Printable & Download PDF Form
**Path**: `crm/Modules/Dashboards/resources/views/application-form.blade.php`

**Location**: Inside Section 5 `5. Document Verification Status` around line 500.

**Current (Old) Code**:
```php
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
```

**Updated (New) Code**:
Filter the document list so that if `$isBtech` is true, only `aadhaar` and `photo` are displayed on the printed form summary:
```php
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

    // For UG / B.Tech, only show Aadhaar and Photo in the verification summary
    if (!empty($isBtech)) {
        $allowedBtechKeys = ['aadhaar', 'photo'];
        $stUploadedFiles = array_intersect_key($stUploadedFiles, array_flip($allowedBtechKeys));
        $stDocuments = array_intersect_key($stDocuments, array_flip($allowedBtechKeys));
    }
```

---

## 3. Verification & Testing Checklist

1. Log in with a **B.Tech / UG** student account:
   - Go to **Step 3: Document Uploads**.
   - Confirm only **2 cards** appear: **Candidate Aadhaar Card** and **Passport Size Photograph**.
   - Verify that 10th Memo, 12th Memo, Work Experience, TC, and Conduct Certificate are not shown.
2. Log in with an **M.Tech (PG)** or **Ph.D** student account:
   - Confirm that all academic memos (10th, 12th, B.Tech memo, PG memos, TC, Conduct, Experience) remain visible.
3. Run `php artisan view:clear` to ensure Blade cache reflects the changes.

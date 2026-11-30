# Implementation Changelog & Release Notes (Saturday 28-Nov & Monday 30-Nov)

This document contains a comprehensive record of the enhancements, UI/UX modernizations, bug fixes, git merges, and document upload optimizations implemented across the VFSTR CRM & Admissions portal on **Saturday, 28 November 2026** and **Monday, 30 November 2026**.

---

## Table of Contents
1. [UG / B.Tech Document Upload Streamlining (Monday 30-Nov)](#1-ug--btech-document-upload-streamlining-monday-30-nov)
2. [Git Synchronization: Merge from origin/K1 (Monday 30-Nov)](#2-git-synchronization-merge-from-origink1-monday-30-nov)
3. [Exams Slot Data Single-Line Filter Toolbar (Saturday 28-Nov)](#3-exams-slot-data-single-line-filter-toolbar-saturday-28-nov)
4. [TotalDetails Common Topbar & Role-Switcher Integration (Saturday 28-Nov)](#4-totaldetails-common-topbar--role-switcher-integration-saturday-28-nov)
5. [Summary of Modified Files](#5-summary-of-modified-files)

---

## 1. UG / B.Tech Document Upload Streamlining (Monday 30-Nov)

### Problem:
Undergraduate (B.Tech / UG) applicants previously had 7 upload cards displayed during Step 3 (Document Uploads). Many documents such as Intermediate/Diploma memos, Transfer Certificates (TC), Study/Conduct certificates, and Work Experience certificates were unnecessary at initial registration and caused student drop-offs.

### Solution:
- Reduced documents required for **B.Tech / UG** down to strictly **2 essential cards**:
  1. **Candidate Aadhaar Card** (`aadhaar`)
  2. **Passport Size Photograph** (`photo`)
- Removed the following 5 documents from the B.Tech view:
  - ~~10th SSC Marks Memo~~ (`marksheet10`)
  - ~~12th Intermediate / Diploma Memo~~ (`marksheet12`)
  - ~~Work Experience Letter / Certificate~~ (`experience`)
  - ~~Transfer Certificate (TC)~~ (`tc`)
  - ~~Study & Conduct Certificate~~ (`study_conduct`)
- **Preserved all documents for PG & Ph.D**: M.Tech and Ph.D applicants still see all respective academic memos, provisional certificates, and experience letters.
- Filtered the printable application PDF form (`application-form.blade.php`) so that only Aadhaar and Photo appear under the document verification block for B.Tech students.

#### Code Changes:
**File 1: `crm/Modules/Dashboards/resources/views/index.blade.php`**
```php
// In $docDefinitions (Line ~4122) and $stage3SlotsConfig (Line ~5670):
// Removed 'btech' from 'levels', retaining only 'mtech phd':
'marksheet10'   => [ 'levels' => 'mtech phd', ... ],
'marksheet12'   => [ 'levels' => 'mtech phd', ... ],
'experience'    => [ 'levels' => 'mtech phd', ... ],
'tc'            => [ 'levels' => 'mtech phd', ... ],
'study_conduct' => [ 'levels' => 'mtech phd', ... ],

// Only Aadhaar and Photo keep 'btech':
'aadhaar'       => [ 'levels' => 'btech mtech phd', ... ],
'photo'         => [ 'levels' => 'btech mtech phd', ... ],
```

**File 2: `crm/Modules/Dashboards/resources/views/application-form.blade.php`**
```php
// In Section 5: Document Verification Status (Line ~515)
if (!empty($isBtech)) {
    $allowedBtechKeys = ['aadhaar', 'photo'];
    $stUploadedFiles = array_intersect_key($stUploadedFiles, array_flip($allowedBtechKeys));
    $stDocuments = array_intersect_key($stDocuments, array_flip($allowedBtechKeys));
}
```

---

## 2. Git Synchronization: Merge from origin/K1 (Monday 30-Nov)

### Description:
Pulled and merged branch `origin/K1` into local branch `v1`.

### Key Merge Updates:
- Integrated commit `205091f` from K1:
  - Updated Error Logs KPI `menu_id` from `130` to `131` in `Modules/Auth/app/Services/MenuSyncService.php` to prevent menu ID collision with `TotalDetails` (`menu_id = 130`, code `EXAM00004`).
- Merge commit: `eb07407` (`Merge remote-tracking branch 'origin/K1' into v1`).

---

## 3. Exams Slot Data Single-Line Filter Toolbar (Saturday 28-Nov)

**File Location**: `crm/Modules/Dashboards/resources/views/exam/examslotdata.blade.php`

### Problem:
The filter toolbar occupied 3 vertical stacked lines with redundant labels and separate button rows, taking up valuable screen real estate above the examination schedule ledger.

### Solution:
- Condensed all filter controls into a single, compact horizontal bar:
  - `Year` dropdown (82px)
  - `Month` dropdown (90px)
  - `Slot 1 / Slot 2` compact toggle pills
  - `Inter Group` multi-select dropdown with checkboxes (110px)
  - `Start Date` & `End Date` inputs (110px each)
  - `Search` live input (130px)
  - `Reset` button (30px height)
  - `Total: N` badge & `Download` CSV button
- Applied `flex-wrap: nowrap`, `overflow-x: auto`, and standardized height to `30px` across all controls.

---

## 4. TotalDetails Common Topbar & Role-Switcher Integration (Saturday 28-Nov)

**File Location**: `crm/Modules/Dashboards/resources/views/exam/totaldetails.blade.php`

### Enhancements:
- Replaced the hardcoded topbar badges with the standardized enterprise navigation template matching **Exams Slot Data**:
  - **Left**: Live status indicator badge: `Exams / • Total Details`
  - **Right**: Quick-action button: `👥 Student Data` (`route('crm.stddata')`)
  - **Role Switcher**: Full `@include('layouts.role-switcher')` component providing:
    - User avatar initial (`K` for Kamalesh)
    - Username & active role display (`KAMALESH - CRM Incharge`)
    - Role-switching dropdown
    - Sign out icon button (`↪`)

---

## 5. Summary of Modified Files

| File Path | Description of Changes |
| :--- | :--- |
| `Modules/Dashboards/resources/views/index.blade.php` | Streamlined UG document uploads (only Aadhaar & Photo for B.Tech). |
| `Modules/Dashboards/resources/views/application-form.blade.php` | Filtered printable PDF verification section to Aadhaar & Photo for B.Tech. |
| `Modules/Dashboards/resources/views/exam/examslotdata.blade.php` | Condensed filter toolbar from 3 lines to a clean single horizontal bar. |
| `Modules/Dashboards/resources/views/exam/totaldetails.blade.php` | Integrated common topbar header with breadcrumb badge, student data button, and role-switcher. |
| `Modules/Auth/app/Services/MenuSyncService.php` | Pulled from K1: Error Logs KPI menu_id set to 131. |
| `CHANGELOG_DOCUMENTATION.md` | Full system implementation documentation. |
| `UG_DOCUMENT_UPLOAD_CHANGES.md` | Dedicated guide for UG document upload reduction. |

# VFSTR Admissions CRM - Comprehensive System Changes & Implementation Guide

**Document Version:** 2.0  
**Updated:** November 30, 2026  
**Target Environment:** Local & Production (`v1` branch)  
**Primary URLs Covered:**
1. [Total Details - All Registered Students Directory](http://localhost:8000/exam/TotalDetails)
2. [Exams Slot Data - V-SAT Examination Schedule](http://localhost:8000/exam/examslotdata)
3. [Personal Coupon Generation & Tracking Table](http://localhost:8000/crm/percoupongen?tab=couponinfo)

---

## Executive Summary

This document details all structural, functional, and visual changes made across the three core modules of the VFSTR Admissions CRM, ensuring complete consistency across:
- **Exams Module**: Total Details student ledger & Exam Slot bookings tracking.
- **CRM Module**: Student Personal Coupon Generation, receipt linking, and Ph.D student filtering.
- **Applicant Dashboard Module**: Streamlined document uploads for B.Tech/UG vs PG/Ph.D.

---

## 1. Total Details Directory (`/exam/TotalDetails`)

- **URL:** [http://localhost:8000/exam/TotalDetails](http://localhost:8000/exam/TotalDetails)
- **Controller:** `Modules\Dashboards\Http\Controllers\ExamController@totalDetails`
- **View:** `Modules/Dashboards/resources/views/exam/totaldetails.blade.php`
- **Routes:**
  - `GET /exam/TotalDetails` (Named: `exam.totaldetails`)
  - `GET /exam/totaldetails` (Lowercase alias)
  - `GET /exam/TotalDetails/export` (Named: `exam.totaldetails.export`)

### Key Features & Architecture
1. **Master Directory Table:**
   - Aggregates student registration data from `crm.student_registration` with eager loading of relations: `personalInfo`, `academicDetails`, `payDetail`, `examSchedule`, `program`, `branch`, `campus`, `country`, and `state`.
2. **Top Management Navigation & Role Switcher:**
   - Incorporates the standardized enterprise top navigation bar with live user role pill, notification bell, user avatar, and an active role switcher supporting multi-role CRM personnel.
3. **Stat Metric Counter Cards:**
   - **Total Registrations**: Real-time count of all applicants.
   - **UG Candidates**: Students registered under undergraduate programs (B.Tech, BBA, BCA, B.Pharm, etc.).
   - **PG Candidates**: Students registered under postgraduate programs (M.Tech, MBA, MCA, etc.).
   - **Ph.D / Doctoral**: Research scholars and doctoral candidates.
   - **Fee Paid Count**: Students with confirmed payment status.
   - **Exam Slots Booked**: Candidates who have successfully scheduled their V-SAT slot.
4. **1-Line Condensed Responsive Filter Bar:**
   - Filters: **Program Level** (All, UG, PG, Ph.D), **Program** (Dynamically populated from `master.programs`), **Branch** (Dynamically populated from `master.branches`), **Fee Status** (All, Paid, Pending), **Search Box** (Live query against Application #, CRM ID, Candidate Name, Mobile, Email), and **Reset Button**.
5. **Candidate Deep-Dive Drawer / Modal:**
   - Clicking any applicant row opens a comprehensive slide-over drawer displaying:
     - **Personal Details**: Full name, mobile, email, gender, DOB, Aadhaar, blood group, social category, nationality, parent names, parent mobile numbers, permanent and correspondence addresses.
     - **Academic Particulars**: 10th SSC (Board, School, Hall Ticket, Year, GPA/Marks), 12th Intermediate / Diploma (Group: MPC, BiPC, MBiPC, Board, College, Hall Ticket, Year, Marks/Percentage), UG Degree Details (for PG/Ph.D candidates), and PG Particulars (for Doctoral scholars).
     - **Finance & Receipt Details**: Base fee, applied coupons (Default and Personal), net amount paid, transaction ID, bank reference number, payment mode, and verified timestamp.
     - **Examination Slot Booking**: Booked date, assigned slot (Slot 1 / Slot 2), exam status, and hall ticket eligibility.
6. **Data Export Engine:**
   - Dedicated Excel / CSV export endpoint (`/exam/TotalDetails/export`) that honors all active filter and search constraints.

---

## 2. Exams Slot Data Ledger (`/exam/examslotdata`)

- **URL:** [http://localhost:8000/exam/examslotdata](http://localhost:8000/exam/examslotdata)
- **Controller:** `Modules\Dashboards\Http\Controllers\ExamController@slotData`
- **View:** `Modules/Dashboards/resources/views/exam/examslotdata.blade.php`
- **Recent Commit:** `2316436` (*style(exam): condense examslotdata filter toolbar to single line*)

### Key Features & Updates
1. **Single-Line Filter Toolbar:**
   - **Before:** Filter inputs were stacked across 3 vertical lines, consuming excessive vertical screen space.
   - **After:** Condensed into a single horizontal, flex-wrap responsive toolbar containing:
     - **Year Dropdown**: Extracted distinct exam years (default: current year).
     - **Month Dropdown**: January through December selector.
     - **Slot Multi-Select Check-Pills**:
       - `Slot 1 (11 AM - 1 PM)`: Indigo badge checkbox.
       - `Slot 2 (2 PM - 4 PM)`: Purple badge checkbox.
     - **Inter Group Dropdown**: MPC, BiPC, MBiPC, MEC, CEC, Vocational, etc., dynamically populated from `academicDetails.pu2_group`.
     - **Date Range Pickers**: Start Date (`dd-mm-yyyy`) and End Date (`dd-mm-yyyy`).
     - **Search Box**: Instant client-side search across Application #, Name, Mobile, CRM ID.
     - **Reset Button**: Single-click filter reset.
2. **Metric Summary Cards:**
   - **Total Bookings**: Total number of booked examination slots.
   - **Slot 1 (11 AM - 1 PM)**: Total bookings in morning session.
   - **Slot 2 (2 PM - 4 PM)**: Total bookings in afternoon session.
   - **Confirmed Status**: Confirmed and active test schedules.
3. **Slot Data Ledger Table:**
   - Columns: `#`, `APPLICATION #`, `CANDIDATE NAME`, `PHONE NO`, `CRM ID`, `PROGRAM`, `BRANCH`, `INTER GROUP`, `SCHEDULED DATE`, `SLOT`, `STATUS`, and `ACTIONS`.
   - Distinct colored badges for Slot 1 (Blue) and Slot 2 (Purple).
   - Direct link to view full applicant dossier.

---

## 3. Student Personal Coupon Generation & Tracking (`/crm/percoupongen?tab=couponinfo`)

- **URL:** [http://localhost:8000/crm/percoupongen?tab=couponinfo](http://localhost:8000/crm/percoupongen?tab=couponinfo)
- **Controller:** `Modules\Crm\Http\Controllers\CrmController@index`
- **View:** `Modules/Crm/resources/views/index.blade.php`
- **Recent Commits:**
  - `9692fa2`: Isolate personal coupons into `finance.couponinfo_personal` table
  - `faf30ce`: Remove 4 early bird tier cards on couponinfo tab
  - `b54e16b`: Rename title & toggle single action button
  - `b8cda96`: Link receipt details to actions & payment status, and filter out Ph.D students

### Key Features & Logic Rules
1. **Table Isolation & Data Source:**
   - Personal coupons strictly query and persist to `finance.couponinfo_personal` via `Modules\Finance\Models\CouponInfoPersonal`.
   - The general batch coupons remain exclusively in `finance.couponinfo`.
2. **Ph.D / Doctoral Student Exclusion:**
   - As requested (*"the list of students are from personal detalis table no need to show phd student here"*):
   - Only students with existing records in `crm.student_personal_info` are included.
   - Explicit exclusion of all Ph.D / Doctoral students implemented at both **Database Query** and **Blade Rendering** levels:
     - `programlevel NOT LIKE '%PHD%' AND programlevel NOT LIKE '%DOCTOR%'`
     - `crmid NOT LIKE 'PHD%'`
     - `program_name NOT LIKE '%PHD%' AND program_short_name NOT LIKE '%PHD%'`
3. **Actions Column Intelligence:**
   - Evaluates whether the applicant has completed payment based on existence of a record in `finance.receiptdetails` (`Modules\Finance\Models\ReceiptDetail`) or verified PayU transaction.
   - **If Paid (Receipt Exists):** Displays the **Receipt** button (`openPaymentWizard`), opening the official modal displaying the receipt number, payment date, fee payable, discounts, payment mode, and verified badge.
   - **If Unpaid (No Receipt):** Displays the **Coupon** button (`openPersonalCouponModal`), opening the personal coupon generation modal to assign the discounted coupon code.
4. **Payment Status Column Intelligence:**
   - **Paid:** Shows green **`✓ Paid`** badge with the official receipt number (e.g., `REC-2026-20261127-7E679E`) displayed directly underneath.
   - **Unpaid:** Shows amber **`Pending`** badge.
5. **Personal Coupon & Fee Breakdown:**
   - Personal Coupon Code follows the standard university naming pattern: `2611<last_digits>P1` (e.g., `26110001P1`).
   - Displays Default Coupon (`27EARLYB100` - ₹ 200/500 discount), Personal Coupon (₹ 500 discount), and Net Payable Fee.

---

## 4. "Anything Missed?" Verification & Quality Checklist

| Area | Requirement / Check | Status | Verification Note |
|---|---|---|---|
| **Exams / TotalDetails** | URL accessible & rendered without error |  PASSED | Tested with `ExamController@totalDetails`, returns HTTP 200 (155 KB payload) |
| **Exams / TotalDetails** | Search & Filters functional |  PASSED | Filter by Program, Branch, Fee Status, and Search keywords tested |
| **Exams / TotalDetails** | Excel Export route active |  PASSED | `/exam/TotalDetails/export` registered and working |
| **Exams / Slot Data** | Single-line condensed toolbar |  PASSED | Verified responsive flex-wrap layout; 3-line filter condensed to 1 line |
| **Exams / Slot Data** | Slot 1 & Slot 2 distinction |  PASSED | Indigo badge (11 AM - 1 PM) and Purple badge (2 PM - 4 PM) rendered |
| **CRM / Coupon Info** | Exclude Ph.D candidates |  PASSED | All 3 Ph.D applicants (`2027000007`, `2027000008`, `2027000015`) filtered out |
| **CRM / Coupon Info** | Students from personal details |  PASSED | Enforced `has('personalInfo')` constraint; exactly 14 non-Ph.D students rendered |
| **CRM / Coupon Info** | Actions: Receipt vs Coupon |  PASSED | Paid students show **Receipt** button; Unpaid students show **Coupon** button |
| **CRM / Coupon Info** | Payment Status: Paid vs Pending |  PASSED | Paid students show `✓ Paid` + receipt number; Unpaid show `Pending` |
| **Applicant Dashboard** | Document Upload Streamlining |  PASSED | UG/B.Tech only uploads Aadhaar & Photo; 5 redundant certificates hidden for UG |
| **Git Synchronization** | Pushed to remote `origin/v1` |  PASSED | Clean working tree; latest commit `b8cda96` pushed to GitHub |
| **Application Cache** | Blade compiled view cache |  PASSED | Executed `artisan view:clear` cleanly |

---

## 5. Summary of Files Changed

1. `Modules/Crm/app/Http/Controllers/CrmController.php`
2. `Modules/Crm/resources/views/index.blade.php`
3. `Modules/Dashboards/app/Http/Controllers/ExamController.php`
4. `Modules/Dashboards/resources/views/exam/examslotdata.blade.php`
5. `Modules/Dashboards/resources/views/exam/totaldetails.blade.php`
6. `Modules/Dashboards/resources/views/index.blade.php` (UG Document Upload Streamlining)
7. `LEADS_ALLOCATION_COMPARISON.md`

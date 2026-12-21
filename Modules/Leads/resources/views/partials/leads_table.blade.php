@if(($activeTab ?? '') === 'allocation')
    <div class="table-responsive">
        <table class="tele-table">
            <thead>
                <tr>
                    <th style="width: 42px; text-align: center; vertical-align: middle;">
                        <input type="checkbox" id="selectAllLeadsCheckbox" onchange="toggleSelectAllLeads(this.checked)" title="Select all leads on this page" style="width: 17px; height: 17px; accent-color: #10b981; cursor: pointer; border-radius: 4px; vertical-align: middle;">
                    </th>
                    <th>Phone Number</th>
                    <th>Timestamp</th>
                    <th>Empcode</th>
                    <th>Allocated Timestamp</th>
                </tr>
            </thead>
            <tbody id="teleTableBody">
                @forelse($leads as $lead)
                    @php
                        $leadPhone = (string) ($lead->phoneno ?? '');
                        $leadAppNo = !empty($lead->applino) ? (string) $lead->applino : '0';
                        $hasEmpCode = !empty($lead->empcode) && $lead->empcode !== '0';
                        $empCodeVal = $hasEmpCode ? $lead->empcode : '0';

                        $cleanPhone = preg_replace('/\D/', '', $leadPhone);
                        $isCompleted = (
                            (!empty($cleanPhone) && isset($examScheduledPhones) && $examScheduledPhones->contains($cleanPhone)) ||
                            (!empty($leadAppNo) && $leadAppNo !== '0' && isset($examScheduledApplis) && $examScheduledApplis->contains($leadAppNo))
                        );

                        $leadTimestamp = '0';
                        if (!empty($lead->log_timestamp)) {
                            $leadTimestamp = $lead->log_timestamp instanceof \DateTimeInterface 
                                ? $lead->log_timestamp->format('Y-m-d H:i:s') 
                                : (string) $lead->log_timestamp;
                        } elseif (!empty($lead->enquirydate)) {
                            $leadTimestamp = $lead->enquirydate instanceof \DateTimeInterface 
                                ? $lead->enquirydate->format('Y-m-d H:i:s') 
                                : (string) $lead->enquirydate;
                        }

                        $allocTimestamp = '0';
                        if ($hasEmpCode && !empty($lead->allocated_at)) {
                            $allocTimestamp = $lead->allocated_at instanceof \DateTimeInterface 
                                ? $lead->allocated_at->format('Y-m-d H:i:s') 
                                : (string) $lead->allocated_at;
                        }
                    @endphp
                    <tr id="row-lead-{{ $leadPhone }}" style="{{ $isCompleted ? 'background-color: #f0fdf4;' : ($hasEmpCode ? 'background-color: #f8fafc;' : '') }}">
                        <td style="text-align: center; vertical-align: middle;">
                            <input type="checkbox" 
                                   class="lead-select-chk" 
                                   value="{{ $leadAppNo }}" 
                                   data-phone="{{ $leadPhone }}" 
                                   data-name="{{ $leadPhone }}" 
                                   onchange="updateSelectedLeadsCount()" 
                                   style="width: 17px; height: 17px; accent-color: #10b981; cursor: pointer; border-radius: 4px; vertical-align: middle;">
                        </td>
                        <td>
                            <div style="font-weight: 700; color: #0f172a; font-family: 'JetBrains Mono', monospace; font-size: 0.88rem;">
                                {{ $leadPhone }}
                            </div>
                        </td>
                        <td>
                            <div style="color: #334155; font-family: 'JetBrains Mono', monospace; font-size: 0.82rem;">
                                {{ $leadTimestamp }}
                            </div>
                        </td>
                        <td>
                            @if($isCompleted)
                                <span style="display: inline-flex; align-items: center; gap: 4px; font-size: 0.76rem; background: #dcfce7; color: #15803d; border: 1.5px solid #86efac; border-radius: 4px; padding: 2px 8px; font-weight: 800; font-family: 'JetBrains Mono', monospace;" title="Student in exam schedule (Completed)">
                                    ✓ Done
                                </span>
                            @elseif($hasEmpCode)
                                <span style="display: inline-flex; align-items: center; gap: 4px; font-size: 0.78rem; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; border-radius: 4px; padding: 2px 8px; font-weight: 700; font-family: 'JetBrains Mono', monospace;">
                                    👤 {{ $empCodeVal }}
                                </span>
                            @else
                                <span style="font-weight: 600; color: #64748b; font-family: 'JetBrains Mono', monospace; font-size: 0.82rem;">0</span>
                            @endif
                        </td>
                        <td>
                            @if($allocTimestamp !== '0')
                                <span style="color: #0f172a; font-weight: 600; font-family: 'JetBrains Mono', monospace; font-size: 0.82rem;">
                                    {{ $allocTimestamp }}
                                </span>
                            @else
                                <span style="font-weight: 600; color: #64748b; font-family: 'JetBrains Mono', monospace; font-size: 0.82rem;">0</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 3rem 1.5rem; color: #94a3b8;">
                            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 0.5rem;">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <div>No leads found in leads table.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@elseif(($activeTab ?? '') === 'allotted')
    <div id="allottedTopScroll" class="allotted-top-scroll" aria-hidden="true">
        <div id="allottedTopScrollInner" style="height: 1px;"></div>
    </div>
    <div id="allottedTableScroll" class="table-responsive allotted-table-scroll">
        <table class="tele-table" id="allottedLeadsTable">
            <thead>
                <tr>
                    <th class="sticky-phone-col" style="white-space: nowrap;">Phone Number</th>
                    <th style="white-space: nowrap;">Application</th>
                    <th style="white-space: nowrap;">CRM ID</th>
                    <th style="white-space: nowrap;">Current Step</th>
                    <th style="text-align: center; white-space: nowrap;">Register Form</th>
                    <th style="text-align: center; white-space: nowrap;">Personal Details</th>
                    <th style="text-align: center; white-space: nowrap;">Academic Info</th>
                    <th style="text-align: center; white-space: nowrap;">Document Upload</th>
                    <th style="text-align: center; white-space: nowrap;">Fee Payment</th>
                    <th style="text-align: center; white-space: nowrap;">Exam Slot Booking</th>
                </tr>
            </thead>
            <tbody id="teleTableBody">
                @forelse($leads as $lead)
                    @php
                        $leadPhone = (string) ($lead->phoneno ?? '0');
                        $leadAppli = (!empty($lead->student_applinano) && $lead->student_applinano !== '0') 
                            ? (string) $lead->student_applinano 
                            : ((!empty($lead->applino) && $lead->applino !== '0') ? (string) $lead->applino : '0');
                        $leadCrmId = (!empty($lead->personal_crmid) && $lead->personal_crmid !== '0')
                            ? (string) $lead->personal_crmid
                            : ((!empty($lead->crmid) && $lead->crmid !== '0') ? (string) $lead->crmid : '0');

                        // Lookup student registration if loaded
                        $std = null;
                        if (isset($studentByAppli) && $leadAppli !== '0') {
                            $std = $studentByAppli->get($leadAppli);
                        }
                        if (!$std && isset($studentByPhone) && $leadPhone !== '0') {
                            $std = $studentByPhone->get($leadPhone);
                        }

                        if ($std) {
                            if (($leadAppli === '0' || empty($leadAppli)) && !empty($std->applinano)) {
                                $leadAppli = (string)$std->applinano;
                            }
                            if (($leadCrmId === '0' || empty($leadCrmId)) && !empty($std->crmid)) {
                                $leadCrmId = (string)$std->crmid;
                            }
                        }

                        $leadKey = ($leadAppli !== '0' && !empty($leadAppli)) ? $leadAppli : $leadPhone;

                        // 1. Student Created Timestamp
                        $studentCreatedTs = '0';
                        if (!empty($lead->lead_log_timestamp)) {
                            $studentCreatedTs = $lead->lead_log_timestamp instanceof \DateTimeInterface 
                                ? $lead->lead_log_timestamp->format('Y-m-d H:i:s') 
                                : date('Y-m-d H:i:s', strtotime($lead->lead_log_timestamp));
                        } elseif (!empty($lead->lead_enquirydate)) {
                            $studentCreatedTs = $lead->lead_enquirydate instanceof \DateTimeInterface 
                                ? $lead->lead_enquirydate->format('Y-m-d') 
                                : (string) $lead->lead_enquirydate;
                        }

                        // 2. Allocated Timestamp
                        $allocatedTs = '0';
                        if (!empty($lead->assigndatetime)) {
                            $allocatedTs = $lead->assigndatetime instanceof \DateTimeInterface 
                                ? $lead->assigndatetime->format('Y-m-d H:i:s') 
                                : date('Y-m-d H:i:s', strtotime($lead->assigndatetime));
                        } elseif (!empty($lead->lead_allocated_at)) {
                            $allocatedTs = $lead->lead_allocated_at instanceof \DateTimeInterface 
                                ? $lead->lead_allocated_at->format('Y-m-d H:i:s') 
                                : date('Y-m-d H:i:s', strtotime($lead->lead_allocated_at));
                        }

                        $leadProgUpper = strtoupper(trim((string)($std?->programlevel ?? ($lead->student_program ?? ''))));
                        $isPhdLead = str_contains($leadProgUpper, 'PHD') || str_contains($leadProgUpper, 'DOCTOR') || str_starts_with(strtoupper((string)$leadAppli), 'PHD');

                        $allowedStages = ($leadAppli !== '0' && isset($stageEligibilityMap[$leadAppli]))
                            ? $stageEligibilityMap[$leadAppli]
                            : \App\Services\TelecallerService::defaultAllowedStages($isPhdLead);

                        $lastStageTask = ($leadPhone !== '0' && isset($latestStageTasksByPhone[$leadPhone]))
                            ? $latestStageTasksByPhone[$leadPhone]
                            : (($leadAppli !== '0' && isset($latestStageTasksByAppli[$leadAppli])) ? $latestStageTasksByAppli[$leadAppli] : null);

                        $lastOverallTask = ($leadPhone !== '0' && isset($latestTaskByPhone[$leadPhone]))
                            ? $latestTaskByPhone[$leadPhone]
                            : (($leadAppli !== '0' && isset($latestTaskByAppli[$leadAppli])) ? $latestTaskByAppli[$leadAppli] : $lastStageTask);

                        $currentStep = \App\Services\TelecallerService::resolveCurrentStep(
                            $lead->empcode ?? null,
                            $allowedStages,
                            $lastStageTask?->stage_name ?? null,
                            $isPhdLead
                        );
                        $badgeStyle = \App\Services\TelecallerService::getStageBadgeStyle($currentStep);

                        $candidateName = $std?->personalInfo?->name ?? ($std?->name ?? ($lead->student_name ?: 'Candidate'));
                        $candidateProgram = $std?->program?->program_name ?? ($std?->programlevel ?? ($lead->student_program ?: 'UG Program'));
                        $candidateRemarks = $lastOverallTask?->stage_remark ?: ($lead->student_remarks ?: '');
                        $callPersonVal = $lastOverallTask?->stage_callperson ?: 'Student / Candidate';
                        $callDateTimeVal = $lastOverallTask?->stage_calltime ? \Carbon\Carbon::parse($lastOverallTask->stage_calltime)->format('d-m-Y h:i A') : now()->format('d-m-Y h:i A');
                        $callDurationVal = $lastOverallTask?->stage_call_duration ?: '5 mins';

                        // Stages completion checks
                        // 1. Telecaller Stage
                        $hasTcCall = !empty($lastOverallTask);
                        $tcPill = $hasTcCall ? 'pill-done' : 'pill-na';
                        $tcText = $hasTcCall ? '✅' : '⏳';

                        // 2. Register Form
                        $hasReg = ($leadAppli !== '0' && $leadAppli !== '00000000') || !empty($std);
                        $regPill = $hasReg ? 'pill-done' : 'pill-na';
                        $regText = $hasReg ? '✅' : '⏳';

                        // 3. Personal Details
                        $perInfo = $std?->personalInfo ?? $std?->personal;
                        $hasPer = (!empty($perInfo) && !empty($perInfo->gender)) || in_array(strtolower((string)($std?->stage1 ?? '')), ['completed', 'paid', 'approved', 'done']);
                        $perPill = $hasPer ? 'pill-done' : 'pill-na';
                        $perText = $hasPer ? '✅' : '⏳';

                        // 4. Academic Info
                        $acaInfo = $std?->academicDetails ?? $std?->academic;
                        $hasAca = (!empty($acaInfo) && (!empty($acaInfo->tenth_school_name) || !empty($acaInfo->pu2_college_name))) || in_array(strtolower((string)($std?->stage2 ?? '')), ['completed', 'approved', 'done']);
                        $acaPill = $hasAca ? 'pill-done' : 'pill-na';
                        $acaText = $hasAca ? '✅' : '⏳';

                        // 5. Document Upload
                        $docInfo = $std?->uploads;
                        $hasDoc = !empty($docInfo) || in_array(strtolower((string)($std?->stage3 ?? '')), ['completed', 'approved', 'done']);
                        $docPill = $hasDoc ? 'pill-done' : 'pill-na';
                        $docText = $hasDoc ? '✅' : '⏳';

                        // 6. Fee Payment
                        $hasPaidRecord = in_array(strtolower((string)($std?->stage4 ?? '')), ['paid', 'completed', 'approved', 'done']) 
                            || ($std?->payDetail && ($std->payDetail->txnstatus === 'success' || (float)($std->payDetail->paidamount ?? 0) > 0))
                            || !empty($std?->receipt);
                        $feePill = $hasPaidRecord ? 'pill-done' : 'pill-na';
                        $feeText = $hasPaidRecord ? '✅' : '⏳';

                        // 7. Exam Slot Booking
                        $slotInfo = $std?->examSchedule;
                        $isSlotBooked = !$isPhdLead && (in_array(strtolower((string)($std?->stage5 ?? '')), ['completed', 'approved', 'done', 'booked', 'paid']) || !empty($slotInfo));
                        $slotPill = ($isPhdLead || $isSlotBooked) ? 'pill-done' : 'pill-na';
                        $slotText = $isPhdLead ? 'Exempted' : ($isSlotBooked ? '✅' : '⏳');

                        // Data payloads for the stage modal
                        $personalData = [
                            'isFilled' => $hasPer,
                            'parentName' => $perInfo?->parent_name ?: '-',
                            'parentPhone' => $perInfo?->parentphono ?: '-',
                            'dob' => $perInfo?->dob ? \Carbon\Carbon::parse($perInfo->dob)->format('d/m/Y') : '-',
                            'gender' => $perInfo?->gender ?: '-',
                            'caste' => $perInfo?->caste_category ?: '-',
                            'village' => $perInfo?->village ?: '-',
                            'city' => $perInfo?->city_mandal ?: '-',
                            'district' => $perInfo?->district ?: '-',
                            'state' => $perInfo?->state ?: '-',
                            'pincode' => $perInfo?->pincode ?: '-',
                            'referredBy' => $perInfo?->referedby ?: '-',
                        ];

                        $academicData = [
                            'isFilled' => $hasAca,
                            'tenthSchool' => $acaInfo?->tenth_school_name ?: '-',
                            'tenthBoard' => $acaInfo?->tenth_study_board ?: '-',
                            'tenthCity' => $acaInfo?->tenth_school_city ?: '-',
                            'tenthYear' => $acaInfo?->tenth_passed_year ?: '-',
                            'tenthMarks' => $acaInfo?->tenth_marks_earned ?: ($acaInfo?->tenth_percentage ? $acaInfo->tenth_percentage . '%' : '-'),
                            'interCollege' => $acaInfo?->pu2_college_name ?: '-',
                            'interBoard' => $acaInfo?->pu2_study_board ?: '-',
                            'interCity' => $acaInfo?->pu2_college_city ?: '-',
                            'interYear' => $acaInfo?->pu2_passed_year ?: '-',
                            'interMarks' => $acaInfo?->pu2_marks_earned ?: ($acaInfo?->pu2_percentage ? $acaInfo->pu2_percentage . '%' : '-'),
                            'interStatus' => $acaInfo?->pu2_current_status ?: '-',
                            'ugCollege' => $acaInfo?->ug_college_name ?: '-',
                            'ugUniversity' => $acaInfo?->ug_university_board ?: '-',
                            'ugYear' => $acaInfo?->ug_passed_year ?: '-',
                            'ugMarks' => $acaInfo?->ug_marks_earned ?: ($acaInfo?->ug_percentage ? $acaInfo->ug_percentage . '%' : '-'),
                            'pgCollege' => $acaInfo?->pg_college_name ?: '-',
                            'pgUniversity' => $acaInfo?->pg_university_board ?: '-',
                            'pgYear' => $acaInfo?->pg_passed_year ?: '-',
                            'pgMarks' => $acaInfo?->pg_marks_earned ?: ($acaInfo?->pg_percentage ? $acaInfo->pg_percentage . '%' : '-'),
                        ];

                        $persCouponObj = ($leadAppli !== '0' && isset($personalCouponsByAppli)) ? $personalCouponsByAppli->get($leadAppli) : null;
                        $baseFeeVal = (float) ($std?->payDetail?->feepayable ?: 1200.00);
                        if ($hasPaidRecord) {
                            $defCouponCode = $std?->payDetail?->defcoupon ?: ($activeDefaultCoupon?->couponsno ?? 'None');
                            $defDiscountVal = (float) ($std?->payDetail?->defcouponamount ?: ($std?->receipt?->defcouponamount ?? 0));
                            $perCouponCode = $std?->payDetail?->percoupon ?: ($persCouponObj?->couponsno ?? '');
                            $perDiscountVal = (float) ($std?->payDetail?->percouponamount ?: ($std?->receipt?->percouponamount ?? 0));
                            $perCouponTypeVal = strtoupper(trim((string) ($std?->payDetail?->percoupon_type ?: ($persCouponObj?->coupontype ?? ($perCouponCode ? 'PERSONAL' : '')))));
                            $counsellerIdVal = (string) ($std?->payDetail?->counseller_id ?: ($perCouponTypeVal === 'COUNSELLER' ? ($persCouponObj?->counseller_id ?: $persCouponObj?->log_userid) : ''));
                            $totalDiscountVal = (float) ($std?->payDetail?->totalcouponamount ?: ($std?->receipt?->totalcouponamount ?? min($baseFeeVal, $defDiscountVal + $perDiscountVal)));
                            $paidOrNetVal = (float) ($std?->payDetail?->paidamount ?: max(0, $baseFeeVal - $totalDiscountVal));
                        } else {
                            if ($isPhdLead) {
                                $defCouponCode = 'None';
                                $defDiscountVal = 0.00;
                                $perCouponCode = '';
                                $perDiscountVal = 0.00;
                                $perCouponTypeVal = '';
                                $counsellerIdVal = '';
                                $totalDiscountVal = 0.00;
                                $paidOrNetVal = $baseFeeVal;
                            } else {
                                $defCouponCode = isset($activeDefaultCoupon) && $activeDefaultCoupon ? ($activeDefaultCoupon->couponsno ?: $activeDefaultCoupon->couponname) : 'None';
                                $defDiscountVal = isset($activeDefaultCoupon) && $activeDefaultCoupon ? (float) $activeDefaultCoupon->discountamount : 0.00;
                                $isActivePer = $persCouponObj && strtoupper(trim((string) $persCouponObj->coupstatus)) === 'ACTIVE';
                                $perCouponCode = $isActivePer ? (string) ($persCouponObj->couponsno ?? '') : '';
                                $perDiscountVal = $isActivePer ? min(max(0, $baseFeeVal - $defDiscountVal), (float) ($persCouponObj->discountamount ?? 0)) : 0.00;
                                $perCouponTypeVal = $isActivePer ? strtoupper(trim((string) ($persCouponObj->coupontype ?? 'PERSONAL'))) : '';
                                $counsellerIdVal = ($isActivePer && $perCouponTypeVal === 'COUNSELLER') ? (string) ($persCouponObj->counseller_id ?: $persCouponObj->log_userid) : '';
                                $totalDiscountVal = min($baseFeeVal, $defDiscountVal + $perDiscountVal);
                                $paidOrNetVal = max(0, $baseFeeVal - $totalDiscountVal);
                            }
                        }
                        $appliedCouponSummary = collect([$defCouponCode !== 'None' ? $defCouponCode : null, $perCouponCode ?: null])->filter()->implode(' + ') ?: 'None';

                        $paymentData = [
                            'isFilled' => $hasPaidRecord,
                            'isPaid' => $hasPaidRecord,
                            'isPhd' => $isPhdLead,
                            'status' => $hasPaidRecord ? 'Paid & Verified' : 'Fee Due / Unpaid',
                            'feePayable' => number_format($baseFeeVal, 2),
                            'amountPaid' => number_format($hasPaidRecord ? $paidOrNetVal : 0, 2),
                            'netPayable' => number_format($paidOrNetVal, 2),
                            'txnId' => $std?->payDetail?->txncrmid ?: ($std?->payDetail?->txnpayuid ?: ($std?->receipt?->receiptno ?: '-')),
                            'payType' => $std?->payDetail?->paytype ?: ($std?->receipt?->paytype ?: ($hasPaidRecord ? 'Online (PayU Payment Gateway)' : 'Online Admission Settlement')),
                            'txnDate' => $std?->payDetail?->txndatetime ? \Carbon\Carbon::parse($std->payDetail->txndatetime)->format('d M Y, h:i A') : ($std?->receipt?->receiptdatetime ? \Carbon\Carbon::parse($std->receipt->receiptdatetime)->format('d M Y, h:i A') : '-'),
                            'coupon' => $appliedCouponSummary,
                            'couponAmount' => number_format($totalDiscountVal, 2),
                            'defCoupon' => $defCouponCode,
                            'defDiscount' => number_format($defDiscountVal, 2),
                            'perCoupon' => $perCouponCode,
                            'perDiscount' => number_format($perDiscountVal, 2),
                            'perCouponType' => $perCouponTypeVal,
                            'sourceCouponId' => $persCouponObj?->source_coupon_id ?? null,
                            'counsellerId' => $counsellerIdVal,
                        ];

                        $docsData = [
                            'isFilled' => $hasDoc,
                            'isUploaded' => $hasDoc,
                            'tenthDoc' => $docInfo?->tenth_file_name ?: '-',
                            'interDoc' => $docInfo?->inter_file_name ?: '-',
                            'aadharDoc' => $docInfo?->aadhar_file_name ?: '-',
                            'transferDoc' => $docInfo?->transfer_file_name ?: '-',
                            'conductDoc' => $docInfo?->study_conduct_file_name ?: '-',
                            'ugDoc' => $docInfo?->btech_file_name ?: ($docInfo?->pg_file_name ?: '-'),
                            'uploadDate' => $docInfo?->log_timestamp ? \Carbon\Carbon::parse($docInfo->log_timestamp)->format('d M Y, h:i A') : '-',
                        ];

                        $slotData = [
                            'isFilled' => $isSlotBooked || $isPhdLead,
                            'isDone' => $isSlotBooked || $isPhdLead,
                            'isBooked' => $isSlotBooked,
                            'slotName' => $slotInfo?->exam_slot ?: ($isPhdLead ? 'Exempted (Ph.D Research Candidate)' : '-'),
                            'examDate' => $slotInfo?->examdate ? \Carbon\Carbon::parse($slotInfo->examdate)->format('d/m/Y') : ($isPhdLead ? '-' : '-'),
                            'examStatus' => $slotInfo ? 'Qualified' : ($isPhdLead ? 'Qualified' : '-'),
                            'hallTicket' => $slotInfo ? ('HT-' . $leadAppli) : ($isPhdLead ? 'Exempted' : '-'),
                        ];

                        $telecallerData = [
                            'isFilled' => $hasTcCall,
                            'hasTask' => $hasTcCall,
                            'stageName' => $lastOverallTask?->stage_name ?: $currentStep,
                            'callPerson' => $callPersonVal,
                            'callDateTime' => $callDateTimeVal,
                            'callDuration' => $callDurationVal,
                            'remarks' => $candidateRemarks ?: '-',
                            'callerEmp' => $lastOverallTask?->empcode ?: ($lead->empcode ?: '-'),
                        ];

                        $studentPayload = [
                            'leadKey' => $leadKey,
                            'appliNo' => $leadAppli !== '0' ? $leadAppli : '-',
                            'name' => $candidateName,
                            'phone' => $leadPhone,
                            'crmid' => $leadCrmId !== '0' ? $leadCrmId : '-',
                            'email' => $std?->emailid ?? '-',
                            'campus' => $std?->campus?->campus_name ?? $std?->campuscode ?? 'VFSTR Vadlamudi Main Campus',
                            
                            
                                                        'programLevel' => $candidateProgram,
                            'program' => $candidateProgram,
                            'branch' => $std?->branch?->branch_name ?? $std?->branchid ?? '-',
                            'regDate' => $std?->log_timestamp ? \Carbon\Carbon::parse($std->log_timestamp)->format('d M Y, h:i A') : ($studentCreatedTs !== '0' ? $studentCreatedTs : '-'),
                            'referredBy' => $std?->referedby ?: ($perInfo?->referedby ?: '-'),
                            'referredEmpCode' => $std?->empcode ?: ($perInfo?->referedempcode ?: '-'),
                            'currentStep' => $currentStep,
                            'isRegistered' => $hasReg,
                            'isPhd' => $isPhdLead,
                            'personal' => $personalData,




                            'academic' => $academicData,
                            'docs' => $docsData,
                            'payment' => $paymentData,
                            'fee' => $paymentData,
                            'slot' => $slotData,
                            'telecaller' => $telecallerData,
                        ];
                    @endphp
                    <tr id="student-row-{{ $leadKey }}" class="register-track-row" data-student="{{ json_encode($studentPayload) }}">
                        <!-- 1. Phone Number (Fixed sticky left column during horizontal scroll) -->
                        @php
                            $maskedPhone = strlen($leadPhone) > 4 ? str_repeat('*', 4) . substr($leadPhone, 4) : str_repeat('*', strlen($leadPhone));
                        @endphp
                        <td class="sticky-phone-col" style="white-space: nowrap;">
                            <div style="display: inline-flex; align-items: center; gap: 8px; white-space: nowrap;">
                                <span style="font-weight: 700; color: #0f172a; font-family: 'JetBrains Mono', monospace; font-size: 0.88rem;">
                                    {{ $maskedPhone }}
                                </span>
                                @if(!empty($leadPhone))
                                    <button type="button"
                                            onclick="initiateTelephonyCall(this, '{{ e($leadPhone) }}', {{ (int)($lead->id ?? 0) ?: 'null' }})"
                                            class="tele-btn-call"
                                            title="Call candidate"
                                            style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 9px; font-size: 0.74rem; font-weight: 700; border-radius: 6px; border: 1px solid #16a34a; background: #16a34a; color: #ffffff; cursor: pointer;">
                                        📞 Call
                                    </button>
                                @endif
                            </div>
                        </td>

                        <!-- 2. Application -->
                        <td style="white-space: nowrap;">
                            @if($leadAppli !== '0' && !empty($leadAppli))
                                <strong style="color: #0f172a; font-family: 'JetBrains Mono', monospace; font-size: 0.86rem; white-space: nowrap;">
                                    {{ $leadAppli }}
                                </strong>
                            @else
                                <span class="tracking-pill pill-na" style="min-width: 32px; padding: 2px 8px;">-</span>
                            @endif
                        </td>

                        <!-- 3. CRM ID -->
                        <td style="white-space: nowrap;">
                            @if($leadCrmId !== '0' && !empty($leadCrmId))
                                <span style="display: inline-flex; align-items: center; font-size: 0.78rem; font-weight: 700; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; padding: 2px 7px; border-radius: 5px; font-family: 'JetBrains Mono', monospace; white-space: nowrap;">
                                    {{ $leadCrmId }}
                                </span>
                            @else
                                <span class="tracking-pill pill-na" style="min-width: 32px; padding: 2px 8px;">-</span>
                            @endif
                        </td>

                        <!-- 4. Current Step (Present one with color and correct functionality) -->
                        <td style="white-space: nowrap;">
                            <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 9px; border-radius: 6px; font-size: 0.78rem; font-weight: 700; white-space: nowrap; background: {{ $badgeStyle['bg'] }}; color: {{ $badgeStyle['color'] }}; border: 1px solid {{ $badgeStyle['border'] }};">
                                {{ $currentStep }}
                            </span>
                        </td>

                        <!-- 5. Register Form -->
                        <td style="text-align: center; white-space: nowrap;">
                            <span class="tracking-pill {{ $regPill }}" style="cursor: pointer;" onclick="openStudentStageModal('{{ $leadKey }}', 'registration')" title="Click to view Registration details">
                                {{ $regText }}
                            </span>
                        </td>

                        <!-- 6. Personal Details -->
                        <td style="text-align: center; white-space: nowrap;">
                            <span class="tracking-pill {{ $perPill }}" style="cursor: pointer;" onclick="openStudentStageModal('{{ $leadKey }}', 'personal')" title="Click to view Personal details">
                                {{ $perText }}
                            </span>
                        </td>

                        <!-- 7. Academic Info -->
                        <td style="text-align: center; white-space: nowrap;">
                            <span class="tracking-pill {{ $acaPill }}" style="cursor: pointer;" onclick="openStudentStageModal('{{ $leadKey }}', 'academic')" title="Click to view Academic details">
                                {{ $acaText }}
                            </span>
                        </td>

                        <!-- 8. Document Upload -->
                        <td style="text-align: center; white-space: nowrap;">
                            <span class="tracking-pill {{ $docPill }}" style="cursor: pointer;" onclick="openStudentStageModal('{{ $leadKey }}', 'docs')" title="Click to view Document Upload details">
                                {{ $docText }}
                            </span>
                        </td>

                        <!-- 9. Fee Payment -->
                        <td style="text-align: center; white-space: nowrap;">
                            <span class="tracking-pill {{ $feePill }}" style="cursor: pointer;" onclick="openStudentStageModal('{{ $leadKey }}', 'fee')" title="Click to view Fee Payment details">
                                {{ $feeText }}
                            </span>
                        </td>

                        <!-- 10. Exam Slot Booking -->
                        <td style="text-align: center; white-space: nowrap;">
                            <span class="tracking-pill {{ $slotPill }}" style="cursor: pointer;" onclick="openStudentStageModal('{{ $leadKey }}', 'slot')" title="Click to view Exam Slot details">
                                {{ $slotText }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 3rem 1.5rem; color: #94a3b8;">
                            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 0.5rem;">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <div>No leads allocated to your queue yet.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@else
    <div class="table-responsive">
        <table class="tele-table">
            <thead>
                <tr>
                    <th style="width: 38px; text-align: center; vertical-align: middle;">
                        <input type="checkbox" id="selectAllLeadsCheckbox" onchange="toggleSelectAllLeads(this.checked)" title="Select all leads on this page" style="width: 17px; height: 17px; accent-color: #10b981; cursor: pointer; border-radius: 4px; vertical-align: middle;">
                    </th>
                    <th>Contact</th>
                    <th>Candidate Details</th>
                    <th>Program &amp; Details</th>
                    <th>Admission Process</th>
                    <th style="text-align: right;">Assessment Wizard</th>
                </tr>
            </thead>
            <tbody id="teleTableBody">
                @forelse($leads as $lead)
                    @php
                        $leadAppNo = $lead->applinano ?? $lead->applino ?? 'APP' . $lead->phoneno;
                        $leadName = $lead->name ?? $lead->student_name ?? 'Candidate';
                        $leadPhone = $lead->phoneno ?? $lead->mobile ?? '';
                        $leadEmail = $lead->emailid ?? $lead->personal_email ?? 'N/A';
                        $progShort = $lead->program?->program_short_name ?? $lead->programlevel ?? 'B.Tech';
                        $branchLabel = $lead->branch?->branch_long_name ?? $lead->branch?->branch_short_name ?? '';
                        $leadProgram = $branchLabel ? "{$progShort} - {$branchLabel}" : $progShort;
                        $leadCampus = $lead->campus?->campus_short_name ?? 'Vadlamudi';
                        $leadStatus = $lead->std_status ?? $lead->phnostatus ?? 'Interested';

                        // Telecaller allocation info from crm.telecaller_leads
                        $alloc = $dbAllocations[$leadAppNo] ?? null;
                        $leadTasks = $latestTasks[$leadAppNo] ?? collect();
                        $lastTask = $leadTasks->first();

                        $leadProgUpper = strtoupper(trim((string)($leadProgram ?? $lead->student_program ?? '')));
                        $realAppli = !empty($lead->applinano)
                            ? (string) $lead->applinano
                            : ((!empty($lead->applino) && $lead->applino !== '0') ? (string) $lead->applino : '0');
                        $isPhdLead = str_contains($leadProgUpper, 'PHD') || str_contains($leadProgUpper, 'DOCTOR') || str_starts_with(strtoupper((string)$leadAppNo), 'PHD') || str_starts_with(strtoupper($realAppli), 'PHD');

                        // Compute progress across stages (4 for PhD, 5 for non-PhD)
                        $stagesMap = [];
                        $completedCount = 0;
                        $stageKeysToCheck = $isPhdLead ? ['stage1','stage2','stage3','stage4'] : ['stage1','stage2','stage3','stage4','stage5'];
                        foreach ($stageKeysToCheck as $stgKey) {
                            $val = strtolower($lead->{$stgKey} ?? 'locked');
                            $stagesMap[$stgKey] = $val;
                            if (in_array($val, ['completed', 'paid', 'approved'])) {
                                $completedCount++;
                            }
                        }
                        $totalStages = $isPhdLead ? 4 : 5;
                        $progressPct = min(100, round(($completedCount / $totalStages) * 100));
                        $leadCrmId = $lead->crmid ?? ($alloc?->crmid ?? '0');
                        $allowedStages = ($realAppli !== '0' && isset($stageEligibilityMap[$realAppli]))
                            ? $stageEligibilityMap[$realAppli]
                            : \App\Services\TelecallerService::defaultAllowedStages($isPhdLead);
                    @endphp
                    <tr id="row-lead-{{ $leadAppNo }}">
                        <td style="text-align: center; vertical-align: middle;">
                            <input type="checkbox" class="lead-select-chk" value="{{ $leadAppNo }}" data-phone="{{ $leadPhone }}" data-name="{{ $leadName }}" onchange="updateSelectedLeadsCount()" style="width: 17px; height: 17px; accent-color: #10b981; cursor: pointer; border-radius: 4px; vertical-align: middle;">
                        </td>
                        <td>
                            <div>
                                <div class="lead-detail-primary" style="font-weight: 700; color: #0f172a;">+91 {{ $leadPhone }}</div>
                                <div style="font-size: 0.72rem; color: #64748b; max-width: 180px; overflow: hidden; text-overflow: ellipsis;" title="{{ $leadEmail }}">{{ $leadEmail }}</div>
                            </div>
                        </td>
                        <td>
                            <div class="candidate-title">{{ $leadName }}</div>
                            <div class="candidate-sub" style="display: flex; align-items: center; gap: 5px; flex-wrap: wrap; margin-top: 3px;">
                                <span>App: <strong style="color: #334155;">{{ $leadAppNo }}</strong></span>
                                <span style="font-size: 0.68rem; font-weight: 700; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; padding: 1px 6px; border-radius: 4px; font-family: 'JetBrains Mono', monospace; white-space: nowrap;" title="Branch CRM ID">{{ $leadCrmId }}</span>
                                @if(!empty($lead->state?->state_name)) • {{ $lead->state->state_name }}@endif
                            </div>
                            @php
                                $cleanLeadPhone = preg_replace('/\D/', '', (string) $leadPhone);
                                $isExamBooked = (
                                    (!empty($cleanLeadPhone) && isset($examScheduledPhones) && $examScheduledPhones->contains($cleanLeadPhone)) ||
                                    (!empty($leadAppNo) && $leadAppNo !== '0' && isset($examScheduledApplis) && $examScheduledApplis->contains($leadAppNo))
                                );
                                $isPaymentDone = in_array(strtolower($lead->stage4 ?? ''), ['paid', 'completed']) || in_array(strtolower($lead->stage1 ?? ''), ['paid']);
                                $isRowCompleted = $isPhdLead ? ($isPaymentDone || $completedCount >= 4) : ($isExamBooked || $completedCount >= 5);
                            @endphp
                            @if($isRowCompleted)
                                <div style="margin-top: 3px;">
                                    <span style="display: inline-flex; align-items: center; gap: 4px; font-size: 0.68rem; background: #dcfce7; color: #15803d; border: 1.5px solid #86efac; border-radius: 4px; padding: 1.5px 6px; font-weight: 800;" title="{{ $isPhdLead ? 'PhD candidate fee payment completed (Completed)' : 'Student present in exam schedule (Completed)' }}">
                                        ✓ Done
                                    </span>
                                </div>
                            @elseif($alloc)
                                <div style="margin-top: 3px;">
                                    <span style="display: inline-flex; align-items: center; gap: 4px; font-size: 0.68rem; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; border-radius: 4px; padding: 1.5px 6px; font-weight: 700;">
                                        <span>👤</span> {{ $alloc->emp_name ?? $alloc->empcode }} (#{{ $alloc->leadcount ?? 1 }})
                                    </span>
                                </div>
                            @else
                                <div style="margin-top: 3px;">
                                    <span style="display: inline-flex; align-items: center; gap: 3px; font-size: 0.68rem; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; border-radius: 4px; padding: 1.5px 6px; font-weight: 600;">
                                        <span>⚠️</span> Unallocated
                                    </span>
                                </div>
                            @endif
                        </td>
                        <td>
                            <div class="lead-detail-primary">{{ $leadProgram }}</div>
                            <div style="font-size: 0.72rem; color: #64748b;">Campus: {{ $leadCampus }}</div>
                            @if($lastTask)
                                <div style="font-size: 0.68rem; color: #4338ca; font-weight: 600; margin-top: 4px; max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $lastTask->stage_name }} • {{ $lastTask->stage_remark }}">
                                    📌 {{ $lastTask->stage_name }}
                                </div>
                            @endif
                        </td>
                        @php
                            $lastStageTask = (!empty($leadPhone) && isset($latestStageTasksByPhone[(string) $leadPhone]))
                                ? $latestStageTasksByPhone[(string) $leadPhone]
                                : (($realAppli !== '0' && isset($latestStageTasksByAppli[$realAppli])) ? $latestStageTasksByAppli[$realAppli] : null);
                            $leadStage = \App\Services\TelecallerService::resolveCurrentStep(
                                $alloc?->empcode ?? null,
                                $allowedStages,
                                $lastStageTask?->stage_name ?? null,
                                $isPhdLead
                            );
                            $leadBadge = \App\Services\TelecallerService::getStageBadgeStyle($leadStage);
                        @endphp
                        <td style="white-space: nowrap;">
                            <span style="display: inline-flex; align-items: center; gap: 4px; padding: 2.5px 8px; border-radius: 4px; font-size: 0.78rem; font-weight: 700; white-space: nowrap; background: {{ $leadBadge['bg'] }}; color: {{ $leadBadge['color'] }}; border: 1px solid {{ $leadBadge['border'] }};">
                                {{ $leadStage }}
                            </span>
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <button type="button" 
                                    class="tele-btn-action tele-btn-wizard" 
                                    onclick="openWizardModal('{{ $leadAppNo }}', '{{ addslashes($leadName) }}', '{{ $leadPhone }}', '{{ $leadProgram }}', {}, '{{ addslashes($lead->remarks ?? '') }}', '{{ addslashes($leadStage) }}', @js($allowedStages))"
                                    title="Open action wizard to log call & update status">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                                </svg>
                                <span>Action</span>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 3rem 1.5rem; color: #94a3b8;">
                            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 0.5rem;">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <div>No leads found matching your filter criteria.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif

<!-- PAGINATION BAR -->
@if($leads->hasPages())
    <div class="tele-pagination-bar">
        <div class="tele-pagination-meta">
            Showing <span style="font-weight: 700; color: #0f172a;">{{ $leads->firstItem() ?? 0 }}</span> to <span style="font-weight: 700; color: #0f172a;">{{ $leads->lastItem() ?? 0 }}</span> of <span style="font-weight: 700; color: #0f172a;">{{ $leads->total() }}</span> records ({{ $leads->perPage() }} per page)
        </div>
        <div class="tele-pagination-links">
            {{ $leads->links('pagination::bootstrap-4') }}
        </div>
    </div>
@endif

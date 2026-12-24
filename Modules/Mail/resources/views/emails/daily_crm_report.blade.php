<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VFSTR CRM Daily Report</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:Arial, Helvetica, sans-serif; color:#1e293b;">
@php
    $att = $report['attendance'];
    $bulk = $report['leads']['bulk'];
    $reg = $report['leads']['regular'];
    $call = $report['calling'];
    $adm = $report['admissions'];
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f1f5f9; padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:720px; background-color:#ffffff; border-radius:10px; overflow:hidden; border:1px solid #e2e8f0;">
                <!-- Header -->
                <tr>
                    <td style="background-color:#7f1d1d; padding:20px 24px; color:#ffffff;">
                        <div style="font-size:11px; letter-spacing:1px; text-transform:uppercase; color:#fecaca; font-weight:bold;">
                            VFSTR Admissions CRM &bull; Automated Daily Summary
                        </div>
                        <div style="font-size:21px; font-weight:bold; margin-top:4px;">
                            Daily Operations &amp; Bulk Counsellor Report
                        </div>
                        <div style="font-size:13px; color:#fee2e2; margin-top:6px;">
                            Report Date: <strong>{{ $report['date_label'] }}</strong> &nbsp;|&nbsp; Generated: {{ $report['generated_at'] }}
                        </div>
                    </td>
                </tr>

                <!-- Executive KPI Strip -->
                <tr>
                    <td style="padding:18px 24px 8px 24px;">
                        <div style="font-size:13px; font-weight:bold; text-transform:uppercase; color:#0f2847; margin-bottom:10px; letter-spacing:0.4px;">
                            1. Key Highlights (Today)
                        </div>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td width="25%" style="padding:4px;">
                                    <div style="background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:10px; text-align:center;">
                                        <div style="font-size:10px; font-weight:bold; color:#991b1b; text-transform:uppercase;">Bulk Present</div>
                                        <div style="font-size:20px; font-weight:bold; color:#7f1d1d; margin-top:3px;">{{ $att['present'] }} / {{ $att['total_counsellors'] }}</div>
                                    </div>
                                </td>
                                <td width="25%" style="padding:4px;">
                                    <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:10px; text-align:center;">
                                        <div style="font-size:10px; font-weight:bold; color:#1e40af; text-transform:uppercase;">Bulk Leads Allotted</div>
                                        <div style="font-size:20px; font-weight:bold; color:#1d4ed8; margin-top:3px;">{{ number_format($att['bulk_allocated_today']) }}</div>
                                    </div>
                                </td>
                                <td width="25%" style="padding:4px;">
                                    <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:10px; text-align:center;">
                                        <div style="font-size:10px; font-weight:bold; color:#166534; text-transform:uppercase;">Fees Paid Today</div>
                                        <div style="font-size:20px; font-weight:bold; color:#15803d; margin-top:3px;">{{ number_format($adm['payments_today_count']) }}</div>
                                    </div>
                                </td>
                                <td width="25%" style="padding:4px;">
                                    <div style="background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:10px; text-align:center;">
                                        <div style="font-size:10px; font-weight:bold; color:#92400e; text-transform:uppercase;">Fee Revenue Today</div>
                                        <div style="font-size:18px; font-weight:bold; color:#b45309; margin-top:4px;">&#8377;{{ number_format($adm['payments_today_amount'], 0) }}</div>
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- Section 2: Attendance Summary -->
                <tr>
                    <td style="padding:14px 24px 6px 24px;">
                        <div style="font-size:13px; font-weight:bold; text-transform:uppercase; color:#0f2847; margin-bottom:8px; letter-spacing:0.4px;">
                            2. Bulk Counsellor Attendance &amp; Lead Allocation
                        </div>
                        <div style="font-size:12px; color:#475569; margin-bottom:10px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:8px 12px;">
                            Present: <strong style="color:#15803d;">{{ $att['present'] }}</strong> &nbsp;|&nbsp;
                            Absent: <strong style="color:#b91c1c;">{{ $att['absent'] }}</strong> &nbsp;|&nbsp;
                            Not Marked: <strong style="color:#64748b;">{{ $att['not_marked'] }}</strong> &nbsp;|&nbsp;
                            Allocated via Attendance: <strong>{{ number_format($att['attendance_leads_allocated']) }}</strong> &nbsp;|&nbsp;
                            Unallocated Queue Left: <strong style="color:#1d4ed8;">{{ number_format($bulk['unallocated']) }}</strong>
                        </div>
                        <table role="presentation" width="100%" cellpadding="6" cellspacing="0" border="0" style="border-collapse:collapse; font-size:11.5px; border:1px solid #e2e8f0;">
                            <thead>
                                <tr style="background-color:#0f2847; color:#ffffff;">
                                    <th align="left" style="padding:7px 8px; border-bottom:1px solid #cbd5e1;">Emp Code</th>
                                    <th align="left" style="padding:7px 8px; border-bottom:1px solid #cbd5e1;">Name</th>
                                    <th align="center" style="padding:7px 8px; border-bottom:1px solid #cbd5e1;">Status</th>
                                    <th align="center" style="padding:7px 8px; border-bottom:1px solid #cbd5e1;">Allotted Today</th>
                                    <th align="center" style="padding:7px 8px; border-bottom:1px solid #cbd5e1;">Total Bucket</th>
                                    <th align="center" style="padding:7px 8px; border-bottom:1px solid #cbd5e1;">Calls Today</th>
                                    <th align="center" style="padding:7px 8px; border-bottom:1px solid #cbd5e1;">Follow-ups Set</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($att['rows'] as $row)
                                    @php
                                        $stBg = match ($row['status']) {
                                            'Present' => '#dcfce7',
                                            'Absent' => '#fee2e2',
                                            default => '#f1f5f9',
                                        };
                                        $stColor = match ($row['status']) {
                                            'Present' => '#166534',
                                            'Absent' => '#991b1b',
                                            default => '#475569',
                                        };
                                    @endphp
                                    <tr style="border-bottom:1px solid #f1f5f9;">
                                        <td style="padding:6px 8px; font-weight:bold;">{{ $row['emp_code'] }}</td>
                                        <td style="padding:6px 8px;">{{ $row['full_name'] }}</td>
                                        <td align="center" style="padding:6px 8px;">
                                            <span style="display:inline-block; padding:2px 7px; border-radius:999px; background:{{ $stBg }}; color:{{ $stColor }}; font-size:10px; font-weight:bold;">
                                                {{ $row['status'] }}
                                            </span>
                                        </td>
                                        <td align="center" style="padding:6px 8px; font-weight:bold; color:#1d4ed8;">{{ number_format($row['allocated_today']) }}</td>
                                        <td align="center" style="padding:6px 8px;">{{ number_format($row['bucket_total']) }}</td>
                                        <td align="center" style="padding:6px 8px;">{{ number_format($row['calls_today']) }}</td>
                                        <td align="center" style="padding:6px 8px;">{{ number_format($row['followups_today']) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" align="center" style="padding:12px; color:#64748b;">No active Bulk Counsellors found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </td>
                </tr>

                <!-- Section 3: Admissions & Fee Summary -->
                <tr>
                    <td style="padding:18px 24px 6px 24px;">
                        <div style="font-size:13px; font-weight:bold; text-transform:uppercase; color:#0f2847; margin-bottom:8px; letter-spacing:0.4px;">
                            3. Admissions, Fee Payments &amp; Exam Slots
                        </div>
                        <table role="presentation" width="100%" cellpadding="7" cellspacing="0" border="0" style="border-collapse:collapse; font-size:12px; border:1px solid #e2e8f0;">
                            <thead>
                                <tr style="background-color:#f8fafc; color:#334155;">
                                    <th align="left" style="padding:7px 10px; border-bottom:1px solid #e2e8f0;">Metric</th>
                                    <th align="right" style="padding:7px 10px; border-bottom:1px solid #e2e8f0;">Today</th>
                                    <th align="right" style="padding:7px 10px; border-bottom:1px solid #e2e8f0;">Cumulative Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:6px 10px;">New Student Registrations</td>
                                    <td align="right" style="padding:6px 10px; font-weight:bold;">{{ number_format($adm['registrations_today']) }}</td>
                                    <td align="right" style="padding:6px 10px;">{{ number_format($adm['registrations_total']) }}</td>
                                </tr>
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:6px 10px;">Fee Payments (Success)</td>
                                    <td align="right" style="padding:6px 10px; font-weight:bold; color:#15803d;">{{ number_format($adm['payments_today_count']) }}</td>
                                    <td align="right" style="padding:6px 10px;">{{ number_format($adm['payments_total_count']) }}</td>
                                </tr>
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:6px 10px;">Fee Revenue Collected</td>
                                    <td align="right" style="padding:6px 10px; font-weight:bold; color:#15803d;">&#8377;{{ number_format($adm['payments_today_amount'], 2) }}</td>
                                    <td align="right" style="padding:6px 10px;">&#8377;{{ number_format($adm['payments_total_amount'], 2) }}</td>
                                </tr>
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:6px 10px;">Payment Attempts (Initiated / Failed Today)</td>
                                    <td align="right" style="padding:6px 10px; color:#b45309;">{{ number_format($adm['payments_initiated_today']) }} / {{ number_format($adm['payments_failed_today']) }}</td>
                                    <td align="right" style="padding:6px 10px; color:#94a3b8;">&mdash;</td>
                                </tr>
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:6px 10px;">Exam Slots Booked</td>
                                    <td align="right" style="padding:6px 10px; font-weight:bold;">{{ number_format($adm['exam_booked_today']) }}</td>
                                    <td align="right" style="padding:6px 10px;">{{ number_format($adm['exam_booked_total']) }}</td>
                                </tr>
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:6px 10px;">Exams Scheduled for Tomorrow ({{ $report['tomorrow_label'] }})</td>
                                    <td align="right" style="padding:6px 10px; font-weight:bold; color:#4338ca;">{{ number_format($adm['exam_tomorrow_count']) }}</td>
                                    <td align="right" style="padding:6px 10px; color:#94a3b8;">&mdash;</td>
                                </tr>
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:6px 10px;">Coupons Used</td>
                                    <td align="right" style="padding:6px 10px; font-weight:bold;">{{ number_format($adm['coupons_used_today']) }}</td>
                                    <td align="right" style="padding:6px 10px;">{{ number_format($adm['coupons_used_total']) }}</td>
                                </tr>
                                <tr style="border-bottom:1px solid #f1f5f9;">
                                    <td style="padding:6px 10px;">Bulk Leads (Added / Allocated / Unallocated)</td>
                                    <td align="right" style="padding:6px 10px;">+{{ number_format($bulk['added_today']) }} / {{ number_format($bulk['allocated_today']) }}</td>
                                    <td align="right" style="padding:6px 10px;">{{ number_format($bulk['total']) }} (Unalloc: {{ number_format($bulk['unallocated']) }})</td>
                                </tr>
                                <tr>
                                    <td style="padding:6px 10px;">Regular Leads (Added / Allocated / Unallocated)</td>
                                    <td align="right" style="padding:6px 10px;">+{{ number_format($reg['added_today']) }} / {{ number_format($reg['allocated_today']) }}</td>
                                    <td align="right" style="padding:6px 10px;">{{ number_format($reg['total']) }} (Unalloc: {{ number_format($reg['unallocated']) }})</td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>

                <!-- Section 4: Calling Activity & Follow-ups -->
                <tr>
                    <td style="padding:18px 24px 6px 24px;">
                        <div style="font-size:13px; font-weight:bold; text-transform:uppercase; color:#0f2847; margin-bottom:8px; letter-spacing:0.4px;">
                            4. Calling Activity &amp; Follow-up Summary (Today)
                        </div>
                        <div style="font-size:12px; color:#334155; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:9px 12px; margin-bottom:8px;">
                            Total Call Logs: <strong>{{ number_format($call['total_calls_today']) }}</strong> &nbsp;|&nbsp;
                            Unique Students: <strong>{{ number_format($call['unique_students_today']) }}</strong> &nbsp;|&nbsp;
                            Follow-ups Set Today: <strong>{{ number_format($call['followups_scheduled_today']) }}</strong> &nbsp;|&nbsp;
                            Due Today: <strong style="color:#d97706;">{{ number_format($call['followups_due_today']) }}</strong> &nbsp;|&nbsp;
                            Upcoming: <strong style="color:#15803d;">{{ number_format($call['upcoming_followups']) }}</strong>
                        </div>
                        <table role="presentation" width="100%" cellpadding="6" cellspacing="0" border="0" style="border-collapse:collapse; font-size:11.5px; border:1px solid #e2e8f0;">
                            <tbody>
                                @foreach($call['dispositions'] as $label => $cnt)
                                    <tr style="border-bottom:1px solid #f1f5f9;">
                                        <td style="padding:5px 10px;">{{ $label }}</td>
                                        <td align="right" style="padding:5px 10px; font-weight:bold;">{{ number_format($cnt) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </td>
                </tr>

                <!-- Section 5: Paid Students Today -->
                <tr>
                    <td style="padding:18px 24px 12px 24px;">
                        <div style="font-size:13px; font-weight:bold; text-transform:uppercase; color:#0f2847; margin-bottom:8px; letter-spacing:0.4px;">
                            5. Fee-Paid Students Today (Latest 15)
                        </div>
                        <table role="presentation" width="100%" cellpadding="6" cellspacing="0" border="0" style="border-collapse:collapse; font-size:11.5px; border:1px solid #e2e8f0;">
                            <thead>
                                <tr style="background-color:#f8fafc; color:#334155;">
                                    <th align="left" style="padding:6px 8px; border-bottom:1px solid #e2e8f0;">App No</th>
                                    <th align="left" style="padding:6px 8px; border-bottom:1px solid #e2e8f0;">Student</th>
                                    <th align="left" style="padding:6px 8px; border-bottom:1px solid #e2e8f0;">Phone</th>
                                    <th align="left" style="padding:6px 8px; border-bottom:1px solid #e2e8f0;">Program</th>
                                    <th align="right" style="padding:6px 8px; border-bottom:1px solid #e2e8f0;">Amount</th>
                                    <th align="center" style="padding:6px 8px; border-bottom:1px solid #e2e8f0;">Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($adm['recent_paid_students'] as $stu)
                                    <tr style="border-bottom:1px solid #f1f5f9;">
                                        <td style="padding:6px 8px; font-weight:bold;">{{ $stu['applino'] }}</td>
                                        <td style="padding:6px 8px;">{{ $stu['name'] }}</td>
                                        <td style="padding:6px 8px;">{{ $stu['phoneno'] }}</td>
                                        <td style="padding:6px 8px;">{{ $stu['program'] }}</td>
                                        <td align="right" style="padding:6px 8px; font-weight:bold; color:#15803d;">&#8377;{{ number_format($stu['amount'], 2) }}</td>
                                        <td align="center" style="padding:6px 8px;">{{ $stu['paid_at'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" align="center" style="padding:12px; color:#64748b;">No successful fee payments recorded today.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </td>
                </tr>

                @if(!empty($adm['upcoming_locked_days']))
                <tr>
                    <td style="padding:6px 24px 16px 24px;">
                        <div style="font-size:12px; color:#991b1b; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:8px 12px;">
                            <strong>Upcoming Locked No-Exam Days:</strong> {{ implode(', ', $adm['upcoming_locked_days']) }}
                        </div>
                    </td>
                </tr>
                @endif

                <!-- Footer -->
                <tr>
                    <td style="background-color:#f8fafc; padding:14px 24px; border-top:1px solid #e2e8f0; font-size:11px; color:#64748b; text-align:center;">
                        This is an automated daily summary sent by <strong>{{ $report['app_name'] }}</strong>.<br>
                        Please do not reply to this email.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>

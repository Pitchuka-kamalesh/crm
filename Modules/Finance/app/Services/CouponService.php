<?php

namespace Modules\Finance\Services;

use Modules\Finance\Models\Coupous as CouponInfo;
use Modules\Finance\Models\CouponInfoPersonal;
use Modules\Crm\Services\CrmIdService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CouponService
{
    /**
     * Default Application Fee (INR).
     */
    public const DEFAULT_ADMISSION_FEE = 1200.00;

    /**
     * Check whether the candidate is a Ph.D applicant (coupons are not applicable for Ph.D).
     */
    public static function isPhdStudent(string $applino, $student = null): bool
    {
        $student = $student ?? ($applino !== '' ? CrmIdService::findStudentByAppliOrCrmId($applino) : null);
        $appliUpper = strtoupper(trim($applino));
        $crmIdUpper = strtoupper(trim((string) ($student?->crmid ?? '')));
        $progLevel = strtoupper(str_replace('.', '', trim((string) ($student?->programlevel ?? ''))));
        $progShort = strtoupper(str_replace('.', '', trim((string) ($student?->program?->program_short_name ?? ''))));
        $progLong = strtoupper(str_replace('.', '', trim((string) ($student?->program?->program_long_name ?? ''))));

        return str_starts_with($appliUpper, 'PHD')
            || str_starts_with($crmIdUpper, 'PHD')
            || str_contains($progLevel, 'PHD')
            || str_contains($progLevel, 'DOCTOR')
            || str_contains($progShort, 'PHD')
            || str_contains($progLong, 'PHD')
            || str_contains($progLong, 'DOCTOR');
    }

    /**
     * Ensure finance.couponinfo_personal table schema and synchronize any personal coupons.
     * Guarantees strict separation:
     * - finance.couponinfo carries DEFAULT coupons only
     * - finance.couponinfo_personal carries PERSONAL coupons only
     */
    public static function ensurePersonalCouponsSynced(): void
    {
        try {
            // Check if any PERSONAL coupons still reside in finance.couponinfo
            $personalInDefault = DB::table('finance.couponinfo')
                ->where(function ($q) {
                    $q->where('coupontype', 'PERSONAL')
                      ->orWhere('coupontype', 'personal')
                      ->orWhere('coupontype', 2);
                })
                ->get();

            if ($personalInDefault->isNotEmpty()) {
                foreach ($personalInDefault as $row) {
                    $sno = $row->couponsno;
                    $existsInPersonal = DB::table('finance.couponinfo_personal')
                        ->where('couponsno', $sno)
                        ->exists();

                    $applino = $row->applino ?? null;
                    $crmid = $row->crmid ?? null;
                    if (!$applino && preg_match('/App\s*#([A-Za-z0-9_-]+)/i', $row->couponname ?? '', $mApp)) {
                        $applino = $mApp[1];
                    }
                    if (!$crmid && preg_match('/Personal Concession for\s+([A-Za-z0-9_-]+)/i', $row->couponname ?? '', $mCrm)) {
                        $crmid = $mCrm[1];
                    }

                    if (!$existsInPersonal) {
                        DB::table('finance.couponinfo_personal')->insert([
                            'couponyear' => $row->couponyear ?? '2026-27',
                            'campuscode' => $row->campuscode ?? 'VAD',
                            'coupontype' => 'PERSONAL',
                            'coupstartdate' => $row->coupstartdate ?? null,
                            'couponname' => $row->couponname ?? '',
                            'discountamount' => $row->discountamount ?? 500,
                            'coupstdcount' => $row->coupstdcount ?? 1,
                            'coupstatus' => $row->coupstatus ?? 'ACTIVE',
                            'coupclosedate' => $row->coupclosedate ?? null,
                            'log_userid' => $row->log_userid ?? 'SYSTEM',
                            'log_ipaddress' => $row->log_ipaddress ?? '127.0.0.1',
                            'log_timestamp' => $row->log_timestamp ?? now(),
                            'discount' => $row->discount ?? 0.00,
                            'couponsno' => $sno,
                            'coupcount' => $row->coupcount ?? 1,
                            'coupcurrcount' => $row->coupcurrcount ?? 0,
                            'coucharcount' => $row->coucharcount ?? strlen($sno),
                            'couponcodestart' => $row->couponcodestart ?? $sno,
                            'currentcouponcode' => $row->currentcouponcode ?? $sno,
                            'applino' => $applino,
                            'crmid' => $crmid,
                        ]);
                    }
                }

                // Delete PERSONAL records from finance.couponinfo so couponinfo only carries DEFAULT
                DB::table('finance.couponinfo')
                    ->where(function ($q) {
                        $q->where('coupontype', 'PERSONAL')
                          ->orWhere('coupontype', 'personal')
                          ->orWhere('coupontype', 2);
                    })
                    ->delete();
            }
        } catch (\Throwable $e) {
            Log::warning('[CouponService] ensurePersonalCouponsSynced warning: ' . $e->getMessage());
        }
    }

    /**
     * Get the currently active tiered default / early-bird coupon via Eloquent.
     * Tiers:
     * - Tier 1: 27EARLYB100 (first 100 members: 0-100) -> ₹500
     * - Tier 2: 27EARLYB200 (next 200 members: 100-300) -> ₹300
     * - Tier 3: 27EARLYB500 (next 500 members: 300-800) -> ₹200
     * - Tier 4: 27EARLYB50  (reserve 50 members: 800-850) -> ₹100
     */
    public static function getActiveDefaultCoupon(): ?CouponInfo
    {
        try {
            $coupon = CouponInfo::where(function ($q) {
                    $q->where('coupontype', 'DEFAULT')
                      ->orWhere('coupontype', 'BATCH');
                })
                ->where('coupstatus', 'ACTIVE')
                ->where(function ($q) {
                    $q->whereNull('coupcount')
                      ->orWhereNull('coupstdcount')
                      ->orWhereColumn('coupcurrcount', '<', 'coupcount');
                })
                ->orderBy('id', 'desc')
                ->first();

            return $coupon;
        } catch (\Throwable $e) {
            Log::error('[CouponService] getActiveDefaultCoupon error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get the currently active Counseller coupon from finance.couponinfo via Eloquent.
     */
    public static function getActiveCounsellerCoupon(): ?CouponInfo
    {
        try {
            return CouponInfo::where('coupontype', 'COUNSELLER')
                ->where('coupstatus', 'ACTIVE')
                ->where(function ($q) {
                    $q->whereNull('coupcount')
                      ->orWhereNull('coupstdcount')
                      ->orWhereColumn('coupcurrcount', '<', 'coupcount');
                })
                ->orderBy('id', 'desc')
                ->first();
        } catch (\Throwable $e) {
            Log::error('[CouponService] getActiveCounsellerCoupon error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get all currently active Counseller coupons available for selection.
     */
    public static function getAvailableCounsellerCoupons()
    {
        try {
            return CouponInfo::where('coupontype', 'COUNSELLER')
                ->where('coupstatus', 'ACTIVE')
                ->where(function ($q) {
                    $q->whereNull('coupcount')
                      ->orWhereNull('coupstdcount')
                      ->orWhereColumn('coupcurrcount', '<', 'coupcount');
                })
                ->orderBy('id', 'desc')
                ->get();
        } catch (\Throwable $e) {
            Log::error('[CouponService] getAvailableCounsellerCoupons error: ' . $e->getMessage());
            return collect();
        }
    }

    /**
     * Assign an active Counseller coupon from finance.couponinfo to a specific student
     * in finance.couponinfo_personal with the Counseller ID recorded so it reflects on student Fee Payment.
     */
    public static function assignCounsellerCouponToStudent(
        string $applino,
        ?int $couponId = null,
        string $counsellerId = 'SYSTEM',
        string $ip = '127.0.0.1'
    ): array {
        self::ensurePersonalCouponsSynced();

        $applino = trim($applino);
        if (empty($applino) || $applino === '0' || $applino === '-') {
            return [
                'success' => false,
                'message' => 'Candidate must complete Registration Form (Application # required) before applying a Counseller Coupon.',
            ];
        }

        $student = CrmIdService::findStudentByAppliOrCrmId($applino);
        if (self::isPhdStudent($applino, $student)) {
            return [
                'success' => false,
                'message' => 'Coupons are not applicable for Ph.D candidates.',
            ];
        }

        $master = $couponId
            ? CouponInfo::where('id', $couponId)
                ->where('coupontype', 'COUNSELLER')
                ->where('coupstatus', 'ACTIVE')
                ->first()
            : self::getActiveCounsellerCoupon();

        if (!$master) {
            return [
                'success' => false,
                'message' => 'No active Counseller Coupon is currently available.',
            ];
        }

        if ($master->coupcount && $master->coupstdcount && ($master->coupcurrcount ?? 0) >= $master->coupcount) {
            return [
                'success' => false,
                'message' => "Counseller Coupon [{$master->couponsno}] quota has been exhausted.",
            ];
        }

        if ($student) {
            $applino = (string) $student->applinano;
            $crmId = $student->crmid ?? CrmIdService::generateForStudent($student);
            if (in_array(strtolower((string) ($student->stage4 ?? '')), ['paid', 'completed'], true)) {
                return [
                    'success' => false,
                    'message' => 'Fee payment is already completed for this candidate.',
                ];
            }
        } else {
            $crmId = CrmIdService::getOrGenerateByAppli($applino);
        }

        $baseFee = self::DEFAULT_ADMISSION_FEE;
        $defCoupon = self::getActiveDefaultCoupon();
        $defAmount = $defCoupon ? (float) $defCoupon->discountamount : 0.00;
        $maxAllowed = max(0, $baseFee - $defAmount);
        $discountAmount = min((float) $master->discountamount, $maxAllowed);

        $couponCode = strtoupper(trim((string) ($master->couponsno ?: ('CNS' . $master->id))));
        $counsellerId = trim($counsellerId) ?: 'SYSTEM';

        $existing = CouponInfoPersonal::where('applino', $applino)->first();
        if ($existing && strtoupper((string) $existing->coupstatus) === 'USED') {
            return [
                'success' => false,
                'message' => 'A concession coupon has already been redeemed by this candidate.',
            ];
        }

        $payload = [
            'couponyear'        => $master->couponyear ?? '2027-28',
            'campuscode'        => $master->campuscode ?? 'VAD',
            'coupontype'        => 'COUNSELLER',
            'coupstartdate'     => $master->coupstartdate ?? date('Y-m-d'),
            'couponname'        => trim((string) $master->couponname) . " (Counseller ID: {$counsellerId})",
            'discountamount'    => number_format($discountAmount, 2, '.', ''),
            'discount'          => $discountAmount,
            'coupstdcount'      => 1,
            'coupcount'         => 1,
            'coupcurrcount'     => 0,
            'coucharcount'      => strlen($couponCode),
            'couponcodestart'   => $couponCode,
            'currentcouponcode' => $couponCode,
            'couponsno'         => $couponCode,
            'coupstatus'        => 'ACTIVE',
            'coupclosedate'     => $master->coupclosedate,
            'applino'           => $applino,
            'crmid'             => $crmId,
            'counseller_id'     => $counsellerId,
            'source_coupon_id'  => $master->id,
            'log_userid'        => $counsellerId,
            'log_ipaddress'     => $ip,
            'log_timestamp'     => now(),
        ];

        if ($existing) {
            $existing->update($payload);
        } else {
            $newId = (CouponInfoPersonal::max('id') ?? 0) + 1;
            CouponInfoPersonal::create(array_merge(['id' => $newId], $payload));
        }

        $breakdown = self::calculateFeeBreakdown($applino, $baseFee);

        return [
            'success'      => true,
            'code'         => $couponCode,
            'discount'     => $discountAmount,
            'counseller_id'=> $counsellerId,
            'crmid'        => $crmId,
            'breakdown'    => $breakdown,
            'message'      => "Counseller coupon [{$couponCode}] (-₹" . number_format($discountAmount, 0) . ") applied by Counseller ID: {$counsellerId}!",
        ];
    }

    /**
     * Remove an active Counseller coupon assignment from an unpaid student.
     */
    public static function removeCounsellerCouponFromStudent(string $applino): array
    {
        self::ensurePersonalCouponsSynced();

        $applino = trim($applino);
        if (empty($applino) || $applino === '0' || $applino === '-') {
            return ['success' => false, 'message' => 'Invalid application number.'];
        }

        $existing = CouponInfoPersonal::where('applino', $applino)
            ->where('coupontype', 'COUNSELLER')
            ->where('coupstatus', 'ACTIVE')
            ->first();

        if (!$existing) {
            return ['success' => false, 'message' => 'No active Counseller coupon found to remove for this candidate.'];
        }

        $existing->delete();
        $breakdown = self::calculateFeeBreakdown($applino, self::DEFAULT_ADMISSION_FEE);

        return [
            'success'   => true,
            'breakdown' => $breakdown,
            'message'   => 'Counseller coupon removed from candidate.',
        ];
    }

    /**
     * Format a personal coupon code derived from candidate application number:
     * - Takes the 8 digits of the application number (e.g. 2027000005 -> 27000005 or 2027000001 -> 27000001)
     * - Appends P1 suffix (e.g. 2027000005 -> 27000005P1)
     */
    public static function formatPersonalCouponCode(string $applino): string
    {
        $applino = trim($applino);
        $clean = preg_replace('/\D/', '', $applino);

        if (empty($clean)) {
            return $applino ? strtoupper(trim($applino)) : '27000001P1';
        }

        // If it already ends with P\d+ (e.g. 27000005P1 or 261106333P1), keep as-is
        if (preg_match('/P\d+$/i', $applino)) {
            return strtoupper($applino);
        }

        // If application number has 10 digits starting with 20 (e.g. 2027000001 or 2027000005),
        // take the eight digits (dropping '20') -> 27000001 or 27000005 -> 27000005P1
        if (str_starts_with($clean, '20') && strlen($clean) === 10) {
            $core = substr($clean, 2);
        } elseif (str_starts_with($clean, '20') && strlen($clean) > 10) {
            // For longer legacy numbers, also strip leading 20
            $core = substr($clean, 2);
        } elseif (strlen($clean) >= 8) {
            // Take the 8 digits
            $core = substr($clean, -8);
        } elseif (strlen($clean) === 7) {
            $core = '26' . $clean;
        } else {
            $core = $clean;
        }

        return strtoupper($core . 'P1');
    }

    /**
     * Get personal coupon for a student based on application number via Eloquent (finance.couponinfo_personal).
     * Looks up personal coupon by application number or formatted coupon code (e.g. 27000005P1).
     */
    public static function getPersonalCouponForStudent(string $applino): ?CouponInfoPersonal
    {
        if (empty($applino)) {
            return null;
        }

        self::ensurePersonalCouponsSynced();

        $applino = trim($applino);
        $formattedCode = self::formatPersonalCouponCode($applino);
        $clean = preg_replace('/\D/', '', $applino);
        $last7 = strlen($clean) >= 7 ? substr($clean, -7) : $clean;
        $last8 = strlen($clean) >= 8 ? substr($clean, -8) : $clean;
        $eightDigits = (str_starts_with($clean, '20') && strlen($clean) === 10) ? substr($clean, 2) : $last8;

        try {
            return CouponInfoPersonal::where(function ($q) use ($formattedCode, $clean, $last7, $last8, $eightDigits, $applino) {
                    $q->where('applino', $applino)
                      ->orWhere('couponsno', $formattedCode)
                      ->orWhere('couponsno', $eightDigits . 'P1')
                      ->orWhere('couponsno', $eightDigits)
                      ->orWhere('couponsno', $last8)
                      ->orWhere('couponsno', 'LIKE', '%' . $last8 . '%')
                      ->orWhere('couponsno', 'LIKE', '%' . $last7 . '%')
                      ->orWhere('couponsno', $applino);
                })
                ->orderByRaw("CASE WHEN coupstatus = 'ACTIVE' THEN 0 WHEN coupstatus = 'USED' THEN 1 ELSE 2 END")
                ->orderBy('id', 'desc')
                ->first();
        } catch (\Throwable $e) {
            Log::error('[CouponService] getPersonalCouponForStudent error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Generate a personal coupon for an applicant by the CRM Incharge via Eloquent into finance.couponinfo_personal.
     * Enforces that the personal discount cross-checks the student's remaining amount
     * after applying the default early-bird coupon on the ₹1,200 admission fee.
     * Application number: e.g. 2027000005 -> formatted coupon: 27000005P1.
     */
    public static function generatePersonalCoupon(string $applino, float $discountAmount, string $userId = 'SYSTEM', string $ip = '127.0.0.1'): array
    {
        self::ensurePersonalCouponsSynced();

        $applino = trim($applino);
        $student = CrmIdService::findStudentByAppliOrCrmId($applino);
        if (self::isPhdStudent($applino, $student)) {
            return [
                'success' => false,
                'message' => 'Coupons are not applicable for Ph.D candidates.',
            ];
        }

        if ($student) {
            $applino = $student->applinano;
            $crmId = $student->crmid ?? CrmIdService::generateForStudent($student);
        } else {
            $crmId = CrmIdService::getOrGenerateByAppli($applino);
        }

        $couponCode = self::formatPersonalCouponCode($applino);
        $clean = preg_replace('/\D/', '', $applino);
        $last7 = strlen($clean) >= 7 ? substr($clean, -7) : $clean;
        $last8 = strlen($clean) >= 8 ? substr($clean, -8) : $clean;
        $eightDigits = (str_starts_with($clean, '20') && strlen($clean) === 10) ? substr($clean, 2) : $last8;

        // Cross-check student remaining amount after active default coupon
        $baseFee = self::DEFAULT_ADMISSION_FEE;
        $defCoupon = self::getActiveDefaultCoupon();
        $defAmount = $defCoupon ? (float) $defCoupon->discountamount : 0.00;
        $maxAllowedPersonal = max(0, $baseFee - $defAmount);

        // Cap discount amount to remaining balance so fee cannot go negative
        if ($discountAmount > $maxAllowedPersonal) {
            $discountAmount = $maxAllowedPersonal;
        }

        // Check if personal coupon already exists for this candidate in finance.couponinfo_personal
        $existing = CouponInfoPersonal::where(function ($q) use ($couponCode, $applino, $clean, $last7, $last8, $eightDigits) {
                if (!empty($applino)) {
                    $q->where('applino', $applino);
                }
                $q->orWhere('couponsno', $couponCode)
                  ->orWhere('couponsno', $eightDigits . 'P1')
                  ->orWhere('couponsno', $eightDigits)
                  ->orWhere('couponsno', $last8)
                  ->orWhere('couponsno', 'LIKE', '%' . $last8 . '%')
                  ->orWhere('couponsno', 'LIKE', '%' . $last7 . '%');
            })
            ->first();

        if ($existing) {
            // Update coupon code to formatted format, discount amount & ensure active
            $existing->update([
                'couponsno' => $couponCode,
                'couponname' => "Personal Concession for {$crmId} (App #{$applino} - {$couponCode})",
                'coucharcount' => strlen($couponCode),
                'couponcodestart' => $couponCode,
                'currentcouponcode' => $couponCode,
                'discountamount' => $discountAmount,
                'coupstatus' => 'ACTIVE',
                'applino' => $applino,
                'crmid' => $crmId,
                'log_userid' => $userId,
                'log_ipaddress' => $ip,
                'log_timestamp' => now(),
            ]);

            return [
                'success' => true,
                'code' => $couponCode,
                'discount' => $discountAmount,
                'crmid' => $crmId,
                'message' => "Personal coupon [{$couponCode}] updated to ₹" . number_format($discountAmount) . " for {$crmId} (App #{$applino}) in finance.couponinfo_personal!",
            ];
        }

        // Insert new personal coupon into finance.couponinfo_personal via Eloquent
        $newId = (CouponInfoPersonal::max('id') ?? 0) + 1;

        CouponInfoPersonal::create([
            'id' => $newId,
            'couponsno' => $couponCode,
            'couponyear' => '2026-27',
            'campuscode' => 'VAD',
            'coupontype' => 'PERSONAL',
            'couponname' => "Personal Concession for {$crmId} (App #{$applino} - {$couponCode})",
            'coupcount' => 1,
            'coupstdcount' => 1,
            'coucharcount' => strlen($couponCode),
            'coupcurrcount' => 0,
            'discountamount' => $discountAmount,
            'discount' => 0.00,
            'couponcodestart' => $couponCode,
            'currentcouponcode' => $couponCode,
            'coupstatus' => 'ACTIVE',
            'applino' => $applino,
            'crmid' => $crmId,
            'log_userid' => $userId,
            'log_ipaddress' => $ip,
            'log_timestamp' => now(),
        ]);

        return [
            'success' => true,
            'code' => $couponCode,
            'discount' => $discountAmount,
            'crmid' => $crmId,
            'message' => "Personal coupon [{$couponCode}] generated successfully for {$crmId} (App #{$applino}) with ₹" . number_format($discountAmount) . " concession (Remaining after ₹" . number_format($defAmount) . " default tier) in finance.couponinfo_personal!",
        ];
    }

    /**
     * Primary entrypoint: Apply a personal coupon code for a candidate.
     */
    public static function applyPersonalCoupon(string $code, ?string $applino = null): array
    {
        return self::validateAndApplyPersonalCoupon($code, (string) ($applino ?? ''));
    }

    /**
     * Validate and apply a personal coupon entered by the candidate on Stage 1 via Eloquent (finance.couponinfo_personal).
     * Enforces all checks: existence, status, application number match, and remaining balance cap.
     */
    public static function validateAndApplyPersonalCoupon(string $code, string $applino = ''): array
    {
        self::ensurePersonalCouponsSynced();

        $code = strtoupper(trim($code));
        $applino = trim($applino);

        if (empty($applino) && auth()->check()) {
            $applino = auth()->user()->usercode ?? '';
        }

        if (empty($code)) {
            return [
                'success' => false,
                'message' => 'Please enter a valid personal coupon code.',
            ];
        }

        if (!empty($applino) && self::isPhdStudent($applino)) {
            return [
                'success' => false,
                'message' => 'Coupons are not applicable for Ph.D candidates.',
            ];
        }

        // Look up coupon in finance.couponinfo_personal via Eloquent
        $formattedCode = self::formatPersonalCouponCode($code);
        $coupon = CouponInfoPersonal::where(function ($q) use ($code, $formattedCode) {
                $q->where('couponsno', $code)
                  ->orWhere('couponsno', $formattedCode);
            })
            ->first();

        if (!$coupon) {
            return [
                'success' => false,
                'message' => "Personal coupon [{$code}] not found in finance.couponinfo_personal. Please verify the code or contact admissions.",
            ];
        }

        // Verify status
        if ($coupon->coupstatus === 'USED') {
            return [
                'success' => false,
                'message' => "Personal coupon [{$coupon->couponsno}] has already been redeemed.",
            ];
        }

        if ($coupon->coupstatus !== 'ACTIVE') {
            return [
                'success' => false,
                'message' => "Personal coupon [{$coupon->couponsno}] is not active (Status: {$coupon->coupstatus}).",
            ];
        }

        // Verify ownership for personal coupon: personal coupon is only for that particular student
        if ($coupon->coupontype === 'PERSONAL' && !empty($applino)) {
            $expectedCode = self::formatPersonalCouponCode($applino);
            $cleanApp = preg_replace('/\D/', '', $applino);
            $cleanCode = preg_replace('/\D/', '', (string)$coupon->couponsno);
            $matches = (strtoupper($coupon->couponsno) === strtoupper($expectedCode))
                || (!empty($cleanApp) && !empty($cleanCode) && (str_contains($cleanApp, $cleanCode) || str_contains($cleanCode, substr($cleanApp, -7)) || str_contains($cleanCode, substr($cleanApp, -8))));

            if (!$matches) {
                return [
                    'success' => false,
                    'message' => "Personal coupon [{$coupon->couponsno}] is only valid for its designated candidate.",
                ];
            }
        }

        // Cross-check student remaining amount after active default coupon
        $baseFee = self::DEFAULT_ADMISSION_FEE;
        $defCoupon = self::getActiveDefaultCoupon();
        $defAmount = $defCoupon ? (float) $defCoupon->discountamount : 0.00;
        $remainingAmount = max(0, $baseFee - $defAmount);

        // Cap personal discount to remaining balance
        $personalDiscount = min((float) $coupon->discountamount, $remainingAmount);
        $totalDiscount = min($baseFee, $defAmount + $personalDiscount);
        $netPayable = max(0, $baseFee - $totalDiscount);

        // Store in session
        session()->forget('applied_coupon_removed');
        session([
            'applied_coupon_code' => $coupon->couponsno,
            'applied_coupon_discount' => $personalDiscount,
        ]);

        return [
            'success' => true,
            'code' => $coupon->couponsno,
            'discount' => $personalDiscount,
            'def_discount' => $defAmount,
            'def_coupon' => $defCoupon?->couponsno ?? '',
            'def_coupon_code' => $defCoupon?->couponsno ?? '',
            'def_coupon_name' => $defCoupon?->couponname ?? '',
            'per_coupon_code' => $coupon->couponsno,
            'per_discount' => $personalDiscount,
            'total_discount' => $totalDiscount,
            'net_payable' => $netPayable,
            'message' => "Personal coupon [{$coupon->couponsno}] applied successfully! -₹" . number_format($personalDiscount) . " concession granted.",
        ];
    }

    /**
     * Remove an applied personal coupon from the student session.
     */
    public static function removeAppliedCoupon(): array
    {
        session()->forget('applied_coupon_code');
        session()->forget('applied_coupon_discount');
        session(['applied_coupon_removed' => true]);

        $baseFee = self::DEFAULT_ADMISSION_FEE;
        $defCoupon = self::getActiveDefaultCoupon();
        $defAmount = $defCoupon ? (float) $defCoupon->discountamount : 0.00;
        $netPayable = max(0, $baseFee - $defAmount);

        return [
            'success' => true,
            'net_payable' => $netPayable,
            'message' => 'Personal coupon removed.',
        ];
    }

    /**
     * Calculate fee breakdown for Stage 1 Admission fee (Base ₹1,200) via Eloquent.
     */
    public static function calculateFeeBreakdown(string $applino, float $baseFee = self::DEFAULT_ADMISSION_FEE): array
    {
        if (!empty($applino) && self::isPhdStudent($applino)) {
            return [
                'base_fee' => $baseFee,
                'def_coupon' => '',
                'def_coupon_code' => '',
                'def_coupon_name' => '',
                'def_discount' => 0.00,
                'per_coupon' => '',
                'per_coupon_code' => '',
                'per_discount' => 0.00,
                'per_coupon_type' => null,
                'per_coupon_name' => '',
                'counseller_id' => null,
                'total_discount' => 0.00,
                'net_payable' => $baseFee,
                'def_coupon_obj' => null,
                'per_coupon_obj' => null,
                'is_phd' => true,
            ];
        }

        $defCoupon = self::getActiveDefaultCoupon();
        $defCode = (string) ($defCoupon?->couponsno ?? '');
        $defName = (string) ($defCoupon?->couponname ?? '');
        $defAmount = $defCoupon ? (float) $defCoupon->discountamount : 0.00;

        $perCoupon = null;
        $perCode = '';
        $perAmount = 0.00;
        $perCouponType = null;
        $perCouponName = '';
        $counsellerId = null;

        // Check if candidate already has an allocated personal or counseller coupon
        if (!empty($applino)) {
            $candidatePer = self::getPersonalCouponForStudent($applino);
            if ($candidatePer && $candidatePer->coupstatus === 'ACTIVE') {
                $perCoupon = $candidatePer;
                $perCode = $perCoupon->couponsno ?? '';
                $perAmount = (float) ($perCoupon->discountamount ?? 0.00);
                $perCouponType = strtoupper(trim((string) ($perCoupon->coupontype ?? 'PERSONAL')));
                $perCouponName = (string) ($perCoupon->couponname ?? '');
                $counsellerId = $perCouponType === 'COUNSELLER'
                    ? ($perCoupon->counseller_id ?: $perCoupon->log_userid)
                    : null;
            }
        }

        // Cap personal/counseller discount to remaining balance after default coupon
        $maxPersonalDiscount = max(0, $baseFee - $defAmount);
        if ($perAmount > $maxPersonalDiscount) {
            $perAmount = $maxPersonalDiscount;
        }

        $totalDiscount = min($baseFee, $defAmount + $perAmount);
        $netPayable = max(0, $baseFee - $totalDiscount);

        return [
            'base_fee' => $baseFee,
            'def_coupon' => $defCode,
            'def_coupon_code' => $defCode,
            'def_coupon_name' => $defName,
            'def_discount' => $defAmount,
            'per_coupon' => $perCode,
            'per_coupon_code' => $perCode,
            'per_discount' => $perAmount,
            'per_coupon_type' => $perCouponType,
            'per_coupon_name' => $perCouponName,
            'counseller_id' => $counsellerId,
            'total_discount' => $totalDiscount,
            'net_payable' => $netPayable,
            'def_coupon_obj' => $defCoupon,
            'per_coupon_obj' => $perCoupon,
            'is_phd' => false,
        ];
    }

    /**
     * Calculate admission fee breakdown with session coupon support.
     */
    public static function calculateAdmissionFee(?string $applino = null): array
    {
        if (empty($applino) && auth()->check()) {
            $applino = auth()->user()->usercode ?? '';
        }

        $breakdown = self::calculateFeeBreakdown((string)($applino ?? ''), self::DEFAULT_ADMISSION_FEE);

        // Check if an applied coupon exists in session and not explicitly removed (skip for Ph.D)
        if (empty($breakdown['is_phd']) && session()->has('applied_coupon_code') && !session('applied_coupon_removed')) {
            $sessionCode = (string) session('applied_coupon_code');
            $sessionDiscount = (float) session('applied_coupon_discount', 0.0);
            $breakdown['per_coupon'] = $sessionCode;
            $breakdown['per_coupon_code'] = $sessionCode;
            $breakdown['per_discount'] = $sessionDiscount;
            $breakdown['total_discount'] = min($breakdown['base_fee'], $breakdown['def_discount'] + $sessionDiscount);
            $breakdown['net_payable'] = max(0, $breakdown['base_fee'] - $breakdown['total_discount']);
        }

        return $breakdown;
    }

    /**
     * Record coupon redemption upon successful payment.
     */
    public static function recordCouponRedemption(string $applino, ?string $perCode = null, ?string $defCode = null): void
    {
        self::recordCouponUsage($defCode, $perCode, $applino);
    }

    /**
     * Record coupon usage upon successful fee payment via Eloquent.
     */
    public static function recordCouponUsage(?string $defCode, ?string $perCode, ?string $applino = null): void
    {
        if ($defCode) {
            $def = CouponInfo::where('couponsno', $defCode)
                ->where(function ($q) {
                    $q->where('coupontype', 'DEFAULT')
                      ->orWhere('coupontype', 'BATCH');
                })
                ->first();

            if ($def) {
                $newCount = ($def->coupcurrcount ?? 0) + 1;
                $newStatus = ($def->coupcount && $newCount >= $def->coupcount) ? 'COMPLETED' : 'ACTIVE';

                $def->update([
                    'coupcurrcount' => $newCount,
                    'coupstatus' => $newStatus,
                    'log_timestamp' => now(),
                ]);
            }
        }

        if ($perCode) {
            $personalQuery = CouponInfoPersonal::where('couponsno', $perCode)
                ->when(!empty($applino), fn($q) => $q->where('applino', $applino));

            $redeemedRow = (clone $personalQuery)->first();
            $personalQuery->update([
                'coupcurrcount' => 1,
                'coupstatus' => 'USED',
                'log_timestamp' => now(),
            ]);

            if ($redeemedRow && strtoupper(trim((string) ($redeemedRow->coupontype ?? ''))) === 'COUNSELLER') {
                $masterCounseller = !empty($redeemedRow->source_coupon_id)
                    ? CouponInfo::find($redeemedRow->source_coupon_id)
                    : CouponInfo::where('couponsno', $perCode)
                        ->where('coupontype', 'COUNSELLER')
                        ->orderBy('id', 'desc')
                        ->first();

                if ($masterCounseller) {
                    $newCount = ($masterCounseller->coupcurrcount ?? 0) + 1;
                    $newStatus = ($masterCounseller->coupcount && $newCount >= $masterCounseller->coupcount) ? 'COMPLETED' : 'ACTIVE';
                    $masterCounseller->update([
                        'coupcurrcount' => $newCount,
                        'coupstatus'    => $newStatus,
                        'log_timestamp' => now(),
                    ]);
                }
            }
        }
    }
}


<?php

namespace Modules\Finance\Services;

use App\Models\CrmStudentRegistration;
use App\Models\PayDetail;
use App\Models\ReceiptDetail;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Saves the result of a PayU payment. The result can arrive through the student's browser, through
 * PayU's webhook or through our own status check, in any order and more than once.
 */
class PaymentRecorder
{
    public const SUCCESS = 'success';

    public const FAILED = 'failed';

    public const PENDING = 'pending';

    public const NOT_FOUND = 'notfound';

    private const MISMATCH = 'Amount/applino mismatch';

    public function __construct(private readonly PayUService $payuService)
    {
    }

    /**
     * Save a result that is known to come from PayU (the hash was checked, or we asked PayU ourselves).
     *
     * @param array{txnid: string, status: string, applino: string, amounts: array<int, float>, mihpayid: string, bank_ref: string, error: string} $result
     */
    public function settle(array $result, ?string $ip): string
    {
        return DB::transaction(function () use ($result, $ip) {
            $txnid = $result['txnid'];
            $payDetail = PayDetail::where('txncrmid', $txnid)->lockForUpdate()->first();
            if (!$payDetail) {
                Log::warning('[PayU] Transaction not found', ['txnid' => $txnid]);

                return self::NOT_FOUND;
            }
            $status = strtolower($result['status']);
            if ($payDetail->txnstatus === self::SUCCESS) {
                return $status === 'success' ? $this->addMissingReceipt($payDetail, $result, $ip) : self::SUCCESS;
            }

            if ($status === 'failure' || $status === 'failed') {
                if ($payDetail->txnstatus !== self::FAILED) {
                    $payDetail->update([
                        'txnstatus'     => self::FAILED,
                        'txnerror'      => $result['error'] ?: 'Cancelled',
                        'log_timestamp' => now(),
                    ]);
                }

                return self::FAILED;
            }
            if ($status !== 'success') {
                return self::PENDING;       // the bank has not decided yet, so the payment stays open
            }

            // A success also replaces an earlier failure: the bank can confirm late
            $expected = round((float) $payDetail->feepayable - (float) $payDetail->totalcouponamount, 2);
            if (!$this->matches($payDetail, $expected, $result)) {
                if ($payDetail->txnerror !== self::MISMATCH) {
                    $payDetail->update(['txnstatus' => self::FAILED, 'txnerror' => self::MISMATCH, 'log_timestamp' => now()]);
                }

                return self::FAILED;
            }

            $remark = 'Bank Ref: ' . $result['bank_ref'];
            $isSecondPayment = PayDetail::where('applino', $payDetail->applino)->where('txnstatus', self::SUCCESS)->exists();
            if ($isSecondPayment) {
                $remark = 'PAID TWICE - check refund. ' . $remark;
                Log::error('[PayU] Student paid twice', ['applino' => $payDetail->applino, 'txnid' => $txnid]);
            }

            // The fee and coupons as they were when the student started to pay; they may have changed since
            $this->recordSuccess($ip, (string) $payDetail->applino, $txnid, $result['mihpayid'], $expected, 'Online', $remark, [
                'base_fee'        => $payDetail->feepayable,
                'def_coupon'      => $payDetail->defcoupon,
                'def_discount'    => $payDetail->defcouponamount,
                'per_coupon'      => $payDetail->percoupon,
                'per_coupon_type' => $payDetail->percoupon_type,
                'per_discount'    => $payDetail->percouponamount,
                'counseller_id'   => $payDetail->counseller_id,
                'total_discount'  => $payDetail->totalcouponamount,
            ], !$isSecondPayment);

            return self::SUCCESS;
        });
    }

    /**
     * Ask PayU what happened to these payments and save the answers.
     *
     * @param Collection<int, PayDetail> $payments
     * @return array<string, array{result: string, payu_status: string, mihpayid: string, bank_ref: string, amount: string, error: string}> per transaction id
     * @throws \Throwable when PayU cannot be reached
     */
    public function checkWithPayU(Collection $payments, bool $save = true): array
    {
        $results = [];
        foreach ($payments->chunk(25) as $chunk) {
            $answers = $this->payuService->fetchTransactions($chunk->pluck('txncrmid')->all());
            foreach ($chunk as $payment) {
                $txnid = (string) $payment->txncrmid;
                $answer = $answers[$txnid] ?? [];
                $status = strtolower((string) ($answer['status'] ?? 'not found'));
                $results[$txnid] = [
                    'result'      => $status,
                    'payu_status' => $status,
                    'mihpayid'    => (string) ($answer['mihpayid'] ?? ''),
                    'bank_ref'    => (string) ($answer['bank_ref_num'] ?? ''),
                    'amount'      => (string) ($answer['amt'] ?? ''),
                    'error'       => (string) ($answer['error_Message'] ?? ''),
                ];
                if ($status === 'not found') {
                    $results[$txnid]['result'] = self::NOT_FOUND;     // the student never reached the PayU page
                } elseif ($save) {
                    $results[$txnid]['result'] = $this->settle([
                        'txnid'    => $txnid,
                        'status'   => $status,
                        'applino'  => (string) (($answer['udf1'] ?? '') ?: $payment->applino),
                        'amounts'  => [(float) ($answer['transaction_amount'] ?? 0), (float) ($answer['amt'] ?? 0)],
                        'mihpayid' => $results[$txnid]['mihpayid'],
                        'bank_ref' => $results[$txnid]['bank_ref'],
                        'error'    => $results[$txnid]['error'],
                    ], null);
                }
            }
        }

        return $results;
    }

    /**
     * @param array<string, mixed> $breakdown fee and coupons, see CouponService::calculateFeeBreakdown()
     */
    public function recordSuccess(
        ?string $ip,
        string $applino,
        string $txnid,
        string $mihpayid,
        float $amount,
        string $payType,
        string $txnRemark,
        array $breakdown,
        bool $useCoupons = true
    ): string {
        $ip = $ip ?: '127.0.0.1';
        $defCoupon     = (string) ($breakdown['def_coupon'] ?? '');
        $perCoupon     = (string) ($breakdown['per_coupon'] ?? '');
        $defDiscount   = (float) ($breakdown['def_discount'] ?? 0);
        $perDiscount   = (float) ($breakdown['per_discount'] ?? 0);
        $totalDiscount = (float) ($breakdown['total_discount'] ?? 0);

        // 1. Update / create PayDetail
        $payAttrs = [
            'feepayable'        => (float) ($breakdown['base_fee'] ?? 0),
            'defcoupon'         => $defCoupon,
            'defcouponamount'   => $defDiscount,
            'percoupon'         => $perCoupon,
            'percoupon_type'    => $breakdown['per_coupon_type'] ?? null,
            'percouponamount'   => $perDiscount,
            'counseller_id'     => $breakdown['counseller_id'] ?? null,
            'totalcouponamount' => $totalDiscount,
            'paidamount'        => $amount,
            'paytype'           => $payType,
            'txnpayuid'         => $mihpayid,
            'txnstatus'         => self::SUCCESS,
            'txnerror'          => null,
            'txnremark'         => $txnRemark,
            'log_timestamp'     => now(),
        ];

        $payDetail = PayDetail::where('txncrmid', $txnid)->first();
        if ($payDetail) {
            $payDetail->update($payAttrs);
        } else {
            PayDetail::create(array_merge($payAttrs, [
                'feeid'         => (PayDetail::max('feeid') ?? 0) + 1,
                'applino'       => $applino,
                'txndatetime'   => now(),
                'txncrmid'      => $txnid,
                'log_userid'    => $applino,
                'log_ipaddress' => $ip,
            ]));
        }

        // 2. Coupon usage
        if ($useCoupons) {
            CouponService::recordCouponUsage($defCoupon, $perCoupon, $applino);
        }

        // 3. Receipt and student stage
        return $this->issueReceipt($ip, $applino, $txnid, $payType, $amount, [
            'defcouponamount'   => $defDiscount,
            'percouponamount'   => $perDiscount,
            'totalcouponamount' => $totalDiscount,
            'txndatetime'       => $payDetail?->txndatetime ?? now(),
        ]);
    }

    /**
     * The payment is saved as paid but the student has no receipt. Coupons were counted with the payment.
     *
     * @param array<string, mixed> $result see settle()
     */
    private function addMissingReceipt(PayDetail $payDetail, array $result, ?string $ip): string
    {
        $applino = (string) $payDetail->applino;
        if (ReceiptDetail::where('applino', $applino)->exists()) {
            return self::SUCCESS;
        }
        $amount = round((float) $payDetail->paidamount, 2)
            ?: round((float) $payDetail->feepayable - (float) $payDetail->totalcouponamount, 2);
        if (!$this->matches($payDetail, $amount, $result)) {
            return self::FAILED;
        }

        $payDetail->update([
            'paidamount'    => $amount,
            'txnpayuid'     => $payDetail->txnpayuid ?: $result['mihpayid'],
            'log_timestamp' => now(),
        ]);
        $this->issueReceipt($ip ?: '127.0.0.1', $applino, (string) $payDetail->txncrmid, 'Online', $amount, [
            'defcouponamount'   => (float) $payDetail->defcouponamount,
            'percouponamount'   => (float) $payDetail->percouponamount,
            'totalcouponamount' => (float) $payDetail->totalcouponamount,
            'txndatetime'       => $payDetail->txndatetime ?? now(),
        ]);

        return self::SUCCESS;
    }

    /** Is the answer of PayU about this student and this amount? @param array<string, mixed> $result see settle() */
    private function matches(PayDetail $payDetail, float $expected, array $result): bool
    {
        $amounts = array_map(fn ($amount): float => round((float) $amount, 2), $result['amounts']);
        if (in_array($expected, $amounts, true) && (string) $payDetail->applino === $result['applino']) {
            return true;
        }
        Log::error('[PayU] ' . self::MISMATCH, [
            'txnid' => $payDetail->txncrmid, 'expected' => $expected, 'got' => $amounts,
            'db_applino' => $payDetail->applino, 'udf1' => $result['applino'],
        ]);

        return false;
    }

    /** @param array<string, mixed> $details discounts and date for the receipt */
    private function issueReceipt(string $ip, string $applino, string $txnid, string $payType, float $amount, array $details): string
    {
        $receiptNo = 'REC-' . date('Y') . '-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        ReceiptDetail::create($details + [
            'id'              => (ReceiptDetail::max('id') ?? 0) + 1,
            'applino'         => $applino,
            'receiptno'       => $receiptNo,
            'paytype'         => $payType,
            'feepayable'      => $amount,
            'receiptdatetime' => now(),
            'log_userid'      => $applino,
            'log_ipaddress'   => $ip,
            'log_timestamp'   => now(),
        ]);

        // Never auto-create an admitted student
        $studentReg = CrmStudentRegistration::where('applinano', $applino)->first();
        if ($studentReg) {
            $studentReg->update(['stage1' => 'paid', 'stage4' => 'paid', 'log_timestamp' => now()]);
        } else {
            Log::error('[PayU] Paid but no registration', ['applino' => $applino, 'txnid' => $txnid]);
        }

        return $receiptNo;
    }
}

<?php

namespace Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CrmStudentRegistration;
use App\Models\PayDetail;
use App\Models\ReceiptDetail;
use Modules\Finance\Services\CouponService;
use Modules\Finance\Services\PayUService;
use Modules\Finance\Services\PaymentRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class PayUController extends Controller
{
    public function __construct(protected PayUService $payuService, protected PaymentRecorder $recorder) {}

    /* ─────────────────────────────────────────────
     |  1. INITIATE (auth + role:5)
     ───────────────────────────────────────────── */
    public function initiate(Request $request): View|RedirectResponse
    {
        $user       = Auth::user();
        $usercode   = (string) ($user?->usercode ?? '');
        $cleanPhone = preg_replace('/\D/', '', (string) ($user?->phnno ?? ''));
        if (strlen($cleanPhone) > 10) $cleanPhone = substr($cleanPhone, -10);

        // Exact match only — never pick another applicant's record
        $crmStudent = CrmStudentRegistration::where('applinano', $usercode)->first()
            ?? ($cleanPhone ? CrmStudentRegistration::where('phoneno', $cleanPhone)->first() : null);

        if (!$crmStudent) {
            return redirect()->route('dashboards.index', ['step' => 4])
                ->withErrors(['error' => 'Registration not found.']);
        }

        $applino = (string) $crmStudent->applinano;
        if ($this->confirmEarlierPayment($applino)) {
            return redirect()->route('payu.payu_receipt');
        }
        if ($crmStudent->stage4 === 'paid' || ReceiptDetail::where('applino', $applino)->exists()) {
            return redirect()->route('dashboards.index', ['step' => 4])->with('status', 'Your fee is already paid.');
        }

        $name    = substr(trim((string) preg_replace('/[^a-zA-Z0-9\s]/', '', $crmStudent->name ?? $user?->name ?? 'Candidate')), 0, 50) ?: 'Candidate';
        $email   = filter_var(trim((string) ($crmStudent->emailid ?? '')), FILTER_VALIDATE_EMAIL) ?: 'admissions@vignan.ac.in';
        $phone   = strlen($cleanPhone) >= 10 ? $cleanPhone : '9999999999';

        $breakdown = CouponService::calculateFeeBreakdown($applino, CouponService::DEFAULT_ADMISSION_FEE);
        $amount    = max(0.00, round((float) $breakdown['net_payable'], 2));
        $txnid     = 'TXN' . date('ymdHis') . random_int(1000, 9999);
        $defCoupon = (string) ($breakdown['def_coupon'] ?? '');
        $perCoupon = (string) ($breakdown['per_coupon'] ?? '');

        // 100% concession — no gateway
        if ($amount <= 0) {
            DB::transaction(fn () => $this->recorder->recordSuccess(
                $request->ip(), $applino, $txnid, 'COUPON_' . $txnid, 0.00, 'Coupon', '100% Concession', $breakdown
            ));
            return redirect()->to($this->receiptUrl($txnid));
        }

        $params = [
            'key'         => $this->payuService->getKey(),
            'txnid'       => $txnid,
            'amount'      => number_format($amount, 2, '.', ''),
            'productinfo' => 'VFSTR_ADMISSION_STAGE1',
            'firstname'   => $name,
            'lastname'    => '',
            'email'       => $email,
            'phone'       => $phone,
            'surl'        => route('payu.response'),
            'furl'        => route('payu.response'),
            'udf1'        => $applino,
            'udf2'        => (string) $crmStudent->id,
            'udf3'        => (string) $amount,
            'udf4'        => $defCoupon,
            'udf5'        => $perCoupon,
        ];
        $params['hash'] = $this->payuService->generateHash($params);

        // Pre-record initiated transaction
        PayDetail::firstOrCreate(['txncrmid' => $txnid], [
            'feeid'             => (PayDetail::max('feeid') ?? 0) + 1,
            'applino'           => $applino,
            
             'feepayable'        => (float) ($breakdown['base_fee'] ?? CouponService::DEFAULT_ADMISSION_FEE),
            'defcoupon'         => $defCoupon,
            'defcouponamount'   => (float) ($breakdown['def_discount'] ?? 0),
            'percoupon'         => $perCoupon,
            'percoupon_type'    => $breakdown['per_coupon_type'] ?? null,
            'percouponamount'   => (float) ($breakdown['per_discount'] ?? 0),
            'counseller_id'     => $breakdown['counseller_id'] ?? null,
            'totalcouponamount' => (float) ($breakdown['total_discount'] ?? 0),
            'paidamount'        => 0.00,
            'paytype'           => 'PayU (Initiated)',
            'txndatetime'       => now(),



            'txnstatus'         => 'initiated',
            'txnremark'         => 'Initiated checkout',
            'log_userid'        => $applino,
            'log_ipaddress'     => $request->ip(),
        ]);

        return view('payments.payu_checkout', [
            'params'       => $params,
            'gatewayUrl'   => $this->payuService->getGatewayUrl(),
            'isProduction' => $this->payuService->isProduction(),
            'applino'      => $applino,
            'name'         => $name,
            'email'        => $email,
            'phone'        => $phone,
            'amount'       => $amount,
            'txnid'        => $txnid,
            'breakdown'    => $breakdown,
        ]);
    }

    /* ─────────────────────────────────────────────
     |  2. PAYU CALLBACK (public, no session, no CSRF)
     ───────────────────────────────────────────── */
    public function handleResponse(Request $request): RedirectResponse
    {
        $result = $this->settleSignedResult($request, 'Callback');
        if ($result === PaymentRecorder::NOT_FOUND) abort(404, 'Transaction not found.');

        return $result === PaymentRecorder::SUCCESS
            ? redirect()->to($this->receiptUrl((string) $request->input('txnid')))
            : redirect()->route('dashboards.index', ['step' => 4]);
    }

    /* ─────────────────────────────────────────────
     |  2b. PAYU WEBHOOK (PayU's server calls this, so it works when the student closed the browser)
     ───────────────────────────────────────────── */
    public function webhook(Request $request): JsonResponse
    {
        $result = $this->settleSignedResult($request, 'Webhook');

        return response()->json(['result' => $result ?? 'invalid hash'], $result === null ? 400 : 200);
    }

    /* ─────────────────────────────────────────────
     |  3. SIGNED RECEIPT (auth + signed:relative)
     ───────────────────────────────────────────── */
    public function receipt(Request $request): View|RedirectResponse
    {
        $payDetail = PayDetail::where('txncrmid', (string) $request->query('txnid', ''))
            ->where('applino', (string) (Auth::user()?->usercode ?? ''))
            ->where('txnstatus', 'success')
            ->firstOrFail();

        return $this->renderReceipt($payDetail->applino, $payDetail);
    }

    /* ─────────────────────────────────────────────
     |  4. MY RECEIPT (auth) — permanent link
     ───────────────────────────────────────────── */
    public function payu_receipt(Request $request): View|RedirectResponse
    {
        $usercode = (string) (Auth::user()?->usercode ?? '');
        $student  = CrmStudentRegistration::where('applinano', $usercode)->first();
        $applino  = (string) ($student?->applinano ?? $usercode);

        $payDetail = PayDetail::where('applino', $applino)
            ->where('txnstatus', 'success')
            ->orderByDesc('feeid')
            ->first();

        if (!$payDetail) {
            return redirect()->route('dashboards.index', ['step' => 4])
                ->withErrors(['error' => 'No successful payment.']);
        }

        return $this->renderReceipt($applino, $payDetail);
    }

    /* ─────────────────────────────────────────────
     |  Helpers
     ───────────────────────────────────────────── */
    private function receiptUrl(string $txnid): string
    {
        return URL::temporarySignedRoute('payu.receipt', now()->addMinutes(30), ['txnid' => $txnid], absolute: false);
    }

   
    private function renderReceipt(string $applino, PayDetail $payDetail): View
    {
        $student = CrmStudentRegistration::with(['program', 'branch'])->where('applinano', $applino)->first();
        $receipt = ReceiptDetail::where('applino', $applino)->orderByDesc('id')->first();
        $isPhdCandidate = CouponService::isPhdStudent($applino, $student);
        $personalCouponRow = $isPhdCandidate ? null : \Modules\Finance\Models\CouponInfoPersonal::where('applino', $applino)->orderByDesc('id')->first();
        $defCouponName = $payDetail->defcoupon
            ? (\App\Models\CouponInfo::where('couponsno', $payDetail->defcoupon)->orderByDesc('id')->value('couponname') ?: 'Default Concession')
            : 'Default Concession';

        return view('payments.receipt', [
            'user'          => Auth::user() ?? $student,
            'student'       => $student,
            'applino'       => $applino,
            'crmId'         => $student?->crmid ?: \App\Services\CrmIdService::getOrGenerateByAppli($applino),
            'programName'   => $student?->program?->program_short_name ?? 'B.Tech',
            'payDetail'     => $payDetail,
            'receipt'       => $receipt,
            'baseFee'       => (float) ($payDetail->feepayable ?? 0),
            'defDiscount'   => (float) ($payDetail->defcouponamount ?? 0),
            'perDiscount'   => (float) ($payDetail->percouponamount ?? 0),
            'paidAmount'    => (float) ($payDetail->paidamount ?? 0),
            'defCouponName' => $defCouponName,
            'perCouponType' => $payDetail->percoupon_type ?? $personalCouponRow?->coupontype ?? null,
            'counsellerId'  => $payDetail->counseller_id ?? $personalCouponRow?->counseller_id ?? null,
        ]);
    }

    /** Check the hash of a result sent by PayU and save it. Returns null when the hash is wrong. */
    private function settleSignedResult(Request $request, string $source): ?string
    {
        $txnid = (string) $request->input('txnid', '');
        Log::info("[PayU {$source}]", ['txnid' => $txnid, 'status' => $request->input('status'), 'mihpayid' => $request->input('mihpayid')]);

        if (!$this->payuService->verifyHash($request->all())) {
            Log::warning('[PayU] Hash mismatch', ['txnid' => $txnid]);
            return null;
        }

        return $this->recorder->settle([
            'txnid'    => $txnid,
            'status'   => (string) $request->input('status', ''),
            'applino'  => (string) $request->input('udf1', ''),
            'amounts'  => [(float) $request->input('amount', 0)],
            'mihpayid' => (string) $request->input('mihpayid', ''),
            'bank_ref' => (string) $request->input('bank_ref_num', ''),
            'error'    => (string) $request->input('error_Message', ''),
        ], $request->ip());
    }

    /** Has this student paid already? Asks PayU about payments of the last day that never came back. */
    private function confirmEarlierPayment(string $applino): bool
    {
        $payments = PayDetail::where('applino', $applino);
        if ((clone $payments)->where('txnstatus', PaymentRecorder::SUCCESS)->exists()) {
            return true;
        }

        $unfinished = $payments->whereIn('txnstatus', ['initiated', PaymentRecorder::FAILED])
            ->where('txndatetime', '>=', now()->subDay())->orderByDesc('feeid')->limit(10)->get();
        if ($unfinished->isEmpty()) {
            return false;
        }
        try {
            return in_array(PaymentRecorder::SUCCESS, array_column($this->recorder->checkWithPayU($unfinished), 'result'), true);
        } catch (\Throwable $e) {
            Log::warning('[PayU] Earlier payments not checked', ['applino' => $applino, 'error' => $e->getMessage()]);
            return false;       // a problem at PayU must not stop everybody from paying
        }
    }
}

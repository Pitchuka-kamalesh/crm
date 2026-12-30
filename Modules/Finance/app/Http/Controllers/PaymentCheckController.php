<?php

namespace Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PayDetail;
use App\Models\ReceiptDetail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Modules\Auth\Services\RoleService;
use Modules\Finance\Services\PaymentRecorder;
use Modules\Finance\Services\PayUService;

/** Applications that have a payment but no receipt: ask PayU and create the missing records. */
class PaymentCheckController extends Controller
{
    /** One question to PayU can hold this many transactions, so a full page is one question. */
    private const PER_PAGE = 25;

    private const STATUSES = ['initiated', PaymentRecorder::FAILED, PaymentRecorder::SUCCESS];

    public function index(Request $request, PayUService $payuService): View
    {
        $roleId = (int) $request->user()->getActiveRoleId();
        $search = trim((string) $request->query('search', ''));
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : '';

        $payments = $this->withoutReceipt($roleId)
            ->with('student')
            ->when($status !== '', fn (Builder $q) => $q->where('txnstatus', $status))
            ->when($search !== '', function (Builder $q) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $q->where(fn (Builder $w) => $w->where('applino', 'ilike', $like)
                    ->orWhere('txncrmid', 'ilike', $like)
                    ->orWhereHas('student', fn (Builder $s) => $s->where('name', 'ilike', $like)));
            })
            ->orderByDesc('txndatetime')->orderByDesc('feeid')
            ->paginate(self::PER_PAGE)->withQueryString();

        return view('finance::paymentcheck', [
            'user'         => $request->user(),
            'roleId'       => $roleId,
            'activeTab'    => 'paymentcheck',
            'payments'     => $payments,
            'search'       => $search,
            'status'       => $status,
            'isProduction' => $payuService->isProduction(),
        ]);
    }

    public function check(Request $request, PaymentRecorder $recorder): RedirectResponse
    {
        $request->validate([
            'payments'   => 'required|array|min:1|max:' . self::PER_PAGE,
            'payments.*' => 'integer',
        ], ['payments.required' => 'Select at least one transaction.']);

        $payments = $this->withoutReceipt((int) $request->user()->getActiveRoleId())
            ->with('student')->whereNotNull('txncrmid')
            ->whereIn('feeid', $request->input('payments'))->orderBy('feeid')->get();
        if ($payments->isEmpty()) {
            return back()->with('status', 'These transactions already have a receipt.');
        }

        Log::info('[PayU] Payment check by staff', ['usercode' => $request->user()->usercode, 'txnids' => $payments->pluck('txncrmid')->all()]);
        try {
            $answers = $recorder->checkWithPayU($payments);
        } catch (\Throwable $e) {
            Log::error('[PayU] Payment check failed', ['error' => $e->getMessage()]);

            return back()->withErrors(['payu' => 'PayU could not be asked, so nothing was checked. Try again in a few minutes. If it happens again, check the PayU key and salt.']);
        }

        $receipts = ReceiptDetail::whereIn('applino', $payments->pluck('applino'))->orderBy('id')->pluck('receiptno', 'applino');

        return back()->with('results', $payments->map(fn (PayDetail $p): array => $answers[$p->txncrmid] + [
            'txnid'     => $p->txncrmid,
            'applino'   => $p->applino,
            'name'      => $p->student?->name,
            'receiptno' => $receipts[$p->applino] ?? null,
        ])->all());
    }

    /** @return Builder<PayDetail> */
    private function withoutReceipt(int $roleId): Builder
    {
        return PayDetail::query()
            ->whereDoesntHave('receipt')
            ->when(RoleService::isPhdIncharge($roleId), fn (Builder $q) => $q->whereHas('student', fn (Builder $s) => $s->forRole($roleId)));
    }
}

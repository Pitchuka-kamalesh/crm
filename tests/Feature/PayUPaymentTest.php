<?php

namespace Tests\Feature;

use App\Models\CrmStudentRegistration;
use App\Models\PayDetail;
use App\Models\ReceiptDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Models\Menu;
use Modules\Auth\Models\MenuAccessRole;
use Tests\TestCase;

/** Runs on the PostgreSQL connection inside a transaction, so nothing is kept. PayU itself is never called. */
class PayUPaymentTest extends TestCase
{
    use DatabaseTransactions;

    private const APPLINO = '2099900001';

    private const PHONE = '9000000301';

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.payu' => ['key' => 'testkey', 'salt' => 'testsalt', 'env_prod' => 0]]);
        Http::preventStrayRequests();

        CrmStudentRegistration::forceCreate(['applinano' => self::APPLINO, 'phoneno' => self::PHONE, 'name' => 'Test Student', 'emailid' => 'student@example.com']);
        User::forceCreate(['usercode' => self::APPLINO, 'phnno' => self::PHONE, 'pwd' => 'x', 'user_type' => 1, 'role_id' => 5, 'is_active' => true]);
        $this->student = User::where('phnno', self::PHONE)->firstOrFail();
    }

    protected function connectionsToTransact(): array
    {
        config(['database.default' => 'pgsql']);

        return ['pgsql'];
    }

    /** The student clicked Pay and is now on the PayU page. */
    private function startPayment(string $txnid = 'TXNTEST1', string $status = 'initiated'): PayDetail
    {
        PayDetail::forceCreate([
            'feeid' => (int) PayDetail::max('feeid') + 1, 'applino' => self::APPLINO, 'txncrmid' => $txnid, 'txnstatus' => $status,
            'feepayable' => 1200, 'defcouponamount' => 200, 'totalcouponamount' => 200, 'txndatetime' => now()->subMinutes(10),
        ]);

        return $this->payment($txnid);
    }

    private function payment(string $txnid = 'TXNTEST1'): PayDetail
    {
        return PayDetail::where('txncrmid', $txnid)->sole();
    }

    private function webhook(string $status, string $txnid = 'TXNTEST1', string $amount = '1000.00', ?string $hash = null): TestResponse
    {
        $data = [
            'key' => 'testkey', 'txnid' => $txnid, 'status' => $status, 'amount' => $amount, 'productinfo' => 'VFSTR_ADMISSION_STAGE1',
            'firstname' => 'Test Student', 'email' => 'student@example.com', 'udf1' => self::APPLINO, 'mihpayid' => '403993715', 'bank_ref_num' => 'BR77',
        ];
        $data['hash'] = $hash ?? hash('sha512', "testsalt|{$status}||||||||||" . self::APPLINO . "|student@example.com|Test Student|VFSTR_ADMISSION_STAGE1|{$amount}|{$txnid}|testkey");

        return $this->post('/webhooks/payu', $data);
    }

    /** @param array<string, array<string, mixed>> $transactions */
    private function fakePayU(array $transactions): void
    {
        Http::fake(['test.payu.in/*' => Http::response(['status' => 1, 'msg' => 'ok', 'transaction_details' => $transactions])]);
    }

    private function paidAnswer(): array
    {
        return ['status' => 'success', 'mihpayid' => '403993715', 'amt' => '1000.00', 'transaction_amount' => '1000.00', 'udf1' => self::APPLINO, 'bank_ref_num' => 'BR77'];
    }

    private function assertPaidOnce(string $txnid = 'TXNTEST1'): void
    {
        $payment = $this->payment($txnid);
        $this->assertSame(['success', 1000.0, '403993715'], [$payment->txnstatus, $payment->paidamount, $payment->txnpayuid]);
        $this->assertSame(1, ReceiptDetail::where('applino', self::APPLINO)->count());
        $this->assertSame('paid', CrmStudentRegistration::where('applinano', self::APPLINO)->value('stage4'));
    }

    public function test_paid_and_closed_is_saved_by_the_webhook_and_only_once(): void
    {
        $this->startPayment();
        $this->webhook('success')->assertOk()->assertJson(['result' => 'success']);
        $this->webhook('success')->assertOk();
        $this->webhook('failure')->assertOk()->assertJson(['result' => 'success']);
        $this->assertPaidOnce();
    }

    public function test_webhook_with_a_wrong_hash_or_amount_saves_nothing(): void
    {
        $this->startPayment();
        $this->webhook('success', hash: 'abc')->assertStatus(400);
        $this->assertSame('initiated', $this->payment()->txnstatus);

        $this->webhook('success', amount: '1.00')->assertOk()->assertJson(['result' => 'failed']);
        $this->assertSame(0, ReceiptDetail::where('applino', self::APPLINO)->count());
        $this->webhook('success', 'TXNUNKNOWN')->assertOk()->assertJson(['result' => 'notfound']);
    }

    public function test_pending_stays_open_and_a_late_success_replaces_a_failure(): void
    {
        $this->startPayment();
        $this->webhook('pending')->assertOk();
        $this->assertSame('initiated', $this->payment()->txnstatus);
        $this->webhook('failure')->assertOk();
        $this->assertSame('failed', $this->payment()->txnstatus);
        $this->webhook('success')->assertOk();
        $this->assertPaidOnce();
    }

    public function test_paid_and_closed_is_found_by_the_automatic_check(): void
    {
        $this->startPayment();
        $this->startPayment('TXNTEST2');
        $this->fakePayU(['TXNTEST1' => $this->paidAnswer(), 'TXNTEST2' => ['mihpayid' => 'Not Found', 'status' => 'Not Found']]);

        $this->artisan('payu:check-payments --dry-run')->assertSuccessful();
        $this->assertSame('initiated', $this->payment()->txnstatus);

        $this->artisan('payu:check-payments')->assertSuccessful();
        $this->assertPaidOnce();
        $this->assertSame('initiated', $this->payment('TXNTEST2')->txnstatus);
        Http::assertSent(fn (Request $r) => $r['command'] === 'verify_payment'
            && $r['hash'] === hash('sha512', 'testkey|verify_payment|' . $r['var1'] . '|testsalt'));
    }

    public function test_student_who_paid_and_closed_cannot_pay_again(): void
    {
        $this->startPayment();
        $this->fakePayU(['TXNTEST1' => $this->paidAnswer()]);

        $this->actingAs($this->student)->post('/payu/initiate')->assertRedirect(route('payu.payu_receipt'));
        $this->post('/payu/initiate')->assertRedirect(route('payu.payu_receipt'));
        $this->assertSame(1, PayDetail::where('applino', self::APPLINO)->count());
        $this->assertPaidOnce();
    }

    public function test_student_can_pay_when_the_first_try_failed_or_payu_cannot_be_asked(): void
    {
        $this->startPayment();
        $this->fakePayU(['TXNTEST1' => ['status' => 'failure', 'error_Message' => 'Bank refused', 'udf1' => self::APPLINO]]);
        $this->actingAs($this->student)->post('/payu/initiate')->assertOk()->assertViewIs('payments.payu_checkout');
        $this->assertSame('Bank refused', $this->payment()->txnerror);
        $this->assertSame(2, PayDetail::where('applino', self::APPLINO)->count());
    }

    public function test_payu_outage_does_not_stop_payments_and_is_reported_by_the_check(): void
    {
        $this->startPayment();
        Http::fake(['test.payu.in/*' => Http::response('down', 503)]);
        $this->actingAs($this->student)->post('/payu/initiate')->assertOk()->assertViewIs('payments.payu_checkout');
        $this->artisan('payu:check-payments')->assertFailed();
        $this->assertSame('initiated', $this->payment()->txnstatus);
    }

    public function test_second_payment_of_the_same_student_is_marked(): void
    {
        $this->startPayment();
        $this->startPayment('TXNTEST2');
        $this->webhook('success')->assertOk();
        $this->webhook('success', 'TXNTEST2')->assertOk();
        $this->assertStringStartsWith('Bank Ref', $this->payment()->txnremark);
        $this->assertStringStartsWith('PAID TWICE', $this->payment('TXNTEST2')->txnremark);
    }

    public function test_browser_return_still_leads_to_the_receipt(): void
    {
        $this->startPayment();
        $hash = hash('sha512', 'testsalt|success||||||||||' . self::APPLINO . '||||1000.00|TXNTEST1|testkey');
        $data = ['key' => 'testkey', 'txnid' => 'TXNTEST1', 'status' => 'success', 'amount' => '1000.00', 'udf1' => self::APPLINO, 'mihpayid' => '403993715'];

        $response = $this->post('/payu/response', $data + ['hash' => $hash]);
        $this->assertStringContainsString('/payu/receipt?', (string) $response->headers->get('Location'));
        $this->assertPaidOnce();
        $this->actingAs($this->student)->get($response->headers->get('Location'))->assertOk();

        $this->post('/payu/response', ['hash' => 'bad'] + $data)->assertRedirect(route('dashboards.index', ['step' => 4]));
    }

    private function staff(int $roleId): User
    {
        $phone = '90000004' . sprintf('%02d', $roleId);
        User::forceCreate(['usercode' => 'PAYT' . $roleId, 'phnno' => $phone, 'pwd' => 'x', 'user_type' => 1, 'role_id' => $roleId, 'is_active' => true]);

        return User::where('phnno', $phone)->firstOrFail();
    }

    public function test_check_page_lists_only_payments_without_a_receipt(): void
    {
        $this->startPayment();
        PayDetail::forceCreate(['feeid' => (int) PayDetail::max('feeid') + 1, 'applino' => '2099900002', 'txncrmid' => 'TXNHASRECEIPT', 'txnstatus' => 'initiated', 'txndatetime' => now()]);
        ReceiptDetail::forceCreate(['id' => (int) ReceiptDetail::max('id') + 1, 'applino' => '2099900002', 'receiptno' => 'REC-X']);

        $this->actingAs($this->staff(2))->get('/finance/paymentcheck')->assertOk()
            ->assertSee('TXNTEST1')->assertSee('Test Student')->assertDontSee('TXNHASRECEIPT');
        $this->get('/finance/paymentcheck?search=test%20stu&status=initiated')->assertSee('TXNTEST1');
        $this->get('/finance/paymentcheck?search=nobody')->assertDontSee('TXNTEST1');
        $this->get('/finance/paymentcheck?status=failed')->assertDontSee('TXNTEST1');
    }

    public function test_check_page_saves_a_paid_transaction_and_shows_the_details(): void
    {
        $payment = $this->startPayment();
        $this->fakePayU(['TXNTEST1' => $this->paidAnswer()]);
        $this->actingAs($this->staff(2))->from('/finance/paymentcheck')->followingRedirects()
            ->post('/finance/paymentcheck', ['payments' => [$payment->feeid]])->assertOk()
            ->assertSee('403993715')->assertSee('BR77')->assertSee(ReceiptDetail::where('applino', self::APPLINO)->value('receiptno'));
        $this->assertPaidOnce();

        $this->post('/finance/paymentcheck', ['payments' => [$payment->feeid]])->assertSessionHas('status');
        $this->assertPaidOnce();
    }

    public function test_check_page_creates_a_receipt_for_a_paid_record_without_one(): void
    {
        $payment = $this->startPayment('TXNTEST1', 'success');
        $this->fakePayU(['TXNTEST1' => $this->paidAnswer()]);
        $this->actingAs($this->staff(2))->post('/finance/paymentcheck', ['payments' => [$payment->feeid]])->assertSessionHas('results');
        $this->assertPaidOnce();
        $this->assertSame('1000', (string) (float) ReceiptDetail::where('applino', self::APPLINO)->value('feepayable'));
    }

    public function test_check_page_creates_nothing_when_payu_does_not_confirm(): void
    {
        $ids = [$this->startPayment()->feeid, $this->startPayment('TXNTEST2')->feeid, $this->startPayment('TXNTEST3')->feeid, $this->startPayment('TXNTEST4', 'success')->feeid];
        $this->fakePayU([
            'TXNTEST1' => ['status' => 'failure', 'error_Message' => 'Bank refused'],
            'TXNTEST2' => ['status' => 'Not Found', 'mihpayid' => 'Not Found'],
            'TXNTEST3' => ['amt' => '1.00', 'transaction_amount' => '1.00'] + $this->paidAnswer(),
            'TXNTEST4' => ['amt' => '1.00', 'transaction_amount' => '1.00'] + $this->paidAnswer(),
        ]);
        $this->actingAs($this->staff(2))->from('/finance/paymentcheck')->followingRedirects()->post('/finance/paymentcheck', ['payments' => $ids])
            ->assertSee('Bank refused')->assertSee('Not found at PayU')->assertSee('Paid, but not saved');
        $this->assertSame(0, ReceiptDetail::where('applino', self::APPLINO)->count());
        $this->assertNotSame('paid', CrmStudentRegistration::where('applinano', self::APPLINO)->value('stage4'));
        $this->assertSame('success', $this->payment('TXNTEST4')->txnstatus);
    }

    public function test_check_page_reports_an_outage_and_an_empty_selection(): void
    {
        $payment = $this->startPayment();
        Http::fake(['test.payu.in/*' => Http::response('down', 503)]);
        $this->actingAs($this->staff(2))->post('/finance/paymentcheck', ['payments' => [$payment->feeid]])->assertSessionHasErrors('payu');
        $this->post('/finance/paymentcheck')->assertSessionHasErrors('payments');
        $this->assertSame('initiated', $this->payment()->txnstatus);
    }

    public function test_check_page_is_closed_for_others_and_limited_for_the_phd_incharge(): void
    {
        $payment = $this->startPayment();
        $this->get('/finance/paymentcheck')->assertRedirect(route('login'));
        $this->actingAs($this->staff(4))->get('/finance/paymentcheck')->assertForbidden();
        $this->actingAs($this->student)->post('/finance/paymentcheck', ['payments' => [$payment->feeid]])->assertForbidden();

        MenuAccessRole::insert(['menu_code' => 'FINAPC01', 'menu_id' => Menu::min('menu_id'), 'role_id' => 7, 'campus_id' => '1', 'morder' => 1, 'mposition' => 2, 'log_timestamp' => now()]);
        $this->actingAs($this->staff(7))->get('/finance/paymentcheck')->assertOk()->assertDontSee('TXNTEST1');
        $this->post('/finance/paymentcheck', ['payments' => [$payment->feeid]])->assertSessionMissing('results');
        CrmStudentRegistration::where('applinano', self::APPLINO)->update(['programid' => CrmStudentRegistration::PHD_PROGRAM_IDS[0]]);
        $this->get('/finance/paymentcheck')->assertSee('TXNTEST1');
    }
}

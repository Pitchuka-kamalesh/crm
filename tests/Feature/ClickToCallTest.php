<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Modules\Crm\Models\CallLog;
use Tests\TestCase;

/** Runs on the PostgreSQL connection inside a transaction, so nothing is kept. */
class ClickToCallTest extends TestCase
{
    use DatabaseTransactions;

    /** @var array<int, string> */
    protected array $connectionsToTransact = ['pgsql'];

    private const WORKER = ['Authorization' => 'Bearer test-worker-token', 'Accept' => 'application/json'];

    private User $telecaller;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.telephony.worker_token' => 'test-worker-token']);

        DB::table('crm.call_requests')->whereIn('status', ['queued', 'claimed', 'originated'])->update(['status' => 'failed']);
        $this->telecaller = $this->makeUser('T9001', '9000000001', 4);
        $this->allocate('T9001', '9811111111');
        DB::table('crm.telecaller_extensions')->insert(['emp_code' => 'T9001', 'extension' => '9901']);
    }

    protected function connectionsToTransact(): array
    {
        config(['database.default' => 'pgsql']);

        return $this->connectionsToTransact;
    }

    private function makeUser(string $empCode, string $phone, int $roleId): User
    {
        DB::table('master.login')->insert(['usercode' => $empCode, 'phnno' => $phone, 'pwd' => 'x', 'user_type' => 2, 'role_id' => $roleId, 'is_active' => true]);

        return User::where('phnno', $phone)->firstOrFail();
    }

    private function allocate(string $empCode, string $phone): void
    {
        DB::statement("SET LOCAL session_replication_role = replica");   // the student record itself is not needed here
        DB::table('crm.telecaller_leads')->insert(['applino' => 'A' . $phone, 'phoneno' => $phone, 'crmid' => '0', 'empcode' => $empCode, 'leadcount' => 1]);
        DB::statement("SET LOCAL session_replication_role = DEFAULT");
    }

    private function placeCall(User $user, string $phone = '9811111111'): TestResponse
    {
        return $this->actingAs($user)->postJson('/telephony/call', ['phone' => $phone, 'lead_ref' => 'A' . $phone]);
    }

    private function next(): TestResponse
    {
        return $this->getJson('/api/telephony/next?hangup=1&wait=0', self::WORKER);
    }

    private function ack(int $id, string $status, ?string $error = null): void
    {
        $this->postJson('/api/telephony/ack', compact('id', 'status', 'error'), self::WORKER)->assertOk();
    }

    private function event(string $ref, string $status, ?int $duration = null): void
    {
        $this->postJson('/api/telephony/event', ['custom_ref' => $ref, 'status' => $status, 'duration' => $duration], self::WORKER)->assertOk();
    }

    /** @return array{0: string, 1: int} */
    private function connectedCall(): array
    {
        $ref = $this->placeCall($this->telecaller)->assertOk()->json('ref');
        $id = $this->next()->assertOk()->json('id');
        $this->ack($id, 'originated');
        $this->event($ref, 'RINGING');

        return [$ref, $id];
    }

    public function test_answered_call_reports_the_students_talk_time(): void
    {
        $ref = $this->placeCall($this->telecaller)->assertOk()->json('ref');
        $this->next()->assertOk()->assertJson(['custom_ref' => $ref, 'agent_ext' => '9901', 'phone' => '9811111111']);
        $this->next()->assertNoContent();

        $id = DB::table('crm.call_requests')->where('custom_ref', $ref)->value('id');
        $this->ack($id, 'originated');
        $this->event($ref, 'RINGING');
        $this->getJson("/telephony/call/{$ref}")->assertJson(['status' => 'originated', 'call_status' => 'ringing', 'talk_seconds' => null]);

        $this->event($ref, 'ANSWERED');
        $this->getJson("/telephony/call/{$ref}")->assertJson(['status' => 'originated', 'call_status' => 'answered', 'talk_seconds' => 0]);

        $this->event($ref, 'ANSWER', 42);
        $this->getJson("/telephony/call/{$ref}")->assertJson(['status' => 'ended', 'call_status' => 'completed', 'talk_seconds' => 42]);
        $this->assertSame('A9811111111', CallLog::where('client_ref', $ref)->value('lead_ref'));
    }

    public function test_unanswered_call_has_no_talk_time(): void
    {
        [$ref] = $this->connectedCall();
        $this->event($ref, 'NOANSWER');
        $this->getJson("/telephony/call/{$ref}")->assertJson(['status' => 'ended', 'call_status' => 'no_answer', 'talk_seconds' => null]);
    }

    public function test_only_one_active_call_per_telecaller_even_while_talking(): void
    {
        $this->connectedCall();
        DB::beginTransaction();   // PostgreSQL aborts the surrounding transaction on a unique violation
        $this->placeCall($this->telecaller)->assertStatus(409);
        DB::rollBack();
    }

    public function test_hangup_reaches_the_worker_and_waits_for_confirmation(): void
    {
        [$ref, $id] = $this->connectedCall();
        $this->postJson("/telephony/hangup/{$ref}")->assertJson(['result' => 'requested']);
        $this->next()->assertOk()->assertJson(['type' => 'hangup', 'id' => $id, 'custom_ref' => $ref]);
        $this->getJson("/telephony/call/{$ref}")->assertJson(['status' => 'originated']);

        $this->ack($id, 'ended');   // Asterisk: no such channel
        $this->getJson("/telephony/call/{$ref}")->assertJson(['status' => 'ended']);
    }

    public function test_cancel_while_the_telecallers_phone_rings(): void
    {
        $ref = $this->placeCall($this->telecaller)->json('ref');
        $id = $this->next()->json('id');
        $this->postJson("/telephony/hangup/{$ref}")->assertJson(['result' => 'requested']);
        $this->ack($id, 'ended');   // channel does not exist yet: must not close the call
        $this->getJson("/telephony/call/{$ref}")->assertJson(['status' => 'claimed']);
        $this->ack($id, 'failed', 'hung up');
        $this->getJson("/telephony/call/{$ref}")->assertJson(['status' => 'cancelled', 'call_status' => 'failed']);
    }

    public function test_end_of_call_arriving_before_the_originated_report(): void
    {
        $ref = $this->placeCall($this->telecaller)->json('ref');
        $id = $this->next()->json('id');
        $this->event($ref, 'NOANSWER');
        $this->ack($id, 'originated');
        $this->getJson("/telephony/call/{$ref}")->assertJson(['status' => 'ended']);
    }

    public function test_queued_call_expires_while_the_worker_is_offline(): void
    {
        $ref = $this->placeCall($this->telecaller)->json('ref');
        DB::update("UPDATE crm.call_requests SET created_at = now() - interval '61 seconds', updated_at = now() - interval '61 seconds' WHERE custom_ref = ?", [$ref]);
        $this->getJson("/telephony/call/{$ref}")->assertJson(['status' => 'expired', 'call_status' => 'failed']);
        $this->placeCall($this->telecaller)->assertOk();
    }

    public function test_call_without_end_report_does_not_block_the_telecaller(): void
    {
        [$ref] = $this->connectedCall();
        DB::update("UPDATE crm.call_requests SET hangup_requested_at = now() - interval '91 seconds' WHERE custom_ref = ?", [$ref]);
        $this->placeCall($this->telecaller)->assertOk();
        $this->getJson("/telephony/call/{$ref}")->assertJson(['status' => 'ended']);
    }

    public function test_active_call_is_found_after_a_page_reload(): void
    {
        $this->actingAs($this->telecaller)->getJson('/telephony/active')->assertExactJson(['call' => null]);
        [$ref] = $this->connectedCall();
        $this->getJson('/telephony/active')->assertJson(['call' => ['ref' => $ref, 'phone' => '9811111111', 'lead_ref' => 'A9811111111', 'status' => 'originated']]);
    }

    public function test_call_is_refused_without_extension_or_ownership_or_valid_number(): void
    {
        $this->allocate('T9002', '9822222222');
        $other = $this->makeUser('T9002', '9000000002', 4);

        $this->placeCall($this->telecaller, '9822222222')->assertForbidden();
        $this->placeCall($other, '9822222222')->assertStatus(422)->assertJsonFragment(['message' => 'No phone extension is set for your user. Please contact the CRM admin.']);
        $this->placeCall($this->telecaller, '12345')->assertStatus(422);
        $this->assertSame(0, DB::table('crm.call_requests')->whereIn('user_id', [9000000001, 9000000002])->count());
    }

    public function test_another_telecaller_cannot_see_or_hang_up_the_call(): void
    {
        [$ref] = $this->connectedCall();
        $other = $this->makeUser('T9002', '9000000002', 4);
        $this->actingAs($other)->getJson("/telephony/call/{$ref}")->assertNotFound();
        $this->postJson("/telephony/hangup/{$ref}")->assertJson(['result' => 'not_active']);
    }

    public function test_lead_actions_require_ownership_for_telecallers_and_bulk_counsellors(): void
    {
        $bulk = $this->makeUser('T9008', '9000000008', 8);
        $this->actingAs($bulk)->postJson('/bulkleads/9811111111/update-stage', ['remarks' => 'x'])->assertForbidden();
        $this->postJson('/bulkleads/log-task', ['phoneno' => '9811111111'])->assertForbidden();
        $this->getJson('/bulkleads/0/history?phone=9811111111')->assertForbidden();

        $this->allocate('T9002', '9822222222');
        $this->actingAs($this->telecaller)->getJson('/leads/A9811111111/history?phone=9822222222')->assertForbidden();
        $this->getJson('/leads/A9811111111/history?phone=9811111111')->assertOk();
        $this->postJson('/leads/9811111111/update-stage', ['remarks' => 'Interested'])->assertOk();
        $this->postJson('/leads/log-task', ['phoneno' => '9811111111', 'empcode' => 'T9002'])->assertOk();
        $this->assertSame(0, DB::table('crm.telecaller_leads_tasks')->where('phoneno', '9811111111')->where('empcode', 'T9002')->count());

        DB::table('crm.bulkleads')->insert(['phoneno' => 9833333333, 'empcode' => 'T9008']);
        $this->actingAs($bulk)->getJson('/bulkleads/0/history?phone=9833333333')->assertOk();
    }

    public function test_worker_endpoints_need_the_token_and_store_recordings(): void
    {
        $ref = $this->placeCall($this->telecaller)->json('ref');
        $this->postJson('/api/telephony/event', ['custom_ref' => $ref, 'status' => 'ANSWERED'], ['Authorization' => 'Bearer wrong'])->assertUnauthorized();

        Storage::fake('local');
        $this->post('/api/telephony/recording', ['custom_ref' => $ref, 'file' => UploadedFile::fake()->create('a.wav', 10, 'audio/wav')], self::WORKER)->assertOk();
        Storage::disk('local')->assertExists(CallLog::where('client_ref', $ref)->value('recording_path'));
        $this->event((string) Str::uuid(), 'ANSWERED');   // unknown call: recorded, not an error
    }
}

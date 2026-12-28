<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\Crm\Models\CallLog;
use Modules\Crm\Services\CallStatsService;
use Tests\TestCase;

/** Runs on the PostgreSQL connection inside a transaction, so nothing is kept. */
class CallDashboardTest extends TestCase
{
    use DatabaseTransactions;

    /** A day without any other calls. */
    private const DAY = '2001-05-10';

    private User $first;

    private User $second;

    protected function setUp(): void
    {
        parent::setUp();
        $this->first = $this->makeUser('T9101', '9000000101', 4);
        $this->second = $this->makeUser('T9102', '9000000102', 4);

        $this->logCall($this->first, '9811110001', 'completed', 125);
        $this->logCall($this->first, '9811110002', 'completed', 35);
        $this->logCall($this->first, '9811110003', 'no_answer', 0);
        $this->logCall($this->second, '9811110004', 'completed', 600);
        $this->logCall($this->second, '9811110005', 'busy', null, '2001-05-11 10:00:00');
    }

    protected function connectionsToTransact(): array
    {
        config(['database.default' => 'pgsql']);

        return ['pgsql'];
    }

    private function makeUser(string $empCode, string $phone, int $roleId): User
    {
        User::forceCreate(['usercode' => $empCode, 'phnno' => $phone, 'pwd' => 'x', 'user_type' => 2, 'role_id' => $roleId, 'is_active' => true]);

        return User::where('phnno', $phone)->firstOrFail();
    }

    private function logCall(User $user, string $phone, string $status, ?int $duration, string $at = self::DAY . ' 10:15:00'): void
    {
        CallLog::forceCreate([
            'client_ref' => (string) Str::uuid(), 'user_id' => (int) $user->phnno, 'destination' => $phone, 'status' => $status,
            'duration' => $duration, 'answered_at' => $status === 'completed' ? $at : null, 'created_at' => $at,
        ]);
    }

    private function url(array $query = []): string
    {
        return '/kpi/callkpi?' . http_build_query($query + ['from' => self::DAY, 'to' => self::DAY]);
    }

    public function test_telecaller_sees_only_their_own_calls(): void
    {
        // asking for a colleague in the address must not work either
        $response = $this->actingAs($this->first)->get($this->url(['telecaller' => 'T9102']))->assertOk();

        $totals = $response->viewData('totals');
        $this->assertEquals([3, 2, 1, 160, 80, 125], [
            $totals->calls, $totals->answered, $totals->not_answered, $totals->talk_seconds, $totals->average_seconds, $totals->longest_seconds,
        ]);
        $response->assertSee('2m 40s')->assertSee('160 seconds')->assertSee('****110001')
            ->assertDontSee('9811110001')->assertDontSee('****110004')->assertDontSee('T9102');
    }

    public function test_incharge_sees_every_telecaller_and_can_pick_one(): void
    {
        $incharge = $this->makeUser('T9103', '9000000103', 2);
        $idle = $this->makeUser('T9104', '9000000104', 4);

        $response = $this->actingAs($incharge)->get($this->url())->assertOk();
        $this->assertEquals(760, $response->viewData('totals')->talk_seconds);
        $rows = $response->viewData('rows');
        $this->assertSame(['T9102', 'T9101'], $rows->take(2)->pluck('emp_code')->all());
        $this->assertSame(0, $rows->firstWhere('emp_code', $idle->usercode)->calls);

        $response = $this->get($this->url(['telecaller' => 'T9101']))->assertOk();
        $this->assertEquals(160, $response->viewData('totals')->talk_seconds);
        $this->assertSame(['T9101'], $response->viewData('rows')->pluck('emp_code')->all());
    }

    public function test_period_decides_which_calls_count_and_how_the_charts_are_split(): void
    {
        $incharge = $this->makeUser('T9103', '9000000103', 2);

        $day = $this->actingAs($incharge)->get($this->url())->viewData('timeline');
        $this->assertSame('hour', $day['unit']);
        $this->assertSame(760, $day['talk'][array_search('10 AM', $day['labels'], true)]);

        $days = $this->get($this->url(['to' => '2001-05-12']))->viewData('timeline');
        $this->assertSame(['10 May', '11 May', '12 May'], $days['labels']);
        $this->assertSame([760, 0, 0], $days['talk']);
        $this->assertSame([1, 1, 0], $days['not_answered']);

        $this->get('/kpi/callkpi?from=nonsense&to[]=1')->assertOk();
    }

    public function test_other_roles_are_refused(): void
    {
        $this->actingAs($this->makeUser('T9105', '9000000105', 6))->get($this->url())->assertForbidden();
    }

    public function test_menu_is_shown_to_both_roles(): void
    {
        foreach ([2, 4] as $roleId) {
            $user = $this->makeUser('T911' . $roleId, '900000011' . $roleId, $roleId);
            $this->actingAs($user)->get($this->url())->assertSee('Call Dashboard')->assertSee(url('/kpi/callkpi') . '" class="submenu-link active"', false);
        }
    }

    public function test_seconds_are_written_readably(): void
    {
        $this->assertSame(['0s', '59s', '1m 00s', '1h 02m 05s'], array_map(CallStatsService::formatSeconds(...), [0, 59, 60, 3725]));
    }
}

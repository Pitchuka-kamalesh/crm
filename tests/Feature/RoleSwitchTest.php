<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Modules\Auth\Models\Role;
use Modules\Auth\Models\RoleAssigned;
use Modules\Auth\Services\RoleService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Runs on the PostgreSQL connection inside a transaction, so nothing is kept. */
class RoleSwitchTest extends TestCase
{
    use DatabaseTransactions;

    protected function connectionsToTransact(): array
    {
        config(['database.default' => 'pgsql']);

        return ['pgsql'];
    }

    /**
     * @param array<int, int> $assignedRoleIds
     */
    private function makeUser(array $assignedRoleIds, int $loginRoleId = 2, int $userType = 2): User
    {
        foreach ($assignedRoleIds as $roleId) {
            if (!Role::find($roleId)) {
                Role::forceCreate(['role_id' => $roleId, 'role_name' => 'Role ' . $roleId, 'role_status' => 1]);
            }
            RoleAssigned::forceCreate(['emp_id' => 'T9201', 'roles_role_id' => $roleId]);
        }

        return User::forceCreate(['usercode' => 'T9201', 'phnno' => '9000000201', 'pwd' => 'x', 'user_type' => $userType, 'role_id' => $loginRoleId, 'is_active' => true]);
    }

    /**
     * @return array<string, array{0: int}>
     */
    public static function staffRoles(): array
    {
        return ['employee' => [1], 'incharge' => [2], 'dean' => [3], 'telecaller' => [4], 'deo' => [6], 'phd incharge' => [7], 'bulk counsellor' => [8]];
    }

    #[DataProvider('staffRoles')]
    public function test_switch_opens_a_page_the_new_role_may_see(int $roleId): void
    {
        $user = $this->makeUser([1, 2, 3, 4, 6, 7, 8], $roleId === 2 ? 4 : 2);

        $url = $this->actingAs($user)->post('/switch-role', ['role_id' => $roleId])->assertRedirect()->headers->get('Location');

        $this->assertSame($roleId, $user->getActiveRoleId());
        $rule = collect(Route::getRoutes()->match(request()->create($url))->gatherMiddleware())->first(fn ($name) => is_string($name) && str_starts_with($name, 'role:'));
        $this->assertContains((string) $roleId, explode(',', substr((string) $rule, 5)), "Role {$roleId} is sent to {$url}, which allows only {$rule}");
    }

    public function test_role_that_is_not_assigned_is_refused(): void
    {
        $user = $this->makeUser([2, 4], 1);

        $this->actingAs($user)->from('/sms')->post('/switch-role', ['role_id' => 3])->assertRedirect('/sms')->assertSessionHasErrors('role_id');
        $this->assertSame(2, $user->getActiveRoleId());
    }

    public function test_staff_whose_login_has_the_default_role_can_switch(): void
    {
        $user = $this->makeUser([2, 4], 5);

        $this->actingAs($user)->post('/switch-role', ['role_id' => 4])->assertSessionHasNoErrors();
        $this->assertSame(4, $user->getActiveRoleId());
    }

    public function test_assigned_roles_count_whatever_their_end_date(): void
    {
        $user = $this->makeUser([2, 7], 1);
        RoleAssigned::where('emp_id', 'T9201')->update(['end_date' => now()->subMonth()]);

        $this->assertSame([2, 7], $user->getAssignedRoleIds());
        $this->assertEqualsCanonicalizing([2, 7], array_column(RoleService::getAssignedRoles('T9201'), 'role_id'));
        $this->assertTrue(RoleService::userHasRole('T9201', 7));

        $this->actingAs($user)->post('/switch-role', ['role_id' => 7])->assertSessionHasNoErrors();
        $this->assertSame(7, $user->getActiveRoleId());
    }

    public function test_student_cannot_switch(): void
    {
        $user = $this->makeUser([2, 4], 5, 1);

        $this->actingAs($user)->post('/switch-role', ['role_id' => 2])->assertSessionHasErrors('role_id');
        $this->assertNull(session('user.role_id'));
    }

    public function test_error_page_leads_back_to_a_page_the_role_may_see(): void
    {
        $user = $this->makeUser([1], 1);

        $this->actingAs($user)->get('/crm/stddata')->assertForbidden()->assertSee('href="' . route('dashboard') . '"', false);
        $this->get('/dashboard')->assertRedirect(route('leads.index'));
    }
}

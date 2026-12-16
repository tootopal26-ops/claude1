<?php

namespace Tests\Feature\Staff;

use App\Livewire\Admin\StaffManagement\RoleForm;
use App\Livewire\Staff\CustomerSupportDashboard;
use App\Livewire\Staff\ManagerDashboard;
use App\Livewire\Staff\ResultMakerDashboard;
use App\Livewire\Staff\WorkerDashboard;
use App\Models\Game;
use App\Models\StaffGameAssignment;
use App\Models\StaffUser;
use App\Models\Tournament;
use App\Support\RolePermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Cross-cutting security properties required across every one of the four roles: a role can
 * only reach its own dashboard (never another role's), a disabled account loses access
 * immediately even mid-session, and the account-creation path never lets a role-scoped staff
 * member escalate into unrestricted admin access.
 */
class StaffRoleSecurityTest extends TestCase
{
    use RefreshDatabase;

    public static function dashboards(): array
    {
        // Each role's dashboard is now its own portal's home page — see
        // routes/manager.php, routes/worker.php, routes/results.php, routes/support.php.
        return [
            'manager' => [ManagerDashboard::class, RolePermissions::MANAGER, 'manager.home'],
            'worker' => [WorkerDashboard::class, RolePermissions::WORKER, 'worker.home'],
            'result_maker' => [ResultMakerDashboard::class, RolePermissions::RESULT_MAKER, 'result_maker.home'],
            'customer_support' => [CustomerSupportDashboard::class, RolePermissions::CUSTOMER_SUPPORT, 'customer_support.home'],
        ];
    }

    #[DataProvider('dashboards')]
    public function test_a_role_may_only_open_its_own_dashboard_never_another_roles(string $dashboardClass, string $ownerRole): void
    {
        foreach (RolePermissions::ALL_ROLES as $otherRole) {
            if ($otherRole === $ownerRole) {
                continue;
            }

            $staff = StaffUser::factory()->create(['role' => $otherRole]);

            Livewire::actingAs($staff, 'staff')
                ->test($dashboardClass)
                ->assertForbidden();
        }
    }

    #[DataProvider('dashboards')]
    public function test_the_owning_role_can_open_its_own_dashboard(string $dashboardClass, string $ownerRole): void
    {
        $staff = StaffUser::factory()->create(['role' => $ownerRole]);

        Livewire::actingAs($staff, 'staff')
            ->test($dashboardClass)
            ->assertOk();
    }

    #[DataProvider('dashboards')]
    public function test_a_disabled_account_cannot_reach_its_dashboard_through_the_real_route(string $dashboardClass, string $ownerRole, string $routeName): void
    {
        $staff = StaffUser::factory()->create(['role' => $ownerRole, 'is_active' => false]);

        // A real HTTP request exercises EnsurePortalAccess (which checks is_active on every
        // request to this guard, not just at login) — unlike Livewire::test(), which calls
        // the component directly and never runs route/persistent middleware.
        $this->actingAs($staff, 'staff')->get(route($routeName))->assertForbidden();
    }

    public function test_a_worker_cannot_act_on_a_tournament_assigned_only_to_a_different_worker(): void
    {
        $workerA = StaffUser::factory()->create(['role' => RolePermissions::WORKER]);
        $workerB = StaffUser::factory()->create(['role' => RolePermissions::WORKER]);
        $tournament = Tournament::factory()->create(['status' => 'upcoming']);

        StaffGameAssignment::create([
            'staff_user_id' => $workerB->id,
            'game_id' => $tournament->game_id,
            'assigned_by_staff_id' => StaffUser::factory()->create(['is_super_admin' => true])->id,
        ]);

        Livewire::actingAs($workerA, 'staff')
            ->test(WorkerDashboard::class)
            ->call('openPublish', $tournament->id)
            ->assertForbidden();
    }

    public function test_creating_a_role_scoped_account_can_never_escalate_to_super_admin_or_a_permission_preset(): void
    {
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);
        $game = Game::factory()->create();

        Livewire::actingAs($admin, 'staff')
            ->test(RoleForm::class, ['role' => RolePermissions::WORKER])
            ->set('displayName', 'New Worker')
            ->set('username', 'newworker01')
            ->set('password', 'password123')
            ->set('workerRate', '10.00')
            ->call('toggleGame', $game->id)
            ->call('save');

        $created = StaffUser::where('username', 'newworker01')->firstOrFail();
        $this->assertFalse($created->is_super_admin);
        $this->assertNull($created->permission_preset_id);
        $this->assertSame(RolePermissions::WORKER, $created->role);
    }

    public function test_staff_management_account_creation_requires_staff_manage_permission(): void
    {
        $manager = StaffUser::factory()->create(['role' => RolePermissions::MANAGER]);

        Livewire::actingAs($manager, 'staff')
            ->test(RoleForm::class, ['role' => RolePermissions::WORKER])
            ->assertForbidden();
    }

    public function test_an_account_can_be_created_for_every_one_of_the_four_roles(): void
    {
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);
        $game = Game::factory()->create();

        $this->createVia($admin, RolePermissions::MANAGER, 'new_manager01', fn ($form) => $form
            ->set('managerSalaryType', 'fixed_monthly')
            ->set('managerFixedAmount', '20000.00'));

        $this->createVia($admin, RolePermissions::WORKER, 'new_worker01', fn ($form) => $form
            ->set('workerRate', '10.00')
            ->call('toggleGame', $game->id));

        $this->createVia($admin, RolePermissions::RESULT_MAKER, 'new_resultmaker01', fn ($form) => $form
            ->set('resultMakerRate', '15.00')
            ->call('toggleGame', $game->id));

        $this->createVia($admin, RolePermissions::CUSTOMER_SUPPORT, 'new_cs01', fn ($form) => $form
            ->set('csAddRate', '2.00')
            ->set('csDeductRate', '1.00')
            ->set('csNotifyRate', '0.50'));

        $this->assertSame(4, StaffUser::whereIn('username', ['new_manager01', 'new_worker01', 'new_resultmaker01', 'new_cs01'])->count());
    }

    private function createVia(StaffUser $admin, string $role, string $username, callable $fillRoleFields): void
    {
        $form = Livewire::actingAs($admin, 'staff')
            ->test(RoleForm::class, ['role' => $role])
            ->set('displayName', 'Test Account')
            ->set('username', $username)
            ->set('password', 'password123');

        $fillRoleFields($form)->call('save')->assertHasNoErrors();
    }

    public function test_a_role_scoped_account_can_never_reach_the_staff_management_pages(): void
    {
        foreach (RolePermissions::ALL_ROLES as $role) {
            $staff = StaffUser::factory()->create(['role' => $role]);

            Livewire::actingAs($staff, 'staff')
                ->test(RoleForm::class, ['role' => RolePermissions::WORKER])
                ->assertForbidden();
        }
    }
}

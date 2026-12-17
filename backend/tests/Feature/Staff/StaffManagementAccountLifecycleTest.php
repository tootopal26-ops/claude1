<?php

namespace Tests\Feature\Staff;

use App\Livewire\Admin\StaffManagement\RoleForm;
use App\Livewire\Admin\StaffManagement\RoleStaffList;
use App\Models\Game;
use App\Models\StaffGameAssignment;
use App\Models\StaffSalaryRule;
use App\Models\StaffUser;
use App\Support\Portal;
use App\Support\RolePermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Spec (SECTION 13 — STAFF MANAGEMENT): after creating an account, show the staff name,
 * assigned role, login URL and username; show each account's dedicated portal link; and let
 * admin edit, disable, reactivate or delete an account.
 */
class StaffManagementAccountLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_role_list_page_shows_the_dedicated_login_url_for_that_portal(): void
    {
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);

        Livewire::actingAs($admin, 'staff')
            ->test(RoleStaffList::class, ['role' => RolePermissions::MANAGER])
            ->assertSee(Portal::loginUrl(RolePermissions::MANAGER));
    }

    public function test_creating_an_account_flashes_its_name_role_login_url_and_username(): void
    {
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);

        Livewire::actingAs($admin, 'staff')
            ->test(RoleForm::class, ['role' => RolePermissions::CUSTOMER_SUPPORT])
            ->set('displayName', 'Pat Support')
            ->set('username', 'pat_support')
            ->set('password', 'password123')
            ->set('csNotifyRate', '0.50')
            ->call('save');

        $created = session('accountCreated');

        $this->assertNotNull($created);
        $this->assertSame('Pat Support', $created['display_name']);
        $this->assertSame(RolePermissions::label(RolePermissions::CUSTOMER_SUPPORT), $created['role_label']);
        $this->assertSame('pat_support', $created['username']);
        $this->assertSame(Portal::loginUrl(RolePermissions::CUSTOMER_SUPPORT), $created['login_url']);
    }

    public function test_editing_an_existing_account_does_not_flash_the_account_created_summary(): void
    {
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);
        $staff = StaffUser::factory()->create(['role' => RolePermissions::MANAGER, 'salary_type' => 'per_action']);

        Livewire::actingAs($admin, 'staff')
            ->test(RoleForm::class, ['role' => RolePermissions::MANAGER, 'staffUser' => $staff])
            ->set('managerPerTournamentRate', '12.00')
            ->call('save');

        $this->assertNull(session('accountCreated'));
    }

    public function test_an_admin_can_delete_a_role_scoped_staff_account(): void
    {
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);
        $staff = StaffUser::factory()->create(['role' => RolePermissions::WORKER, 'security_version' => 1]);

        Livewire::actingAs($admin, 'staff')
            ->test(RoleStaffList::class, ['role' => RolePermissions::WORKER])
            ->call('deleteStaff', $staff->id);

        $this->assertSoftDeleted('staff_users', ['id' => $staff->id]);
        $this->assertSame(2, $staff->fresh()->security_version);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'staff.role_account_deleted',
            'actor_id' => $admin->id,
            'subject_id' => $staff->id,
        ]);
    }

    public function test_a_deleted_staff_account_no_longer_appears_in_its_role_list(): void
    {
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);
        $staff = StaffUser::factory()->create(['role' => RolePermissions::WORKER, 'display_name' => 'Gone Worker']);

        Livewire::actingAs($admin, 'staff')
            ->test(RoleStaffList::class, ['role' => RolePermissions::WORKER])
            ->call('deleteStaff', $staff->id)
            ->assertSee('No Worker accounts yet');
    }

    public function test_a_deleted_staff_account_can_no_longer_authenticate(): void
    {
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);
        $staff = StaffUser::factory()->create(['role' => RolePermissions::WORKER]);

        Livewire::actingAs($admin, 'staff')
            ->test(RoleStaffList::class, ['role' => RolePermissions::WORKER])
            ->call('deleteStaff', $staff->id);

        $this->assertNull(StaffUser::find($staff->id));
    }

    private function workerWithValidSetup(): StaffUser
    {
        $staff = StaffUser::factory()->create(['role' => RolePermissions::WORKER, 'is_active' => true, 'security_version' => 1]);
        $assigner = StaffUser::factory()->create(['is_super_admin' => true]);
        $game = Game::factory()->create();

        StaffGameAssignment::create(['staff_user_id' => $staff->id, 'game_id' => $game->id, 'assigned_by_staff_id' => $assigner->id]);
        StaffSalaryRule::create(['staff_user_id' => $staff->id, 'action_type' => 'tournament.credentials_released', 'amount_per_action' => '10.00']);

        return $staff;
    }

    public function test_changing_a_role_scoped_accounts_password_invalidates_its_existing_sessions(): void
    {
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);
        $staff = $this->workerWithValidSetup();

        Livewire::actingAs($admin, 'staff')
            ->test(RoleForm::class, ['role' => RolePermissions::WORKER, 'staffUser' => $staff])
            ->set('password', 'a-brand-new-password')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('formError', null);

        $this->assertSame(2, $staff->fresh()->security_version);

        // A session stamped with the account's OLD security version (i.e. a session that was
        // active before this password change) is rejected, not just a brand-new sign-in.
        $this->withSession(['staff_security_version' => 1])
            ->actingAs($staff->fresh(), 'staff')
            ->get(route('worker.home'))
            ->assertRedirect(route('worker.login'));
    }

    public function test_deactivating_a_role_scoped_account_also_invalidates_its_existing_sessions(): void
    {
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);
        $staff = $this->workerWithValidSetup();

        Livewire::actingAs($admin, 'staff')
            ->test(RoleForm::class, ['role' => RolePermissions::WORKER, 'staffUser' => $staff])
            ->set('isActive', false)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('formError', null);

        $this->assertSame(2, $staff->fresh()->security_version);

        $this->withSession(['staff_security_version' => 1])
            ->actingAs($staff->fresh(), 'staff')
            ->get(route('worker.home'))
            ->assertRedirect(route('worker.login'));
    }

    public function test_a_role_scoped_account_cannot_open_the_staff_management_list_at_all(): void
    {
        $manager = StaffUser::factory()->create(['role' => RolePermissions::MANAGER]);

        Livewire::actingAs($manager, 'staff')
            ->test(RoleStaffList::class, ['role' => RolePermissions::WORKER])
            ->assertForbidden();
    }

    public function test_a_staff_account_cannot_be_deleted_through_a_different_roles_page(): void
    {
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);
        $staff = StaffUser::factory()->create(['role' => RolePermissions::WORKER]);

        Livewire::actingAs($admin, 'staff')
            ->test(RoleStaffList::class, ['role' => RolePermissions::MANAGER])
            ->call('deleteStaff', $staff->id)
            ->assertStatus(404);

        $this->assertDatabaseHas('staff_users', ['id' => $staff->id, 'deleted_at' => null]);
    }
}

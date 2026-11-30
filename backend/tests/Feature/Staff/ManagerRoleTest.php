<?php

namespace Tests\Feature\Staff;

use App\Domain\Tournament\GenerateTournamentsFromTemplatesAction;
use App\Livewire\Staff\ManagerDashboard;
use App\Models\Game;
use App\Models\RecurringTournamentTemplate;
use App\Models\StaffUser;
use App\Models\User;
use App\Models\WithdrawalRequest;
use App\Support\RolePermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ManagerRoleTest extends TestCase
{
    use RefreshDatabase;

    private function manager(array $overrides = []): StaffUser
    {
        return StaffUser::factory()->create(array_merge([
            'role' => RolePermissions::MANAGER,
            'salary_type' => 'per_action',
        ], $overrides));
    }

    public function test_a_manager_account_has_exactly_the_manager_permission_set(): void
    {
        $manager = $this->manager();

        $this->assertTrue($manager->hasPermission('tournaments.manage'));
        $this->assertTrue($manager->hasPermission('withdrawals.manage'));
        $this->assertTrue($manager->hasPermission('recurring_tournaments.manage'));
        $this->assertTrue($manager->hasPermission('manager.dashboard'));
        $this->assertFalse($manager->hasPermission('staff.manage'));
        $this->assertFalse($manager->hasPermission('wallet.manage'));
        $this->assertFalse($manager->hasPermission('result_maker.dashboard'));
    }

    public function test_a_manager_can_open_their_own_dashboard(): void
    {
        $manager = $this->manager();

        Livewire::actingAs($manager, 'staff')
            ->test(ManagerDashboard::class)
            ->assertOk();
    }

    public function test_a_staff_member_without_manager_dashboard_permission_is_rejected(): void
    {
        $worker = StaffUser::factory()->create(['role' => RolePermissions::WORKER]);

        Livewire::actingAs($worker, 'staff')
            ->test(ManagerDashboard::class)
            ->assertForbidden();
    }

    public function test_toggling_auto_generation_off_is_enforced_by_the_backend_sweep_not_just_hidden(): void
    {
        $manager = $this->manager();
        $template = RecurringTournamentTemplate::create([
            'game_id' => Game::factory()->create()->id,
            'title' => 'Daily Solo Cup',
            'mode' => 'solo',
            'entry_fee' => 0,
            'total_slots' => 48,
            'frequency' => 'daily',
            'time_of_day' => '10:00',
            'generate_days_ahead' => 7,
            'is_active' => true,
        ]);

        Livewire::actingAs($manager, 'staff')
            ->test(ManagerDashboard::class)
            ->set('autoGenerationEnabled', false)
            ->call('save');

        $this->assertFalse((bool) config('minimax.tournament_auto_generation_enabled'));

        $result = app(GenerateTournamentsFromTemplatesAction::class)->execute();
        $this->assertSame(0, $result['generated']);

        // A specific "Generate Now" on one template is a deliberate manual action and must
        // still work even while the unattended sweep is switched off.
        $manualResult = app(GenerateTournamentsFromTemplatesAction::class)->execute($template);
        $this->assertGreaterThan(0, $manualResult['generated']);
    }

    public function test_a_manager_can_see_withdrawal_and_tournament_counts_reusing_existing_data(): void
    {
        $manager = $this->manager();
        WithdrawalRequest::create(['user_id' => User::factory()->create()->id, 'amount' => '10.00', 'upi_id' => 'player@upi', 'status' => 'pending']);

        Livewire::actingAs($manager, 'staff')
            ->test(ManagerDashboard::class)
            ->assertSee('1');
    }
}

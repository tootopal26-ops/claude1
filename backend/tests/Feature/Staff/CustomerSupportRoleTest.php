<?php

namespace Tests\Feature\Staff;

use App\Domain\Staff\CustomerSupportWalletAdjustmentAction;
use App\Domain\Wallet\InsufficientWalletBalanceException;
use App\Domain\Wallet\WalletService;
use App\Livewire\Admin\CustomerSupportActivity;
use App\Livewire\Admin\UserShow;
use App\Models\StaffUser;
use App\Models\User;
use App\Support\RolePermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerSupportRoleTest extends TestCase
{
    use RefreshDatabase;

    private function csStaff(): StaffUser
    {
        return StaffUser::factory()->create(['role' => RolePermissions::CUSTOMER_SUPPORT]);
    }

    public function test_adding_up_to_the_daily_limit_in_one_go_succeeds(): void
    {
        $staff = $this->csStaff();
        $user = User::factory()->create();

        app(CustomerSupportWalletAdjustmentAction::class)->execute($user, '25.00', 'deposit', 'Goodwill credit', $staff);

        $this->assertSame('25.00', (string) $user->wallet->fresh()->deposit_balance);
        $this->assertDatabaseHas('audit_logs', ['action' => 'customer_support.coins_added', 'actor_id' => $staff->id]);
    }

    public function test_exceeding_the_daily_limit_in_one_transaction_is_rejected(): void
    {
        $staff = $this->csStaff();
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        app(CustomerSupportWalletAdjustmentAction::class)->execute($user, '26.00', 'deposit', 'Too much', $staff);
    }

    public function test_the_daily_limit_cannot_be_bypassed_by_splitting_into_several_small_additions(): void
    {
        $staff = $this->csStaff();
        $user = User::factory()->create();
        $action = app(CustomerSupportWalletAdjustmentAction::class);

        $action->execute($user, '10.00', 'deposit', 'part 1', $staff);
        $action->execute($user, '10.00', 'deposit', 'part 2', $staff);
        $action->execute($user, '5.00', 'deposit', 'part 3', $staff);

        $this->assertSame('25.00', (string) $user->wallet->fresh()->deposit_balance);

        $this->expectException(ValidationException::class);
        $action->execute($user, '1.00', 'deposit', 'part 4 should fail', $staff);
    }

    public function test_the_limit_is_per_staff_member_per_user_not_a_shared_global_cap(): void
    {
        $staffA = $this->csStaff();
        $staffB = $this->csStaff();
        $user = User::factory()->create();
        $action = app(CustomerSupportWalletAdjustmentAction::class);

        $action->execute($user, '25.00', 'deposit', 'from A', $staffA);
        // A different staff member adding to the SAME user on the same day is unaffected by
        // staff A's own limit — the cap is keyed to (staff member, user, day).
        $action->execute($user, '25.00', 'deposit', 'from B', $staffB);

        $this->assertSame('50.00', (string) $user->wallet->fresh()->deposit_balance);
    }

    public function test_the_limit_resets_the_next_calendar_day(): void
    {
        $staff = $this->csStaff();
        $user = User::factory()->create();
        $action = app(CustomerSupportWalletAdjustmentAction::class);

        Carbon::setTestNow(Carbon::parse('2026-01-01 10:00:00', 'Asia/Kolkata'));
        $action->execute($user, '25.00', 'deposit', 'day 1', $staff);

        Carbon::setTestNow(Carbon::parse('2026-01-02 10:00:00', 'Asia/Kolkata'));
        $action->execute($user, '25.00', 'deposit', 'day 2', $staff);

        $this->assertSame('50.00', (string) $user->wallet->fresh()->deposit_balance);
        Carbon::setTestNow();
    }

    public function test_deducting_coins_has_no_daily_limit_but_still_requires_sufficient_balance(): void
    {
        $staff = $this->csStaff();
        $user = User::factory()->create();
        app(WalletService::class)->creditWinnings($user, '100.00', 'seed:'.$user->id);

        app(CustomerSupportWalletAdjustmentAction::class)->execute($user, '-80.00', 'winnings', 'penalty', $staff);
        $this->assertSame('20.00', (string) $user->wallet->fresh()->eligible_winnings_balance);

        $this->expectException(InsufficientWalletBalanceException::class);
        app(CustomerSupportWalletAdjustmentAction::class)->execute($user, '-50.00', 'winnings', 'too much', $staff);
    }

    public function test_a_non_customer_support_staff_member_is_not_subject_to_the_daily_limit(): void
    {
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);
        $user = User::factory()->create();

        app(CustomerSupportWalletAdjustmentAction::class)->execute($user, '500.00', 'deposit', 'admin override', $admin);

        $this->assertSame('500.00', (string) $user->wallet->fresh()->deposit_balance);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'customer_support.coins_added']);
    }

    public function test_wallet_adjustment_via_the_player_page_is_denied_without_wallet_manage_permission(): void
    {
        // Manager reaches the Users page (users.view) but, unlike Customer Support,
        // was never granted wallet.manage — Worker/Result Maker have no route to this
        // page at all on their own portals, so they're not a meaningful case here.
        $manager = StaffUser::factory()->create(['role' => RolePermissions::MANAGER]);
        $user = User::factory()->create();

        Livewire::actingAs($manager, 'staff')
            ->test(UserShow::class, ['user' => $user])
            ->set('adjustAmount', '10')
            ->set('adjustReason', 'test')
            ->call('adjustWallet')
            ->assertForbidden();
    }

    public function test_the_activity_oversight_page_requires_its_own_permission(): void
    {
        $csStaff = $this->csStaff();

        Livewire::actingAs($csStaff, 'staff')
            ->test(CustomerSupportActivity::class)
            ->assertForbidden();
    }

    public function test_an_admin_can_see_every_customer_support_staff_members_activity_in_one_place(): void
    {
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);
        $staffA = $this->csStaff();
        $staffB = $this->csStaff();
        $userA = User::factory()->create(['username' => 'alpha_player']);
        $userB = User::factory()->create(['username' => 'beta_player']);

        app(CustomerSupportWalletAdjustmentAction::class)->execute($userA, '10.00', 'deposit', 'reason A', $staffA);
        app(CustomerSupportWalletAdjustmentAction::class)->execute($userB, '10.00', 'deposit', 'reason B', $staffB);

        Livewire::actingAs($admin, 'staff')
            ->test(CustomerSupportActivity::class)
            ->assertSee('alpha_player')
            ->assertSee('beta_player');
    }

    public function test_the_activity_page_can_be_filtered_to_one_staff_member(): void
    {
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);
        $staffA = $this->csStaff();
        $staffB = $this->csStaff();
        $userA = User::factory()->create(['username' => 'alpha_player']);
        $userB = User::factory()->create(['username' => 'beta_player']);

        app(CustomerSupportWalletAdjustmentAction::class)->execute($userA, '10.00', 'deposit', 'reason A', $staffA);
        app(CustomerSupportWalletAdjustmentAction::class)->execute($userB, '10.00', 'deposit', 'reason B', $staffB);

        Livewire::actingAs($admin, 'staff')
            ->test(CustomerSupportActivity::class)
            ->set('staffUserId', (string) $staffA->id)
            ->assertSee('alpha_player')
            ->assertDontSee('beta_player');
    }
}

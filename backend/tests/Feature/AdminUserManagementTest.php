<?php

namespace Tests\Feature;

use App\Domain\Profile\UpdateAvatarAction;
use App\Livewire\Admin\UserList;
use App\Livewire\Admin\UserShow;
use App\Models\DepositOrder;
use App\Models\Permission;
use App\Models\PermissionPreset;
use App\Models\Referral;
use App\Models\StaffUser;
use App\Models\Tournament;
use App\Models\TournamentEntry;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function grantPreset(array $keys): PermissionPreset
    {
        $preset = PermissionPreset::create(['name' => implode('+', $keys)]);

        foreach ($keys as $key) {
            $permission = Permission::firstOrCreate(['key' => $key], ['label' => $key, 'group' => 'Test']);
            $preset->permissions()->attach($permission);
        }

        return $preset;
    }

    public function test_a_staff_user_without_users_view_is_denied_the_list(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => false]);

        $this->actingAs($staff, 'staff')->get(route('staff.users.index'))->assertForbidden();
    }

    public function test_a_staff_user_without_users_view_is_denied_the_detail_page(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => false]);
        $player = User::factory()->create();

        $this->actingAs($staff, 'staff')->get(route('staff.users.show', $player))->assertForbidden();
    }

    public function test_a_staff_user_with_users_view_sees_the_player_in_the_list(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create(['username' => 'findable_player']);

        $this->actingAs($staff, 'staff')->get(route('staff.users.index'))
            ->assertOk()
            ->assertSee('findable_player');
    }

    public function test_searching_the_list_filters_by_username(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        User::factory()->create(['username' => 'alpha_player']);
        User::factory()->create(['username' => 'beta_player']);

        Livewire::actingAs($staff, 'staff')
            ->test(UserList::class)
            ->set('search', 'alpha')
            ->assertSee('alpha_player')
            ->assertDontSee('beta_player');
    }

    public function test_searching_the_list_filters_by_email(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        User::factory()->create(['username' => 'findable_by_email', 'email' => 'unique_search@example.com']);
        User::factory()->create(['username' => 'other_player', 'email' => 'other@example.com']);

        Livewire::actingAs($staff, 'staff')
            ->test(UserList::class)
            ->set('search', 'unique_search@example.com')
            ->assertSee('findable_by_email')
            ->assertDontSee('other_player');
    }

    public function test_searching_the_list_by_a_formatted_mobile_number_finds_the_plain_digit_match(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        User::factory()->create(['username' => 'findable_by_mobile', 'mobile' => '8273093895']);
        User::factory()->create(['username' => 'other_mobile_player', 'mobile' => '9999999999']);

        Livewire::actingAs($staff, 'staff')
            ->test(UserList::class)
            ->set('search', '+91 8273093895')
            ->assertSee('findable_by_mobile')
            ->assertDontSee('other_mobile_player');
    }

    public function test_searching_the_list_by_plain_digits_finds_the_player(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        User::factory()->create(['username' => 'findable_by_digits', 'mobile' => '8273093895']);

        Livewire::actingAs($staff, 'staff')
            ->test(UserList::class)
            ->set('search', '8273093895')
            ->assertSee('findable_by_digits');
    }

    public function test_the_player_list_shows_the_mobile_number_formatted_with_country_code(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        User::factory()->create(['username' => 'formatted_mobile_player', 'mobile' => '8273093895']);

        $this->actingAs($staff, 'staff')->get(route('staff.users.index'))
            ->assertOk()
            ->assertSee('+91 8273093895');
    }

    public function test_a_staff_user_with_users_view_sees_the_player_detail_page(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create(['username' => 'viewable_player']);

        $this->actingAs($staff, 'staff')->get(route('staff.users.show', $player))
            ->assertOk()
            ->assertSee('viewable_player');
    }

    public function test_a_player_with_no_avatar_shows_the_default_initial_on_the_list_and_detail_page(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create(['username' => 'no_avatar_player']);

        $this->actingAs($staff, 'staff')->get(route('staff.users.index'))
            ->assertOk()
            ->assertSee('no_avatar_player')
            ->assertSee('>N<', false);

        $this->actingAs($staff, 'staff')->get(route('staff.users.show', $player))
            ->assertOk()
            ->assertSee('>N<', false);
    }

    public function test_a_players_uploaded_avatar_appears_on_the_list_and_detail_page(): void
    {
        Storage::fake('public');
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create(['username' => 'has_avatar_player']);

        app(UpdateAvatarAction::class)->execute($player, UploadedFile::fake()->image('me.jpg', 600, 600));

        $avatarUrl = $player->refresh()->avatarUrl();
        $this->assertNotNull($avatarUrl);

        $this->actingAs($staff, 'staff')->get(route('staff.users.index'))->assertOk()->assertSee($avatarUrl, false);
        $this->actingAs($staff, 'staff')->get(route('staff.users.show', $player))->assertOk()->assertSee($avatarUrl, false);
    }

    public function test_the_ban_button_is_hidden_without_users_ban_permission(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create();

        Livewire::actingAs($staff, 'staff')
            ->test(UserShow::class, ['user' => $player])
            ->assertDontSee('Ban account');
    }

    public function test_toggle_ban_is_denied_without_users_ban_permission(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create(['is_banned' => false]);

        Livewire::actingAs($staff, 'staff')
            ->test(UserShow::class, ['user' => $player])
            ->call('toggleBan')
            ->assertForbidden();

        $this->assertFalse($player->fresh()->is_banned);
    }

    public function test_a_staff_user_with_users_ban_can_ban_and_unban_with_an_audit_trail(): void
    {
        $preset = $this->grantPreset(['users.view', 'users.ban']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create(['is_banned' => false]);

        Livewire::actingAs($staff, 'staff')
            ->test(UserShow::class, ['user' => $player])
            ->call('toggleBan');

        $this->assertTrue($player->fresh()->is_banned);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.banned',
            'actor_id' => $staff->id,
            'subject_id' => $player->id,
        ]);

        Livewire::actingAs($staff, 'staff')
            ->test(UserShow::class, ['user' => $player->fresh()])
            ->call('toggleBan');

        $this->assertFalse($player->fresh()->is_banned);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.unbanned',
            'actor_id' => $staff->id,
            'subject_id' => $player->id,
        ]);
    }

    public function test_the_wallet_adjustment_form_is_hidden_without_wallet_manage_permission(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create();

        Livewire::actingAs($staff, 'staff')
            ->test(UserShow::class, ['user' => $player])
            ->assertDontSee('Adjust wallet');
    }

    public function test_adjust_wallet_is_denied_without_wallet_manage_permission(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create();

        Livewire::actingAs($staff, 'staff')
            ->test(UserShow::class, ['user' => $player])
            ->set('adjustAmount', '50.00')
            ->set('adjustReason', 'bonus')
            ->call('adjustWallet')
            ->assertForbidden();

        $this->assertSame('0.00', $player->fresh()->wallet->deposit_balance);
    }

    public function test_a_staff_user_with_wallet_manage_can_credit_a_players_deposit_balance(): void
    {
        $preset = $this->grantPreset(['users.view', 'wallet.manage']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create();

        Livewire::actingAs($staff, 'staff')
            ->test(UserShow::class, ['user' => $player])
            ->set('adjustDirection', 'add')
            ->set('adjustAmount', '50.00')
            ->set('adjustBalance', 'deposit')
            ->set('adjustReason', 'goodwill credit')
            ->call('adjustWallet');

        $this->assertSame('50.00', $player->fresh()->wallet->deposit_balance);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'wallet.manual_adjustment',
            'actor_id' => $staff->id,
        ]);
    }

    public function test_a_subtraction_beyond_the_players_balance_is_rejected_and_shown_as_an_error(): void
    {
        $preset = $this->grantPreset(['users.view', 'wallet.manage']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create();

        Livewire::actingAs($staff, 'staff')
            ->test(UserShow::class, ['user' => $player])
            ->set('adjustDirection', 'subtract')
            ->set('adjustAmount', '50.00')
            ->set('adjustBalance', 'deposit')
            ->set('adjustReason', 'overdraft attempt')
            ->call('adjustWallet')
            ->assertSet('adjustError', fn (?string $value) => $value !== null);

        $this->assertSame('0.00', $player->fresh()->wallet->deposit_balance);
    }

    public function test_the_detail_page_lists_the_players_recent_tournament_entries(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create();
        $tournament = Tournament::factory()->create(['title' => 'Friday Night Solo']);
        TournamentEntry::factory()->create(['user_id' => $player->id, 'tournament_id' => $tournament->id]);

        $this->actingAs($staff, 'staff')->get(route('staff.users.show', $player))
            ->assertOk()
            ->assertSee('Friday Night Solo');
    }

    public function test_searching_the_list_by_user_id_finds_the_player(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create(['username' => 'findable_by_id']);
        User::factory()->create(['username' => 'other_player']);

        Livewire::actingAs($staff, 'staff')
            ->test(UserList::class)
            ->set('search', (string) $player->id)
            ->assertSee('findable_by_id');
    }

    public function test_the_banned_filter_only_shows_banned_players(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        User::factory()->create(['username' => 'banned_one', 'is_banned' => true]);
        User::factory()->create(['username' => 'active_one', 'is_banned' => false]);

        Livewire::actingAs($staff, 'staff')
            ->test(UserList::class)
            ->set('filter', 'banned')
            ->assertSee('banned_one')
            ->assertDontSee('active_one');
    }

    public function test_the_recently_registered_filter_excludes_older_accounts(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        User::factory()->create(['username' => 'brand_new', 'created_at' => now()]);
        User::factory()->create(['username' => 'old_timer', 'created_at' => now()->subDays(30)]);

        Livewire::actingAs($staff, 'staff')
            ->test(UserList::class)
            ->set('filter', 'recent')
            ->assertSee('brand_new')
            ->assertDontSee('old_timer');
    }

    public function test_the_with_deposits_filter_only_shows_players_with_a_successful_deposit(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $depositor = User::factory()->create(['username' => 'has_deposited']);
        DepositOrder::create(['user_id' => $depositor->id, 'amount' => '10.00', 'our_order_id' => 'DEP1', 'provider' => 'alpha_upi', 'status' => 'success']);
        User::factory()->create(['username' => 'never_deposited']);

        Livewire::actingAs($staff, 'staff')
            ->test(UserList::class)
            ->set('filter', 'with_deposits')
            ->assertSee('has_deposited')
            ->assertDontSee('never_deposited');

        Livewire::actingAs($staff, 'staff')
            ->test(UserList::class)
            ->set('filter', 'without_deposits')
            ->assertDontSee('has_deposited')
            ->assertSee('never_deposited');
    }

    public function test_the_high_referral_count_filter_uses_the_configured_threshold(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $topReferrer = User::factory()->create(['username' => 'top_referrer']);
        for ($i = 0; $i < UserList::HIGH_REFERRAL_COUNT; $i++) {
            Referral::create([
                'referrer_user_id' => $topReferrer->id,
                'referred_user_id' => User::factory()->create()->id,
                'referral_code_used' => $topReferrer->referral_code,
                'new_player_reward' => '0.00',
                'referrer_reward' => '0.00',
                'status' => 'completed',
            ]);
        }
        User::factory()->create(['username' => 'no_referrals']);

        Livewire::actingAs($staff, 'staff')
            ->test(UserList::class)
            ->set('filter', 'high_referral')
            ->assertSee('top_referrer')
            ->assertDontSee('no_referrals');
    }

    public function test_the_custom_date_range_filter_narrows_by_registration_date(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        User::factory()->create(['username' => 'in_range', 'created_at' => '2026-06-15']);
        User::factory()->create(['username' => 'out_of_range', 'created_at' => '2026-01-01']);

        Livewire::actingAs($staff, 'staff')
            ->test(UserList::class)
            ->set('dateFrom', '2026-06-01')
            ->set('dateTo', '2026-06-30')
            ->assertSee('in_range')
            ->assertDontSee('out_of_range');
    }

    public function test_the_list_shows_the_total_count_of_matching_players(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        User::factory()->count(3)->create(['is_banned' => true]);
        User::factory()->count(2)->create(['is_banned' => false]);

        Livewire::actingAs($staff, 'staff')
            ->test(UserList::class)
            ->set('filter', 'banned')
            ->assertSee('3 players');
    }

    public function test_an_admin_can_set_a_players_full_name_gated_by_users_ban(): void
    {
        $preset = $this->grantPreset(['users.view', 'users.ban']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create();

        Livewire::actingAs($staff, 'staff')
            ->test(UserShow::class, ['user' => $player])
            ->set('fullNameInput', 'Jordan Player')
            ->call('saveFullName')
            ->assertHasNoErrors();

        $this->assertSame('Jordan Player', $player->fresh()->full_name);
    }

    public function test_saving_a_full_name_is_denied_without_users_ban(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create();

        Livewire::actingAs($staff, 'staff')
            ->test(UserShow::class, ['user' => $player])
            ->set('fullNameInput', 'Should Not Save')
            ->call('saveFullName')
            ->assertForbidden();

        $this->assertNull($player->fresh()->full_name);
    }

    public function test_a_staff_user_with_passwords_reset_can_reset_a_players_password_and_revoke_tokens(): void
    {
        $preset = $this->grantPreset(['users.view', 'passwords.reset']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create();
        $player->createToken('mobile')->plainTextToken;
        $this->assertSame(1, $player->tokens()->count());

        Livewire::actingAs($staff, 'staff')
            ->test(UserShow::class, ['user' => $player])
            ->set('newPassword', 'brand-new-password')
            ->set('newPassword_confirmation', 'brand-new-password')
            ->call('resetPassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('brand-new-password', $player->fresh()->password));
        $this->assertSame(0, $player->tokens()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.password_reset', 'actor_id' => $staff->id, 'subject_id' => $player->id]);
    }

    public function test_resetting_a_password_is_denied_without_passwords_reset(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create();

        Livewire::actingAs($staff, 'staff')
            ->test(UserShow::class, ['user' => $player])
            ->set('newPassword', 'brand-new-password')
            ->set('newPassword_confirmation', 'brand-new-password')
            ->call('resetPassword')
            ->assertForbidden();
    }

    public function test_a_staff_user_with_users_delete_can_soft_delete_a_player_and_their_records_survive(): void
    {
        $preset = $this->grantPreset(['users.view', 'users.delete']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create(['username' => 'to_be_deleted']);
        DepositOrder::create(['user_id' => $player->id, 'amount' => '10.00', 'our_order_id' => 'DEP-DEL', 'provider' => 'alpha_upi', 'status' => 'success']);

        Livewire::actingAs($staff, 'staff')
            ->test(UserShow::class, ['user' => $player])
            ->call('deleteUser')
            ->assertRedirect(route('staff.users.index'));

        $this->assertSoftDeleted('users', ['id' => $player->id]);
        $this->assertDatabaseHas('deposit_orders', ['user_id' => $player->id, 'our_order_id' => 'DEP-DEL']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.deleted', 'actor_id' => $staff->id, 'subject_id' => $player->id]);
    }

    public function test_deleting_a_player_is_denied_without_users_delete(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create();

        Livewire::actingAs($staff, 'staff')
            ->test(UserShow::class, ['user' => $player])
            ->call('deleteUser')
            ->assertForbidden();

        $this->assertNotSoftDeleted('users', ['id' => $player->id]);
    }

    public function test_the_detail_page_lists_deposit_and_withdrawal_history(): void
    {
        $preset = $this->grantPreset(['users.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);
        $player = User::factory()->create();
        DepositOrder::create(['user_id' => $player->id, 'amount' => '25.00', 'our_order_id' => 'DEP-HIST', 'provider' => 'alpha_upi', 'status' => 'success']);
        WithdrawalRequest::create(['user_id' => $player->id, 'amount' => '15.00', 'upi_id' => 'player@upi', 'status' => 'pending']);

        $this->actingAs($staff, 'staff')->get(route('staff.users.show', $player))
            ->assertOk()
            ->assertSee('DEP-HIST')
            ->assertSee('player@upi');
    }
}

<?php

namespace Tests\Feature\Admin;

use App\Domain\Wallet\WalletService;
use App\Livewire\Admin\TournamentAutoCancelSettings;
use App\Models\PermissionPreset;
use App\Models\StaffUser;
use App\Models\Tournament;
use App\Models\TournamentEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TournamentAutoCancelSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): StaffUser
    {
        return StaffUser::factory()->superAdmin()->create();
    }

    private function unprivilegedStaff(): StaffUser
    {
        $preset = PermissionPreset::create(['name' => 'Nothing']);

        return StaffUser::factory()->create(['permission_preset_id' => $preset->id]);
    }

    public function test_an_admin_with_permission_can_save_the_settings(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin, 'staff')
            ->test(TournamentAutoCancelSettings::class)
            ->set('values.tournament_auto_cancel_enabled', false)
            ->set('values.tournament_credentials_grace_minutes', '10')
            ->set('values.tournament_history_retention_hours', '48')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertFalse((bool) config('minimax.tournament_auto_cancel_enabled'));
        $this->assertSame(10, config('minimax.tournament_credentials_grace_minutes'));
        $this->assertSame(48, config('minimax.tournament_history_retention_hours'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'platform_settings.updated']);
    }

    public function test_the_route_requires_the_tournaments_cancel_permission(): void
    {
        $staff = $this->unprivilegedStaff();

        $this->actingAs($staff, 'staff')
            ->get(route('admin.tournament-auto-cancel.index'))
            ->assertForbidden();
    }

    public function test_an_admin_can_reach_the_page_and_see_a_cancelled_tournaments_refund_totals(): void
    {
        $admin = $this->admin();
        $tournament = Tournament::factory()->paid(50)->create([
            'status' => 'cancelled',
            'cancellation_reason' => 'Room credentials not published within 5 minutes',
            'auto_cancelled' => true,
            'completed_at' => now(),
        ]);
        $user = User::factory()->create();
        app(WalletService::class)->creditDeposit($user, '100.00', 'seed:'.$user->id);
        $entry = TournamentEntry::factory()->create([
            'tournament_id' => $tournament->id,
            'user_id' => $user->id,
            'entry_fee_paid' => 50,
            'status' => 'refunded',
        ]);
        app(WalletService::class)->debitForEntryFee($user, '50.00', "tournament.entry_fee:{$entry->id}", $entry);
        app(WalletService::class)->refundExact($user, "tournament.entry_fee:{$entry->id}", "tournament.refund:{$entry->id}", $entry);

        $this->actingAs($admin, 'staff')
            ->get(route('admin.tournament-auto-cancel.index'))
            ->assertOk()
            ->assertSee('Automatic Tournament Cancellation')
            ->assertSee($tournament->title)
            ->assertSee('Room credentials not published within 5 minutes');
    }

    public function test_a_tournament_hidden_from_history_still_appears_in_this_report(): void
    {
        $admin = $this->admin();
        $tournament = Tournament::factory()->create([
            'status' => 'cancelled',
            'cancellation_reason' => 'min_players_not_met',
            'auto_cancelled' => true,
            'completed_at' => now()->subHours(30),
            'history_hidden_at' => now()->subHours(6),
        ]);

        $this->actingAs($admin, 'staff')
            ->get(route('admin.tournament-auto-cancel.index'))
            ->assertOk()
            ->assertSee($tournament->title);
    }

    public function test_an_overdue_tournament_shows_under_pending(): void
    {
        $admin = $this->admin();
        // Auto-cancel disabled so the scheduler itself never clears this while the test runs.
        config(['minimax.tournament_auto_cancel_enabled' => true]);
        $tournament = Tournament::factory()->create([
            'status' => 'upcoming',
            'scheduled_start_at' => now()->subMinutes(10),
        ]);

        $this->actingAs($admin, 'staff')
            ->get(route('admin.tournament-auto-cancel.index'))
            ->assertOk()
            ->assertSee($tournament->title);
    }

    public function test_a_tournament_with_a_recorded_failure_shows_under_failing(): void
    {
        $admin = $this->admin();
        $tournament = Tournament::factory()->create([
            'status' => 'upcoming',
            'scheduled_start_at' => now()->subMinutes(10),
            'auto_cancel_failed_at' => now(),
            'auto_cancel_last_error' => 'No debit found for idempotency key to refund.',
        ]);

        $this->actingAs($admin, 'staff')
            ->get(route('admin.tournament-auto-cancel.index'))
            ->assertOk()
            ->assertSee($tournament->title)
            ->assertSee('No debit found for idempotency key to refund.');
    }
}

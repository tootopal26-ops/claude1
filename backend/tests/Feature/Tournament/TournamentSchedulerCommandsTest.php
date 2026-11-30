<?php

namespace Tests\Feature\Tournament;

use App\Domain\Tournament\ReleaseCredentialsAction;
use App\Domain\Wallet\WalletService;
use App\Models\AuditLog;
use App\Models\StaffUser;
use App\Models\Tournament;
use App\Models\TournamentEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TournamentSchedulerCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_join_window_closes_an_upcoming_tournament_past_its_deadline(): void
    {
        $tournament = Tournament::factory()->create([
            'status' => 'upcoming',
            'scheduled_start_at' => now()->subMinutes(5),
        ]);

        $this->artisan('tournaments:close-joining-window')->assertSuccessful();

        $this->assertSame('ongoing', $tournament->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'tournament.join_window_closed']);
    }

    public function test_the_join_window_leaves_a_tournament_still_within_its_window_untouched(): void
    {
        $tournament = Tournament::factory()->create([
            'status' => 'upcoming',
            'scheduled_start_at' => now()->addMinutes(10),
        ]);

        $this->artisan('tournaments:close-joining-window')->assertSuccessful();

        $this->assertSame('upcoming', $tournament->fresh()->status);
    }

    public function test_the_join_window_command_is_idempotent_on_rerun(): void
    {
        $tournament = Tournament::factory()->create([
            'status' => 'upcoming',
            'scheduled_start_at' => now()->subMinutes(5),
        ]);

        $this->artisan('tournaments:close-joining-window')->assertSuccessful();
        $this->artisan('tournaments:close-joining-window')->assertSuccessful();

        $this->assertSame('ongoing', $tournament->fresh()->status);
        $this->assertSame(1, AuditLog::where('action', 'tournament.join_window_closed')
            ->where('subject_id', $tournament->id)->count());
    }

    public function test_an_underfilled_paid_tournament_is_auto_cancelled_and_refunded(): void
    {
        $tournament = Tournament::factory()->paid(50)->create([
            'status' => 'ongoing',
            'min_players' => 2,
            'scheduled_start_at' => now()->subMinutes(10),
        ]);

        $user = User::factory()->create();
        app(WalletService::class)->creditDeposit($user, '100.00', 'seed:'.$user->id);
        $entry = TournamentEntry::factory()->create([
            'tournament_id' => $tournament->id,
            'user_id' => $user->id,
            'entry_fee_paid' => 50,
        ]);
        app(WalletService::class)->debitForEntryFee($user, '50.00', "tournament.entry_fee:{$entry->id}", $entry);

        $this->artisan('tournaments:auto-cancel-underfilled')->assertSuccessful();

        $tournament->refresh();
        $this->assertSame('cancelled', $tournament->status);
        $this->assertSame('min_players_not_met', $tournament->cancellation_reason);
        $this->assertSame('refunded', $entry->fresh()->status);
        $this->assertSame('100.00', $user->fresh()->wallet->deposit_balance);
        $this->assertDatabaseHas('audit_logs', ['action' => 'tournament.auto_cancelled']);
    }

    public function test_a_free_entry_in_an_auto_cancelled_tournament_is_marked_cancelled_not_refunded(): void
    {
        $tournament = Tournament::factory()->create([
            'status' => 'ongoing',
            'min_players' => 2,
            'scheduled_start_at' => now()->subMinutes(10),
        ]);
        $entry = TournamentEntry::factory()->create([
            'tournament_id' => $tournament->id,
            'entry_fee_paid' => 0,
        ]);

        $this->artisan('tournaments:auto-cancel-underfilled')->assertSuccessful();

        $this->assertSame('cancelled', $entry->fresh()->status);
    }

    public function test_a_tournament_that_met_its_minimum_is_not_cancelled(): void
    {
        $tournament = Tournament::factory()->create([
            'status' => 'ongoing',
            'min_players' => 1,
            'scheduled_start_at' => now()->subMinutes(10),
        ]);
        TournamentEntry::factory()->create(['tournament_id' => $tournament->id]);

        $this->artisan('tournaments:auto-cancel-underfilled')->assertSuccessful();

        $this->assertSame('ongoing', $tournament->fresh()->status);
    }

    public function test_a_tournament_with_released_credentials_is_never_auto_cancelled_even_if_underfilled(): void
    {
        $tournament = Tournament::factory()->create([
            'status' => 'upcoming',
            'min_players' => 5,
            'scheduled_start_at' => now()->subMinutes(10),
        ]);
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);
        app(ReleaseCredentialsAction::class)->execute($tournament, 'ROOM', 'PASS', $staff);

        $this->artisan('tournaments:auto-cancel-underfilled')->assertSuccessful();

        $this->assertSame('ongoing', $tournament->fresh()->status);
    }

    public function test_the_auto_cancel_command_is_idempotent_and_never_double_refunds(): void
    {
        $tournament = Tournament::factory()->paid(50)->create([
            'status' => 'ongoing',
            'min_players' => 2,
            'scheduled_start_at' => now()->subMinutes(10),
        ]);

        $user = User::factory()->create();
        app(WalletService::class)->creditDeposit($user, '100.00', 'seed:'.$user->id);
        $entry = TournamentEntry::factory()->create([
            'tournament_id' => $tournament->id,
            'user_id' => $user->id,
            'entry_fee_paid' => 50,
        ]);
        app(WalletService::class)->debitForEntryFee($user, '50.00', "tournament.entry_fee:{$entry->id}", $entry);

        $this->artisan('tournaments:auto-cancel-underfilled')->assertSuccessful();
        $this->artisan('tournaments:auto-cancel-underfilled')->assertSuccessful();

        $this->assertSame('100.00', $user->fresh()->wallet->deposit_balance);
    }

    public function test_a_tournament_without_a_configured_minimum_is_never_auto_cancelled(): void
    {
        $tournament = Tournament::factory()->create([
            'status' => 'ongoing',
            'min_players' => null,
            'scheduled_start_at' => now()->subMinutes(10),
        ]);

        $this->artisan('tournaments:auto-cancel-underfilled')->assertSuccessful();

        $this->assertSame('ongoing', $tournament->fresh()->status);
    }

    // --- tournaments:auto-cancel-missing-credentials -----------------------------------

    public function test_a_tournament_missing_credentials_past_the_grace_period_is_auto_cancelled_and_refunded(): void
    {
        config(['minimax.tournament_credentials_grace_minutes' => 5]);
        $tournament = Tournament::factory()->paid(50)->create([
            'status' => 'upcoming',
            'scheduled_start_at' => now()->subMinutes(6),
        ]);

        $user = User::factory()->create();
        app(WalletService::class)->creditDeposit($user, '100.00', 'seed:'.$user->id);
        $entry = TournamentEntry::factory()->create([
            'tournament_id' => $tournament->id,
            'user_id' => $user->id,
            'entry_fee_paid' => 50,
        ]);
        app(WalletService::class)->debitForEntryFee($user, '50.00', "tournament.entry_fee:{$entry->id}", $entry);

        $this->artisan('tournaments:auto-cancel-missing-credentials')->assertSuccessful();

        $tournament->refresh();
        $this->assertSame('cancelled', $tournament->status);
        $this->assertSame('Room credentials not published within 5 minutes', $tournament->cancellation_reason);
        $this->assertTrue($tournament->auto_cancelled);
        $this->assertNotNull($tournament->completed_at);
        $this->assertSame('refunded', $entry->fresh()->status);
        $this->assertSame('100.00', $user->fresh()->wallet->deposit_balance);
        $this->assertDatabaseHas('audit_logs', ['action' => 'tournament.auto_cancelled']);
    }

    public function test_a_tournament_is_cancelled_at_exactly_the_grace_period_boundary(): void
    {
        config(['minimax.tournament_credentials_grace_minutes' => 5]);
        $tournament = Tournament::factory()->create([
            'status' => 'upcoming',
            'scheduled_start_at' => now()->subMinutes(5),
        ]);

        $this->artisan('tournaments:auto-cancel-missing-credentials')->assertSuccessful();

        $this->assertSame('cancelled', $tournament->fresh()->status);
    }

    public function test_a_tournament_is_not_cancelled_before_the_exact_grace_period_elapses(): void
    {
        config(['minimax.tournament_credentials_grace_minutes' => 5]);
        $tournament = Tournament::factory()->create([
            'status' => 'upcoming',
            'scheduled_start_at' => now()->subMinutes(4),
        ]);

        $this->artisan('tournaments:auto-cancel-missing-credentials')->assertSuccessful();

        $this->assertSame('upcoming', $tournament->fresh()->status);
    }

    public function test_a_tournament_with_both_credentials_released_before_the_deadline_is_never_cancelled(): void
    {
        $tournament = Tournament::factory()->create([
            'status' => 'upcoming',
            'scheduled_start_at' => now()->subMinutes(10),
        ]);
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);
        app(ReleaseCredentialsAction::class)->execute($tournament, 'ROOM', 'PASS', $staff);

        $this->artisan('tournaments:auto-cancel-missing-credentials')->assertSuccessful();

        $this->assertSame('ongoing', $tournament->fresh()->status);
    }

    public function test_a_tournament_with_zero_joined_players_is_cancelled_without_any_refund_attempt(): void
    {
        $tournament = Tournament::factory()->create([
            'status' => 'upcoming',
            'scheduled_start_at' => now()->subMinutes(10),
        ]);

        $this->artisan('tournaments:auto-cancel-missing-credentials')->assertSuccessful();

        $this->assertSame('cancelled', $tournament->fresh()->status);
    }

    public function test_a_free_entry_in_a_credentials_auto_cancelled_tournament_is_marked_cancelled_not_refunded(): void
    {
        $tournament = Tournament::factory()->create([
            'status' => 'upcoming',
            'scheduled_start_at' => now()->subMinutes(10),
        ]);
        $entry = TournamentEntry::factory()->create([
            'tournament_id' => $tournament->id,
            'entry_fee_paid' => 0,
        ]);

        $this->artisan('tournaments:auto-cancel-missing-credentials')->assertSuccessful();

        $this->assertSame('cancelled', $entry->fresh()->status);
    }

    public function test_an_already_cancelled_tournament_is_never_touched_again(): void
    {
        $tournament = Tournament::factory()->create([
            'status' => 'cancelled',
            'cancellation_reason' => 'something_else',
            'scheduled_start_at' => now()->subMinutes(10),
        ]);

        $this->artisan('tournaments:auto-cancel-missing-credentials')->assertSuccessful();

        $this->assertSame('something_else', $tournament->fresh()->cancellation_reason);
    }

    public function test_a_tournament_already_ongoing_with_released_credentials_is_never_cancelled_under_this_rule(): void
    {
        $tournament = Tournament::factory()->create([
            'status' => 'upcoming',
            'scheduled_start_at' => now()->subMinutes(10),
        ]);
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);
        app(ReleaseCredentialsAction::class)->execute($tournament, 'ROOM', 'PASS', $staff);
        $this->assertSame('ongoing', $tournament->fresh()->status);

        $this->artisan('tournaments:auto-cancel-missing-credentials')->assertSuccessful();

        $this->assertSame('ongoing', $tournament->fresh()->status);
    }

    public function test_the_missing_credentials_command_is_idempotent_and_never_double_refunds(): void
    {
        $tournament = Tournament::factory()->paid(50)->create([
            'status' => 'upcoming',
            'scheduled_start_at' => now()->subMinutes(10),
        ]);

        $user = User::factory()->create();
        app(WalletService::class)->creditDeposit($user, '100.00', 'seed:'.$user->id);
        $entry = TournamentEntry::factory()->create([
            'tournament_id' => $tournament->id,
            'user_id' => $user->id,
            'entry_fee_paid' => 50,
        ]);
        app(WalletService::class)->debitForEntryFee($user, '50.00', "tournament.entry_fee:{$entry->id}", $entry);

        $this->artisan('tournaments:auto-cancel-missing-credentials')->assertSuccessful();
        $this->artisan('tournaments:auto-cancel-missing-credentials')->assertSuccessful();
        $this->artisan('tournaments:auto-cancel-missing-credentials')->assertSuccessful();

        $this->assertSame('100.00', $user->fresh()->wallet->deposit_balance);
        $this->assertSame(1, AuditLog::where('action', 'tournament.auto_cancelled')
            ->where('subject_id', $tournament->id)->count());
    }

    public function test_the_missing_credentials_rule_can_be_turned_off_globally(): void
    {
        config(['minimax.tournament_auto_cancel_enabled' => false]);
        $tournament = Tournament::factory()->create([
            'status' => 'upcoming',
            'scheduled_start_at' => now()->subMinutes(10),
        ]);

        $this->artisan('tournaments:auto-cancel-missing-credentials')->assertSuccessful();

        $this->assertSame('upcoming', $tournament->fresh()->status);
    }

    public function test_an_ongoing_tournament_past_its_join_window_but_missing_credentials_is_still_cancelled(): void
    {
        // Matches on upcoming OR ongoing, so this doesn't depend on
        // tournaments:close-joining-window having already run.
        $tournament = Tournament::factory()->create([
            'status' => 'ongoing',
            'scheduled_start_at' => now()->subMinutes(10),
        ]);

        $this->artisan('tournaments:auto-cancel-missing-credentials')->assertSuccessful();

        $this->assertSame('cancelled', $tournament->fresh()->status);
        $this->assertTrue($tournament->fresh()->auto_cancelled);
    }

    // --- tournaments:cleanup-history -----------------------------------------------------

    public function test_a_cancelled_tournament_is_hidden_from_history_after_the_retention_window(): void
    {
        config(['minimax.tournament_history_retention_hours' => 24]);
        $tournament = Tournament::factory()->create([
            'status' => 'cancelled',
            'cancellation_reason' => 'min_players_not_met',
            'completed_at' => now()->subHours(25),
        ]);

        $this->artisan('tournaments:cleanup-history')->assertSuccessful();

        $this->assertNotNull($tournament->fresh()->history_hidden_at);
    }

    public function test_a_cancelled_tournament_within_the_retention_window_stays_visible(): void
    {
        config(['minimax.tournament_history_retention_hours' => 24]);
        $tournament = Tournament::factory()->create([
            'status' => 'cancelled',
            'cancellation_reason' => 'min_players_not_met',
            'completed_at' => now()->subHours(23),
        ]);

        $this->artisan('tournaments:cleanup-history')->assertSuccessful();

        $this->assertNull($tournament->fresh()->history_hidden_at);
    }

    public function test_an_upcoming_tournament_is_never_hidden_from_history(): void
    {
        $tournament = Tournament::factory()->create([
            'status' => 'upcoming',
            'scheduled_start_at' => now()->addDay(),
        ]);

        $this->artisan('tournaments:cleanup-history')->assertSuccessful();

        $this->assertNull($tournament->fresh()->history_hidden_at);
    }

    public function test_history_cleanup_never_deletes_the_tournament_or_its_financial_records(): void
    {
        config(['minimax.tournament_history_retention_hours' => 24]);
        $tournament = Tournament::factory()->paid(50)->create([
            'status' => 'cancelled',
            'cancellation_reason' => 'min_players_not_met',
            'completed_at' => now()->subHours(25),
        ]);
        $user = User::factory()->create();
        app(WalletService::class)->creditDeposit($user, '100.00', 'seed:'.$user->id);
        $entry = TournamentEntry::factory()->create([
            'tournament_id' => $tournament->id,
            'user_id' => $user->id,
            'entry_fee_paid' => 50,
        ]);
        app(WalletService::class)->debitForEntryFee($user, '50.00', "tournament.entry_fee:{$entry->id}", $entry);
        app(WalletService::class)->refundExact($user, "tournament.entry_fee:{$entry->id}", "tournament.refund:{$entry->id}", $entry);

        $this->artisan('tournaments:cleanup-history')->assertSuccessful();

        $this->assertDatabaseHas('tournaments', ['id' => $tournament->id]);
        $this->assertDatabaseHas('tournament_entries', ['id' => $entry->id]);
        $this->assertDatabaseHas('wallet_ledger_entries', ['type' => 'refund', 'source_id' => $entry->id]);
        $this->assertSame('100.00', $user->fresh()->wallet->deposit_balance);
    }
}

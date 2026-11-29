<?php

namespace Tests\Feature\Reports;

use App\Domain\Reports\ProfitAndLossService;
use App\Livewire\Admin\Reports\ProfitAndLoss;
use App\Models\DepositOrder;
use App\Models\Game;
use App\Models\StaffUser;
use App\Models\Tournament;
use App\Models\TournamentEntry;
use App\Models\TournamentResult;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfitAndLossTest extends TestCase
{
    use RefreshDatabase;

    private ProfitAndLossService $reports;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reports = app(ProfitAndLossService::class);
    }

    public function test_deposit_stats_count_only_successful_orders_dated_by_paid_at_and_split_the_rest_by_status(): void
    {
        $user = User::factory()->create();

        // Successful: paid today, counts toward "today" and the selected range.
        DepositOrder::create(['user_id' => $user->id, 'amount' => '100.00', 'our_order_id' => 'A1', 'provider' => 'alpha_upi', 'status' => 'success', 'paid_at' => now()]);
        // Successful but paid last month — outside "this month"/"today", inside "all time".
        DepositOrder::create(['user_id' => $user->id, 'amount' => '250.00', 'our_order_id' => 'A2', 'provider' => 'alpha_upi', 'status' => 'success', 'paid_at' => now()->subMonth()]);
        // Pending, failed, expired — never counted in the amount total.
        DepositOrder::create(['user_id' => $user->id, 'amount' => '999.00', 'our_order_id' => 'A3', 'provider' => 'alpha_upi', 'status' => 'pending']);
        DepositOrder::create(['user_id' => $user->id, 'amount' => '999.00', 'our_order_id' => 'A4', 'provider' => 'alpha_upi', 'status' => 'failed']);
        DepositOrder::create(['user_id' => $user->id, 'amount' => '999.00', 'our_order_id' => 'A5', 'provider' => 'alpha_upi', 'status' => 'expired']);

        [$start, $end] = $this->reports->resolveRange('all_time', null, null);
        $stats = $this->reports->summary($start, $end)['deposits'];

        $this->assertSame('350.00', $stats['total_amount']);
        $this->assertSame(2, $stats['successful_count']);
        $this->assertSame(1, $stats['pending_count']);
        $this->assertSame(2, $stats['failed_count']);
        $this->assertSame('100.00', $stats['today_amount']);
        $this->assertSame(1, $stats['today_count']);
        $this->assertSame('100.00', $stats['this_month_amount']);
        $this->assertSame(1, $stats['this_month_count']);
    }

    public function test_deposit_range_filter_excludes_orders_paid_outside_it(): void
    {
        $user = User::factory()->create();
        DepositOrder::create(['user_id' => $user->id, 'amount' => '500.00', 'our_order_id' => 'B1', 'provider' => 'alpha_upi', 'status' => 'success', 'paid_at' => now()->subDays(40)]);
        DepositOrder::create(['user_id' => $user->id, 'amount' => '70.00', 'our_order_id' => 'B2', 'provider' => 'alpha_upi', 'status' => 'success', 'paid_at' => now()->subDays(2)]);

        [$start, $end] = $this->reports->resolveRange('last_7_days', null, null);
        $stats = $this->reports->summary($start, $end)['deposits'];

        $this->assertSame('70.00', $stats['total_amount']);
        $this->assertSame(1, $stats['successful_count']);
    }

    public function test_withdrawal_stats_count_only_paid_requests_dated_by_settled_at_and_split_the_rest_by_status(): void
    {
        $user = User::factory()->create();

        WithdrawalRequest::create(['user_id' => $user->id, 'amount' => '80.00', 'upi_id' => 'a@upi', 'status' => 'paid', 'settled_at' => now()]);
        WithdrawalRequest::create(['user_id' => $user->id, 'amount' => '120.00', 'upi_id' => 'b@upi', 'status' => 'paid', 'settled_at' => now()->subMonth()]);
        WithdrawalRequest::create(['user_id' => $user->id, 'amount' => '40.00', 'upi_id' => 'c@upi', 'status' => 'pending']);
        WithdrawalRequest::create(['user_id' => $user->id, 'amount' => '40.00', 'upi_id' => 'd@upi', 'status' => 'approved']);
        WithdrawalRequest::create(['user_id' => $user->id, 'amount' => '40.00', 'upi_id' => 'e@upi', 'status' => 'processing']);
        WithdrawalRequest::create(['user_id' => $user->id, 'amount' => '40.00', 'upi_id' => 'f@upi', 'status' => 'rejected']);
        WithdrawalRequest::create(['user_id' => $user->id, 'amount' => '40.00', 'upi_id' => 'g@upi', 'status' => 'failed']);

        [$start, $end] = $this->reports->resolveRange('all_time', null, null);
        $stats = $this->reports->summary($start, $end)['withdrawals'];

        $this->assertSame('200.00', $stats['total_amount']);
        $this->assertSame(2, $stats['successful_count']);
        $this->assertSame(1, $stats['pending_count']);
        $this->assertSame(2, $stats['in_progress_count']);
        $this->assertSame(1, $stats['rejected_count']);
        $this->assertSame(1, $stats['failed_count']);
        $this->assertSame('80.00', $stats['today_amount']);
        $this->assertSame(1, $stats['today_count']);
    }

    /**
     * The exact scenario the request asked to be protected against: a tournament whose results
     * are revised. Only the current (non-superseded) prize may count.
     */
    public function test_prize_distributed_never_double_counts_a_revised_result(): void
    {
        $staff = StaffUser::factory()->superAdmin()->create();
        $game = Game::factory()->create();
        $tournament = Tournament::factory()->for($game)->create(['entry_fee' => 50, 'prize_pool' => 500, 'status' => 'completed', 'scheduled_start_at' => now()->subDay()]);
        $entry = TournamentEntry::factory()->for($tournament)->create(['entry_fee_paid' => 50, 'status' => 'confirmed']);

        $original = TournamentResult::create(['tournament_id' => $tournament->id, 'tournament_entry_id' => $entry->id, 'revision_number' => 1, 'rank' => 1, 'kills' => 10, 'prize_awarded' => '300.00', 'submitted_by_staff_id' => $staff->id]);
        $revised = TournamentResult::create(['tournament_id' => $tournament->id, 'tournament_entry_id' => $entry->id, 'revision_number' => 2, 'rank' => 1, 'kills' => 11, 'prize_awarded' => '350.00', 'submitted_by_staff_id' => $staff->id]);
        $original->update(['superseded_by_id' => $revised->id]);

        [$start, $end] = $this->reports->resolveRange('all_time', null, null);
        $stats = $this->reports->summary($start, $end)['tournaments'];

        $this->assertSame('350.00', $stats['prize_distributed'], 'Must equal only the current revision, not 300 + 350.');
    }

    public function test_refunded_entries_count_as_collected_and_as_refunded_so_margin_nets_to_zero_for_them(): void
    {
        $game = Game::factory()->create();
        $tournament = Tournament::factory()->for($game)->create(['entry_fee' => 50, 'status' => 'cancelled', 'scheduled_start_at' => now()->subDay()]);
        TournamentEntry::factory()->for($tournament)->create(['entry_fee_paid' => 50, 'status' => 'refunded']);
        TournamentEntry::factory()->for($tournament)->create(['entry_fee_paid' => 50, 'status' => 'refunded']);
        // A free-tournament-style cancelled entry: no fee was ever charged, so it must not
        // appear in "collected" or "refunded".
        TournamentEntry::factory()->for($tournament)->create(['entry_fee_paid' => 0, 'status' => 'cancelled']);

        [$start, $end] = $this->reports->resolveRange('all_time', null, null);
        $stats = $this->reports->summary($start, $end)['tournaments'];

        $this->assertSame('100.00', $stats['entry_fees_collected']);
        $this->assertSame('100.00', $stats['refunds']);
        $this->assertSame('0.00', $this->reports->summary($start, $end)['pnl']['net_tournament_margin']);
    }

    public function test_net_tournament_margin_subtracts_prizes_and_refunds_from_entry_fees(): void
    {
        $staff = StaffUser::factory()->superAdmin()->create();
        $game = Game::factory()->create();
        $tournament = Tournament::factory()->for($game)->create(['entry_fee' => 50, 'prize_pool' => 1000, 'status' => 'completed', 'scheduled_start_at' => now()->subDay()]);

        // 10 confirmed entries at 50 each = 500 collected.
        $entries = TournamentEntry::factory()->for($tournament)->count(10)->create(['entry_fee_paid' => 50, 'status' => 'confirmed']);
        // 1 refunded entry at 50 (separate tournament instance not needed — refund is its own status).
        $refunded = TournamentEntry::factory()->for($tournament)->create(['entry_fee_paid' => 50, 'status' => 'refunded']);

        foreach ($entries->take(3) as $i => $entry) {
            TournamentResult::create(['tournament_id' => $tournament->id, 'tournament_entry_id' => $entry->id, 'revision_number' => 1, 'rank' => $i + 1, 'kills' => 5, 'prize_awarded' => '80.00', 'submitted_by_staff_id' => $staff->id]);
        }

        [$start, $end] = $this->reports->resolveRange('all_time', null, null);
        $summary = $this->reports->summary($start, $end);

        // Entry fees collected: 10 confirmed * 50 + 1 refunded * 50 = 550.00
        $this->assertSame('550.00', $summary['tournaments']['entry_fees_collected']);
        // Prizes: 3 * 80 = 240.00
        $this->assertSame('240.00', $summary['tournaments']['prize_distributed']);
        // Refunds: 50.00
        $this->assertSame('50.00', $summary['tournaments']['refunds']);
        // Margin: 550 - 240 - 50 = 260.00
        $this->assertSame('260.00', $summary['pnl']['net_tournament_margin']);
        $this->assertSame(11, $summary['tournaments']['unique_players']);
    }

    public function test_deposit_withdrawal_difference_is_not_mixed_into_platform_earnings(): void
    {
        $user = User::factory()->create();
        DepositOrder::create(['user_id' => $user->id, 'amount' => '1000.00', 'our_order_id' => 'C1', 'provider' => 'alpha_upi', 'status' => 'success', 'paid_at' => now()]);
        WithdrawalRequest::create(['user_id' => $user->id, 'amount' => '400.00', 'upi_id' => 'h@upi', 'status' => 'paid', 'settled_at' => now()]);

        [$start, $end] = $this->reports->resolveRange('all_time', null, null);
        $pnl = $this->reports->summary($start, $end)['pnl'];

        $this->assertSame('600.00', $pnl['deposit_withdrawal_diff']);
        // No tournament activity at all: platform earnings and margin must be zero, not 600.
        $this->assertSame('0.00', $pnl['net_tournament_margin']);
        $this->assertSame('0.00', $pnl['total_platform_earnings']);
    }

    public function test_overall_net_margin_percent_is_earnings_over_entry_fees_and_null_when_no_fees_collected(): void
    {
        $staff = StaffUser::factory()->superAdmin()->create();
        $game = Game::factory()->create();
        $tournament = Tournament::factory()->for($game)->create(['entry_fee' => 100, 'prize_pool' => 200, 'status' => 'completed', 'scheduled_start_at' => now()->subDay()]);
        $entries = TournamentEntry::factory()->for($tournament)->count(4)->create(['entry_fee_paid' => 100, 'status' => 'confirmed']);
        TournamentResult::create(['tournament_id' => $tournament->id, 'tournament_entry_id' => $entries[0]->id, 'revision_number' => 1, 'rank' => 1, 'kills' => 1, 'prize_awarded' => '160.00', 'submitted_by_staff_id' => $staff->id]);

        [$start, $end] = $this->reports->resolveRange('all_time', null, null);
        $pnl = $this->reports->summary($start, $end)['pnl'];

        // Entry fees 400, prize 160, margin 240, earnings 240. 240/400*100 = 60.00%
        $this->assertSame('240.00', $pnl['net_tournament_margin']);
        $this->assertSame(60.0, $pnl['overall_net_margin_percent']);

        $empty = $this->reports->summary(now()->addYear(), now()->addYear()->addDay())['pnl'];
        $this->assertNull($empty['overall_net_margin_percent']);
    }

    public function test_tournament_breakdown_lists_per_tournament_figures_without_n_plus_one_double_counting(): void
    {
        $staff = StaffUser::factory()->superAdmin()->create();
        $game = Game::factory()->create();

        $t1 = Tournament::factory()->for($game)->create(['title' => 'Alpha Cup', 'entry_fee' => 20, 'status' => 'completed', 'scheduled_start_at' => now()->subDays(3)]);
        $t2 = Tournament::factory()->for($game)->create(['title' => 'Beta Cup', 'entry_fee' => 30, 'status' => 'completed', 'scheduled_start_at' => now()->subDays(1)]);

        $e1 = TournamentEntry::factory()->for($t1)->count(2)->create(['entry_fee_paid' => 20, 'status' => 'confirmed']);
        TournamentResult::create(['tournament_id' => $t1->id, 'tournament_entry_id' => $e1[0]->id, 'revision_number' => 1, 'rank' => 1, 'kills' => 1, 'prize_awarded' => '15.00', 'submitted_by_staff_id' => $staff->id]);

        TournamentEntry::factory()->for($t2)->create(['entry_fee_paid' => 30, 'status' => 'confirmed']);

        [$start, $end] = $this->reports->resolveRange('all_time', null, null);
        $page = $this->reports->tournamentBreakdown($start, $end, 15, 'tournaments');
        $byTitle = $page->getCollection()->keyBy('title');

        $this->assertSame('40.00', $byTitle['Alpha Cup']->pnl_entry_fees_collected);
        $this->assertSame('15.00', $byTitle['Alpha Cup']->pnl_prize_distributed);
        $this->assertSame('25.00', $byTitle['Alpha Cup']->pnl_net_margin);
        $this->assertSame(2, $byTitle['Alpha Cup']->pnl_players);

        $this->assertSame('30.00', $byTitle['Beta Cup']->pnl_entry_fees_collected);
        $this->assertSame('0.00', $byTitle['Beta Cup']->pnl_prize_distributed);
    }

    public function test_chart_series_bucket_tournament_figures_by_the_tournaments_own_date(): void
    {
        $user = User::factory()->create();
        $game = Game::factory()->create();

        DepositOrder::create(['user_id' => $user->id, 'amount' => '50.00', 'our_order_id' => 'D1', 'provider' => 'alpha_upi', 'status' => 'success', 'paid_at' => now()->subDays(2)]);

        $tournament = Tournament::factory()->for($game)->create(['entry_fee' => 10, 'status' => 'completed', 'scheduled_start_at' => now()->subDays(2)]);
        TournamentEntry::factory()->for($tournament)->create(['entry_fee_paid' => 10, 'status' => 'confirmed']);

        [$start, $end] = $this->reports->resolveRange('last_7_days', null, null);
        $chart = $this->reports->chartSeries($start, $end);

        $day = collect($chart['daily'])->firstWhere('date', now()->subDays(2)->toDateString());
        $this->assertNotNull($day);
        $this->assertSame('50.00', $day['deposits']);
        $this->assertSame('10.00', $day['entry_fees']);

        // Weekly/monthly roll-ups must sum to the same totals as the daily series.
        $dailyDepositSum = collect($chart['daily'])->reduce(fn ($c, $r) => bcadd($c, $r['deposits'], 2), '0.00');
        $weeklyDepositSum = collect($chart['weekly'])->reduce(fn ($c, $r) => bcadd($c, $r['deposits'], 2), '0.00');
        $monthlyDepositSum = collect($chart['monthly'])->reduce(fn ($c, $r) => bcadd($c, $r['deposits'], 2), '0.00');
        $this->assertSame($dailyDepositSum, $weeklyDepositSum);
        $this->assertSame($dailyDepositSum, $monthlyDepositSum);
    }

    public function test_page_requires_reports_view_permission(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => false]);

        $this->actingAs($staff, 'staff')
            ->get(route('admin.reports.profit-loss'))
            ->assertForbidden();
    }

    public function test_page_renders_for_a_super_admin_and_reacts_to_the_range_filter(): void
    {
        $staff = StaffUser::factory()->superAdmin()->create();
        $user = User::factory()->create();
        DepositOrder::create(['user_id' => $user->id, 'amount' => '77.00', 'our_order_id' => 'E1', 'provider' => 'alpha_upi', 'status' => 'success', 'paid_at' => now()->subDays(40)]);

        Livewire::actingAs($staff, 'staff')
            ->test(ProfitAndLoss::class)
            ->assertSuccessful()
            ->set('range', 'all_time')
            ->assertSee('77.00')
            ->set('range', 'today')
            ->assertDontSee('77.00');
    }

    public function test_custom_range_validates_before_applying(): void
    {
        $staff = StaffUser::factory()->superAdmin()->create();

        Livewire::actingAs($staff, 'staff')
            ->test(ProfitAndLoss::class)
            ->set('range', 'custom')
            ->set('customFrom', '2026-01-10')
            ->set('customTo', '2026-01-01')
            ->call('applyCustomRange')
            ->assertSet('rangeError', 'The start date must be on or before the end date.');
    }
}

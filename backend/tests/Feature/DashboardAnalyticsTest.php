<?php

namespace Tests\Feature;

use App\Domain\Reports\DashboardAnalyticsService;
use App\Domain\Reports\DashboardDateRange;
use App\Models\DepositOrder;
use App\Models\Game;
use App\Models\Referral;
use App\Models\Tournament;
use App\Models\TournamentEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private DashboardAnalyticsService $dashboard;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dashboard = app(DashboardAnalyticsService::class);
    }

    public function test_today_and_yesterday_resolve_to_asia_kolkata_calendar_days(): void
    {
        // 2026-01-15 23:30 UTC is already 2026-01-16 05:00 IST (UTC+5:30) — a naive UTC
        // "today" would get this wrong.
        Carbon::setTestNow(Carbon::parse('2026-01-15 23:30:00', 'UTC'));

        [$start, $end] = DashboardDateRange::resolve('today');

        $this->assertSame('2026-01-15 18:30:00', $start->toDateTimeString());
        $this->assertSame('2026-01-16 18:30:00', $end->toDateTimeString());

        Carbon::setTestNow();
    }

    public function test_custom_range_requires_both_dates_and_a_valid_order(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        DashboardDateRange::resolve('custom', '2026-02-10', null);
    }

    public function test_custom_range_rejects_a_start_after_the_end(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        DashboardDateRange::resolve('custom', '2026-02-10', '2026-02-01');
    }

    public function test_lifetime_has_no_previous_period(): void
    {
        [$start, $end] = DashboardDateRange::resolve('lifetime');
        [$prevStart, $prevEnd] = DashboardDateRange::previous('lifetime', $start, $end);

        $this->assertNull($prevStart);
        $this->assertNull($prevEnd);
    }

    public function test_previous_period_is_the_same_length_immediately_before(): void
    {
        [$start, $end] = DashboardDateRange::resolve('today');
        [$prevStart, $prevEnd] = DashboardDateRange::previous('today', $start, $end);

        $this->assertSame($start->toDateTimeString(), $prevEnd->toDateTimeString());
        $this->assertEquals($start->diffInSeconds($end), $prevStart->diffInSeconds($prevEnd));
    }

    public function test_active_users_counts_tournament_players_and_real_money_movements_once_each(): void
    {
        $game = Game::factory()->create();
        $tournament = Tournament::factory()->for($game)->create(['status' => 'completed', 'scheduled_start_at' => now()]);

        $player = User::factory()->create();
        TournamentEntry::factory()->for($tournament)->create(['user_id' => $player->id, 'status' => 'confirmed', 'entry_fee_paid' => 10]);

        $depositor = User::factory()->create();
        DepositOrder::create(['user_id' => $depositor->id, 'amount' => '50.00', 'our_order_id' => 'ACT1', 'provider' => 'alpha_upi', 'status' => 'success', 'paid_at' => now()]);

        // Same user both plays and deposits — must be counted once, not twice.
        $both = User::factory()->create();
        TournamentEntry::factory()->for($tournament)->create(['user_id' => $both->id, 'status' => 'confirmed', 'entry_fee_paid' => 10]);
        DepositOrder::create(['user_id' => $both->id, 'amount' => '20.00', 'our_order_id' => 'ACT2', 'provider' => 'alpha_upi', 'status' => 'success', 'paid_at' => now()]);

        // Registered but did nothing — not active.
        User::factory()->create();

        [$start, $end] = DashboardDateRange::resolve('today');
        $summary = $this->dashboard->summary('today', $start, $end);

        $this->assertSame(4, $summary['users']['total']);
        $this->assertSame(3, $summary['users']['active']);
    }

    public function test_referral_stats_report_registrations_and_coins_distributed_honestly(): void
    {
        $referrer = User::factory()->create();
        $referred = User::factory()->create();

        Referral::create([
            'referrer_user_id' => $referrer->id,
            'referred_user_id' => $referred->id,
            'referral_code_used' => $referrer->referral_code ?? 'CODE123',
            'new_player_reward' => '25.00',
            'referrer_reward' => '50.00',
            'status' => 'completed',
        ]);

        [$start, $end] = DashboardDateRange::resolve('today');
        $summary = $this->dashboard->summary('today', $start, $end);

        $this->assertSame(1, $summary['referrals']['registrations']);
        $this->assertSame('75.00', $summary['referrals']['coins_distributed']);
    }

    public function test_net_profit_is_provisional_until_an_expense_is_recorded(): void
    {
        [$start, $end] = DashboardDateRange::resolve('lifetime');
        $summary = $this->dashboard->summary('lifetime', $start, $end);

        $this->assertTrue($summary['pnl']['is_provisional']);
    }

    public function test_previous_period_comparison_is_populated_for_a_bounded_range_and_null_for_lifetime(): void
    {
        [$start, $end] = DashboardDateRange::resolve('today');
        $bounded = $this->dashboard->summary('today', $start, $end);
        $this->assertNotNull($bounded['previous']);

        [$lifeStart, $lifeEnd] = DashboardDateRange::resolve('lifetime');
        $lifetime = $this->dashboard->summary('lifetime', $lifeStart, $lifeEnd);
        $this->assertNull($lifetime['previous']);
    }

    public function test_registration_series_buckets_new_users_and_referrals_by_their_own_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-10 10:00:00', 'UTC'));
        $day = now()->copy();

        $referrer = User::factory()->create();
        $referred = User::factory()->create();
        Referral::create([
            'referrer_user_id' => $referrer->id,
            'referred_user_id' => $referred->id,
            'referral_code_used' => 'CODEXYZ',
            'new_player_reward' => '10.00',
            'referrer_reward' => '10.00',
            'status' => 'completed',
        ]);

        $start = Carbon::parse('2026-03-01 00:00:00', 'UTC');
        $end = Carbon::parse('2026-03-20 00:00:00', 'UTC');
        $series = $this->dashboard->registrationSeries($start, $end);

        Carbon::setTestNow();

        $row = collect($series['daily'])->firstWhere('date', $day->toDateString());
        $this->assertNotNull($row);
        $this->assertSame(2, $row['new_registrations']);
        $this->assertSame(1, $row['referral_registrations']);
    }
}

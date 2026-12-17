<?php

namespace Tests\Feature\Leaderboard;

use App\Models\LeaderboardPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The spec's "distribute at 11:00 PM IST" requirement: a current period finalizes on this
 * command's own schedule, not only once its (midnight) period_end has actually passed.
 */
class FinalizeLeaderboardPeriodNowCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_it_finalizes_the_current_period_of_the_given_type_before_its_period_end(): void
    {
        Carbon::setTestNow('2026-01-15 17:30:00'); // 23:00 IST on this date

        LeaderboardPeriod::create([
            'type' => 'daily',
            'period_start' => '2026-01-14 18:30:00',
            'period_end' => '2026-01-15 18:30:00', // still an hour away
            'status' => 'provisional',
        ]);

        $this->artisan('leaderboards:finalize-now', ['type' => 'daily'])->assertSuccessful();

        $this->assertDatabaseHas('leaderboard_periods', [
            'period_start' => '2026-01-14 18:30:00',
            'status' => 'finalized',
        ]);
    }

    public function test_it_only_finalizes_the_requested_type(): void
    {
        LeaderboardPeriod::create(['type' => 'daily', 'period_start' => '2026-01-14 00:00:00', 'period_end' => '2026-01-20 00:00:00', 'status' => 'provisional']);
        LeaderboardPeriod::create(['type' => 'weekly', 'period_start' => '2026-01-12 00:00:00', 'period_end' => '2026-01-20 00:00:00', 'status' => 'provisional']);

        $this->artisan('leaderboards:finalize-now', ['type' => 'daily'])->assertSuccessful();

        $this->assertDatabaseHas('leaderboard_periods', ['type' => 'daily', 'status' => 'finalized']);
        $this->assertDatabaseHas('leaderboard_periods', ['type' => 'weekly', 'status' => 'provisional']);
    }

    public function test_it_does_nothing_when_there_is_no_current_provisional_period_of_that_type(): void
    {
        $this->artisan('leaderboards:finalize-now', ['type' => 'monthly'])->assertSuccessful();

        $this->assertSame(0, LeaderboardPeriod::count());
    }

    public function test_an_unknown_type_fails_without_touching_any_period(): void
    {
        LeaderboardPeriod::create(['type' => 'daily', 'period_start' => '2026-01-14 00:00:00', 'period_end' => '2026-01-20 00:00:00', 'status' => 'provisional']);

        $this->artisan('leaderboards:finalize-now', ['type' => 'yearly'])->assertFailed();

        $this->assertDatabaseHas('leaderboard_periods', ['type' => 'daily', 'status' => 'provisional']);
    }

    public function test_running_it_twice_for_an_already_finalized_period_does_not_error_or_double_pay(): void
    {
        Carbon::setTestNow('2026-01-15 17:30:00');

        LeaderboardPeriod::create([
            'type' => 'weekly',
            'period_start' => '2026-01-12 00:00:00',
            'period_end' => '2026-01-19 00:00:00',
            'status' => 'provisional',
        ]);

        $this->artisan('leaderboards:finalize-now', ['type' => 'weekly'])->assertSuccessful();
        $this->artisan('leaderboards:finalize-now', ['type' => 'weekly'])->assertSuccessful();

        $this->assertSame(1, LeaderboardPeriod::where('type', 'weekly')->where('status', 'finalized')->count());
    }
}

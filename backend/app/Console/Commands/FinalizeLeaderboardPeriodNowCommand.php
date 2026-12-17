<?php

namespace App\Console\Commands;

use App\Domain\Leaderboard\FinalizeLeaderboardPeriodAction;
use App\Models\LeaderboardPeriod;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * The spec's "distribute at 11:00 PM IST" requirement, kept isolated from
 * LeaderboardPeriodCalculator's shared midnight-to-midnight period boundaries
 * (also used by Staff Salary and Dashboard reporting) — this only changes
 * when the CURRENT period of one type gets finalized, never what a day,
 * week or month means. Activity after this run and before the period's
 * real period_end (midnight) is a deliberate grace window: it falls outside
 * every period, by design, so results can be published with time to spare
 * before the calendar date rolls over. leaderboards:maintain still finalizes
 * on period_end as a backstop if this run is ever missed (e.g. downtime).
 */
#[Signature('leaderboards:finalize-now {type : daily, weekly, or monthly}')]
#[Description("Finalize and pay out the current leaderboard period of one type now, ahead of its period_end — the spec's 11 PM IST distribution")]
class FinalizeLeaderboardPeriodNowCommand extends Command
{
    private const TYPES = ['daily', 'weekly', 'monthly'];

    public function handle(FinalizeLeaderboardPeriodAction $finalize): int
    {
        $type = $this->argument('type');

        if (! in_array($type, self::TYPES, true)) {
            $this->error("Unknown leaderboard period type [{$type}]. Expected one of: ".implode(', ', self::TYPES).'.');

            return self::FAILURE;
        }

        $period = LeaderboardPeriod::where('type', $type)->where('status', 'provisional')->orderByDesc('period_start')->first();

        if ($period === null) {
            $this->line("No current provisional {$type} period to finalize.");

            return self::SUCCESS;
        }

        $finalize->execute($period);

        $this->line(ucfirst($type).' leaderboard finalized and rewards distributed.');

        return self::SUCCESS;
    }
}

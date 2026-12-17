<?php

namespace App\Domain\Leaderboard;

use App\Models\AuditLog;
use App\Models\LeaderboardPrizeRank;
use App\Models\LeaderboardPrizeRule;
use App\Models\StaffUser;
use Illuminate\Support\Facades\DB;

/**
 * Reads and writes the admin-editable prizes for each leaderboard period type.
 * Saving prizes never pays anyone: payouts happen only when a period finalizes
 * (FinalizeLeaderboardPeriodAction), from the snapshot taken at that moment.
 */
class LeaderboardPrizeService
{
    public const TYPES = ['daily', 'weekly', 'monthly'];

    public const MAX_COINS = 10_000_000;

    public function rule(string $type): LeaderboardPrizeRule
    {
        return LeaderboardPrizeRule::firstOrCreate(['period_type' => $type]);
    }

    /**
     * The editor's starting values for one period type. `rest` is the amount most of ranks
     * 4-100 pay (the most common value among them, so one rank set apart from the rest — rank
     * 4 included — is always the one reported as an override, never mistaken for the baseline
     * itself); every rank that differs from it is in `overrides`.
     *
     * @return array{enabled: bool, first: int, second: int, third: int, rest: int, restIsUniform: bool, overrides: array<int, int>}
     */
    public function draft(string $type): array
    {
        $rule = $this->rule($type);
        $coins = $rule->coinsByRank();
        $restRanks = range(4, LeaderboardPrizeRule::MAX_RANK);
        $base = (int) collect($restRanks)->map(fn (int $rank) => $coins[$rank] ?? 0)->countBy()->sortDesc()->keys()->first();

        $overrides = collect($restRanks)
            ->mapWithKeys(fn (int $rank) => [$rank => $coins[$rank] ?? 0])
            ->filter(fn (int $value) => $value !== $base)
            ->all();

        return [
            'enabled' => $rule->is_enabled,
            'first' => $coins[1] ?? 0,
            'second' => $coins[2] ?? 0,
            'third' => $coins[3] ?? 0,
            'rest' => $base,
            'restIsUniform' => $overrides === [],
            'overrides' => $overrides,
        ];
    }

    /**
     * Expands the editor's amounts into the full rank => coins table (ranks 1 to 100): ranks
     * 1-3 from their own fields, every other rank from `$rest` unless `$overrides` (rank =>
     * coins, for ranks 4-100 only) gives it its own amount. Ranks that pay nothing are
     * included as 0 so a preview can show every rank.
     *
     * @param  array<int, int>  $overrides
     * @return array<int, int>
     */
    public function expand(int $first, int $second, int $third, int $rest, array $overrides = []): array
    {
        $table = [1 => $first, 2 => $second, 3 => $third];

        for ($rank = 4; $rank <= LeaderboardPrizeRule::MAX_RANK; $rank++) {
            $table[$rank] = $overrides[$rank] ?? $rest;
        }

        return $table;
    }

    /**
     * @param  array<int, int>  $overrides
     */
    public function save(string $type, bool $enabled, int $first, int $second, int $third, int $rest, array $overrides, StaffUser $actor): LeaderboardPrizeRule
    {
        $before = $this->draft($type);

        $rule = DB::transaction(function () use ($type, $enabled, $first, $second, $third, $rest, $overrides, $actor) {
            $rule = LeaderboardPrizeRule::query()->lockForUpdate()->firstOrCreate(['period_type' => $type]);

            $rule->forceFill(['is_enabled' => $enabled, 'updated_by_staff_id' => $actor->id])->save();

            LeaderboardPrizeRank::where('leaderboard_prize_rule_id', $rule->id)->delete();

            $rows = [];
            $now = now();

            foreach ($this->expand($first, $second, $third, $rest, $overrides) as $rank => $coins) {
                if ($coins > 0) {
                    $rows[] = [
                        'leaderboard_prize_rule_id' => $rule->id,
                        'rank' => $rank,
                        'coins' => $coins,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            LeaderboardPrizeRank::insert($rows);

            return $rule;
        });

        AuditLog::record('leaderboard.prizes_updated', $actor, $rule, [
            'period_type' => $type,
            'before' => $before,
            'after' => ['enabled' => $enabled, 'first' => $first, 'second' => $second, 'third' => $third, 'rest' => $rest, 'overrides' => $overrides],
        ]);

        return $rule;
    }

    /**
     * The rank => coins table a period freezes onto itself when it finalizes.
     * A disabled period type freezes an empty table, so it pays nothing.
     *
     * @return array<int, int>
     */
    public function snapshotFor(string $type): array
    {
        $rule = LeaderboardPrizeRule::where('period_type', $type)->first();

        if ($rule === null) {
            // No rule yet (never migrated): behave as the platform always has.
            return collect((array) config("minimax.leaderboard_rewards.{$type}", []))
                ->map(fn ($amount) => (int) round((float) $amount))
                ->filter(fn (int $coins) => $coins > 0)
                ->all();
        }

        return $rule->is_enabled ? $rule->coinsByRank() : [];
    }
}

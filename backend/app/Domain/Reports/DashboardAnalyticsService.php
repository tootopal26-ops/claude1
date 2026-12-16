<?php

namespace App\Domain\Reports;

use App\Models\DepositOrder;
use App\Models\Referral;
use App\Models\TournamentEntry;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Illuminate\Support\Carbon;

/**
 * Assembles the exact data shape the Main Admin Dashboard (admin.home) needs: the eight
 * summary cards, their "vs previous period" comparisons, and the daily registration/referral
 * series the money chart doesn't carry. Every deposit/withdrawal/tournament/profit figure is
 * delegated to ProfitAndLossService so the Dashboard and the standalone Profit & Loss report
 * can never silently disagree about what "Net Profit" means.
 */
class DashboardAnalyticsService
{
    public function __construct(private readonly ProfitAndLossService $reports) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(string $preset, ?Carbon $start, ?Carbon $end): array
    {
        $pnl = $this->reports->summary($start, $end);
        $users = $this->userStats($start, $end);
        $referrals = $this->referralStats($start, $end);

        [$prevStart, $prevEnd] = DashboardDateRange::previous($preset, $start, $end);
        $previous = null;

        if ($prevStart !== null && $prevEnd !== null) {
            $previousPnl = $this->reports->summary($prevStart, $prevEnd);

            $previous = [
                'deposits_total' => $previousPnl['deposits']['total_amount'],
                'withdrawals_total' => $previousPnl['withdrawals']['total_amount'],
                'net_profit' => $previousPnl['pnl']['net_profit'],
                'referrals_count' => Referral::query()->whereBetween('created_at', [$prevStart, $prevEnd])->count(),
            ];
        }

        return [
            'users' => $users,
            'deposits' => $pnl['deposits'],
            'withdrawals' => $pnl['withdrawals'],
            'tournaments' => $pnl['tournaments'],
            'referrals' => $referrals,
            'pnl' => $pnl['pnl'],
            'previous' => $previous,
        ];
    }

    /**
     * Daily new-registration and referral-registration counts, independent of
     * ProfitAndLossService's own money-series bucketing since these two charts never overlay
     * the financial lines.
     *
     * @return array{daily: list<array{date: string, new_registrations: int, referral_registrations: int}>}
     */
    public function registrationSeries(?Carbon $start, ?Carbon $end): array
    {
        [$rangeStart, $rangeEnd] = $this->boundedRange($start, $end);

        if ($rangeStart === null) {
            return ['daily' => []];
        }

        $registrations = User::query()
            ->whereBetween('created_at', [$rangeStart, $rangeEnd])
            ->selectRaw('DATE(created_at) as d, COUNT(*) as total')
            ->groupBy('d')
            ->pluck('total', 'd');

        $referralRegs = Referral::query()
            ->whereBetween('created_at', [$rangeStart, $rangeEnd])
            ->selectRaw('DATE(created_at) as d, COUNT(*) as total')
            ->groupBy('d')
            ->pluck('total', 'd');

        $daily = [];

        for ($cursor = $rangeStart->copy()->startOfDay(); $cursor->lessThanOrEqualTo($rangeEnd); $cursor->addDay()) {
            $key = $cursor->toDateString();
            $daily[] = [
                'date' => $key,
                'new_registrations' => (int) ($registrations[$key] ?? 0),
                'referral_registrations' => (int) ($referralRegs[$key] ?? 0),
            ];
        }

        return ['daily' => $daily];
    }

    /**
     * @return array{total: int, active: int, new_in_period: int}
     */
    private function userStats(?Carbon $start, ?Carbon $end): array
    {
        $total = User::count();

        $newInPeriod = User::query()
            ->when($start !== null, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end !== null, fn ($q) => $q->where('created_at', '<=', $end))
            ->count();

        // "Active" = a real, verifiable signal in the period: joined a tournament, or
        // completed a real money movement. No app-open/heartbeat telemetry exists anywhere
        // in this codebase to widen this definition, so it is reported honestly as exactly
        // these three signals rather than guessed.
        $tournamentPlayers = TournamentEntry::query()
            ->whereIn('status', ['confirmed', 'refunded'])
            ->when($start !== null, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end !== null, fn ($q) => $q->where('created_at', '<=', $end))
            ->pluck('user_id');

        $depositingUsers = DepositOrder::query()
            ->where('status', 'success')
            ->when($start !== null, fn ($q) => $q->where('paid_at', '>=', $start))
            ->when($end !== null, fn ($q) => $q->where('paid_at', '<=', $end))
            ->pluck('user_id');

        $withdrawingUsers = WithdrawalRequest::query()
            ->where('status', 'paid')
            ->when($start !== null, fn ($q) => $q->where('settled_at', '>=', $start))
            ->when($end !== null, fn ($q) => $q->where('settled_at', '<=', $end))
            ->pluck('user_id');

        $active = $tournamentPlayers->merge($depositingUsers)->merge($withdrawingUsers)->unique()->count();

        return ['total' => $total, 'active' => $active, 'new_in_period' => $newInPeriod];
    }

    /**
     * A referral row is created 'pending' at registration with nothing credited yet — see
     * ReferralService::applyReferral() — and only becomes 'completed' (both wallets credited)
     * once the referred player's first deposit clears. So 'pending' rewards are exactly the
     * spec's "Locked Referral Rewards" and 'completed' rewards are the "Unlocked" ones; no
     * separate locked/unlocked bookkeeping is needed because the referral's own status already
     * is that distinction.
     *
     * @return array{registrations: int, completed_count: int, pending_count: int, unlocked_coins: string, locked_coins: string, coins_distributed: string}
     */
    public function referralStats(?Carbon $start, ?Carbon $end): array
    {
        $query = Referral::query()
            ->when($start !== null, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end !== null, fn ($q) => $q->where('created_at', '<=', $end));

        $registrations = (clone $query)->count();

        $completed = (clone $query)->where('status', 'completed');
        $pending = (clone $query)->where('status', 'pending');

        $unlockedCoins = bcadd(
            (string) ((clone $completed)->sum('new_player_reward')),
            (string) ((clone $completed)->sum('referrer_reward')),
            2,
        );

        $lockedCoins = bcadd(
            (string) ((clone $pending)->sum('new_player_reward')),
            (string) ((clone $pending)->sum('referrer_reward')),
            2,
        );

        return [
            'registrations' => $registrations,
            'completed_count' => (clone $completed)->count(),
            'pending_count' => (clone $pending)->count(),
            'unlocked_coins' => bcadd($unlockedCoins, '0.00', 2),
            'locked_coins' => bcadd($lockedCoins, '0.00', 2),
            // Kept for backward compatibility with existing callers: identical to unlocked_coins.
            'coins_distributed' => bcadd($unlockedCoins, '0.00', 2),
        ];
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function boundedRange(?Carbon $start, ?Carbon $end): array
    {
        if ($start !== null && $end !== null) {
            return [$start, $end];
        }

        $earliest = collect([User::min('created_at'), Referral::min('created_at')])
            ->filter()
            ->map(fn ($value) => Carbon::parse($value))
            ->min();

        if ($earliest === null) {
            return [null, null];
        }

        return [$start ?? $earliest->startOfDay(), $end ?? now()->endOfDay()];
    }
}

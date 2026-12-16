<?php

namespace App\Domain\Reports;

use App\Models\BusinessExpense;
use App\Models\DepositOrder;
use App\Models\Tournament;
use App\Models\TournamentEntry;
use App\Models\TournamentResult;
use App\Models\WithdrawalRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Read-only reporting over the existing deposit, withdrawal and tournament tables — no new
 * financial data is recorded anywhere; this only sums what already exists.
 *
 * Only completed, real money movements count: a deposit is counted once it is `success`, a
 * withdrawal once it is `paid` — never `pending`/`failed`/`expired`/`rejected`. A tournament's
 * prize total only ever sums the current (non-superseded) `TournamentResult` row per entry, so a
 * staff correction replaces the old amount instead of adding to it. Every money value is a
 * bcmath-safe decimal string, consistent with WalletService's convention.
 *
 * One tournament is one dated event: every tournament figure (entry fees, prizes, refunds) is
 * bucketed by the tournament's own `scheduled_start_at`, not by the individual entry/result row's
 * own timestamp, so the per-tournament table, the summary cards and the chart always agree.
 * Deposits are dated by `paid_at` (when the money arrived) and withdrawals by `settled_at` (when
 * it left) for every amount figure; a deposit/withdrawal that never completed has no such date,
 * so its count is dated by `created_at` instead.
 */
class ProfitAndLossService
{
    /** @var array<string, string> */
    public const array RANGES = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'last_7_days' => 'Last 7 Days',
        'last_30_days' => 'Last 30 Days',
        'this_month' => 'This Month',
        'last_month' => 'Last Month',
        'all_time' => 'All Time',
        'custom' => 'Custom Range',
    ];

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    public function resolveRange(string $range, ?string $customFrom, ?string $customTo): array
    {
        $now = now();

        return match ($range) {
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'last_7_days' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            'last_30_days' => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            'last_month' => [$now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->endOfMonth()],
            'all_time' => [null, null],
            'custom' => [
                $customFrom ? Carbon::parse($customFrom)->startOfDay() : null,
                $customTo ? Carbon::parse($customTo)->endOfDay() : null,
            ],
            default => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
        };
    }

    /**
     * @return array{
     *     range: array{start: ?Carbon, end: ?Carbon},
     *     deposits: array<string, mixed>,
     *     withdrawals: array<string, mixed>,
     *     tournaments: array<string, mixed>,
     *     pnl: array<string, mixed>,
     * }
     */
    public function summary(?Carbon $start, ?Carbon $end): array
    {
        $deposits = $this->depositStats($start, $end);
        $withdrawals = $this->withdrawalStats($start, $end);
        $tournaments = $this->tournamentStats($start, $end);

        $netTournamentMargin = bcsub(
            bcsub($tournaments['entry_fees_collected'], $tournaments['prize_distributed'], 2),
            $tournaments['refunds'],
            2,
        );

        $depositWithdrawalDiff = bcsub($deposits['total_amount'], $withdrawals['total_amount'], 2);

        // No deposit/withdrawal processing fee or commission is recorded anywhere in this
        // database (checked: deposit_orders, withdrawal_requests, payment_provider_configs have
        // no such column) — reported honestly as zero/untracked rather than invented.
        $paymentFeesEarned = '0.00';
        $totalPlatformEarnings = bcadd($netTournamentMargin, $paymentFeesEarned, 2);

        $overallNetMarginPercent = bccomp($tournaments['entry_fees_collected'], '0.00', 2) > 0
            ? round((float) bcdiv(bcmul($totalPlatformEarnings, '100', 4), $tournaments['entry_fees_collected'], 4), 2)
            : null;

        // The Admin Dashboard's exact formula: Net Profit = Actual Tournament Earnings + Other
        // Verified Platform Revenue − Actual Business Expenses. "Other verified revenue" has no
        // genuine tracked source yet (no retained gateway fees or similar are recorded anywhere),
        // so it is reported as zero rather than invented. Business expenses only ever come from
        // what an admin actually recorded in business_expenses — never from assuming every
        // withdrawal is a cost. As long as nobody has ever recorded one, the figure is flagged
        // provisional so it is never mistaken for a complete number.
        $otherVerifiedRevenue = '0.00';
        // expense_date is a plain calendar date (no time component), so the UTC instants above
        // have to be read back as Asia/Kolkata dates before comparing — otherwise a UTC
        // midnight-crossing (IST is UTC+5:30) would silently shift every boundary by a day.
        $businessExpenses = $this->money(BusinessExpense::query()
            ->when($start !== null, fn ($q) => $q->where('expense_date', '>=', $start->copy()->timezone('Asia/Kolkata')->toDateString()))
            ->when($end !== null, fn ($q) => $q->where('expense_date', '<', $end->copy()->timezone('Asia/Kolkata')->toDateString()))
            ->sum('amount'));
        $netProfit = bcsub(bcadd($netTournamentMargin, $otherVerifiedRevenue, 2), $businessExpenses, 2);
        $isProvisional = BusinessExpense::query()->doesntExist();

        return [
            'range' => ['start' => $start, 'end' => $end],
            'deposits' => $deposits,
            'withdrawals' => $withdrawals,
            'tournaments' => $tournaments,
            'pnl' => [
                'net_tournament_margin' => $netTournamentMargin,
                'deposit_withdrawal_diff' => $depositWithdrawalDiff,
                'payment_fees_earned' => $paymentFeesEarned,
                'total_platform_earnings' => $totalPlatformEarnings,
                'overall_net_margin_percent' => $overallNetMarginPercent,
                'other_verified_revenue' => $otherVerifiedRevenue,
                'business_expenses' => $businessExpenses,
                'net_profit' => $netProfit,
                'is_provisional' => $isProvisional,
            ],
        ];
    }

    /**
     * @return array<string, string|int>
     */
    private function depositStats(?Carbon $start, ?Carbon $end): array
    {
        $success = DepositOrder::query()->where('status', 'success');
        $this->applyRange($success, $start, $end, 'paid_at');

        $pending = DepositOrder::query()->where('status', 'pending');
        $this->applyRange($pending, $start, $end, 'created_at');

        $failed = DepositOrder::query()->whereIn('status', ['failed', 'expired']);
        $this->applyRange($failed, $start, $end, 'created_at');

        $today = DepositOrder::query()->where('status', 'success')
            ->whereBetween('paid_at', [now()->startOfDay(), now()->endOfDay()]);

        $thisMonth = DepositOrder::query()->where('status', 'success')
            ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfDay()]);

        $successfulCount = (clone $success)->count();
        $totalAmount = $this->money((clone $success)->sum('amount'));

        return [
            'total_amount' => $totalAmount,
            'successful_count' => $successfulCount,
            'pending_count' => (clone $pending)->count(),
            'failed_count' => (clone $failed)->count(),
            'today_amount' => $this->money((clone $today)->sum('amount')),
            'today_count' => (clone $today)->count(),
            'this_month_amount' => $this->money((clone $thisMonth)->sum('amount')),
            'this_month_count' => (clone $thisMonth)->count(),
            'average_amount' => $successfulCount > 0 ? $this->money(bcdiv($totalAmount, (string) $successfulCount, 2)) : '0.00',
        ];
    }

    /**
     * @return array<string, string|int>
     */
    private function withdrawalStats(?Carbon $start, ?Carbon $end): array
    {
        $all = WithdrawalRequest::query();
        $this->applyRange($all, $start, $end, 'created_at');

        $paid = WithdrawalRequest::query()->where('status', 'paid');
        $this->applyRange($paid, $start, $end, 'settled_at');

        $pending = WithdrawalRequest::query()->where('status', 'pending');
        $this->applyRange($pending, $start, $end, 'created_at');

        $inProgress = WithdrawalRequest::query()->whereIn('status', ['approved', 'processing']);
        $this->applyRange($inProgress, $start, $end, 'created_at');

        $rejected = WithdrawalRequest::query()->where('status', 'rejected');
        $this->applyRange($rejected, $start, $end, 'created_at');

        $failed = WithdrawalRequest::query()->where('status', 'failed');
        $this->applyRange($failed, $start, $end, 'created_at');

        $today = WithdrawalRequest::query()->where('status', 'paid')
            ->whereBetween('settled_at', [now()->startOfDay(), now()->endOfDay()]);

        $thisMonth = WithdrawalRequest::query()->where('status', 'paid')
            ->whereBetween('settled_at', [now()->startOfMonth(), now()->endOfDay()]);

        return [
            'total_amount' => $this->money((clone $paid)->sum('amount')),
            'successful_count' => (clone $paid)->count(),
            'pending_count' => (clone $pending)->count(),
            'pending_amount' => $this->money((clone $pending)->sum('amount')),
            'in_progress_count' => (clone $inProgress)->count(),
            'rejected_count' => (clone $rejected)->count(),
            'rejected_amount' => $this->money((clone $rejected)->sum('amount')),
            'failed_count' => (clone $failed)->count(),
            'today_amount' => $this->money((clone $today)->sum('amount')),
            'today_count' => (clone $today)->count(),
            'this_month_amount' => $this->money((clone $thisMonth)->sum('amount')),
            'this_month_count' => (clone $thisMonth)->count(),
            'requests_count' => (clone $all)->count(),
            'requested_amount' => $this->money((clone $all)->sum('amount')),
        ];
    }

    /**
     * @return array<string, string|int>
     */
    private function tournamentStats(?Carbon $start, ?Carbon $end): array
    {
        // Only a tournament that has actually settled (completed, or cancelled-and-refunded) may
        // contribute to the profit figures below — an upcoming or still-ongoing tournament's
        // already-confirmed entry fees are real money in hand, but not yet "earned", so they
        // must not inflate Tournament Earnings before the event has concluded.
        $settled = fn ($q) => $this->applyRange($q, $start, $end, 'scheduled_start_at')->whereIn('status', ['completed', 'cancelled']);

        $entryFeesCollected = $this->money(TournamentEntry::query()
            ->whereIn('status', ['confirmed', 'refunded'])
            ->whereHas('tournament', $settled)
            ->sum('entry_fee_paid'));

        $refunds = $this->money(TournamentEntry::query()
            ->where('status', 'refunded')
            ->whereHas('tournament', $settled)
            ->sum('entry_fee_paid'));

        $prizeDistributed = $this->money(TournamentResult::query()
            ->whereNull('superseded_by_id')
            ->whereHas('tournament', $settled)
            ->sum('prize_awarded'));

        $completedQuery = Tournament::query()->where('status', 'completed');
        $this->applyRange($completedQuery, $start, $end, 'scheduled_start_at');

        $uniquePlayers = TournamentEntry::query()
            ->whereIn('status', ['confirmed', 'refunded'])
            ->whereHas('tournament', fn ($q) => $this->applyRange($q, $start, $end, 'scheduled_start_at'))
            ->pluck('user_id')
            ->unique()
            ->count();

        return [
            'entry_fees_collected' => $entryFeesCollected,
            'prize_distributed' => $prizeDistributed,
            'refunds' => $refunds,
            'tournaments_completed' => $completedQuery->count(),
            'unique_players' => $uniquePlayers,
        ];
    }

    /**
     * One row per tournament that had any entry in range, newest first, with its own entry
     * fees collected, prize distributed, refunds and (distinct) player count. Aggregates are
     * computed only for the tournaments on the returned page, not the whole range, so "All
     * Time" stays cheap regardless of how much history exists.
     */
    public function tournamentBreakdown(?Carbon $start, ?Carbon $end, int $perPage = 15, string $pageName = 'tournaments'): LengthAwarePaginator
    {
        $tournaments = Tournament::query()
            ->with('game:id,name')
            ->when(true, fn ($q) => $this->applyRange($q, $start, $end, 'scheduled_start_at'))
            ->orderByDesc('scheduled_start_at')
            ->paginate($perPage, ['*'], $pageName);

        $ids = $tournaments->getCollection()->pluck('id');

        if ($ids->isEmpty()) {
            return $tournaments;
        }

        $entryAgg = TournamentEntry::query()
            ->whereIn('tournament_id', $ids)
            ->whereIn('status', ['confirmed', 'refunded'])
            ->selectRaw('tournament_id, SUM(entry_fee_paid) as fees, SUM(CASE WHEN status = ? THEN entry_fee_paid ELSE 0 END) as refunds, COUNT(DISTINCT user_id) as players', ['refunded'])
            ->groupBy('tournament_id')
            ->get()
            ->keyBy('tournament_id');

        $prizeAgg = TournamentResult::query()
            ->whereIn('tournament_id', $ids)
            ->whereNull('superseded_by_id')
            ->selectRaw('tournament_id, SUM(prize_awarded) as prize')
            ->groupBy('tournament_id')
            ->get()
            ->keyBy('tournament_id');

        $tournaments->getCollection()->transform(function (Tournament $tournament) use ($entryAgg, $prizeAgg) {
            $entries = $entryAgg->get($tournament->id);
            $prize = $prizeAgg->get($tournament->id);

            $fees = $this->money($entries->fees ?? '0.00');
            $refunds = $this->money($entries->refunds ?? '0.00');
            $prizeDistributed = $this->money($prize->prize ?? '0.00');

            $tournament->setAttribute('pnl_entry_fees_collected', $fees);
            $tournament->setAttribute('pnl_refunds', $refunds);
            $tournament->setAttribute('pnl_prize_distributed', $prizeDistributed);
            $tournament->setAttribute('pnl_players', (int) ($entries->players ?? 0));
            $tournament->setAttribute('pnl_net_margin', bcsub(bcsub($fees, $prizeDistributed, 2), $refunds, 2));

            return $tournament;
        });

        return $tournaments;
    }

    /**
     * Daily-grouped series for deposits, withdrawals, tournament entry collections, tournament
     * prize payouts and the resulting net tournament margin, plus the same rolled up to weekly
     * (ISO week, Monday start) and monthly buckets — all three computed once so the page can
     * switch granularity instantly on the client without another query.
     *
     * @return array{daily: list<array<string, mixed>>, weekly: list<array<string, mixed>>, monthly: list<array<string, mixed>>}
     */
    public function chartSeries(?Carbon $start, ?Carbon $end): array
    {
        [$rangeStart, $rangeEnd] = $this->boundedChartRange($start, $end);

        if ($rangeStart === null) {
            return ['daily' => [], 'weekly' => [], 'monthly' => []];
        }

        $deposits = $this->sumByDay(DepositOrder::query()->where('status', 'success'), 'paid_at', 'amount', $rangeStart, $rangeEnd);
        $withdrawals = $this->sumByDay(WithdrawalRequest::query()->where('status', 'paid'), 'settled_at', 'amount', $rangeStart, $rangeEnd);

        // Same "settled only" rule as tournamentStats() — an in-flight tournament's collected
        // entry fees don't appear on this chart's net margin line until it has concluded.
        $tournamentIds = Tournament::query()
            ->whereBetween('scheduled_start_at', [$rangeStart, $rangeEnd])
            ->whereIn('status', ['completed', 'cancelled'])
            ->pluck('id');

        $entryFeesByTournamentDay = $this->tournamentDayMap($tournamentIds);

        $entryFees = [];
        $refunds = [];

        foreach (TournamentEntry::query()
            ->whereIn('tournament_id', $tournamentIds)
            ->whereIn('status', ['confirmed', 'refunded'])
            ->get(['tournament_id', 'entry_fee_paid', 'status']) as $entry) {
            $day = $entryFeesByTournamentDay[$entry->tournament_id] ?? null;

            if ($day === null) {
                continue;
            }

            $entryFees[$day] = bcadd($entryFees[$day] ?? '0.00', (string) $entry->entry_fee_paid, 2);

            if ($entry->status === 'refunded') {
                $refunds[$day] = bcadd($refunds[$day] ?? '0.00', (string) $entry->entry_fee_paid, 2);
            }
        }

        $prizes = [];

        foreach (TournamentResult::query()
            ->whereIn('tournament_id', $tournamentIds)
            ->whereNull('superseded_by_id')
            ->get(['tournament_id', 'prize_awarded']) as $result) {
            $day = $entryFeesByTournamentDay[$result->tournament_id] ?? null;

            if ($day === null) {
                continue;
            }

            $prizes[$day] = bcadd($prizes[$day] ?? '0.00', (string) $result->prize_awarded, 2);
        }

        $daily = [];

        for ($cursor = $rangeStart->copy()->startOfDay(); $cursor->lessThanOrEqualTo($rangeEnd); $cursor->addDay()) {
            $key = $cursor->toDateString();
            $depositAmount = $deposits[$key] ?? '0.00';
            $withdrawalAmount = $withdrawals[$key] ?? '0.00';
            $entryFeeAmount = $entryFees[$key] ?? '0.00';
            $prizeAmount = $prizes[$key] ?? '0.00';
            $refundAmount = $refunds[$key] ?? '0.00';

            $daily[] = [
                'date' => $key,
                'deposits' => $depositAmount,
                'withdrawals' => $withdrawalAmount,
                'entry_fees' => $entryFeeAmount,
                'prizes' => $prizeAmount,
                'net_tournament_margin' => bcsub(bcsub($entryFeeAmount, $prizeAmount, 2), $refundAmount, 2),
            ];
        }

        return [
            'daily' => $daily,
            'weekly' => $this->rollUp($daily, fn (Carbon $d) => $d->copy()->startOfWeek()->toDateString()),
            'monthly' => $this->rollUp($daily, fn (Carbon $d) => $d->copy()->startOfMonth()->toDateString()),
        ];
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function boundedChartRange(?Carbon $start, ?Carbon $end): array
    {
        if ($start !== null && $end !== null) {
            return [$start, $end];
        }

        $earliest = collect([
            DepositOrder::where('status', 'success')->min('paid_at'),
            WithdrawalRequest::where('status', 'paid')->min('settled_at'),
            Tournament::min('scheduled_start_at'),
        ])->filter()->map(fn ($value) => Carbon::parse($value))->min();

        if ($earliest === null) {
            return [null, null];
        }

        return [$start ?? $earliest->startOfDay(), $end ?? now()->endOfDay()];
    }

    /**
     * @return array<int, string> tournament_id => Y-m-d bucket (its own scheduled_start_at day)
     */
    private function tournamentDayMap(Collection $tournamentIds): array
    {
        return Tournament::query()
            ->whereIn('id', $tournamentIds)
            ->pluck('scheduled_start_at', 'id')
            ->map(fn ($value) => Carbon::parse($value)->toDateString())
            ->all();
    }

    /**
     * @return array<string, string> Y-m-d => decimal sum
     */
    private function sumByDay($query, string $dateColumn, string $amountColumn, Carbon $start, Carbon $end): array
    {
        return $query
            ->whereBetween($dateColumn, [$start, $end])
            ->selectRaw("DATE({$dateColumn}) as d, SUM({$amountColumn}) as total")
            ->groupBy('d')
            ->pluck('total', 'd')
            ->map(fn ($value) => $this->money($value))
            ->all();
    }

    /**
     * Normalizes any numeric aggregate (an int, a float, or a string without trailing zeros —
     * SQLite's SUM() does not preserve DECIMAL scale the way MySQL's does) to a 2-decimal
     * bcmath-safe string, so every figure this service returns has a consistent, exact scale
     * regardless of which database driver computed it.
     */
    private function money(mixed $value): string
    {
        return bcadd((string) ($value ?? '0'), '0.00', 2);
    }

    /**
     * @param  list<array<string, mixed>>  $daily
     * @return list<array<string, mixed>>
     */
    private function rollUp(array $daily, \Closure $bucketKey): array
    {
        $buckets = [];

        foreach ($daily as $row) {
            $key = $bucketKey(Carbon::parse($row['date']));
            $buckets[$key] ??= ['date' => $key, 'deposits' => '0.00', 'withdrawals' => '0.00', 'entry_fees' => '0.00', 'prizes' => '0.00', 'net_tournament_margin' => '0.00'];

            foreach (['deposits', 'withdrawals', 'entry_fees', 'prizes', 'net_tournament_margin'] as $field) {
                $buckets[$key][$field] = bcadd($buckets[$key][$field], $row[$field], 2);
            }
        }

        return array_values($buckets);
    }

    private function applyRange($query, ?Carbon $start, ?Carbon $end, string $column)
    {
        if ($start !== null) {
            $query->where($column, '>=', $start);
        }

        if ($end !== null) {
            $query->where($column, '<=', $end);
        }

        return $query;
    }
}

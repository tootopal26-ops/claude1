<?php

namespace App\Domain\Reports;

use Illuminate\Support\Carbon;

/**
 * The Admin Dashboard's eight named date filters, boundaried in Asia/Kolkata (the spec's
 * reference timezone for every dashboard figure) and returned as [start, end) UTC instants —
 * every other timestamp in the app is stored and compared in UTC, same convention as
 * LeaderboardPeriodCalculator. `end` is always exclusive.
 */
class DashboardDateRange
{
    public const string IST = 'Asia/Kolkata';

    /** @var array<string, string> */
    public const array OPTIONS = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'this_week' => 'This Week',
        'this_month' => 'This Month',
        'last_month' => 'Last Month',
        'this_year' => 'This Year',
        'lifetime' => 'Lifetime',
        'custom' => 'Custom Date Range',
    ];

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    public static function resolve(string $preset, ?string $customFrom = null, ?string $customTo = null): array
    {
        $nowIst = Carbon::now(self::IST);
        $todayIst = $nowIst->copy()->startOfDay();

        [$startIst, $endIst] = match ($preset) {
            'yesterday' => [$todayIst->copy()->subDay(), $todayIst->copy()],
            'this_week' => [$todayIst->copy()->startOfWeek(Carbon::MONDAY), $todayIst->copy()->addDay()],
            'this_month' => [$todayIst->copy()->startOfMonth(), $todayIst->copy()->addDay()],
            'last_month' => [
                $todayIst->copy()->subMonthNoOverflow()->startOfMonth(),
                $todayIst->copy()->startOfMonth(),
            ],
            'this_year' => [$todayIst->copy()->startOfYear(), $todayIst->copy()->addDay()],
            'lifetime' => [null, null],
            'custom' => self::customBounds($customFrom, $customTo),
            default => [$todayIst->copy(), $todayIst->copy()->addDay()],
        };

        return [
            $startIst?->timezone('UTC'),
            $endIst?->timezone('UTC'),
        ];
    }

    /**
     * The immediately preceding period of the same length, for a card's "vs previous period"
     * comparison. Lifetime has no natural "previous" counterpart; a custom range's previous
     * period is simply the same number of days immediately before it.
     *
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    public static function previous(string $preset, ?Carbon $start, ?Carbon $end): array
    {
        if ($preset === 'lifetime' || $start === null || $end === null) {
            return [null, null];
        }

        $length = $start->diffInSeconds($end);

        return [$start->copy()->subSeconds($length), $start->copy()];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private static function customBounds(?string $from, ?string $to): array
    {
        if ($from === null || $to === null || $from === '' || $to === '') {
            throw new \InvalidArgumentException('A custom range needs both a "from" and a "to" date.');
        }

        $startIst = Carbon::parse($from, self::IST)->startOfDay();
        $endIst = Carbon::parse($to, self::IST)->startOfDay()->addDay();

        if ($startIst->greaterThan($endIst)) {
            throw new \InvalidArgumentException('The start date must be on or before the end date.');
        }

        return [$startIst, $endIst];
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Leaderboard\EnsureLeaderboardPeriodsExistAction;
use App\Domain\Leaderboard\LeaderboardPrizeService;
use App\Http\Controllers\Controller;
use App\Http\Resources\LeaderboardBannerResource;
use App\Http\Resources\LeaderboardResource;
use App\Models\LeaderboardBanner;
use App\Models\LeaderboardPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    private const VALID_TYPES = ['daily', 'weekly', 'monthly'];

    private const TOP_N = 100;

    /**
     * The carousel at the top of the leaderboard screen for one period (daily/weekly/monthly):
     * enabled banners that have a picture, in the admin's order.
     */
    public function banners(Request $request): JsonResponse
    {
        $period = $request->query('period');
        abort_unless(in_array($period, self::VALID_TYPES, true), 422);

        $banners = LeaderboardBanner::query()->placement('leaderboard')->period($period)->visibleInApp()->with(['imageAsset', 'thumbnailAsset'])->get();

        return response()->json([
            'data' => LeaderboardBannerResource::collection($banners),
        ]);
    }

    /**
     * The Home hero carousel: enabled Home banners with a picture, in the admin's order.
     */
    public function homeBanners(): JsonResponse
    {
        $banners = LeaderboardBanner::query()->placement('home')->visibleInApp()->with(['imageAsset', 'thumbnailAsset'])->get();

        return response()->json([
            'data' => LeaderboardBannerResource::collection($banners),
        ]);
    }

    /**
     * Reads the cached rollup as of the last scheduled maintenance run
     * (every 10 minutes) — it does not recompute on every request, which
     * would be wasteful for a read this frequent.
     */
    public function show(Request $request, string $type, EnsureLeaderboardPeriodsExistAction $ensure, LeaderboardPrizeService $prizes): JsonResponse
    {
        abort_unless(in_array($type, self::VALID_TYPES, true), 404);

        $period = LeaderboardPeriod::where('type', $type)->orderByDesc('period_start')->first()
            ?? $ensure->execute()[$type];

        $topEntries = $period->entries()->with('user')->orderBy('rank')->limit(self::TOP_N)->get();

        $myEntry = $period->entries()->with('user')->where('user_id', $request->user()->id)->first();

        // A finalized period shows the prizes it froze when it closed; a live one shows what its
        // rule would pay if it closed now. Either way the figures come from the Admin's prize rules.
        $prizeTable = $period->isFinalized() && is_array($period->prize_snapshot)
            ? array_map('intval', $period->prize_snapshot)
            : $prizes->snapshotFor($type);

        return response()->json([
            'data' => new LeaderboardResource($period, $topEntries, $myEntry, $prizeTable),
        ]);
    }
}

<?php

use App\Http\Controllers\Api\AlphaUpiWebhookController;
use App\Http\Controllers\Api\LevelPlayCallbackController;
use App\Http\Controllers\Api\V1\AdsController;
use App\Http\Controllers\Api\V1\AdsEarningController;
use App\Http\Controllers\Api\V1\AppConfigController;
use App\Http\Controllers\Api\V1\AppIntroController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DailyRewardController;
use App\Http\Controllers\Api\V1\DepositController;
use App\Http\Controllers\Api\V1\DevicePushTokenController;
use App\Http\Controllers\Api\V1\GameController;
use App\Http\Controllers\Api\V1\LeaderboardController;
use App\Http\Controllers\Api\V1\LegalController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\ProfileImageController;
use App\Http\Controllers\Api\V1\RedeemController;
use App\Http\Controllers\Api\V1\ReferralController;
use App\Http\Controllers\Api\V1\SectionController;
use App\Http\Controllers\Api\V1\SessionController;
use App\Http\Controllers\Api\V1\SpinController;
use App\Http\Controllers\Api\V1\TokensController;
use App\Http\Controllers\Api\V1\TournamentController;
use App\Http\Controllers\Api\V1\WalletController;
use App\Http\Controllers\Api\V1\WithdrawalController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/alpha-upi', AlphaUpiWebhookController::class)->name('webhooks.alpha-upi')->middleware('throttle:60,1');

// LevelPlay rewarded server-to-server callback (configured in the LevelPlay dashboard).
Route::get('/ads/levelplay/callback', LevelPlayCallbackController::class)->middleware('throttle:240,1');

Route::prefix('v1')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::get('/legal/current', [LegalController::class, 'current']);
    Route::get('/app-intro', [AppIntroController::class, 'index']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);

        Route::get('/app-config', [AppConfigController::class, 'show']);

        Route::get('/ads/config', [AdsController::class, 'config']);
        Route::get('/ads/campaigns', [AdsController::class, 'campaigns']);
        Route::post('/ads/events', [AdsController::class, 'events'])->middleware('throttle:30,1');
        Route::post('/ads/claims', [AdsController::class, 'openClaim'])->middleware('throttle:20,1');
        Route::get('/ads/claims/{token}', [AdsController::class, 'showClaim'])->middleware('throttle:120,1');
        Route::post('/ads/claims/{token}/cancel', [AdsController::class, 'cancelClaim'])->middleware('throttle:30,1');
        Route::post('/ads/claims/{token}/simulate', [AdsController::class, 'simulateClaim'])->middleware('throttle:30,1');
        Route::post('/ads/withdrawals/{withdrawal}/post-success', [AdsController::class, 'withdrawalAttempt'])->middleware('throttle:30,1');

        Route::get('/daily-reward', [DailyRewardController::class, 'show']);
        Route::post('/daily-reward/dismiss', [DailyRewardController::class, 'dismiss'])->middleware('throttle:30,1');
        Route::post('/daily-reward/claim', [DailyRewardController::class, 'claim'])->middleware('throttle:10,1');

        Route::get('/ads-earning', [AdsEarningController::class, 'show']);
        Route::post('/ads-earning/preference', [AdsEarningController::class, 'preference'])->middleware('throttle:20,1');
        Route::get('/ads-earning/history', [AdsEarningController::class, 'history']);

        Route::get('/spin', [SpinController::class, 'show']);
        Route::get('/tokens', [TokensController::class, 'show']);
        Route::get('/exchange/tiers', [TokensController::class, 'tiers']);
        Route::get('/exchange/history', [TokensController::class, 'history']);

        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/legal/acceptance-status', [LegalController::class, 'acceptanceStatus']);
        Route::post('/legal/accept', [LegalController::class, 'accept']);

        Route::get('/games', [GameController::class, 'index']);

        Route::get('/tournaments', [TournamentController::class, 'index']);
        Route::get('/tournaments/{tournament}', [TournamentController::class, 'show']);
        Route::post('/tournaments/{tournament}/join', [TournamentController::class, 'join']);
        Route::get('/tournaments/{tournament}/entries', [TournamentController::class, 'entries']);
        Route::get('/tournaments/{tournament}/credentials', [TournamentController::class, 'credentials']);
        Route::get('/tournaments/{tournament}/results', [TournamentController::class, 'results']);

        Route::post('/devices/push-token', [DevicePushTokenController::class, 'store']);
        Route::delete('/devices/push-token', [DevicePushTokenController::class, 'destroy']);

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);

        Route::get('/sessions', [SessionController::class, 'index']);
        Route::delete('/sessions/{tokenId}', [SessionController::class, 'destroy']);

        Route::get('/profile/stats', [ProfileController::class, 'stats']);
        Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar']);
        Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar']);

        Route::get('/profile/images', [ProfileImageController::class, 'index']);
        Route::post('/profile/images/{image}/select', [ProfileImageController::class, 'select']);
        Route::post('/profile/images/{image}/unlock', [ProfileImageController::class, 'unlock'])->middleware('throttle:profile-image-unlock');

        Route::get('/referrals/me', [ReferralController::class, 'me']);
        Route::get('/referrals/history', [ReferralController::class, 'history']);

        Route::get('/wallet', [WalletController::class, 'show']);
        Route::get('/wallet/ledger', [WalletController::class, 'ledger']);

        Route::post('/redeem', [RedeemController::class, 'store'])->middleware(['throttle:redeem', 'section.unlocked:redeem_code']);

        Route::get('/sections', [SectionController::class, 'index']);
        Route::post('/sections/{key}/unlock', [SectionController::class, 'unlock'])->middleware('throttle:section-unlock');

        Route::get('/withdrawals', [WithdrawalController::class, 'index']);
        Route::post('/withdrawals', [WithdrawalController::class, 'store']);

        Route::get('/deposits', [DepositController::class, 'index']);
        Route::post('/deposits', [DepositController::class, 'store']);
        Route::get('/deposits/{deposit}', [DepositController::class, 'show']);

        Route::get('/banners/home', [LeaderboardController::class, 'homeBanners']);
        Route::get('/leaderboards/banners', [LeaderboardController::class, 'banners']);
        Route::get('/leaderboards/{type}', [LeaderboardController::class, 'show'])->middleware('section.unlocked:leaderboard');
    });
});

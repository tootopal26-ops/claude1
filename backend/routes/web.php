<?php

use App\Http\Controllers\AppReleaseDownloadController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Where the payment gateway sends a player after they pay (the create-order redirect_url).
// It only tells them to go back to the app: the redirect can be forged, so nothing here credits
// anything — deposits are confirmed server-side by DepositService.
Route::view('/payment/return', 'payments.return')->name('payments.return');

// The real distribution channel for the Android app — no Play Store listing exists for this
// project (see docs/mobile-release.md). Always serves whichever release Admin > App Releases
// has marked current; public and unauthenticated by design.
Route::get('/download/{platform?}', AppReleaseDownloadController::class)
    ->name('app-releases.public-download')
    ->where('platform', 'android');

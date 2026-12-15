<?php

use App\Http\Controllers\Admin\UpdateThemeModeController;
use App\Livewire\Admin\ProfileSecurity;
use App\Livewire\Admin\TournamentResults;
use App\Livewire\Results\Login as ResultsLogin;
use App\Livewire\Staff\ResultMakerDashboard;
use App\Support\RolePermissions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Result Updater portal — results.{root} (the hostname), its own session
|--------------------------------------------------------------------------
|
| Only a Result Maker-role account ever reaches these routes. The route
| NAME prefix is "result_maker." — matching RolePermissions::RESULT_MAKER,
| which is what Portal::for() returns for this role and so what
| portal_route() looks up — even though the hostname/URL says "results"
| (a shorter, friendlier label the spec itself uses). The result entry
| page itself (TournamentResults) is shared with Admin/Manager's own
| results.submit permission, but here it's additionally restricted to only
| this account's own assigned tournaments — see
| TournamentResults::assertCanAct().
*/
Route::domain(config('minimax.portal_hosts.result_maker'))
    ->name('result_maker.')
    ->group(function () {
        Route::get('/login', ResultsLogin::class)->name('login')->middleware('guest:staff');

        Route::post('/logout', function () {
            Auth::guard('staff')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            return redirect()->route('result_maker.login')->with('status', 'You have been signed out.');
        })->name('logout')->middleware('auth:staff');

        Route::middleware(['auth:staff', 'staff.security_version', 'portal:'.RolePermissions::RESULT_MAKER])->group(function () {
            Route::redirect('/', '/home');

            Route::get('/home', ResultMakerDashboard::class)
                ->name('home')
                ->middleware('permission:result_maker.dashboard');

            Route::get('/tournaments/{tournament}/results', TournamentResults::class)
                ->name('tournaments.results')
                ->middleware('permission:results.submit');

            Route::put('/appearance/mode', UpdateThemeModeController::class)->name('appearance.mode');
            Route::get('/profile/security', ProfileSecurity::class)->name('profile.security');
        });
    });

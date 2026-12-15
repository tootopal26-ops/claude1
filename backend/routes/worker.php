<?php

use App\Http\Controllers\Admin\UpdateThemeModeController;
use App\Livewire\Admin\ProfileSecurity;
use App\Livewire\Staff\WorkerDashboard;
use App\Livewire\Worker\Login as WorkerLogin;
use App\Support\RolePermissions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Worker portal — worker.{root}, its own hostname and session
|--------------------------------------------------------------------------
|
| Only a Worker-role account ever reaches these routes. The Worker
| Dashboard itself (assignment-scoped to the Worker's own games/
| tournaments — see WorkerDashboard::render()) IS this portal's entire
| page set: a Worker has no other page to go to.
*/
Route::domain(config('minimax.portal_hosts.worker'))
    ->name('worker.')
    ->group(function () {
        Route::get('/login', WorkerLogin::class)->name('login')->middleware('guest:staff');

        Route::post('/logout', function () {
            Auth::guard('staff')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            return redirect()->route('worker.login')->with('status', 'You have been signed out.');
        })->name('logout')->middleware('auth:staff');

        Route::middleware(['auth:staff', 'staff.security_version', 'portal:'.RolePermissions::WORKER])->group(function () {
            Route::redirect('/', '/home');

            Route::get('/home', WorkerDashboard::class)
                ->name('home')
                ->middleware('permission:worker.dashboard');

            Route::put('/appearance/mode', UpdateThemeModeController::class)->name('appearance.mode');
            Route::get('/profile/security', ProfileSecurity::class)->name('profile.security');
        });
    });

<?php

use App\Http\Controllers\Admin\UpdateThemeModeController;
use App\Livewire\Admin\NotificationCompose;
use App\Livewire\Admin\NotificationHistory;
use App\Livewire\Admin\ProfileSecurity;
use App\Livewire\Admin\UserList;
use App\Livewire\Admin\UserShow;
use App\Livewire\CustomerSupportPortal\Login as SupportLogin;
use App\Livewire\Staff\CustomerSupportDashboard;
use App\Support\RolePermissions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer Support portal — support.{root} (the hostname), its own session
|--------------------------------------------------------------------------
|
| Only a Customer Support-role account ever reaches these routes. The
| route NAME prefix is "customer_support." — matching
| RolePermissions::CUSTOMER_SUPPORT, which is what Portal::for() returns
| for this role and so what portal_route() looks up — even though the
| hostname/URL says "support" (a shorter, friendlier label). Wallet
| adjustments happen on the existing UserShow page via
| CustomerSupportWalletAdjustmentAction, which enforces this role's
| 25-coins-per-user-per-day add limit — see that action's own tests. Every
| action here is also recorded for the admin-only Customer Support
| Activity Logs page (routes/admin.php).
*/
Route::domain(config('minimax.portal_hosts.customer_support'))
    ->name('customer_support.')
    ->group(function () {
        Route::get('/login', SupportLogin::class)->name('login')->middleware('guest:staff');

        Route::post('/logout', function () {
            Auth::guard('staff')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            return redirect()->route('customer_support.login')->with('status', 'You have been signed out.');
        })->name('logout')->middleware('auth:staff');

        Route::middleware(['auth:staff', 'staff.security_version', 'portal:'.RolePermissions::CUSTOMER_SUPPORT])->group(function () {
            Route::redirect('/', '/home');

            Route::get('/home', CustomerSupportDashboard::class)
                ->name('home')
                ->middleware('permission:customer_support.dashboard');

            Route::get('/users', UserList::class)
                ->name('users.index')
                ->middleware('permission:users.view');

            Route::get('/users/{user}', UserShow::class)
                ->name('users.show')
                ->middleware('permission:users.view');

            Route::get('/notifications', NotificationHistory::class)
                ->name('notifications.index')
                ->middleware('permission:notifications.send');

            Route::get('/notifications/create', NotificationCompose::class)
                ->name('notifications.create')
                ->middleware('permission:notifications.send');

            Route::put('/appearance/mode', UpdateThemeModeController::class)->name('appearance.mode');
            Route::get('/profile/security', ProfileSecurity::class)->name('profile.security');
        });
    });

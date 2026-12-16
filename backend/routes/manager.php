<?php

use App\Livewire\Admin\NotificationCompose;
use App\Livewire\Admin\NotificationHistory;
use App\Livewire\Admin\ProfileSecurity;
use App\Livewire\Admin\TemplateForm;
use App\Livewire\Admin\TemplateList;
use App\Livewire\Admin\TournamentAutoCancelSettings;
use App\Livewire\Admin\TournamentCreate;
use App\Livewire\Admin\TournamentEntries;
use App\Livewire\Admin\TournamentList;
use App\Livewire\Admin\UserList;
use App\Livewire\Admin\UserShow;
use App\Livewire\Admin\WithdrawalList;
use App\Livewire\Admin\WithdrawalShow;
use App\Livewire\Manager\Login as ManagerLogin;
use App\Livewire\Staff\ManagerDashboard;
use App\Support\RolePermissions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Manager portal — manager.{root}, its own hostname and session
|--------------------------------------------------------------------------
|
| Only a Manager-role account (RolePermissions::MANAGER) ever reaches these
| routes — see EnsurePortalAccess + the permission:manager.dashboard etc.
| gate on every page. Reuses the exact same tournament/withdrawal/user/
| notification Livewire components Admin uses (one source of truth for
| money-moving logic), mounted under their own manager.* route names here
| instead of inside the Admin portal.
*/
Route::domain(config('minimax.portal_hosts.manager'))
    ->name('manager.')
    ->group(function () {
        Route::get('/login', ManagerLogin::class)->name('login')->middleware('guest:staff');

        Route::post('/logout', function () {
            Auth::guard('staff')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            return redirect()->route('manager.login')->with('status', 'You have been signed out.');
        })->name('logout')->middleware('auth:staff');

        Route::middleware(['auth:staff', 'staff.security_version', 'portal:'.RolePermissions::MANAGER])->group(function () {
            Route::redirect('/', '/home');

            // The Manager dashboard IS this portal's home — no separate
            // generic landing page is needed since every Manager account
            // has the exact same fixed permission set.
            Route::get('/home', ManagerDashboard::class)
                ->name('home')
                ->middleware('permission:manager.dashboard');

            Route::get('/profile/security', ProfileSecurity::class)->name('profile.security');

            Route::get('/tournaments', TournamentList::class)
                ->name('tournaments.index')
                ->middleware('permission:tournaments.view');

            Route::get('/tournaments/create', TournamentCreate::class)
                ->name('tournaments.create')
                ->middleware('permission:tournaments.manage');

            Route::get('/tournaments/{tournament}/edit', TournamentCreate::class)
                ->name('tournaments.edit')
                ->middleware('permission:tournaments.manage');

            Route::get('/tournaments/{tournament}/entries', TournamentEntries::class)
                ->name('tournaments.entries')
                ->middleware('permission:tournaments.view');

            Route::get('/templates', TemplateList::class)
                ->name('templates.index')
                ->middleware('permission:recurring_tournaments.manage');

            Route::get('/templates/create', TemplateForm::class)
                ->name('templates.create')
                ->middleware('permission:recurring_tournaments.manage');

            Route::get('/templates/{template}/edit', TemplateForm::class)
                ->name('templates.edit')
                ->middleware('permission:recurring_tournaments.manage');

            Route::get('/tournament-auto-cancel', TournamentAutoCancelSettings::class)
                ->name('tournament-auto-cancel.index')
                ->middleware('permission:tournaments.cancel');

            Route::get('/withdrawals', WithdrawalList::class)
                ->name('withdrawals.index')
                ->middleware('permission:withdrawals.manage');

            Route::get('/withdrawals/{withdrawal}', WithdrawalShow::class)
                ->name('withdrawals.show')
                ->middleware('permission:withdrawals.manage');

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
        });
    });

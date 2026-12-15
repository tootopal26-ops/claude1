<?php

use App\Http\Controllers\Admin\StorageAssetDownloadController;
use App\Http\Controllers\Admin\UpdateThemeModeController;
use App\Livewire\Admin\AppIntroSlideForm;
use App\Livewire\Admin\AppIntroSlideList;
use App\Livewire\Admin\AppReleaseForm;
use App\Livewire\Admin\AppReleaseList;
use App\Livewire\Admin\AuditLogViewer;
use App\Livewire\Admin\BusinessExpenseForm;
use App\Livewire\Admin\BusinessExpenseList;
use App\Livewire\Admin\CustomerSupportActivity;
use App\Livewire\Admin\CustomerSupportSettings;
use App\Livewire\Admin\DepositBonusSettings;
use App\Livewire\Admin\DepositList;
use App\Livewire\Admin\GameForm;
use App\Livewire\Admin\GameList;
use App\Livewire\Admin\Home;
use App\Livewire\Admin\LeaderboardBannerForm;
use App\Livewire\Admin\LeaderboardBannerList;
use App\Livewire\Admin\LeaderboardPrizes;
use App\Livewire\Admin\LeaderboardSettlement;
use App\Livewire\Admin\LeaderboardViewer;
use App\Livewire\Admin\LegalDocumentForm;
use App\Livewire\Admin\LegalDocumentList;
use App\Livewire\Admin\Login as AdminLogin;
use App\Livewire\Admin\NotificationCompose;
use App\Livewire\Admin\NotificationHistory;
use App\Livewire\Admin\PaymentSettings;
use App\Livewire\Admin\PlatformSettingsEditor;
use App\Livewire\Admin\PresetForm;
use App\Livewire\Admin\PresetList;
use App\Livewire\Admin\ProfileImageForm;
use App\Livewire\Admin\ProfileImageList;
use App\Livewire\Admin\ProfileSecurity;
use App\Livewire\Admin\RedeemCodes;
use App\Livewire\Admin\RedeemHistory;
use App\Livewire\Admin\Referrals\History as ReferralHistory;
use App\Livewire\Admin\Referrals\Settings as ReferralSettings;
use App\Livewire\Admin\Reports\ProfitAndLoss;
use App\Livewire\Admin\RiskAlertList;
use App\Livewire\Admin\SectionUnlockPricing;
use App\Livewire\Admin\StaffForm;
use App\Livewire\Admin\StaffList;
use App\Livewire\Admin\StaffManagement\RoleForm as StaffManagementRoleForm;
use App\Livewire\Admin\StaffManagement\RoleStaffList as StaffManagementRoleStaffList;
use App\Livewire\Admin\StaffManagement\StaffManagementOverview;
use App\Livewire\Admin\StaffSalaryRuleForm;
use App\Livewire\Admin\StaffSalaryRuleList;
use App\Livewire\Admin\StaffSalarySettlementList;
use App\Livewire\Admin\StaffSalarySettlementShow;
use App\Livewire\Admin\StorageDashboard;
use App\Livewire\Admin\TemplateForm;
use App\Livewire\Admin\TemplateList;
use App\Livewire\Admin\TournamentAutoCancelSettings;
use App\Livewire\Admin\TournamentCreate;
use App\Livewire\Admin\TournamentEntries;
use App\Livewire\Admin\TournamentList;
use App\Livewire\Admin\TournamentResults;
use App\Livewire\Admin\UserList;
use App\Livewire\Admin\UserShow;
use App\Livewire\Admin\WithdrawalList;
use App\Livewire\Admin\WithdrawalShow;
use App\Livewire\Staff\Login as StaffLogin;
use App\Support\Portal;
use App\Support\RolePermissions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin portal and the legacy Staff portal
|--------------------------------------------------------------------------
|
| admin.{root} is the Main Admin portal (super-admin accounts only) — its
| own hostname, its own session cookie, every one of the 15 Admin sections.
| The legacy Staff portal (role = null, permission-preset accounts that
| predate the four fixed staff roles) keeps its original /staff/* path on
| the app's existing host, unchanged, and shares this exact page set — see
| App\Support\Portal for why "legacy_staff" is still spelled "staff"
| everywhere a route name or URL is involved.
|
| The four role-scoped staff portals (Manager/Worker/Result Updater/
| Customer Support) are NOT here — each is its own small route file
| (routes/manager.php etc.), its own hostname, and shows only the handful
| of pages that role actually uses. See docs/portals.md.
|
*/
// Registers every shared page EXCEPT /login — the caller registers its own
// login route first (a different Livewire component per portal), then calls
// this closure for everything else.
$registerSharedAdminPages = function (string $portal): void {
    Route::post('/logout', function () use ($portal) {
        Auth::guard('staff')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route($portal.'.login')->with('status', 'You have been signed out.');
    })->name('logout')->middleware('auth:staff');

    Route::middleware(['auth:staff', 'staff.security_version', 'portal:'.$portal])->group(function () use ($portal) {
        Route::redirect('/', $portal === Portal::ADMIN ? '/home' : '/staff/home');

        // No `permission:` middleware here deliberately — every other
        // route requires a specific permission, so this is the one
        // landing page guaranteed not to 403 a staff account whose
        // preset excludes tournaments.view.
        Route::get('/home', Home::class)->name('home');

        // A personal UI preference, so — like /home — no permission is
        // needed; the portal middleware above keeps it to the account's
        // own portal.
        Route::put('/appearance/mode', UpdateThemeModeController::class)->name('appearance.mode');

        Route::get('/tournaments', TournamentList::class)
            ->name('tournaments.index')
            ->middleware('permission:tournaments.view');

        Route::get('/tournaments/create', TournamentCreate::class)
            ->name('tournaments.create')
            ->middleware('permission:tournaments.manage');

        Route::get('/tournaments/{tournament}/entries', TournamentEntries::class)
            ->name('tournaments.entries')
            ->middleware('permission:tournaments.view');

        Route::get('/tournaments/{tournament}/results', TournamentResults::class)
            ->name('tournaments.results')
            ->middleware('permission:results.submit');

        Route::get('/tournament-auto-cancel', TournamentAutoCancelSettings::class)
            ->name('tournament-auto-cancel.index')
            ->middleware('permission:tournaments.cancel');

        Route::get('/tournament-games', GameList::class)
            ->name('tournament-games.index')
            ->middleware('permission:games.manage');

        Route::get('/tournament-games/create', GameForm::class)
            ->name('tournament-games.create')
            ->middleware('permission:games.manage');

        Route::get('/tournament-games/{game}/edit', GameForm::class)
            ->name('tournament-games.edit')
            ->middleware('permission:games.manage');

        Route::get('/storage-assets/{storageAsset}/download', StorageAssetDownloadController::class)
            ->name('storage-assets.download');

        // A personal account action, like /appearance/mode above — no permission needed
        // beyond being signed in; the portal middleware keeps it to the account's own portal.
        Route::get('/profile/security', ProfileSecurity::class)->name('profile.security');

        Route::get('/app-releases', AppReleaseList::class)
            ->name('app-releases.index')
            ->middleware('permission:app_releases.manage');

        Route::get('/app-releases/create', AppReleaseForm::class)
            ->name('app-releases.create')
            ->middleware('permission:app_releases.manage');

        Route::get('/app-intro', AppIntroSlideList::class)
            ->name('app-intro.index')
            ->middleware('permission:app_intro.manage');

        Route::get('/app-intro/create', AppIntroSlideForm::class)
            ->name('app-intro.create')
            ->middleware('permission:app_intro.manage');

        Route::get('/app-intro/{slide}/edit', AppIntroSlideForm::class)
            ->name('app-intro.edit')
            ->middleware('permission:app_intro.manage');

        Route::get('/notifications', NotificationHistory::class)
            ->name('notifications.index')
            ->middleware('permission:notifications.send');

        Route::get('/notifications/create', NotificationCompose::class)
            ->name('notifications.create')
            ->middleware('permission:notifications.send');

        Route::get('/presets', PresetList::class)
            ->name('presets.index')
            ->middleware('permission:staff.manage');

        Route::get('/presets/create', PresetForm::class)
            ->name('presets.create')
            ->middleware('permission:staff.manage');

        Route::get('/presets/{preset}/edit', PresetForm::class)
            ->name('presets.edit')
            ->middleware('permission:staff.manage');

        Route::get('/staff', StaffList::class)
            ->name('staff.index')
            ->middleware('permission:staff.manage');

        Route::get('/staff/create', StaffForm::class)
            ->name('staff.create')
            ->middleware('permission:staff.manage');

        Route::get('/staff/{staffUser}/edit', StaffForm::class)
            ->name('staff.edit')
            ->middleware('permission:staff.manage');

        // --- Staff Management: ONLY where the four role-scoped account types
        // (Manager, Worker, Result Maker, Customer Support) are created and edited —
        // never where their dashboards or day-to-day work happens. Each role signs
        // in and works on its own hostname (routes/manager.php etc.), reachable only
        // from there, never from here.
        Route::get('/staff-management', StaffManagementOverview::class)
            ->name('staff-management.index')
            ->middleware('permission:staff.manage');

        Route::get('/staff-management/{role}', StaffManagementRoleStaffList::class)
            ->name('staff-management.role')
            ->middleware('permission:staff.manage')
            ->where('role', implode('|', RolePermissions::ALL_ROLES));

        Route::get('/staff-management/{role}/create', StaffManagementRoleForm::class)
            ->name('staff-management.role.create')
            ->middleware('permission:staff.manage')
            ->where('role', implode('|', RolePermissions::ALL_ROLES));

        Route::get('/staff-management/{role}/{staffUser}/edit', StaffManagementRoleForm::class)
            ->name('staff-management.role.edit')
            ->middleware('permission:staff.manage')
            ->where('role', implode('|', RolePermissions::ALL_ROLES));

        Route::get('/customer-support-activity', CustomerSupportActivity::class)
            ->name('customer-support-activity.index')
            ->middleware('permission:customer_support_activity.view');

        Route::get('/audit-logs', AuditLogViewer::class)
            ->name('audit-logs.index')
            ->middleware('permission:audit_logs.view');

        Route::get('/risk-alerts', RiskAlertList::class)
            ->name('risk-alerts.index')
            ->middleware('permission:audit_logs.view');

        Route::get('/users', UserList::class)
            ->name('users.index')
            ->middleware('permission:users.view');

        Route::get('/users/{user}', UserShow::class)
            ->name('users.show')
            ->middleware('permission:users.view');

        Route::get('/templates', TemplateList::class)
            ->name('templates.index')
            ->middleware('permission:recurring_tournaments.manage');

        Route::get('/templates/create', TemplateForm::class)
            ->name('templates.create')
            ->middleware('permission:recurring_tournaments.manage');

        Route::get('/templates/{template}/edit', TemplateForm::class)
            ->name('templates.edit')
            ->middleware('permission:recurring_tournaments.manage');

        Route::get('/withdrawals', WithdrawalList::class)
            ->name('withdrawals.index')
            ->middleware('permission:withdrawals.manage');

        Route::get('/withdrawals/{withdrawal}', WithdrawalShow::class)
            ->name('withdrawals.show')
            ->middleware('permission:withdrawals.manage');

        Route::get('/deposits', DepositList::class)
            ->name('deposits.index')
            ->middleware('permission:payments.view');

        Route::get('/reports/profit-loss', ProfitAndLoss::class)
            ->name('reports.profit-loss')
            ->middleware('permission:reports.view');

        Route::get('/business-expenses', BusinessExpenseList::class)
            ->name('business-expenses.index')
            ->middleware('permission:reports.manage');

        Route::get('/business-expenses/create', BusinessExpenseForm::class)
            ->name('business-expenses.create')
            ->middleware('permission:reports.manage');

        Route::get('/business-expenses/{expense}/edit', BusinessExpenseForm::class)
            ->name('business-expenses.edit')
            ->middleware('permission:reports.manage');

        Route::get('/redeem-codes', RedeemCodes::class)
            ->name('redeem-codes.index')
            ->middleware('permission:redeem_codes.manage');

        Route::get('/redeem-codes/history', RedeemHistory::class)
            ->name('redeem-codes.history')
            ->middleware('permission:redeem_codes.manage');

        Route::get('/referrals', ReferralSettings::class)
            ->name('referrals.index')
            ->middleware('permission:referrals.manage');

        Route::get('/referrals/history', ReferralHistory::class)
            ->name('referrals.history')
            ->middleware('permission:referrals.manage');

        Route::get('/section-unlock-pricing', SectionUnlockPricing::class)
            ->name('section-unlock-pricing.index')
            ->middleware('permission:section_unlocks.manage');

        Route::get('/profile-images', ProfileImageList::class)
            ->name('profile-images.index')
            ->middleware('permission:profile_images.manage');

        Route::get('/profile-images/create', ProfileImageForm::class)
            ->name('profile-images.create')
            ->middleware('permission:profile_images.manage');

        Route::get('/profile-images/{image}/edit', ProfileImageForm::class)
            ->name('profile-images.edit')
            ->middleware('permission:profile_images.manage');

        Route::get('/payment-settings', PaymentSettings::class)
            ->name('payment-settings')
            ->middleware('permission:payments.manage');

        Route::get('/deposit-bonus', DepositBonusSettings::class)
            ->name('deposit-bonus.index')
            ->middleware('permission:deposit_bonus.manage');

        Route::get('/leaderboards', LeaderboardViewer::class)
            ->name('leaderboards.index')
            ->middleware('permission:leaderboards.manage');

        Route::get('/leaderboards/prizes', LeaderboardPrizes::class)
            ->name('leaderboards.prizes')
            ->middleware('permission:leaderboards.manage');

        Route::get('/leaderboards/settlement', LeaderboardSettlement::class)
            ->name('leaderboards.settlement')
            ->middleware('permission:leaderboards.manage');

        Route::get('/leaderboards/banners', LeaderboardBannerList::class)
            ->name('leaderboards.banners.index')
            ->middleware('permission:leaderboards.manage');

        Route::get('/leaderboards/banners/create', LeaderboardBannerForm::class)
            ->name('leaderboards.banners.create')
            ->middleware('permission:leaderboards.manage');

        Route::get('/leaderboards/banners/{banner}/edit', LeaderboardBannerForm::class)
            ->name('leaderboards.banners.edit')
            ->middleware('permission:leaderboards.manage');

        Route::get('/home-banners', LeaderboardBannerList::class)
            ->name('home-banners.index')
            ->defaults('placement', 'home')
            ->middleware('permission:games.manage');

        Route::get('/home-banners/create', LeaderboardBannerForm::class)
            ->name('home-banners.create')
            ->defaults('placement', 'home')
            ->middleware('permission:games.manage');

        Route::get('/home-banners/{banner}/edit', LeaderboardBannerForm::class)
            ->name('home-banners.edit')
            ->defaults('placement', 'home')
            ->middleware('permission:games.manage');

        Route::get('/staff-salary/rules', StaffSalaryRuleList::class)
            ->name('staff-salary.rules.index')
            ->middleware('permission:salary.manage');

        Route::get('/staff-salary/rules/create', StaffSalaryRuleForm::class)
            ->name('staff-salary.rules.create')
            ->middleware('permission:salary.manage');

        Route::get('/staff-salary/rules/{rule}/edit', StaffSalaryRuleForm::class)
            ->name('staff-salary.rules.edit')
            ->middleware('permission:salary.manage');

        Route::get('/staff-salary/settlements', StaffSalarySettlementList::class)
            ->name('staff-salary.settlements.index')
            ->middleware('permission:salary.view');

        Route::get('/staff-salary/settlements/{settlement}', StaffSalarySettlementShow::class)
            ->name('staff-salary.settlements.show')
            ->middleware('permission:salary.view');

        Route::get('/storage', StorageDashboard::class)
            ->name('storage.index')
            ->middleware('permission:storage.view');

        Route::get('/legal', LegalDocumentList::class)
            ->name('legal.index')
            ->middleware('permission:legal.manage');

        Route::get('/legal/create', LegalDocumentForm::class)
            ->name('legal.create')
            ->middleware('permission:legal.manage');

        Route::get('/settings', PlatformSettingsEditor::class)
            ->name('settings.index')
            ->middleware('permission:settings.manage');

        Route::get('/customer-support', CustomerSupportSettings::class)
            ->name('customer-support')
            ->middleware('permission:settings.manage');
    });
};

// Admin: its own hostname, no path prefix.
Route::domain(config('minimax.portal_hosts.admin'))
    ->name('admin.')
    ->group(function () use ($registerSharedAdminPages) {
        Route::get('/login', AdminLogin::class)->name('login')->middleware('guest:staff');
        $registerSharedAdminPages(Portal::ADMIN);
    });

// Legacy Staff: unchanged — same host as the API/app (APP_URL), same /staff/*
// path it has always had, so no existing bookmark or integration breaks.
Route::domain(config('minimax.portal_hosts.staff'))
    ->prefix('staff')
    ->name('staff.')
    ->group(function () use ($registerSharedAdminPages) {
        Route::get('/login', StaffLogin::class)->name('login')->middleware('guest:staff');
        $registerSharedAdminPages(Portal::LEGACY_STAFF);
    });

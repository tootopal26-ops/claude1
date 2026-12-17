<?php

namespace App\View;

use App\Models\StaffUser;
use App\Support\Portal;

/**
 * The navigation catalog for the Admin portal and the custom-permission
 * Staff portal only — the four role-scoped staff portals (Manager/Worker/
 * Result Updater/Customer Support) each have their own small, independent
 * navigation instead (see e.g. App\View\ManagerNavigation), not a filtered
 * view of this one, since each shows only the handful of tools its role
 * actually has.
 *
 * The catalog is written with the Admin portal's route names (admin.*);
 * forUser() re-targets every route and active-pattern to the account's own
 * portal (admin.* or staff.*, the custom-permission portal). Filtering by
 * permission here only decides what is *shown*. Every route still carries
 * its own `portal:` and `permission:` middleware, which remain the
 * authority.
 */
class AdminNavigation
{
    /**
     * @return list<array{label: string, items: list<array{label: string, route: string, icon: string, permission: ?string, active: list<string>, description: string}>}>
     */
    public static function catalog(): array
    {
        return [
            [
                'label' => 'Overview',
                'items' => [
                    ['label' => 'Dashboard', 'route' => 'admin.home', 'icon' => 'dashboard', 'permission' => null, 'active' => ['admin.home'], 'description' => 'Your workspace at a glance.'],
                ],
            ],
            [
                'label' => 'Tournament Operations',
                'items' => [
                    ['label' => 'Tournaments', 'route' => 'admin.tournaments.index', 'icon' => 'tournaments', 'permission' => 'tournaments.view', 'active' => ['admin.tournaments.*'], 'description' => 'Schedule tournaments, manage entries and publish results.'],
                    ['label' => 'Tournament Games', 'route' => 'admin.tournament-games.index', 'icon' => 'esports-games', 'permission' => 'games.manage', 'active' => ['admin.tournament-games.*'], 'description' => 'The game cards on the app home screen.'],
                    ['label' => 'Home Banners', 'route' => 'admin.home-banners.index', 'icon' => 'images', 'permission' => 'games.manage', 'active' => ['admin.home-banners.*'], 'description' => 'The 16:9 hero carousel at the top of the app home screen.'],
                    ['label' => 'Recurring Templates', 'route' => 'admin.templates.index', 'icon' => 'calendar', 'permission' => 'recurring_tournaments.manage', 'active' => ['admin.templates.*'], 'description' => 'Generate tournaments automatically on a schedule.'],
                    ['label' => 'Auto-Cancellation', 'route' => 'admin.tournament-auto-cancel.index', 'icon' => 'tournaments', 'permission' => 'tournaments.cancel', 'active' => ['admin.tournament-auto-cancel.*'], 'description' => 'Missing-credentials cancellation, refunds and history retention — every game.'],
                ],
            ],
            [
                'label' => 'Users & Finance',
                'items' => [
                    ['label' => 'Players', 'route' => 'admin.users.index', 'icon' => 'users', 'permission' => 'users.view', 'active' => ['admin.users.*'], 'description' => 'Look up players, wallets and account status.'],
                    ['label' => 'Deposits', 'route' => 'admin.deposits.index', 'icon' => 'deposit', 'permission' => 'payments.view', 'active' => ['admin.deposits.*'], 'description' => 'Review incoming payment orders.'],
                    ['label' => 'Profit & Loss', 'route' => 'admin.reports.profit-loss', 'icon' => 'chart-combo', 'permission' => 'reports.view', 'active' => ['admin.reports.profit-loss'], 'description' => 'Deposit, withdrawal and tournament financials in one place.'],
                    ['label' => 'Business Expenses', 'route' => 'admin.business-expenses.index', 'icon' => 'wallet', 'permission' => 'reports.manage', 'active' => ['admin.business-expenses.*'], 'description' => 'Record real operating costs — the only figure Net Profit ever subtracts.'],
                    ['label' => 'Redeem Codes', 'route' => 'admin.redeem-codes.index', 'icon' => 'ticket', 'permission' => 'redeem_codes.manage', 'active' => ['admin.redeem-codes.*'], 'description' => 'Reward codes players can redeem for coins.'],
                    ['label' => 'Referral Management', 'route' => 'admin.referrals.index', 'icon' => 'user-plus', 'permission' => 'referrals.manage', 'active' => ['admin.referrals.*'], 'description' => 'Referral rewards, eligibility rules and history.'],
                    ['label' => 'Section Unlock Pricing', 'route' => 'admin.section-unlock-pricing.index', 'icon' => 'unlock', 'permission' => 'section_unlocks.manage', 'active' => ['admin.section-unlock-pricing.*'], 'description' => 'Coin prices for locked app sections.'],
                    ['label' => 'Profile Pictures', 'route' => 'admin.profile-images.index', 'icon' => 'image', 'permission' => 'profile_images.manage', 'active' => ['admin.profile-images.*'], 'description' => 'The gallery of pictures players can pick or buy for their avatar.'],
                    ['label' => 'Withdrawals', 'route' => 'admin.withdrawals.index', 'icon' => 'withdrawal', 'permission' => 'withdrawals.manage', 'active' => ['admin.withdrawals.*'], 'description' => 'Approve, process and settle payout requests.'],
                    ['label' => 'Leaderboard Management', 'route' => 'admin.leaderboards.index', 'icon' => 'leaderboard', 'permission' => 'leaderboards.manage', 'active' => ['admin.leaderboards.*'], 'description' => 'Rankings, prize rules, payout settlement and banners.'],
                    ['label' => 'Payment Settings', 'route' => 'admin.payment-settings', 'icon' => 'credit-card', 'permission' => 'payments.manage', 'active' => ['admin.payment-settings'], 'description' => 'Payment gateway configuration.'],
                    ['label' => 'Deposit Bonus Management', 'route' => 'admin.deposit-bonus.index', 'icon' => 'deposit', 'permission' => 'deposit_bonus.manage', 'active' => ['admin.deposit-bonus.*'], 'description' => 'First-deposit bonus coins, eligibility rules and award history.'],
                ],
            ],
            [
                'label' => 'Team Management',
                'items' => [
                    ['label' => 'Custom Admin Accounts', 'route' => 'admin.staff.index', 'icon' => 'user', 'permission' => 'staff.manage', 'active' => ['admin.staff.*'], 'description' => 'Admin assistants with a custom, hand-picked subset of admin sections — for access that does not fit one of the four fixed staff roles.'],
                    ['label' => 'Staff Management', 'route' => 'admin.staff-management.index', 'icon' => 'shield-user', 'permission' => 'staff.manage', 'active' => ['admin.staff-management.*'], 'description' => 'Create and manage Manager, Worker, Result Updater and Customer Support accounts — each signs in on its own portal, never here.'],
                    ['label' => 'Permission Presets', 'route' => 'admin.presets.index', 'icon' => 'presets', 'permission' => 'staff.manage', 'active' => ['admin.presets.*'], 'description' => 'Reusable permission bundles assigned to Custom Admin Accounts.'],
                    ['label' => 'Salary Settlements', 'route' => 'admin.staff-salary.settlements.index', 'icon' => 'salary', 'permission' => 'salary.view', 'active' => ['admin.staff-salary.settlements.*'], 'description' => 'Weekly staff payouts.'],
                    ['label' => 'Salary Rules', 'route' => 'admin.staff-salary.rules.index', 'icon' => 'presets', 'permission' => 'salary.manage', 'active' => ['admin.staff-salary.rules.*'], 'description' => 'Per-action pay rates.'],
                    ['label' => 'Customer Support Activity', 'route' => 'admin.customer-support-activity.index', 'icon' => 'audit', 'permission' => 'customer_support_activity.view', 'active' => ['admin.customer-support-activity.*'], 'description' => 'Every wallet adjustment and notification sent by Customer Support staff.'],
                ],
            ],
            [
                'label' => 'Communication',
                'items' => [
                    ['label' => 'Notifications', 'route' => 'admin.notifications.index', 'icon' => 'notifications', 'permission' => 'notifications.send', 'active' => ['admin.notifications.*'], 'description' => 'Send and review player notifications.'],
                    ['label' => 'Customer Support', 'route' => 'admin.customer-support', 'icon' => 'headset', 'permission' => 'settings.manage', 'active' => ['admin.customer-support'], 'description' => 'The support link the app opens from Profile.'],
                ],
            ],
            [
                'label' => 'System',
                'items' => [
                    ['label' => 'App Releases', 'route' => 'admin.app-releases.index', 'icon' => 'download', 'permission' => 'app_releases.manage', 'active' => ['admin.app-releases.*'], 'description' => 'Upload Android builds and choose which one players download.'],
                    ['label' => 'App Intro', 'route' => 'admin.app-intro.index', 'icon' => 'smartphone', 'permission' => 'app_intro.manage', 'active' => ['admin.app-intro.*'], 'description' => 'The onboarding carousel shown before sign-in.'],
                    ['label' => 'Storage', 'route' => 'admin.storage.index', 'icon' => 'storage', 'permission' => 'storage.view', 'active' => ['admin.storage.*'], 'description' => 'File storage usage and retention.'],
                    ['label' => 'Audit Log', 'route' => 'admin.audit-logs.index', 'icon' => 'audit', 'permission' => 'audit_logs.view', 'active' => ['admin.audit-logs.*'], 'description' => 'A record of every administrative action.'],
                    ['label' => 'Risk Alerts', 'route' => 'admin.risk-alerts.index', 'icon' => 'alert', 'permission' => 'audit_logs.view', 'active' => ['admin.risk-alerts.*'], 'description' => 'Flagged activity awaiting review.'],
                    ['label' => 'Legal', 'route' => 'admin.legal.index', 'icon' => 'shield', 'permission' => 'legal.manage', 'active' => ['admin.legal.*'], 'description' => 'Terms and policy documents.'],
                    ['label' => 'Settings', 'route' => 'admin.settings.index', 'icon' => 'settings', 'permission' => 'settings.manage', 'active' => ['admin.settings.*'], 'description' => 'Platform-wide configuration.'],
                ],
            ],
        ];
    }

    /**
     * The catalog reduced to what this account may open; groups left empty
     * are dropped.
     *
     * @return list<array{label: string, items: list<array{label: string, route: string, icon: string, permission: ?string, active: list<string>, description: string}>}>
     */
    public static function forUser(StaffUser $user): array
    {
        $portal = Portal::for($user);
        $groups = [];

        foreach (self::catalog() as $group) {
            $items = [];

            foreach ($group['items'] as $item) {
                if ($item['permission'] !== null && ! $user->hasPermission($item['permission'])) {
                    continue;
                }

                $item['route'] = self::forPortal($item['route'], $portal);
                $item['active'] = array_map(fn (string $pattern) => self::forPortal($pattern, $portal), $item['active']);
                $items[] = $item;
            }

            if ($items !== []) {
                $groups[] = ['label' => $group['label'], 'items' => $items];
            }
        }

        return $groups;
    }

    private static function forPortal(string $routeName, string $portal): string
    {
        return $portal.substr($routeName, strlen(Portal::ADMIN));
    }

    /**
     * The group and item whose route patterns match the current request, for
     * the header's context line.
     *
     * @param  list<array{label: string, items: list<array{label: string, route: string, icon: string, permission: ?string, active: list<string>, description: string}>}>  $groups
     * @return array{group: string, item: string}|null
     */
    public static function current(array $groups): ?array
    {
        foreach ($groups as $group) {
            foreach ($group['items'] as $item) {
                if (request()->routeIs(...$item['active'])) {
                    return ['group' => $group['label'], 'item' => $item['label']];
                }
            }
        }

        return null;
    }

    /**
     * Super-admins work in the Admin Console; a custom-permission (role =
     * null) account works in the Staff Portal. A role-scoped account never
     * reaches this — it renders its own portal's layout instead.
     */
    public static function portalLabel(StaffUser $user): string
    {
        return $user->is_super_admin ? 'Admin Console' : 'Staff Portal';
    }

    public static function roleLabel(StaffUser $user): string
    {
        if ($user->is_super_admin) {
            return 'Super admin';
        }

        return $user->permissionPreset?->name ?? 'No permission preset';
    }
}

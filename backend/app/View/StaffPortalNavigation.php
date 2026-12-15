<?php

namespace App\View;

/**
 * The navigation for each of the four role-scoped staff portals
 * (Manager/Worker/Result Updater/Customer Support) — each a short, fixed
 * list matching exactly the handful of routes that portal's own
 * routes/*.php file registers, not a filtered view of AdminNavigation's
 * full catalog (a role-scoped account's permission set doesn't line up
 * 1:1 with which routes exist on its own hostname, so reusing that
 * filtered catalog here would link to routes that don't exist on this
 * portal). No `permission` key is needed: every item here is already
 * gated by `portal:` to this one role, so there is nothing left to filter.
 */
class StaffPortalNavigation
{
    /**
     * @return list<array{label: string, items: list<array{label: string, route: string, icon: string, permission: null, active: list<string>, description: string}>}>
     */
    public static function manager(): array
    {
        return [
            [
                'label' => 'Overview',
                'items' => [
                    self::item('Dashboard', 'manager.home', 'dashboard', ['manager.home'], 'Your workspace at a glance.'),
                ],
            ],
            [
                'label' => 'Tournaments',
                'items' => [
                    self::item('Tournaments', 'manager.tournaments.index', 'tournaments', ['manager.tournaments.*'], 'Schedule tournaments and manage entries, per game.'),
                    self::item('Recurring Templates', 'manager.templates.index', 'calendar', ['manager.templates.*'], 'Automatic daily tournament creation, per game.'),
                    self::item('Auto-Cancellation', 'manager.tournament-auto-cancel.index', 'tournaments', ['manager.tournament-auto-cancel.*'], 'Missing-credentials cancellation and refunds, per game.'),
                ],
            ],
            [
                'label' => 'Users & Finance',
                'items' => [
                    self::item('Players', 'manager.users.index', 'users', ['manager.users.*'], 'Look up players, wallets and account status.'),
                    self::item('Withdrawals', 'manager.withdrawals.index', 'withdrawal', ['manager.withdrawals.*'], 'Approve, process and settle payout requests.'),
                ],
            ],
            [
                'label' => 'Communication',
                'items' => [
                    self::item('Notifications', 'manager.notifications.index', 'notifications', ['manager.notifications.*'], 'Send and review player notifications.'),
                ],
            ],
        ];
    }

    /**
     * @return list<array{label: string, items: list<array{label: string, route: string, icon: string, permission: null, active: list<string>, description: string}>}>
     */
    public static function worker(): array
    {
        return [
            [
                'label' => 'Overview',
                'items' => [
                    self::item('Dashboard', 'worker.home', 'dashboard', ['worker.home'], 'Your assigned tournaments.'),
                ],
            ],
        ];
    }

    /**
     * @return list<array{label: string, items: list<array{label: string, route: string, icon: string, permission: null, active: list<string>, description: string}>}>
     */
    public static function resultMaker(): array
    {
        return [
            [
                'label' => 'Overview',
                'items' => [
                    self::item('Dashboard', 'result_maker.home', 'dashboard', ['result_maker.home'], 'Your assigned tournaments.'),
                ],
            ],
        ];
    }

    /**
     * @return list<array{label: string, items: list<array{label: string, route: string, icon: string, permission: null, active: list<string>, description: string}>}>
     */
    public static function customerSupport(): array
    {
        return [
            [
                'label' => 'Overview',
                'items' => [
                    self::item('Dashboard', 'customer_support.home', 'dashboard', ['customer_support.home'], 'Your activity and salary.'),
                ],
            ],
            [
                'label' => 'Users & Communication',
                'items' => [
                    self::item('Players', 'customer_support.users.index', 'users', ['customer_support.users.*'], 'Search players and adjust wallets.'),
                    self::item('Notifications', 'customer_support.notifications.index', 'notifications', ['customer_support.notifications.*'], 'Send and review player notifications.'),
                ],
            ],
        ];
    }

    /**
     * @param  list<string>  $active
     * @return array{label: string, route: string, icon: string, permission: null, active: list<string>, description: string}
     */
    private static function item(string $label, string $route, string $icon, array $active, string $description): array
    {
        return ['label' => $label, 'route' => $route, 'icon' => $icon, 'permission' => null, 'active' => $active, 'description' => $description];
    }
}

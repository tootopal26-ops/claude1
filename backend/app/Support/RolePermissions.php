<?php

namespace App\Support;

/**
 * The fixed, hardcoded permission set for each of the four Staff Management roles (see
 * StaffUser::$role). Not stored anywhere and not editable through the permission-preset UI —
 * a role-scoped account's capabilities are exactly this list, always, so a staff member can
 * never be widened into unrestricted admin access by a preset change, and an admin changing
 * what a role can do means changing this file (a deliberate code change), not a database edit.
 *
 * Existing permission keys (users.view, tournaments.manage, games.manage,
 * recurring_tournaments.manage, withdrawals.manage, notifications.send, wallet.manage) are
 * reused exactly where they already gate the real page that role needs — Manager's tournament
 * and withdrawal management, Customer Support's wallet adjustment — so those existing,
 * already-tested pages work for a role-scoped account with no changes of their own. Each
 * role's *.dashboard key is the one gate for everything genuinely new this role needs (its own
 * dashboard and every page reachable only from it); nothing else plausibly needs partial access
 * to a role-exclusive page, so one key per role is deliberately all there is.
 */
class RolePermissions
{
    public const string MANAGER = 'manager';

    public const string WORKER = 'worker';

    public const string RESULT_MAKER = 'result_maker';

    public const string CUSTOMER_SUPPORT = 'customer_support';

    /** @var list<string> */
    public const array ALL_ROLES = [self::MANAGER, self::WORKER, self::RESULT_MAKER, self::CUSTOMER_SUPPORT];

    /** @var array<string, string> */
    public const array LABELS = [
        self::MANAGER => 'Manager',
        self::WORKER => 'Worker',
        self::RESULT_MAKER => 'Result Maker',
        self::CUSTOMER_SUPPORT => 'Customer Support',
    ];

    /**
     * @var array<string, list<string>>
     */
    private const array PERMISSIONS = [
        self::MANAGER => [
            'users.view', 'tournaments.view', 'tournaments.manage', 'games.manage',
            'recurring_tournaments.manage', 'withdrawals.manage', 'notifications.send',
            'manager.dashboard',
        ],
        self::WORKER => [
            'worker.dashboard',
        ],
        self::RESULT_MAKER => [
            // results.submit is the existing permission TournamentResults checks; a Result
            // Maker-role account is then further restricted there to its own assigned
            // tournaments (see TournamentResults::assertCanAct()).
            'results.submit', 'result_maker.dashboard',
        ],
        self::CUSTOMER_SUPPORT => [
            'users.view', 'wallet.manage', 'notifications.send',
            'customer_support.dashboard',
        ],
    ];

    /**
     * @return list<string>
     */
    public static function for(?string $role): array
    {
        return self::PERMISSIONS[$role] ?? [];
    }

    public static function isValidRole(?string $role): bool
    {
        return $role === null || in_array($role, self::ALL_ROLES, true);
    }

    public static function label(string $role): string
    {
        return self::LABELS[$role] ?? $role;
    }
}

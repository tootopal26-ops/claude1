<?php

namespace App\Support;

use App\Models\StaffUser;
use Illuminate\Http\Request;

/**
 * Mini Max has six web portals, each a genuinely separate hostname (not a
 * URL path) with its own session cookie, sharing one Laravel app, one
 * `staff` guard and one financial-logic codebase so wallet/tournament/
 * payment rules can never drift between portals — see the root README's
 * "Why one Laravel app" for the reasoning.
 *
 * | Portal            | Who                                     |
 * |-------------------|------------------------------------------|
 * | admin             | is_super_admin = true                     |
 * | manager           | role = manager (RolePermissions)          |
 * | worker            | role = worker                             |
 * | result_maker      | role = result_maker                       |
 * | customer_support  | role = customer_support                   |
 * | staff (legacy)    | role = null, is_super_admin = false        |
 *                        (a pre-existing permission-preset account that
 *                        predates the four fixed roles — see
 *                        StaffUser::hasPermission(). Keeps the value
 *                        "staff" rather than something new so every
 *                        existing staff.* route name, test and link
 *                        keeps working unchanged; LEGACY_STAFF is just
 *                        this class's name for that same portal.)
 *
 * Each portal's routes live in their own routes/*.php file, constrained to
 * their own hostname via Route::domain(config('minimax.portal_hosts.'.$portal))
 * — see bootstrap/app.php. EnsurePortalAccess enforces the boundary on the
 * server; this class only answers "which portal is this account/request
 * for?" so links, redirects and login pages point at the right host.
 */
final class Portal
{
    public const ADMIN = 'admin';

    public const LEGACY_STAFF = 'staff';

    /**
     * Every portal key, admin and legacy_staff included — the full set
     * EnsurePortalAccess and route registration may bind to.
     *
     * @return list<string>
     */
    public static function all(): array
    {
        return [self::ADMIN, ...RolePermissions::ALL_ROLES, self::LEGACY_STAFF];
    }

    public static function for(?StaffUser $user): ?string
    {
        if ($user === null) {
            return null;
        }

        if ($user->is_super_admin) {
            return self::ADMIN;
        }

        return $user->role ?? self::LEGACY_STAFF;
    }

    /**
     * The signed-in account's portal; for guests (login and error pages), the
     * portal the request is addressed to.
     */
    public static function current(): string
    {
        return self::for(auth('staff')->user()) ?? self::fromRequest();
    }

    /**
     * Which portal a request is addressed to, by Host header — not by path
     * or route name, since every portal now has its own hostname. Falls
     * back to legacy_staff for an unrecognized host (e.g. local development
     * before every subdomain is configured) rather than guessing Admin.
     */
    public static function fromRequest(?Request $request = null): string
    {
        $request ??= request();
        $host = $request->getHost();

        foreach (self::all() as $portal) {
            if (self::hostFor($portal) === $host) {
                return $portal;
            }
        }

        // Livewire's update endpoint is always same-host as the page that
        // issued it, so the Host header above already resolves it directly —
        // this referrer fallback only matters for a host that matches none
        // of the configured portals, which "chooses" the request can't make
        // correctly anyway; legacy_staff is the most conservative guess
        // (the least-privileged portal) rather than defaulting to Admin.
        return self::LEGACY_STAFF;
    }

    public static function isPortal(string $portal): bool
    {
        return in_array($portal, self::all(), true);
    }

    public static function hostFor(string $portal): ?string
    {
        return config("minimax.portal_hosts.{$portal}");
    }

    /**
     * The full route name of a page ("tournaments.index") in a portal
     * (defaults to the current one).
     */
    public static function routeName(string $page, ?string $portal = null): string
    {
        return ($portal ?? self::current()).'.'.$page;
    }

    /**
     * @param  array<string, mixed>|mixed  $parameters
     */
    public static function route(string $page, mixed $parameters = [], bool $absolute = true, ?string $portal = null): string
    {
        return route(self::routeName($page, $portal), $parameters, $absolute);
    }

    public static function loginRouteName(string $portal): string
    {
        return self::routeName('login', $portal);
    }

    public static function homeUrl(?string $portal = null): string
    {
        return self::route('home', portal: $portal);
    }

    public static function loginUrl(?string $portal = null): string
    {
        return self::route('login', portal: $portal);
    }

    public static function label(string $portal): string
    {
        return match ($portal) {
            self::ADMIN => 'Admin portal',
            self::LEGACY_STAFF => 'Staff portal',
            default => RolePermissions::isValidRole($portal) ? RolePermissions::label($portal).' portal' : ucfirst($portal).' portal',
        };
    }

    /**
     * A same-host path safe to send a user to after sign-in, or null. Since
     * every portal is now its own fixed hostname (Portal::hostFor($portal)),
     * "safe" means "the exact host this portal is configured for" — not
     * whatever host happened to serve the current request — rejecting any
     * other host or scheme, path traversal/backslash tricks, and the
     * login/logout endpoints themselves. $request is only consulted for the
     * port (so a local dev port like :8000 round-trips correctly); pass one
     * explicitly in tests, since the ambient request() may not even be on
     * this portal's host (e.g. a CLI/queued context).
     */
    public static function safeIntendedUrl(?string $url, string $portal, ?Request $request = null): ?string
    {
        if ($url === null || $url === '' || str_contains($url, '\\') || preg_match('/[\x00-\x1f]/', $url)) {
            return null;
        }

        $request ??= request();
        $parts = parse_url($url);

        if ($parts === false) {
            return null;
        }

        $expectedHost = self::hostFor($portal);

        if (isset($parts['scheme']) || isset($parts['host']) || isset($parts['port']) || isset($parts['user'])) {
            if (($parts['host'] ?? null) !== $expectedHost || ! in_array($parts['scheme'] ?? '', ['http', 'https'], true)) {
                return null;
            }

            if (isset($parts['port']) && (int) $parts['port'] !== $request->getPort()) {
                return null;
            }
        }

        $path = $parts['path'] ?? '/';

        if (str_contains($path, '..') || str_starts_with($path, '//')) {
            return null;
        }

        if (preg_match('#^/(login|logout)(/|$)#', $path)) {
            return null;
        }

        return $path.(isset($parts['query']) ? '?'.$parts['query'] : '');
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Models\StaffUser;
use App\Support\Portal;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The hard boundary between all six portals (Admin, the four role-scoped
 * staff portals, and legacy_staff) — see App\Support\Portal. A super-admin
 * account belongs to the admin portal, a Manager-role account only to the
 * manager portal, and so on; a signed-in account addressing any other
 * portal's hostname is refused here, server-side, whatever the navigation
 * happens to show. Runs after `auth:staff` and before the per-page
 * `permission:` gate, and is applied to Livewire updates too (see
 * AppServiceProvider), so a stale page can't be driven across the boundary.
 */
class EnsurePortalAccess
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $portal): Response
    {
        /** @var StaffUser|null $staff */
        $staff = auth('staff')->user();

        if (! $staff || ! $staff->is_active) {
            abort(403, 'This account is not authorized to access this resource.');
        }

        $own = Portal::for($staff);

        if ($own !== $portal) {
            AuditLog::record('portal.access_denied', $staff, null, [
                'attempted_portal' => $portal,
                'own_portal' => $own,
                'path' => $request->path(),
            ], $request->ip());

            abort(403, 'This area is reserved for the '.Portal::label($portal).'. Your account works in the '.Portal::label($own).'.');
        }

        return $next($request);
    }
}

# The six portals

Mini Max has six web portals served by one Laravel app. Five of them are
genuinely separate hostnames — a different domain, a different session
cookie, a different sign-in page, a different navigation — not a URL path
convention; the sixth (legacy Staff) keeps its original path for backward
compatibility. The server never lets an account cross from one portal to
another.

| Portal | Hostname | Who | Route name prefix |
|---|---|---|---|
| Main Admin | `admin.{root}` | `is_super_admin = true` | `admin.*` |
| Manager | `manager.{root}` | `role = manager` | `manager.*` |
| Worker | `worker.{root}` | `role = worker` | `worker.*` |
| Result Updater | `results.{root}` | `role = result_maker` | `result_maker.*` |
| Customer Support | `support.{root}` | `role = customer_support` | `customer_support.*` |
| Staff (legacy) | same host as the API (`APP_URL`), path `/staff/*` | `role = null`, not super-admin | `staff.*` |

`{root}` is `PORTAL_ROOT_DOMAIN` in `.env` (defaults to the apex of `APP_URL`
— see `config/minimax.php`). In production this should be set explicitly,
since `APP_URL` there points at the existing API host (`ai.minimaxwork.site`),
not the new portals' apex (`minimaxwork.site`).

The legacy Staff portal exists only for pre-existing permission-preset
accounts that predate the four fixed roles (`role` column is null) — the
same accounts and page set the old two-portal (Admin/Staff) design served.
Nothing new is ever created there; new staff accounts always get one of the
four fixed roles and their own hostname (Admin → Staff Management).

## Why one Laravel app, not six

Every money-moving operation (wallet credit/debit, result publication,
withdrawal payout) lives in exactly one `app/Domain/*` action class, shared
by the API and every portal. Splitting the portals into separate
applications would either duplicate that logic — unacceptable where money is
involved — or add an internal HTTP hop per action for no real isolation
benefit. Real hostname separation (below) gets every practical and
security property a separate app would, without that cost.

## How the boundary works

1. **Sign-in is portal-specific** (`App\Livewire\Concerns\SignsInToPortal`,
   used by six separate Login components — `App\Livewire\Admin\Login`,
   `App\Livewire\Staff\Login`, `App\Livewire\Manager\Login`,
   `App\Livewire\Worker\Login`, `App\Livewire\Results\Login`,
   `App\Livewire\CustomerSupportPortal\Login`). Each only ever opens a
   session for its own portal's accounts; an account typed into the wrong
   portal's login fails exactly like a wrong password, with the same
   generic failure message either way.
2. **Every authenticated page runs `portal:<name>`**
   (`App\Http\Middleware\EnsurePortalAccess`, registered as the `portal`
   alias) ahead of the per-page `permission:` check. `App\Support\Portal`
   is the single source of truth for which hostname belongs to which
   portal, and for which portal a signed-in account (`Portal::for()`) or an
   incoming request (`Portal::fromRequest()`, by Host header) belongs to. A
   signed-in account that addresses another portal's hostname gets a 403
   page that points it back to its own dashboard, and the attempt is
   recorded in the audit log as `portal.access_denied`. The middleware is
   also registered as persistent for Livewire, so it is re-applied to
   `/livewire/update` calls from a page that is already open.
3. **Each portal exposes only its own pages** — not a mirrored full page
   set. Main Admin has all 15 sections (`routes/admin.php`); the legacy
   Staff portal shares that exact set (same file, registered a second time
   under its own hostname/prefix); each of the four role-scoped portals has
   its own short `routes/*.php` file with only the handful of pages that
   role needs (`routes/manager.php`, `routes/worker.php`,
   `routes/results.php`, `routes/support.php`). Permissions are still
   checked on every route (a role's fixed permission set — see
   `App\Support\RolePermissions` — never widens what its own portal already
   shows), but hiding a navigation link is never the only control.
4. **Navigation is independent per portal, not filtered.** Main Admin and
   legacy Staff read from `App\View\AdminNavigation` (full catalog, filtered
   by permission — appropriate there since legacy accounts can hold any
   permission combination). Each role-scoped portal instead has its own
   fixed, short navigation (`App\View\StaffPortalNavigation`) matching
   exactly what that portal's route file registers — never a filtered view
   of Admin's catalog, since a role's permissions don't line up 1:1 with
   that portal's own routes.
5. **Sessions are isolated by hostname.** With `SESSION_DOMAIN=null`
   (the default — see below), each hostname keeps its own session cookie:
   a browser signed in to `manager.{root}` has no cookie that
   `worker.{root}` ever receives, so "separate sessions" is enforced by the
   browser itself, not just server-side logic.
6. **Links stay inside the portal.** Views and redirects use
   `portal_route('tournaments.index')` / `App\Support\Portal`, which
   resolve to the signed-in account's own portal and hostname.

Consequence for existing accounts: nothing changes for a legacy (permission-
preset) staff account — it still signs in at `/staff/login` on the existing
host. A Manager/Worker/Result Updater/Customer Support account (created
through Admin → Staff Management) signs in at its own dedicated hostname
instead.

## Sign-in protections

- One generic failure message for unknown username, wrong password,
  deactivated account, and wrong portal; a password hash is always checked
  so response time doesn't separate those cases either.
- Throttling per username + IP (5 failures / 5 minutes) and per IP (30 / 15
  minutes) per portal, applied before credentials are looked at.
- Session ID is regenerated on sign-in; logout invalidates the session and
  rotates the CSRF token.
- After sign-in, a user returns to the page they originally asked for only
  if it is on the **same hostname as the portal they just signed into**
  (`Portal::safeIntendedUrl`) — any other host, protocol-relative or
  backslash tricks, and the login/logout endpoints are ignored.
- Failed attempts and denials are audit-logged (`staff.login_failed`,
  `portal.login_denied`, `staff.login`). Only usernames that exist are
  recorded, because a mistyped username field can contain a password.
- Changing a staff member's password or disabling their account bumps
  `security_version` (`StaffUser::invalidateActiveSessions()`), which
  `EnsureStaffSecurityVersionIsCurrent` checks on every subsequent request
  from any of that account's sessions and force-logs them out immediately —
  across every portal, since it's the same underlying `staff` guard.
- There is no "remember me": a session restored from a remember cookie lacks
  the security-version stamp and would be signed straight out, so the login
  no longer issues the cookie. There is no password-recovery flow either.

## Hosting, DNS and SSL — what's actually needed

**Configured today:** nothing beyond `PORTAL_ROOT_DOMAIN` (defaults to the
apex of `APP_URL`) and the per-portal env overrides below, if you want a
host that doesn't match the `{subdomain}.{root}` pattern.

**For a production deploy at `minimaxwork.site`:**

1. **DNS** — add four new `A` (or `AAAA`) records, each pointing at the same
   server `ai.minimaxwork.site` already resolves to:

   ```
   admin.minimaxwork.site     A   <server IP>
   manager.minimaxwork.site   A   <server IP>
   worker.minimaxwork.site    A   <server IP>
   results.minimaxwork.site   A   <server IP>
   support.minimaxwork.site   A   <server IP>
   ```

   (`ai.minimaxwork.site` itself is unchanged — it keeps serving the mobile
   app's API exactly as today, plus the legacy `/staff/*` portal.)

2. **SSL** — issue one certificate covering all five new hostnames (a SAN
   certificate, or a wildcard `*.minimaxwork.site` if you'd rather not list
   them individually) — CyberPanel's Let's Encrypt issuance supports SAN
   certs with multiple domains in one request. `ai.minimaxwork.site` keeps
   its own existing certificate.

3. **Web server vhost** — add all five hostnames to the **same** vhost /
   website that already serves `backend/public` (CyberPanel: add each as a
   "Domain Alias" on the existing website, or create one combined vhost
   listing all five `server_name`/domain entries) — they're one Laravel
   app, so they share the same document root, same PHP config, same
   everything except the hostname Laravel's router matches against.

4. **`.env`:**

   ```
   PORTAL_ROOT_DOMAIN=minimaxwork.site
   SESSION_DOMAIN=null
   SESSION_SECURE_COOKIE=true
   ```

   Leave the five `*_PORTAL_HOST` env vars (`ADMIN_PORTAL_HOST`,
   `MANAGER_PORTAL_HOST`, `WORKER_PORTAL_HOST`, `RESULTS_PORTAL_HOST`,
   `SUPPORT_PORTAL_HOST`) unset unless you want a hostname that doesn't
   match the `{name}.minimaxwork.site` pattern — each already defaults to
   that. `LEGACY_STAFF_PORTAL_HOST` likewise defaults to `APP_URL`'s own
   host (`ai.minimaxwork.site`) and shouldn't normally be changed.

   `SESSION_DOMAIN=null` (not `.minimaxwork.site`) is what makes each
   hostname keep its *own* cookie rather than sharing one cookie across all
   five — the correct, safer choice here, and the reason "separate
   sessions" holds even though it's one Laravel app under the hood.

No application code changes are needed beyond what's already in this
codebase — `Route::domain()` per portal (see `routes/admin.php`,
`routes/manager.php`, `routes/worker.php`, `routes/results.php`,
`routes/support.php`) and the `portal:` middleware are already the real
boundary; DNS/SSL/vhost are purely infrastructure the application doesn't
control.

## Local development

Each hostname needs to resolve to `127.0.0.1` locally too. The simplest way:
add these lines to `/etc/hosts` (macOS/Linux) or
`C:\Windows\System32\drivers\etc\hosts` (Windows):

```
127.0.0.1 admin.localhost manager.localhost worker.localhost results.localhost support.localhost
```

Many systems already resolve `*.localhost` to `127.0.0.1` automatically
(most modern browsers do, per RFC 6761) — try visiting
`http://admin.localhost:8000` first; only edit `/etc/hosts` if that doesn't
work. `PORTAL_ROOT_DOMAIN` defaults to `localhost` in local development (the
apex of the default `APP_URL=http://localhost:8000`), so no `.env` change is
needed locally.

## Local QA accounts

The seeded `admin` account (super-admin) signs in at `admin.{root}/login`.
Create Manager/Worker/Result Updater/Customer Support accounts from
Admin → Staff Management; each shows its own portal's login URL once
created. A legacy permission-preset staff account (Admin → Staff) still
signs in at `/staff/login`.

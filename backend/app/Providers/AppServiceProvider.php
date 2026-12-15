<?php

namespace App\Providers;

use App\Domain\Payments\AlphaUpiAdapter;
use App\Domain\Payments\PaymentGatewayCredentialService;
use App\Domain\Payments\PaymentGatewayInterface;
use App\Http\Middleware\EnsurePortalAccess;
use App\Http\Middleware\EnsureStaffSecurityVersionIsCurrent;
use App\Listeners\CheckDatabaseConnection;
use App\Models\PaymentProviderConfig;
use App\Models\PlatformSetting;
use App\Support\LoginIdentifier;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PaymentGatewayInterface::class, function () {
            $config = PaymentProviderConfig::where('provider', 'alpha_upi')->first();
            // Falls back to config('services.alpha_upi.*') for any field not saved through
            // Admin > Payment Gateway yet — see PaymentGatewayCredentialService::get().
            $values = app(PaymentGatewayCredentialService::class)->get('alpha_upi');

            return new AlphaUpiAdapter(
                $values['base_url'],
                $values['user_token'],
                $values['redirect_url'] !== '' ? $values['redirect_url'] : route('payments.return'),
                $values['webhook_secret'],
                $config?->webhook_signature_header ?? 'X-PayIndia-Signature',
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Keyed by identifier+IP rather than just IP, so an attacker spraying
        // login attempts across many accounts from one IP is still limited
        // per target, and a legitimate user retyping their password from a
        // shared/NAT'd IP isn't penalized by other accounts' attempts.
        // Canonicalised so the same mobile number typed two different ways
        // (or an email/username in a different letter case) shares one bucket.
        RateLimiter::for('login', function (Request $request) {
            $identifier = (string) ($request->input('identifier') ?? $request->input('mobile') ?? '');
            $key = LoginIdentifier::canonicalize($identifier).'|'.$request->ip();

            return Limit::perMinute(5)->by($key)->response(
                fn (Request $request, array $headers) => response()->json([
                    'message' => 'Too many login attempts. Please wait a minute and try again.',
                ], 429, $headers),
            );
        });

        // Redeeming is a reward-granting, guessable-input endpoint: a few tries a minute per
        // player (and per IP, so one device can't fan out across accounts). A separate
        // counter in RedeemController closes the door after repeated wrong codes.
        RateLimiter::for('redeem', fn (Request $request) => [
            Limit::perMinute(12)->by('redeem-user:'.($request->user()?->id ?? $request->ip())),
            Limit::perMinute(40)->by('redeem-ip:'.$request->ip()),
        ]);

        // Unlocking spends coins: a handful of tries a minute per player is plenty for a
        // confirm-then-buy flow, and the purchase itself is idempotent in any case.
        RateLimiter::for('section-unlock', fn (Request $request) => [
            Limit::perMinute(10)->by('section-unlock-user:'.($request->user()?->id ?? $request->ip())),
            Limit::perMinute(40)->by('section-unlock-ip:'.$request->ip()),
        ]);

        RateLimiter::for('profile-image-unlock', fn (Request $request) => [
            Limit::perMinute(10)->by('profile-image-unlock-user:'.($request->user()?->id ?? $request->ip())),
            Limit::perMinute(40)->by('profile-image-unlock-ip:'.$request->ip()),
        ]);

        // Livewire updates are separate requests from the page load. Re-apply
        // the portal boundary and the security-version check to them, so a page
        // left open can't be driven across the boundary, or keep acting after
        // its account was deactivated or its permissions changed.
        Livewire::addPersistentMiddleware([EnsurePortalAccess::class, EnsureStaffSecurityVersionIsCurrent::class]);

        // Makes the built-in /up health check (bootstrap/app.php) fail when the database
        // is unreachable, not just when the app itself fails to boot.
        Event::listen(DiagnosingHealth::class, CheckDatabaseConnection::class);

        $this->overrideConfigFromPlatformSettings();
    }

    /**
     * Lets staff change a fixed set of config('minimax.*') values from
     * the Admin panel without a deploy (see PlatformSettingsService for
     * which keys and why). Guarded by hasTable() because this runs on
     * every boot, including `migrate` itself before this table exists
     * on a fresh install.
     */
    private function overrideConfigFromPlatformSettings(): void
    {
        if (! $this->app->bound('db') || ! Schema::hasTable('platform_settings')) {
            return;
        }

        foreach (PlatformSetting::query()->pluck('value', 'key') as $key => $value) {
            config(["minimax.{$key}" => $value]);
        }
    }
}

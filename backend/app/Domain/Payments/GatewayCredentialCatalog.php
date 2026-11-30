<?php

namespace App\Domain\Payments;

/**
 * The fixed list of payment gateways this app actually integrates with, and — per gateway —
 * exactly the credential fields its real adapter needs (see AlphaUpiAdapter's constructor and
 * config/services.php). Deliberately not a generic "any gateway" form: a provider with no entry
 * here has no adapter and cannot be configured, and a field not listed here is never accepted,
 * so a mistyped or invented credential name can't silently do nothing.
 *
 * `env` names the config('services.*') key this field falls back to when nothing has been
 * saved in the database yet (see PaymentGatewayCredentialService::get()) — every existing
 * deployment keeps working, unconfigured-in-the-UI, until an admin explicitly saves here.
 */
class GatewayCredentialCatalog
{
    /**
     * @var array<string, array{
     *     label: string,
     *     supports_sandbox: bool,
     *     fields: array<string, array{label: string, secret: bool, required: bool, env: string, default?: string, hint?: string}>,
     * }>
     */
    public const array GATEWAYS = [
        'alpha_upi' => [
            'label' => 'Alpha UPI',
            // Alpha UPI's documented API has no separate sandbox/live environment — every
            // credential it issues is a live one. No mode toggle is shown for it.
            'supports_sandbox' => false,
            'fields' => [
                'base_url' => [
                    'label' => 'API Base URL',
                    'secret' => false,
                    'required' => true,
                    'env' => 'services.alpha_upi.base_url',
                    'default' => 'https://alphaupi.site/api',
                ],
                'user_token' => [
                    'label' => 'Merchant User Token',
                    'secret' => true,
                    'required' => true,
                    'env' => 'services.alpha_upi.user_token',
                    'hint' => 'Sent as `user_token` with every create-order and check-order-status call.',
                ],
                'redirect_url' => [
                    'label' => 'Redirect URL',
                    'secret' => false,
                    'required' => false,
                    'env' => 'services.alpha_upi.redirect_url',
                    'hint' => 'Where the gateway sends the player after paying. Leave blank to use this app\'s own return page.',
                ],
                'webhook_secret' => [
                    'label' => 'Webhook Secret',
                    'secret' => true,
                    'required' => false,
                    'env' => 'services.alpha_upi.webhook_secret',
                    'hint' => 'Used to verify the HMAC signature on incoming payment webhooks. Without it, webhook deliveries are rejected and deposits rely on status polling alone.',
                ],
            ],
        ],
    ];

    /**
     * @return array<string, array{label: string, secret: bool, required: bool, env: string, default?: string, hint?: string}>
     */
    public static function fieldsFor(string $provider): array
    {
        return self::GATEWAYS[$provider]['fields'] ?? [];
    }

    public static function exists(string $provider): bool
    {
        return isset(self::GATEWAYS[$provider]);
    }

    public static function supportsSandbox(string $provider): bool
    {
        return self::GATEWAYS[$provider]['supports_sandbox'] ?? false;
    }
}

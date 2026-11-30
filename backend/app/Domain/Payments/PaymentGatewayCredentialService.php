<?php

namespace App\Domain\Payments;

use App\Models\AuditLog;
use App\Models\PaymentProviderConfig;
use App\Models\StaffUser;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * The only place a payment gateway's credentials are ever read or written. Every field is
 * stored in PaymentProviderConfig::$credentials, one encrypted JSON blob per provider; a
 * field left unset there falls back to its config('services.*') env value (see
 * GatewayCredentialCatalog), so an existing deployment's .env keeps working until an admin
 * explicitly saves an override through the Admin panel.
 *
 * Secret values never leave this class as plain strings except via get(), which only
 * AppServiceProvider's adapter binding and testConnection() below call — the Livewire admin
 * page only ever sees maskedSnapshot()'s booleans, never a real secret.
 */
class PaymentGatewayCredentialService
{
    /**
     * Real, decrypted values for every field this provider's catalog entry declares — used only
     * to build a live gateway adapter (AppServiceProvider) or to test one (testConnection()).
     * Never return this array to a view, a Livewire property, or an API response.
     *
     * @return array<string, string>
     */
    public function get(string $provider): array
    {
        $fields = GatewayCredentialCatalog::fieldsFor($provider);
        $stored = $this->config($provider)?->credentials ?? [];

        $values = [];
        foreach ($fields as $key => $field) {
            $fromDb = $stored[$key] ?? null;
            $values[$key] = ($fromDb !== null && $fromDb !== '')
                ? (string) $fromDb
                : (string) (config($field['env']) ?? $field['default'] ?? '');
        }

        return $values;
    }

    /**
     * Safe-to-render state for the Admin page: whether each field currently has a value (never
     * the value itself), plus the provider's overall configuration status.
     *
     * @return array{label: string, supports_sandbox: bool, is_active: bool, mode: ?string, configured_at: ?Carbon, last_tested_at: ?Carbon, last_test_status: ?string, last_test_message: ?string, status: string, fields: array<string, array{label: string, secret: bool, required: bool, hint: ?string, configured: bool, value: ?string}>}
     */
    public function maskedSnapshot(string $provider): array
    {
        $this->assertKnownProvider($provider);

        $config = $this->config($provider);
        $effective = $this->get($provider);
        $fields = GatewayCredentialCatalog::fieldsFor($provider);

        $fieldState = [];
        $missingRequired = false;

        foreach ($fields as $key => $field) {
            $configured = $effective[$key] !== '';
            if (($field['required'] ?? false) && ! $configured) {
                $missingRequired = true;
            }

            $fieldState[$key] = [
                'label' => $field['label'],
                'secret' => $field['secret'],
                'required' => $field['required'],
                'hint' => $field['hint'] ?? null,
                'configured' => $configured,
                // Safe to show as-is: never populated for a secret field.
                'value' => $field['secret'] ? null : $effective[$key],
            ];
        }

        // "Not configured" vs "incomplete" is about whether an admin has ever saved anything
        // here at all — not whether a field happens to be satisfied by a catalog default or an
        // env fallback, either of which can make a field look "configured" from day one.
        $everSaved = ! empty($config?->credentials);

        return [
            'label' => GatewayCredentialCatalog::GATEWAYS[$provider]['label'],
            'supports_sandbox' => GatewayCredentialCatalog::supportsSandbox($provider),
            'is_active' => $config?->is_active ?? false,
            'mode' => $config?->mode,
            'updated_at' => $config?->updated_at,
            'last_tested_at' => $config?->last_tested_at,
            'last_test_status' => $config?->last_test_status,
            'last_test_message' => $config?->last_test_message,
            'status' => $missingRequired ? ($everSaved ? 'incomplete' : 'not_configured') : 'configured',
            'fields' => $fieldState,
        ];
    }

    /**
     * Saves only the fields actually submitted with a non-blank value — a blank secret field
     * means "keep what's already saved", never "clear it", so the form never has to re-display
     * (or risk accidentally wiping) a secret the admin isn't trying to change right now.
     *
     * @param  array<string, string>  $input
     */
    public function save(string $provider, array $input, StaffUser $actor): void
    {
        $this->assertKnownProvider($provider);

        $fields = GatewayCredentialCatalog::fieldsFor($provider);
        $config = PaymentProviderConfig::firstOrCreate(['provider' => $provider], ['is_active' => true]);
        $stored = $config->credentials ?? [];
        $changedKeys = [];

        foreach ($fields as $key => $field) {
            if (! array_key_exists($key, $input)) {
                continue;
            }

            $value = trim((string) $input[$key]);

            if ($value === '') {
                continue; // Keep whatever is already stored (or the env fallback).
            }

            if (($stored[$key] ?? null) !== $value) {
                $changedKeys[] = $key;
            }

            $stored[$key] = $value;
        }

        if ($changedKeys === []) {
            return;
        }

        $config->credentials = $stored;
        $config->save();

        // Field keys only — never values, secret or not, so the change a credential actually
        // took can never be read back out of the audit trail.
        AuditLog::record('payment_provider_config.credentials_updated', $actor, $config, [
            'provider' => $provider,
            'changed_fields' => $changedKeys,
        ]);
    }

    /**
     * A harmless, read-only call against the live gateway — never a simulated or assumed
     * success. Alpha UPI publishes exactly two endpoints (create-order, check-order-status) and
     * no dedicated auth/health-check call; create-order has a real side effect (it opens an
     * order), so it is never used just to test credentials. This calls check-order-status for
     * an order id that can never exist.
     *
     * check-order-status's own business meaning ("is this real order paid?") doesn't apply to a
     * deliberately nonexistent order, so this reads the raw HTTP response itself rather than
     * going through AlphaUpiAdapter::checkStatus() (which would throw for "order not found" —
     * a correct response, just not one meaning "these credentials are wrong"). Limitation: Alpha
     * UPI's documentation does not show what an actually-invalid token returns here, so this can
     * only report that the gateway was reached and responded in a recognisable shape; it is not
     * a guarantee the token is fully valid for real payments.
     */
    public function testConnection(string $provider, StaffUser $actor): array
    {
        $this->assertKnownProvider($provider);

        $config = PaymentProviderConfig::firstOrCreate(['provider' => $provider], ['is_active' => true]);
        $values = $this->get($provider);

        if (trim($values['user_token'] ?? '') === '') {
            return $this->recordTestResult($config, $actor, 'failed', 'Merchant User Token is not set.');
        }

        try {
            $response = Http::baseUrl($values['base_url'])->acceptJson()->timeout(15)->post('/check-order-status', [
                'user_token' => $values['user_token'],
                'order_id' => 'MM-CONNECTION-TEST-'.Str::random(12),
            ]);
        } catch (ConnectionException $exception) {
            return $this->recordTestResult($config, $actor, 'failed', "Could not reach Alpha UPI: {$exception->getMessage()}");
        }

        $body = $response->json();

        if (! is_array($body)) {
            return $this->recordTestResult($config, $actor, 'failed', "Unexpected response from Alpha UPI (HTTP {$response->status()}).");
        }

        $message = is_string($body['message'] ?? null) ? $body['message'] : '';

        if ($body['status'] === false && preg_match('/token|unauthori[sz]ed|invalid|auth/i', $message) === 1) {
            return $this->recordTestResult($config, $actor, 'failed', "Alpha UPI rejected these credentials: {$message}");
        }

        return $this->recordTestResult(
            $config,
            $actor,
            'success',
            $message !== '' ? "The gateway responded: \"{$message}\"" : 'The gateway accepted the request with these credentials.',
        );
    }

    /**
     * @return array{status: string, message: string}
     */
    private function recordTestResult(PaymentProviderConfig $config, StaffUser $actor, string $status, string $message): array
    {
        $config->last_tested_at = now();
        $config->last_test_status = $status;
        $config->last_test_message = mb_substr($message, 0, 500);
        $config->save();

        AuditLog::record('payment_provider_config.connection_tested', $actor, $config, [
            'provider' => $config->provider,
            'status' => $status,
        ]);

        return ['status' => $status, 'message' => $config->last_test_message];
    }

    private function config(string $provider): ?PaymentProviderConfig
    {
        return PaymentProviderConfig::where('provider', $provider)->first();
    }

    private function assertKnownProvider(string $provider): void
    {
        if (! GatewayCredentialCatalog::exists($provider)) {
            throw new InvalidArgumentException("Unknown payment gateway \"{$provider}\".");
        }
    }
}

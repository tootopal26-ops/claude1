<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Settings for a payment provider — which one is active, the webhook
 * signature header name, and its credentials. `credentials` is the only
 * place gateway secrets (API key/secret, webhook secret, ...) are stored:
 * an encrypted JSON blob, keyed to APP_KEY (an env value, never in the
 * database or committed source) — see PaymentGatewayCredentialService,
 * the only place this column is ever read or written. A field left out of
 * `credentials` falls back to the matching config('services.*') env value
 * (config/services.php), so a deployment that has never used this UI
 * keeps working unchanged.
 */
#[Fillable(['provider', 'is_active', 'webhook_signature_header', 'mode'])]
class PaymentProviderConfig extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'credentials' => 'encrypted:array',
            'last_tested_at' => 'datetime',
        ];
    }
}

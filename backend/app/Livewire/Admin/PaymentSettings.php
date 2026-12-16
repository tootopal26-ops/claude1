<?php

namespace App\Livewire\Admin;

use App\Domain\Payments\GatewayCredentialCatalog;
use App\Domain\Payments\PaymentGatewayCredentialService;
use App\Domain\Settings\PlatformSettingsService;
use App\Livewire\Admin\Concerns\EditsSettings;
use App\Models\AuditLog;
use App\Models\PaymentProviderConfig;
use App\Models\StaffUser;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Admin > Payment Gateway: a card per supported gateway (today, only Alpha UPI — see
 * GatewayCredentialCatalog) with its configuration status, an Active switch, a Configure form
 * for its credentials, and a Test Connection button. Credential values never round-trip through
 * this component as plain text except the one the admin is actively typing into `formValues`
 * for the open gateway — see PaymentGatewayCredentialService for how they're stored and masked.
 *
 * Below the gateway cards, the platform-wide deposit/withdrawal limits
 * (payment_minimum_deposit_amount/payment_maximum_withdrawal_amount) use the same
 * EditsSettings trait as every other settings page — enforced server-side in
 * RequestDepositRequest/RequestWithdrawalRequest, never only in the app.
 */
#[Layout('components.layouts.admin')]
class PaymentSettings extends Component
{
    use EditsSettings;

    public bool $isActive = true;

    public string $webhookSignatureHeader = '';

    /** The provider currently open in the Configure modal, or null. */
    public ?string $configuring = null;

    /** @var array<string, string> */
    public array $formValues = [];

    protected function settingKeys(): array
    {
        return ['payment_minimum_deposit_amount', 'payment_maximum_withdrawal_amount'];
    }

    protected function actor(): StaffUser
    {
        /** @var StaffUser $staff */
        $staff = Auth::guard('staff')->user();

        return $staff;
    }

    public function mount(PlatformSettingsService $settings): void
    {
        $this->loadActiveState();
        $this->loadSettings($settings);
    }

    public function saveLimits(PlatformSettingsService $settings): void
    {
        $this->saveSettings($settings, 'Payment limits saved.');
    }

    private function loadActiveState(): void
    {
        $config = PaymentProviderConfig::where('provider', 'alpha_upi')->first();
        $this->isActive = $config?->is_active ?? true;
        $this->webhookSignatureHeader = $config?->webhook_signature_header ?? 'X-PayIndia-Signature';
    }

    private function ensureCanManage(): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('payments.manage'), 403);
    }

    public function save(): void
    {
        $this->ensureCanManage();

        $this->validate([
            'webhookSignatureHeader' => ['required', 'string', 'max:255'],
        ]);

        $config = PaymentProviderConfig::firstOrCreate(['provider' => 'alpha_upi'], ['is_active' => true]);
        $config->is_active = $this->isActive;
        $config->webhook_signature_header = $this->webhookSignatureHeader;
        $config->save();

        AuditLog::record('payment_provider_config.updated', Auth::guard('staff')->user(), $config, [
            'is_active' => $this->isActive,
            'webhook_signature_header' => $this->webhookSignatureHeader,
        ]);

        session()->flash('status', 'Payment settings saved.');
    }

    public function openConfigure(string $provider, PaymentGatewayCredentialService $credentials): void
    {
        $this->ensureCanManage();

        if (! GatewayCredentialCatalog::exists($provider)) {
            return;
        }

        $snapshot = $credentials->maskedSnapshot($provider);
        // Non-secret fields start pre-filled with the real value (safe to show); a secret field
        // always starts blank — leaving it blank on save keeps whatever is already stored.
        $this->formValues = collect($snapshot['fields'])->map(fn (array $field) => $field['secret'] ? '' : (string) ($field['value'] ?? ''))->all();
        $this->configuring = $provider;
        $this->dispatch('open-modal', 'configure-gateway');
    }

    public function closeConfigure(): void
    {
        $this->configuring = null;
        $this->formValues = [];
        $this->dispatch('close-modal', 'configure-gateway');
    }

    public function saveCredentials(PaymentGatewayCredentialService $credentials): void
    {
        $this->ensureCanManage();

        if ($this->configuring === null || ! GatewayCredentialCatalog::exists($this->configuring)) {
            return;
        }

        $fields = GatewayCredentialCatalog::fieldsFor($this->configuring);
        $snapshot = $credentials->maskedSnapshot($this->configuring);

        foreach ($fields as $key => $field) {
            $value = trim((string) ($this->formValues[$key] ?? ''));
            // A required field must end up configured either by this save or already-stored —
            // never silently left empty.
            if (($field['required'] ?? false) && $value === '' && ! $snapshot['fields'][$key]['configured']) {
                $this->addError("formValues.{$key}", "\"{$field['label']}\" is required.");
            }
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $credentials->save($this->configuring, $this->formValues, Auth::guard('staff')->user());

        session()->flash('status', GatewayCredentialCatalog::GATEWAYS[$this->configuring]['label'].' credentials saved.');
        $this->closeConfigure();
    }

    public function testConnection(string $provider, PaymentGatewayCredentialService $credentials): void
    {
        $this->ensureCanManage();

        if (! GatewayCredentialCatalog::exists($provider)) {
            return;
        }

        /** @var StaffUser $staff */
        $staff = Auth::guard('staff')->user();
        $result = $credentials->testConnection($provider, $staff);

        session()->flash(
            $result['status'] === 'success' ? 'status' : 'error',
            ($result['status'] === 'success' ? 'Connection successful: ' : 'Connection failed: ').$result['message'],
        );
    }

    public function render(PaymentGatewayCredentialService $credentials)
    {
        return view('livewire.admin.payment-settings', [
            'gateways' => collect(GatewayCredentialCatalog::GATEWAYS)
                ->keys()
                ->mapWithKeys(fn (string $provider) => [$provider => $credentials->maskedSnapshot($provider)]),
            'webhookUrl' => route('webhooks.alpha-upi'),
        ]);
    }
}

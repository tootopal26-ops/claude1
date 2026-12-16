<?php

namespace Tests\Feature\Payments;

use App\Domain\Payments\PaymentGatewayCredentialService;
use App\Domain\Payments\PaymentGatewayInterface;
use App\Livewire\Admin\PaymentSettings;
use App\Models\PaymentProviderConfig;
use App\Models\Permission;
use App\Models\PermissionPreset;
use App\Models\StaffUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentGatewayCredentialsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): StaffUser
    {
        return StaffUser::factory()->superAdmin()->create();
    }

    private function unprivilegedStaff(): StaffUser
    {
        $preset = PermissionPreset::create(['name' => 'Nothing']);

        return StaffUser::factory()->create(['permission_preset_id' => $preset->id]);
    }

    public function test_saving_credentials_encrypts_them_at_rest(): void
    {
        $admin = $this->admin();

        app(PaymentGatewayCredentialService::class)->save('alpha_upi', ['user_token' => 'super-secret-token'], $admin);

        $raw = DB::table('payment_provider_configs')->where('provider', 'alpha_upi')->value('credentials');
        $this->assertStringNotContainsString('super-secret-token', (string) $raw);

        $decrypted = PaymentProviderConfig::where('provider', 'alpha_upi')->first()->credentials;
        $this->assertSame('super-secret-token', $decrypted['user_token']);
    }

    public function test_a_blank_field_on_save_keeps_the_previously_stored_value(): void
    {
        $admin = $this->admin();
        $service = app(PaymentGatewayCredentialService::class);

        $service->save('alpha_upi', ['user_token' => 'first-token', 'webhook_secret' => 'first-secret'], $admin);
        $service->save('alpha_upi', ['user_token' => '', 'webhook_secret' => 'second-secret'], $admin);

        $values = $service->get('alpha_upi');
        $this->assertSame('first-token', $values['user_token']);
        $this->assertSame('second-secret', $values['webhook_secret']);
    }

    public function test_the_masked_snapshot_never_exposes_a_secret_fields_value(): void
    {
        app(PaymentGatewayCredentialService::class)->save('alpha_upi', [
            'user_token' => 'super-secret-token',
            'base_url' => 'https://alphaupi.site/api',
        ], $this->admin());

        $snapshot = app(PaymentGatewayCredentialService::class)->maskedSnapshot('alpha_upi');

        $this->assertTrue($snapshot['fields']['user_token']['configured']);
        $this->assertNull($snapshot['fields']['user_token']['value']);
        // A non-secret field is safe to show as-is.
        $this->assertSame('https://alphaupi.site/api', $snapshot['fields']['base_url']['value']);
    }

    public function test_configuration_status_reflects_whether_required_fields_are_set(): void
    {
        // Isolate from whatever this environment's own .env happens to have set — this test is
        // specifically about the "nothing configured anywhere" starting state.
        config(['services.alpha_upi.user_token' => '']);
        $service = app(PaymentGatewayCredentialService::class);

        // base_url has a default, so with nothing saved yet the only missing required field is
        // user_token.
        $this->assertSame('not_configured', $service->maskedSnapshot('alpha_upi')['status']);

        $service->save('alpha_upi', ['redirect_url' => 'https://example.test/return'], $this->admin());
        $this->assertSame('incomplete', $service->maskedSnapshot('alpha_upi')['status']);

        $service->save('alpha_upi', ['user_token' => 'a-token'], $this->admin());
        $this->assertSame('configured', $service->maskedSnapshot('alpha_upi')['status']);
    }

    public function test_the_route_requires_the_payments_manage_permission(): void
    {
        $staff = $this->unprivilegedStaff();

        $this->actingAs($staff, 'staff')->get(route('admin.payment-settings'))->assertForbidden();
    }

    public function test_an_unprivileged_staff_member_cannot_open_the_configure_form_or_test_the_connection(): void
    {
        $preset = PermissionPreset::create(['name' => 'ViewOnly']);
        $permission = Permission::firstOrCreate(['key' => 'payments.view'], ['label' => 'payments.view', 'group' => 'Test']);
        $preset->permissions()->attach($permission);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);

        Livewire::actingAs($staff, 'staff')
            ->test(PaymentSettings::class)
            ->call('openConfigure', 'alpha_upi')
            ->assertForbidden();

        Livewire::actingAs($staff, 'staff')
            ->test(PaymentSettings::class)
            ->call('testConnection', 'alpha_upi')
            ->assertForbidden();
    }

    public function test_an_admin_can_save_credentials_through_the_configure_form(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin, 'staff')
            ->test(PaymentSettings::class)
            ->call('openConfigure', 'alpha_upi')
            ->set('formValues.user_token', 'from-the-form')
            ->call('saveCredentials')
            ->assertHasNoErrors()
            ->assertSet('configuring', null);

        $this->assertSame('from-the-form', app(PaymentGatewayCredentialService::class)->get('alpha_upi')['user_token']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment_provider_config.credentials_updated']);

        // The audit trail never contains the secret value itself.
        $log = DB::table('audit_logs')->where('action', 'payment_provider_config.credentials_updated')->first();
        $this->assertStringNotContainsString('from-the-form', (string) $log->metadata);
    }

    public function test_saving_without_the_required_user_token_is_rejected(): void
    {
        config(['services.alpha_upi.user_token' => '']);

        Livewire::actingAs($this->admin(), 'staff')
            ->test(PaymentSettings::class)
            ->call('openConfigure', 'alpha_upi')
            ->set('formValues.user_token', '')
            ->call('saveCredentials')
            ->assertHasErrors(['formValues.user_token']);
    }

    public function test_connection_test_reports_success_for_a_well_formed_response(): void
    {
        app(PaymentGatewayCredentialService::class)->save('alpha_upi', ['user_token' => 'a-valid-token'], $this->admin());
        Http::fake(['alphaupi.site/api/check-order-status' => Http::response([
            'status' => false,
            'message' => 'Order not found',
        ], 200)]);

        $result = app(PaymentGatewayCredentialService::class)->testConnection('alpha_upi', $this->admin());

        $this->assertSame('success', $result['status']);
        $config = PaymentProviderConfig::where('provider', 'alpha_upi')->first();
        $this->assertSame('success', $config->last_test_status);
        $this->assertNotNull($config->last_tested_at);
    }

    public function test_connection_test_reports_failure_when_the_gateway_rejects_the_token(): void
    {
        app(PaymentGatewayCredentialService::class)->save('alpha_upi', ['user_token' => 'a-bad-token'], $this->admin());
        Http::fake(['alphaupi.site/api/check-order-status' => Http::response([
            'status' => false,
            'message' => 'Invalid user_token',
        ], 200)]);

        $result = app(PaymentGatewayCredentialService::class)->testConnection('alpha_upi', $this->admin());

        $this->assertSame('failed', $result['status']);
        $this->assertStringContainsString('Invalid user_token', $result['message']);
    }

    public function test_connection_test_reports_failure_when_the_gateway_is_unreachable(): void
    {
        app(PaymentGatewayCredentialService::class)->save('alpha_upi', ['user_token' => 'a-token'], $this->admin());
        Http::fake(function () {
            throw new ConnectionException('Could not resolve host');
        });

        $result = app(PaymentGatewayCredentialService::class)->testConnection('alpha_upi', $this->admin());

        $this->assertSame('failed', $result['status']);
    }

    public function test_connection_test_fails_fast_without_a_token_configured(): void
    {
        config(['services.alpha_upi.user_token' => '']);

        $result = app(PaymentGatewayCredentialService::class)->testConnection('alpha_upi', $this->admin());

        $this->assertSame('failed', $result['status']);
        Http::assertNothingSent();
    }

    public function test_the_gateway_adapter_binding_prefers_database_stored_credentials_over_env(): void
    {
        app(PaymentGatewayCredentialService::class)->save('alpha_upi', ['user_token' => 'db-token'], $this->admin());

        Http::fake(['alphaupi.site/api/check-order-status' => Http::response([
            'status' => true,
            'result' => ['orderId' => 'ORD1', 'status' => 'PENDING', 'txnStatus' => 'PENDING'],
        ], 200)]);

        app(PaymentGatewayInterface::class)->checkStatus('ORD1');

        Http::assertSent(fn (Request $request) => $request['user_token'] === 'db-token');
    }

    public function test_the_webhook_url_route_resolves(): void
    {
        $this->assertStringEndsWith('/api/webhooks/alpha-upi', route('webhooks.alpha-upi'));
    }

    public function test_an_admin_can_update_the_minimum_deposit_and_maximum_withdrawal_limits(): void
    {
        Livewire::actingAs($this->admin(), 'staff')
            ->test(PaymentSettings::class)
            ->set('values.payment_minimum_deposit_amount', '25.00')
            ->set('values.payment_maximum_withdrawal_amount', '75000.00')
            ->call('saveLimits')
            ->assertHasNoErrors();

        $this->assertSame('25.00', (string) config('minimax.payment_minimum_deposit_amount'));
        $this->assertSame('75000.00', (string) config('minimax.payment_maximum_withdrawal_amount'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'platform_settings.updated']);
    }

    public function test_saving_payment_limits_is_denied_without_the_payments_manage_permission(): void
    {
        $staff = $this->unprivilegedStaff();

        Livewire::actingAs($staff, 'staff')
            ->test(PaymentSettings::class)
            ->set('values.payment_minimum_deposit_amount', '25.00')
            ->call('saveLimits')
            ->assertForbidden();
    }
}

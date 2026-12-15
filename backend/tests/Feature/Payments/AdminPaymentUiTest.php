<?php

namespace Tests\Feature\Payments;

use App\Livewire\Admin\DepositList;
use App\Livewire\Admin\PaymentSettings;
use App\Models\DepositOrder;
use App\Models\PaymentProviderConfig;
use App\Models\Permission;
use App\Models\PermissionPreset;
use App\Models\StaffUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPaymentUiTest extends TestCase
{
    use RefreshDatabase;

    private function grantPreset(array $keys): PermissionPreset
    {
        $preset = PermissionPreset::create(['name' => implode('+', $keys).'-'.uniqid()]);

        foreach ($keys as $key) {
            $permission = Permission::firstOrCreate(['key' => $key], ['label' => $key, 'group' => 'Test']);
            $preset->permissions()->attach($permission);
        }

        return $preset;
    }

    public function test_a_staff_user_without_payments_view_cannot_see_the_deposit_list(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => false]);

        $this->actingAs($staff, 'staff')->get(route('staff.deposits.index'))->assertForbidden();
    }

    public function test_a_staff_user_without_payments_manage_cannot_see_payment_settings(): void
    {
        $preset = $this->grantPreset(['payments.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);

        $this->actingAs($staff, 'staff')->get(route('staff.payment-settings'))->assertForbidden();
    }

    public function test_saving_payment_settings_is_denied_without_the_permission(): void
    {
        $preset = $this->grantPreset(['payments.view']);
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);

        Livewire::actingAs($staff, 'staff')
            ->test(PaymentSettings::class)
            ->set('webhookSignatureHeader', 'X-Something-Else')
            ->call('save')
            ->assertForbidden();
    }

    public function test_a_super_admin_can_update_the_webhook_signature_header(): void
    {
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);

        Livewire::actingAs($admin, 'staff')
            ->test(PaymentSettings::class)
            ->set('webhookSignatureHeader', 'X-Lolapay-Signature')
            ->set('isActive', false)
            ->call('save');

        $config = PaymentProviderConfig::where('provider', 'alpha_upi')->first();
        $this->assertSame('X-Lolapay-Signature', $config->webhook_signature_header);
        $this->assertFalse($config->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment_provider_config.updated', 'actor_id' => $admin->id]);
    }

    public function test_the_deposit_list_can_be_searched_by_order_id_utr_or_player(): void
    {
        $admin = StaffUser::factory()->create(['is_super_admin' => true]);
        $findable = User::factory()->create(['username' => 'findable_depositor']);
        $other = User::factory()->create(['username' => 'someone_else']);

        DepositOrder::create([
            'user_id' => $findable->id,
            'amount' => '50.00',
            'our_order_id' => 'ORDER-FINDME-001',
            'provider' => 'alpha_upi',
            'status' => 'success',
            'utr' => 'UTR-SPECIAL-1',
        ]);
        DepositOrder::create([
            'user_id' => $other->id,
            'amount' => '25.00',
            'our_order_id' => 'ORDER-OTHER-002',
            'provider' => 'alpha_upi',
            'status' => 'success',
            'utr' => 'UTR-NOTHING-2',
        ]);

        Livewire::actingAs($admin, 'staff')
            ->test(DepositList::class)
            ->set('search', 'findable_depositor')
            ->assertSee('ORDER-FINDME-001')
            ->assertDontSee('ORDER-OTHER-002')
            ->set('search', 'UTR-SPECIAL-1')
            ->assertSee('findable_depositor')
            ->assertDontSee('someone_else')
            ->set('search', 'ORDER-OTHER-002')
            ->assertSee('someone_else')
            ->assertDontSee('findable_depositor');
    }
}

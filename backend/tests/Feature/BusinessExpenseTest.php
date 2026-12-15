<?php

namespace Tests\Feature;

use App\Domain\Reports\ProfitAndLossService;
use App\Livewire\Admin\BusinessExpenseForm;
use App\Livewire\Admin\BusinessExpenseList;
use App\Models\BusinessExpense;
use App\Models\Permission;
use App\Models\PermissionPreset;
use App\Models\StaffUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BusinessExpenseTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): StaffUser
    {
        return StaffUser::factory()->superAdmin()->create();
    }

    public function test_an_admin_records_an_expense_that_is_saved_with_the_recording_staff(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin, 'staff')
            ->test(BusinessExpenseForm::class)
            ->set('expenseDate', '2026-01-10')
            ->set('title', 'Server hosting')
            ->set('amount', '499.00')
            ->set('category', 'Hosting')
            ->call('save')
            ->assertHasNoErrors();

        $expense = BusinessExpense::sole();
        $this->assertSame('499.00', $expense->amount);
        $this->assertSame('Server hosting', $expense->title);
        $this->assertSame($admin->id, $expense->recorded_by_staff_id);
    }

    public function test_amount_must_be_a_positive_number(): void
    {
        Livewire::actingAs($this->admin(), 'staff')
            ->test(BusinessExpenseForm::class)
            ->set('expenseDate', '2026-01-10')
            ->set('title', 'Bad amount')
            ->set('amount', '0')
            ->call('save')
            ->assertHasErrors('amount');

        $this->assertDatabaseCount('business_expenses', 0);
    }

    public function test_editing_an_existing_expense_updates_it_in_place_without_creating_a_new_row(): void
    {
        $expense = BusinessExpense::create(['expense_date' => '2026-01-01', 'title' => 'Old', 'amount' => '10.00']);

        Livewire::actingAs($this->admin(), 'staff')
            ->test(BusinessExpenseForm::class, ['expense' => $expense])
            ->set('title', 'Renamed')
            ->set('amount', '20.00')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1, BusinessExpense::count());
        $this->assertSame('Renamed', $expense->fresh()->title);
        $this->assertSame('20.00', $expense->fresh()->amount);
    }

    public function test_deleting_an_expense_removes_it(): void
    {
        $expense = BusinessExpense::create(['expense_date' => '2026-01-01', 'title' => 'Gone soon', 'amount' => '5.00']);

        Livewire::actingAs($this->admin(), 'staff')
            ->test(BusinessExpenseList::class)
            ->call('delete', $expense->id);

        $this->assertDatabaseMissing('business_expenses', ['id' => $expense->id]);
    }

    public function test_an_account_without_reports_manage_permission_is_forbidden(): void
    {
        $preset = PermissionPreset::create(['name' => 'Reports viewer']);
        $preset->permissions()->attach(Permission::firstOrCreate(['key' => 'reports.view'], ['label' => 'reports.view', 'group' => 'reports']));
        $staff = StaffUser::factory()->create(['permission_preset_id' => $preset->id, 'is_super_admin' => false]);

        $this->actingAs($staff, 'staff')->get(route('admin.business-expenses.index'))->assertForbidden();
        $this->actingAs($staff, 'staff')->get(route('admin.business-expenses.create'))->assertForbidden();
    }

    public function test_net_profit_subtracts_recorded_expenses_in_range_and_stops_being_provisional(): void
    {
        BusinessExpense::create(['expense_date' => now()->toDateString(), 'title' => 'Marketing', 'amount' => '100.00']);
        // Outside the range below — must not be subtracted from it.
        BusinessExpense::create(['expense_date' => now()->subYear()->toDateString(), 'title' => 'Old cost', 'amount' => '999.00']);

        $reports = app(ProfitAndLossService::class);
        [$start, $end] = $reports->resolveRange('today', null, null);
        $pnl = $reports->summary($start, $end)['pnl'];

        $this->assertSame('100.00', $pnl['business_expenses']);
        $this->assertFalse($pnl['is_provisional']);
        $this->assertSame(bcsub($pnl['total_platform_earnings'], '100.00', 2), $pnl['net_profit']);
    }
}

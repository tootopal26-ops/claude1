<?php

namespace Tests\Feature\StaffSalary;

use App\Domain\StaffSalary\AccrueFixedMonthlySalaryAction;
use App\Models\StaffSalaryEvent;
use App\Models\StaffUser;
use App\Support\RolePermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AccrueFixedMonthlySalaryActionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_it_accrues_exactly_one_event_per_fixed_monthly_manager(): void
    {
        $manager = StaffUser::factory()->create([
            'role' => RolePermissions::MANAGER,
            'salary_type' => 'fixed_monthly',
            'fixed_salary_amount' => '15000.00',
        ]);

        $created = app(AccrueFixedMonthlySalaryAction::class)->execute();

        $this->assertSame(1, $created);
        $this->assertDatabaseHas('staff_salary_events', [
            'staff_user_id' => $manager->id,
            'action_type' => 'manager.fixed_salary_accrued',
            'amount' => '15000.00',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'manager.fixed_salary_accrued',
            'actor_id' => null,
            'subject_id' => $manager->id,
        ]);
    }

    public function test_running_it_twice_in_the_same_month_never_double_pays(): void
    {
        $manager = StaffUser::factory()->create([
            'role' => RolePermissions::MANAGER,
            'salary_type' => 'fixed_monthly',
            'fixed_salary_amount' => '15000.00',
        ]);

        $action = app(AccrueFixedMonthlySalaryAction::class);
        $action->execute();
        $secondRunCreated = $action->execute();

        $this->assertSame(0, $secondRunCreated);
        $this->assertSame(1, StaffSalaryEvent::where('staff_user_id', $manager->id)->count());
    }

    public function test_it_accrues_again_the_following_month(): void
    {
        $manager = StaffUser::factory()->create([
            'role' => RolePermissions::MANAGER,
            'salary_type' => 'fixed_monthly',
            'fixed_salary_amount' => '15000.00',
        ]);

        Carbon::setTestNow('2026-11-05 00:00:00');
        app(AccrueFixedMonthlySalaryAction::class)->execute();

        Carbon::setTestNow('2026-12-05 00:00:00');
        $created = app(AccrueFixedMonthlySalaryAction::class)->execute();

        $this->assertSame(1, $created);
        $this->assertSame(2, StaffSalaryEvent::where('staff_user_id', $manager->id)->count());
    }

    public function test_a_rate_change_never_touches_an_already_accrued_event(): void
    {
        $manager = StaffUser::factory()->create([
            'role' => RolePermissions::MANAGER,
            'salary_type' => 'fixed_monthly',
            'fixed_salary_amount' => '15000.00',
        ]);

        app(AccrueFixedMonthlySalaryAction::class)->execute();

        $manager->fixed_salary_amount = '25000.00';
        $manager->save();

        $event = StaffSalaryEvent::where('staff_user_id', $manager->id)->firstOrFail();
        $this->assertSame('15000.00', $event->amount);
    }

    public function test_a_per_action_manager_never_accrues_a_fixed_monthly_event(): void
    {
        StaffUser::factory()->create([
            'role' => RolePermissions::MANAGER,
            'salary_type' => 'per_action',
            'fixed_salary_amount' => null,
        ]);

        $created = app(AccrueFixedMonthlySalaryAction::class)->execute();

        $this->assertSame(0, $created);
        $this->assertDatabaseCount('staff_salary_events', 0);
    }

    public function test_an_inactive_fixed_monthly_manager_does_not_accrue(): void
    {
        StaffUser::factory()->create([
            'role' => RolePermissions::MANAGER,
            'salary_type' => 'fixed_monthly',
            'fixed_salary_amount' => '15000.00',
            'is_active' => false,
        ]);

        $created = app(AccrueFixedMonthlySalaryAction::class)->execute();

        $this->assertSame(0, $created);
    }

    public function test_a_non_manager_role_never_accrues_fixed_monthly_salary(): void
    {
        // The Staff Management UI never lets a Worker/Result Maker/Customer Support account
        // be configured with salary_type at all, but the action itself should still refuse to
        // pay anyone outside the Manager role even if a row like this ever existed.
        StaffUser::factory()->create([
            'role' => RolePermissions::WORKER,
            'salary_type' => 'fixed_monthly',
            'fixed_salary_amount' => '15000.00',
        ]);

        $created = app(AccrueFixedMonthlySalaryAction::class)->execute();

        $this->assertSame(0, $created);
    }
}

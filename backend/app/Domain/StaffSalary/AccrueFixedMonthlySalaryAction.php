<?php

namespace App\Domain\StaffSalary;

use App\Models\AuditLog;
use App\Models\StaffSalaryEvent;
use App\Models\StaffUser;
use App\Support\RolePermissions;
use Illuminate\Support\Carbon;

/**
 * Pays out the Manager role's "Fixed Monthly" salary type: a flat
 * fixed_salary_amount, once per calendar month, for every active Manager
 * configured with salary_type = 'fixed_monthly'.
 *
 * Unlike every other salary event — driven by matching an audit_logs row to
 * a StaffSalaryRule, see GenerateStaffSalaryEventsAction — a fixed-monthly
 * manager has no rule row and performs no single attributable action to key
 * off. This writes its own audit_logs row instead (actor is null: a
 * scheduled accrual, not something a person did) tagged with the period,
 * then that row becomes the event's unique source — so running this daily
 * (the existing staff-salary:maintain cadence) only ever accrues once per
 * staff member per calendar month; a rate change never touches an
 * already-accrued event, matching every other salary rule in this system.
 */
class AccrueFixedMonthlySalaryAction
{
    public function execute(?Carbon $asOf = null): int
    {
        $period = ($asOf ?? now())->format('Y-m');
        $staffMorphClass = (new StaffUser)->getMorphClass();

        $managers = StaffUser::query()
            ->where('role', RolePermissions::MANAGER)
            ->where('salary_type', 'fixed_monthly')
            ->where('is_active', true)
            ->whereNotNull('fixed_salary_amount')
            ->get();

        $created = 0;

        foreach ($managers as $manager) {
            $alreadyAccrued = AuditLog::query()
                ->where('action', 'manager.fixed_salary_accrued')
                ->where('subject_type', $staffMorphClass)
                ->where('subject_id', $manager->id)
                ->where('metadata->period', $period)
                ->exists();

            if ($alreadyAccrued) {
                continue;
            }

            $log = AuditLog::record('manager.fixed_salary_accrued', null, $manager, [
                'period' => $period,
                'amount' => (string) $manager->fixed_salary_amount,
            ]);

            StaffSalaryEvent::create([
                'staff_user_id' => $manager->id,
                'staff_salary_rule_id' => null,
                'action_type' => 'manager.fixed_salary_accrued',
                'source_type' => $log->getMorphClass(),
                'source_id' => $log->id,
                'amount' => $manager->fixed_salary_amount,
                'occurred_at' => $log->created_at,
            ]);

            $created++;
        }

        return $created;
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('staff_users', function (Blueprint $table) {
            // Null for every existing general-purpose staff account (super admins and
            // custom-preset staff created through the existing Staff page) — this is only
            // ever set for an account created through the new Staff Management section, and
            // fixes that account to exactly one of the four roles for the rest of its life.
            // See App\Support\RolePermissions — a role's permissions are a hardcoded set, not
            // editable through a permission preset, so a role-scoped account can never be
            // widened into unrestricted admin access by a preset change.
            $table->string('role')->nullable()->after('is_super_admin');
            // How this account's salary is computed; only meaningful once role is set.
            // 'fixed_monthly': fixed_salary_amount is paid out once per calendar month.
            // 'per_action': a StaffSalaryRule row (created alongside this account) pays a
            // fixed amount per eligible action — tournament created, credentials published,
            // result published, or a Customer Support action, depending on role.
            // 'custom': no automatic rule; admin manages StaffSalaryRule rows for this staff
            // member directly from the existing Salary Rules page.
            $table->string('salary_type')->nullable()->after('role');
            $table->decimal('fixed_salary_amount', 10, 2)->nullable()->after('salary_type');

            $table->index('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('staff_users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'salary_type', 'fixed_salary_amount']);
        });
    }
};

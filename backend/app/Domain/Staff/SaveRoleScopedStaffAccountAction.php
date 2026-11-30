<?php

namespace App\Domain\Staff;

use App\Models\AuditLog;
use App\Models\StaffUser;
use App\Support\RolePermissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Creates or updates a Staff Management account — one of the four fixed roles (see
 * RolePermissions), never a general-purpose admin. A role-scoped account's permissions come
 * entirely from its role (RolePermissions::for()), never from a permission_preset_id, which
 * this always leaves null; nothing here lets a caller set role, salary or permissions to
 * anything other than what the acting admin explicitly passes in, and a staff member editing
 * their own account never reaches this action (every Staff Management route requires
 * staff.manage, which a role-scoped account never has).
 */
class SaveRoleScopedStaffAccountAction
{
    /**
     * @throws ValidationException
     */
    public function execute(
        ?StaffUser $existing,
        string $role,
        string $displayName,
        string $username,
        ?string $password,
        bool $isActive,
        StaffUser $actor,
    ): StaffUser {
        if (! in_array($role, RolePermissions::ALL_ROLES, true)) {
            throw ValidationException::withMessages(['role' => 'Unknown staff role.']);
        }

        $rules = [
            'displayName' => ['required', 'string', 'max:255'],
            'username' => $existing
                ? ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('staff_users', 'username')->ignore($existing->id)]
                : ['required', 'string', 'max:255', 'alpha_dash', 'unique:staff_users,username'],
            'password' => $existing ? ['nullable', 'string', 'min:8'] : ['required', 'string', 'min:8'],
        ];

        $validator = validator(compact('displayName', 'username', 'password'), $rules);
        $validator->validate();

        return DB::transaction(function () use ($existing, $role, $displayName, $username, $password, $isActive, $actor) {
            $staff = $existing ?? new StaffUser;
            $wasExisting = $staff->exists;

            $securityRelevantChange = $wasExisting && (
                $staff->is_active !== $isActive
                || ($password !== null && $password !== '')
            );

            $staff->display_name = $displayName;
            $staff->username = $username;
            $staff->role = $role;
            $staff->permission_preset_id = null;
            $staff->is_super_admin = false;
            $staff->is_active = $isActive;

            if ($password !== null && $password !== '') {
                $staff->password = $password;
            }

            $staff->save();

            if ($securityRelevantChange) {
                $staff->invalidateActiveSessions();
            }

            AuditLog::record($wasExisting ? 'staff.role_account_updated' : 'staff.role_account_created', $actor, $staff, [
                'role' => $role,
                'is_active' => $isActive,
                'password_changed' => $password !== null && $password !== '',
            ]);

            return $staff;
        });
    }
}

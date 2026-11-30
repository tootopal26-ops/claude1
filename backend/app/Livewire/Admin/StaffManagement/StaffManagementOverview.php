<?php

namespace App\Livewire\Admin\StaffManagement;

use App\Models\StaffSalaryEvent;
use App\Models\StaffUser;
use App\Support\RolePermissions;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Staff Management landing page: one card per role with real counts and total earned salary —
 * never placeholders, since this is read directly from staff_users and staff_salary_events.
 */
#[Layout('components.layouts.admin')]
class StaffManagementOverview extends Component
{
    public function mount(): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('staff.manage'), 403);
    }

    public function render()
    {
        $cards = collect(RolePermissions::ALL_ROLES)->map(function (string $role) {
            $staffIds = StaffUser::where('role', $role)->pluck('id');

            return [
                'role' => $role,
                'label' => RolePermissions::label($role),
                'total' => $staffIds->count(),
                'active' => StaffUser::where('role', $role)->where('is_active', true)->count(),
                'total_salary' => (string) StaffSalaryEvent::whereIn('staff_user_id', $staffIds)->sum('amount'),
            ];
        });

        return view('livewire.admin.staff-management.overview', ['cards' => $cards]);
    }
}

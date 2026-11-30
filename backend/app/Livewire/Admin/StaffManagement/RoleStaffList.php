<?php

namespace App\Livewire\Admin\StaffManagement;

use App\Models\StaffSalaryEvent;
use App\Models\StaffUser;
use App\Support\RolePermissions;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class RoleStaffList extends Component
{
    use WithPagination;

    public string $role;

    public function mount(string $role): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('staff.manage'), 403);
        abort_unless(in_array($role, RolePermissions::ALL_ROLES, true), 404);

        $this->role = $role;
    }

    public function render()
    {
        $staff = StaffUser::where('role', $this->role)
            ->orderBy('display_name')
            ->paginate(15);

        $earnedByStaffId = StaffSalaryEvent::whereIn('staff_user_id', $staff->pluck('id'))
            ->selectRaw('staff_user_id, sum(amount) as total')
            ->groupBy('staff_user_id')
            ->pluck('total', 'staff_user_id');

        return view('livewire.admin.staff-management.role-staff-list', [
            'staff' => $staff,
            'earnedByStaffId' => $earnedByStaffId,
            'roleLabel' => RolePermissions::label($this->role),
        ]);
    }
}

<?php

namespace App\Livewire\Staff;

use App\Domain\Staff\CustomerSupportWalletAdjustmentAction;
use App\Models\AuditLog;
use App\Models\StaffSalaryEvent;
use App\Models\StaffSalarySettlement;
use App\Models\StaffUser;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * A Customer Support account's own dashboard: quick links to the existing Players/
 * Notifications pages it already has permission for, its own activity history, and its
 * salary. Wallet adjustment itself happens on the existing player detail page (Admin >
 * Players > a player) via CustomerSupportWalletAdjustmentAction, which enforces the 25-coin
 * daily limit for this role specifically.
 */
#[Layout('components.layouts.admin')]
class CustomerSupportDashboard extends Component
{
    use WithPagination;

    public function mount(): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('customer_support.dashboard'), 403);
    }

    public function render()
    {
        /** @var StaffUser $staff */
        $staff = Auth::guard('staff')->user();

        $activity = AuditLog::query()
            ->with('subject')
            ->where('actor_type', $staff->getMorphClass())
            ->where('actor_id', $staff->id)
            ->whereIn('action', [
                'customer_support.coins_added', 'customer_support.coins_deducted',
                'customer_support.coins_rejected', 'customer_support.notification_sent',
            ])
            ->latest('id')
            ->paginate(15);

        $totalEarned = (string) StaffSalaryEvent::where('staff_user_id', $staff->id)->sum('amount');
        $pending = (string) StaffSalarySettlement::where('staff_user_id', $staff->id)->where('status', 'pending')->sum('total_amount');
        $paid = (string) StaffSalarySettlement::where('staff_user_id', $staff->id)->where('status', 'paid')->sum('total_amount');
        $eligibleActions = StaffSalaryEvent::where('staff_user_id', $staff->id)->count();

        return view('livewire.staff.customer-support-dashboard', [
            'activity' => $activity,
            'dailyAddLimit' => CustomerSupportWalletAdjustmentAction::DAILY_ADD_LIMIT,
            'totalEarned' => $totalEarned,
            'pendingSalary' => $pending,
            'paidSalary' => $paid,
            'eligibleActions' => $eligibleActions,
        ]);
    }
}

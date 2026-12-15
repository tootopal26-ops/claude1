<?php

namespace App\Livewire\Staff;

use App\Domain\Settings\PlatformSettingsService;
use App\Models\StaffSalaryEvent;
use App\Models\StaffSalarySettlement;
use App\Models\StaffUser;
use App\Models\Tournament;
use App\Models\WithdrawalRequest;
use App\View\StaffPortalNavigation;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * The Manager portal's home page (manager.{root}/home) — a Manager's own dashboard.
 * Tournament/withdrawal/notification management reuse the existing admin Livewire
 * components directly (see RolePermissions — a Manager simply holds those pages'
 * permissions, now mounted under routes/manager.php instead of inside the Admin
 * portal), so this page itself only covers what's genuinely new to Manager: the
 * global automatic-tournament-generation switch and this account's own salary
 * overview.
 */
class ManagerDashboard extends Component
{
    public bool $autoGenerationEnabled = true;

    public function mount(PlatformSettingsService $settings): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('manager.dashboard'), 403);

        $this->autoGenerationEnabled = (bool) $settings->get('tournament_auto_generation_enabled');
    }

    public function save(PlatformSettingsService $settings): void
    {
        /** @var StaffUser $actor */
        $actor = Auth::guard('staff')->user();
        // Livewire action methods are reachable directly through Livewire's own update
        // endpoint, which the route's permission:manager.dashboard middleware never covers
        // (that only guards the initial page load) — every mutating method re-checks.
        abort_unless($actor->hasPermission('manager.dashboard'), 403);
        $settings->set('tournament_auto_generation_enabled', $this->autoGenerationEnabled, $actor);

        session()->flash('status', 'Automatic tournament creation '.($this->autoGenerationEnabled ? 'enabled' : 'disabled').'.');
    }

    public function render()
    {
        /** @var StaffUser $staff */
        $staff = Auth::guard('staff')->user();

        $totalEarned = (string) StaffSalaryEvent::where('staff_user_id', $staff->id)->sum('amount');
        $pending = (string) StaffSalarySettlement::where('staff_user_id', $staff->id)->where('status', 'pending')->sum('total_amount');
        $paid = (string) StaffSalarySettlement::where('staff_user_id', $staff->id)->where('status', 'paid')->sum('total_amount');
        $eligibleActions = StaffSalaryEvent::where('staff_user_id', $staff->id)->count();

        $settlements = StaffSalarySettlement::where('staff_user_id', $staff->id)->orderByDesc('period_start')->limit(12)->get();

        return view('livewire.staff.manager-dashboard', [
            'totalEarned' => $totalEarned,
            'pendingSalary' => $pending,
            'paidSalary' => $paid,
            'eligibleActions' => $eligibleActions,
            'settlements' => $settlements,
            'pendingWithdrawals' => WithdrawalRequest::where('status', 'pending')->count(),
            'upcomingTournaments' => Tournament::where('status', 'upcoming')->count(),
            'ongoingTournaments' => Tournament::where('status', 'ongoing')->count(),
        ])->layout('components.layouts.admin', [
            'navGroups' => StaffPortalNavigation::manager(),
            'portalLabel' => 'Manager Portal',
            'roleLabel' => 'Manager',
        ]);
    }
}

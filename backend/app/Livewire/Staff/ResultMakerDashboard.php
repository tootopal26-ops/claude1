<?php

namespace App\Livewire\Staff;

use App\Models\StaffSalaryEvent;
use App\Models\StaffSalarySettlement;
use App\Models\StaffUser;
use App\Models\Tournament;
use App\View\StaffPortalNavigation;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * The Result Updater portal's home page (results.{root}/home). A Result Maker sees only
 * tournaments belonging to its assigned games, split the same way as Worker — Upcoming
 * (not yet ongoing) and Ongoing (ready to score). "Update Result" reuses the existing
 * TournamentResults page directly (see its assertCanAct(), which restricts a Result
 * Maker-role account to its own assigned games).
 */
class ResultMakerDashboard extends Component
{
    public function mount(): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('result_maker.dashboard'), 403);
    }

    public function render()
    {
        /** @var StaffUser $staff */
        $staff = Auth::guard('staff')->user();

        $assignedGameIds = $staff->gameAssignments()->pluck('game_id');

        $base = Tournament::query()
            ->with('game')
            ->withCount(['entries as joined_slots_count' => fn ($query) => $query->where('status', 'confirmed')])
            ->whereIn('game_id', $assignedGameIds);

        $upcoming = (clone $base)->where('status', 'upcoming')->orderBy('scheduled_start_at')->get();
        $ongoing = (clone $base)->where('status', 'ongoing')->orderBy('scheduled_start_at')->get();

        $totalEarned = (string) StaffSalaryEvent::where('staff_user_id', $staff->id)->sum('amount');
        $pending = (string) StaffSalarySettlement::where('staff_user_id', $staff->id)->where('status', 'pending')->sum('total_amount');
        $paid = (string) StaffSalarySettlement::where('staff_user_id', $staff->id)->where('status', 'paid')->sum('total_amount');
        $eligibleActions = StaffSalaryEvent::where('staff_user_id', $staff->id)->where('action_type', 'tournament.results_published')->count();
        $rate = (string) ($staff->salaryRules()->where('action_type', 'tournament.results_published')->value('amount_per_action') ?? '0.00');

        return view('livewire.staff.result-maker-dashboard', [
            'upcoming' => $upcoming,
            'ongoing' => $ongoing,
            'rate' => $rate,
            'totalEarned' => $totalEarned,
            'pendingSalary' => $pending,
            'paidSalary' => $paid,
            'eligibleActions' => $eligibleActions,
        ])->layout('components.layouts.admin', [
            'navGroups' => StaffPortalNavigation::resultMaker(),
            'portalLabel' => 'Result Updater Portal',
            'roleLabel' => 'Result Updater',
        ]);
    }
}

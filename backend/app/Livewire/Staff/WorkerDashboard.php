<?php

namespace App\Livewire\Staff;

use App\Domain\Tournament\ReleaseCredentialsAction;
use App\Domain\Tournament\UpdateTournamentCredentialAction;
use App\Models\StaffSalaryEvent;
use App\Models\StaffSalarySettlement;
use App\Models\StaffUser;
use App\Models\Tournament;
use App\View\StaffPortalNavigation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * The Worker portal's home page (worker.{root}/home). A Worker sees and may act on only
 * tournaments belonging to their one assigned game (StaffUser::gameAssignments) — every
 * method here re-checks the assignment itself, not just the worker.dashboard
 * permission, since that permission alone would let a Worker call this on any
 * tournament ID by guessing it.
 */
class WorkerDashboard extends Component
{
    public ?int $publishingTournamentId = null;

    public string $roomId = '';

    public string $roomPassword = '';

    public ?int $updatingTournamentId = null;

    public string $updateRoomId = '';

    public string $updateRoomPassword = '';

    public ?string $formError = null;

    public function mount(): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('worker.dashboard'), 403);
    }

    private function assignedTournament(int $tournamentId): Tournament
    {
        /** @var StaffUser $staff */
        $staff = Auth::guard('staff')->user();
        // Re-checked here, not just in mount(): Livewire action methods are reachable
        // directly through Livewire's own update endpoint, which route middleware never
        // covers — and isAssignedToGame() alone isn't enough, since a stale assignment
        // row could outlive a staff member being moved off the Worker role.
        abort_unless($staff->hasPermission('worker.dashboard'), 403);

        $tournament = Tournament::findOrFail($tournamentId);
        abort_unless($staff->isAssignedToGame($tournament->game_id), 403, 'This tournament is not assigned to you.');

        return $tournament;
    }

    public function openPublish(int $tournamentId): void
    {
        $this->assignedTournament($tournamentId);
        $this->formError = null;
        $this->roomId = '';
        $this->roomPassword = '';
        $this->publishingTournamentId = $tournamentId;
    }

    public function publish(ReleaseCredentialsAction $action): void
    {
        if ($this->publishingTournamentId === null) {
            return;
        }

        $this->formError = null;
        $tournament = $this->assignedTournament($this->publishingTournamentId);

        if ($this->roomId === '' || $this->roomPassword === '') {
            $this->formError = 'Both Room ID and Room Password are required.';

            return;
        }

        try {
            $action->execute($tournament, $this->roomId, $this->roomPassword, Auth::guard('staff')->user());
        } catch (ValidationException $exception) {
            $this->formError = collect($exception->errors())->flatten()->first();

            return;
        }

        $this->publishingTournamentId = null;
        session()->flash('status', "Room credentials published for \"{$tournament->title}\".");
    }

    public function openUpdate(int $tournamentId): void
    {
        $this->assignedTournament($tournamentId);
        $this->formError = null;
        $this->updateRoomId = '';
        $this->updateRoomPassword = '';
        $this->updatingTournamentId = $tournamentId;
    }

    public function update(UpdateTournamentCredentialAction $action): void
    {
        if ($this->updatingTournamentId === null) {
            return;
        }

        $this->formError = null;
        $tournament = $this->assignedTournament($this->updatingTournamentId);

        try {
            $action->execute($tournament, $this->updateRoomId ?: null, $this->updateRoomPassword ?: null, Auth::guard('staff')->user());
        } catch (ValidationException $exception) {
            $this->formError = collect($exception->errors())->flatten()->first();

            return;
        }

        $this->updatingTournamentId = null;
        session()->flash('status', "Room credentials updated for \"{$tournament->title}\".");
    }

    public function render()
    {
        /** @var StaffUser $staff */
        $staff = Auth::guard('staff')->user();

        $assignedGameIds = $staff->gameAssignments()->pluck('game_id');

        $base = Tournament::query()
            ->with(['game', 'credential'])
            ->withCount(['entries as joined_slots_count' => fn ($query) => $query->where('status', 'confirmed')])
            ->whereIn('game_id', $assignedGameIds)
            ->whereIn('status', ['upcoming', 'ongoing']);

        $upcoming = (clone $base)->whereNull('credentials_released_at')->orderBy('scheduled_start_at')->get();
        $ongoing = (clone $base)->whereNotNull('credentials_released_at')->orderBy('scheduled_start_at')->get();

        $totalEarned = (string) StaffSalaryEvent::where('staff_user_id', $staff->id)->sum('amount');
        $pending = (string) StaffSalarySettlement::where('staff_user_id', $staff->id)->where('status', 'pending')->sum('total_amount');
        $paid = (string) StaffSalarySettlement::where('staff_user_id', $staff->id)->where('status', 'paid')->sum('total_amount');
        $eligibleActions = StaffSalaryEvent::where('staff_user_id', $staff->id)->where('action_type', 'tournament.credentials_released')->count();
        $rate = (string) ($staff->salaryRules()->where('action_type', 'tournament.credentials_released')->value('amount_per_action') ?? '0.00');

        return view('livewire.staff.worker-dashboard', [
            'upcoming' => $upcoming,
            'ongoing' => $ongoing,
            'rate' => $rate,
            'totalEarned' => $totalEarned,
            'pendingSalary' => $pending,
            'paidSalary' => $paid,
            'eligibleActions' => $eligibleActions,
        ])->layout('components.layouts.admin', [
            'navGroups' => StaffPortalNavigation::worker(),
            'portalLabel' => 'Worker Portal',
            'roleLabel' => 'Worker',
        ]);
    }
}

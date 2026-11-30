<?php

namespace App\Livewire\Admin\StaffManagement;

use App\Domain\Staff\SaveRoleScopedStaffAccountAction;
use App\Models\Game;
use App\Models\StaffSalaryRule;
use App\Models\StaffTournamentAssignment;
use App\Models\StaffUser;
use App\Models\Tournament;
use App\Support\Portal;
use App\Support\RolePermissions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Add/Edit for all four Staff Management roles. The account itself (name, username,
 * password, active status) is identical across roles (SaveRoleScopedStaffAccountAction); what
 * differs is salary configuration and, for Worker/Result Maker, which tournaments they may
 * act on — handled here per role rather than via four near-identical components.
 */
#[Layout('components.layouts.admin')]
class RoleForm extends Component
{
    public ?StaffUser $staffUser = null;

    public string $role;

    public string $displayName = '';

    public string $username = '';

    public string $password = '';

    public bool $isActive = true;

    // Manager
    public string $managerSalaryType = 'per_action';

    public string $managerFixedAmount = '';

    public string $managerPerTournamentRate = '';

    // Worker / Result Maker: tournament assignment + their one salary rate
    public ?int $gameFilterId = null;

    public string $tournamentSearch = '';

    /** @var array<int, int> */
    public array $selectedTournamentIds = [];

    public string $workerRate = '';

    public string $resultMakerRate = '';

    // Customer Support
    public string $csAddRate = '';

    public string $csDeductRate = '';

    public string $csNotifyRate = '';

    public ?string $formError = null;

    public function mount(string $role, ?StaffUser $staffUser = null): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('staff.manage'), 403);
        abort_unless(in_array($role, RolePermissions::ALL_ROLES, true), 404);

        $this->role = $role;
        $this->staffUser = $staffUser;

        if ($staffUser === null) {
            return;
        }

        $this->displayName = $staffUser->display_name;
        $this->username = $staffUser->username;
        $this->isActive = $staffUser->is_active;

        $rule = fn (string $actionType) => StaffSalaryRule::where('staff_user_id', $staffUser->id)->where('action_type', $actionType)->value('amount_per_action');

        if ($role === RolePermissions::MANAGER) {
            $this->managerSalaryType = $staffUser->salary_type ?? 'per_action';
            $this->managerFixedAmount = $staffUser->fixed_salary_amount !== null ? (string) $staffUser->fixed_salary_amount : '';
            $this->managerPerTournamentRate = (string) ($rule('tournament.created') ?? '');
        } elseif ($role === RolePermissions::WORKER) {
            $this->workerRate = (string) ($rule('tournament.credentials_released') ?? '');
            $this->selectedTournamentIds = $staffUser->tournamentAssignments()->pluck('tournament_id')->all();
        } elseif ($role === RolePermissions::RESULT_MAKER) {
            $this->resultMakerRate = (string) ($rule('tournament.results_published') ?? '');
            $this->selectedTournamentIds = $staffUser->tournamentAssignments()->pluck('tournament_id')->all();
        } elseif ($role === RolePermissions::CUSTOMER_SUPPORT) {
            $this->csAddRate = (string) ($rule('customer_support.coins_added') ?? '');
            $this->csDeductRate = (string) ($rule('customer_support.coins_deducted') ?? '');
            $this->csNotifyRate = (string) ($rule('customer_support.notification_sent') ?? '');
        }
    }

    public function toggleTournament(int $tournamentId): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('staff.manage'), 403);

        if (in_array($tournamentId, $this->selectedTournamentIds, true)) {
            $this->selectedTournamentIds = array_values(array_diff($this->selectedTournamentIds, [$tournamentId]));
        } else {
            $this->selectedTournamentIds[] = $tournamentId;
        }
    }

    public function save(SaveRoleScopedStaffAccountAction $action): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('staff.manage'), 403);

        $this->formError = null;
        $actor = Auth::guard('staff')->user();

        if ($this->role === RolePermissions::MANAGER) {
            if (! in_array($this->managerSalaryType, ['fixed_monthly', 'per_action', 'custom'], true)) {
                $this->formError = 'Choose a salary type.';

                return;
            }
            if ($this->managerSalaryType === 'fixed_monthly' && ! $this->isPositiveAmount($this->managerFixedAmount)) {
                $this->formError = 'Enter a fixed monthly salary amount greater than zero.';

                return;
            }
            if ($this->managerSalaryType === 'per_action' && ! $this->isPositiveAmount($this->managerPerTournamentRate)) {
                $this->formError = 'Enter a salary-per-tournament amount greater than zero.';

                return;
            }
        }

        if ($this->role === RolePermissions::WORKER && ! $this->isPositiveAmount($this->workerRate)) {
            $this->formError = 'Enter a salary-per-tournament amount greater than zero.';

            return;
        }

        if ($this->role === RolePermissions::RESULT_MAKER && ! $this->isPositiveAmount($this->resultMakerRate)) {
            $this->formError = 'Enter a salary-per-result amount greater than zero.';

            return;
        }

        try {
            $staff = $action->execute(
                $this->staffUser,
                $this->role,
                $this->displayName,
                $this->username,
                $this->password !== '' ? $this->password : null,
                $this->isActive,
                $actor,
            );
        } catch (ValidationException $exception) {
            $this->formError = collect($exception->errors())->flatten()->first();

            return;
        }

        DB::transaction(function () use ($staff, $actor) {
            match ($this->role) {
                RolePermissions::MANAGER => $this->saveManagerConfig($staff, $actor),
                RolePermissions::WORKER => $this->saveSingleRateAndAssignments($staff, 'tournament.credentials_released', $this->workerRate, $actor),
                RolePermissions::RESULT_MAKER => $this->saveSingleRateAndAssignments($staff, 'tournament.results_published', $this->resultMakerRate, $actor),
                RolePermissions::CUSTOMER_SUPPORT => $this->saveCustomerSupportRates($staff, $actor),
                default => null,
            };
        });

        session()->flash('status', "{$staff->display_name} saved.");
        $this->redirectRoute(Portal::routeName('staff-management.role'), ['role' => $this->role], navigate: false);
    }

    private function saveManagerConfig(StaffUser $staff, StaffUser $actor): void
    {
        $staff->salary_type = $this->managerSalaryType;
        $staff->fixed_salary_amount = $this->managerSalaryType === 'fixed_monthly' ? $this->managerFixedAmount : null;
        $staff->save();

        if ($this->managerSalaryType === 'per_action') {
            $this->upsertRule($staff, 'tournament.created', $this->managerPerTournamentRate, $actor);
        } else {
            StaffSalaryRule::where('staff_user_id', $staff->id)->where('action_type', 'tournament.created')->update(['is_active' => false]);
        }
    }

    private function saveSingleRateAndAssignments(StaffUser $staff, string $actionType, string $rate, StaffUser $actor): void
    {
        $this->upsertRule($staff, $actionType, $rate, $actor);

        $existing = $staff->tournamentAssignments()->pluck('tournament_id')->all();
        $toAdd = array_diff($this->selectedTournamentIds, $existing);
        $toRemove = array_diff($existing, $this->selectedTournamentIds);

        foreach ($toAdd as $tournamentId) {
            StaffTournamentAssignment::create([
                'staff_user_id' => $staff->id,
                'tournament_id' => $tournamentId,
                'assigned_by_staff_id' => $actor->id,
            ]);
        }

        if ($toRemove !== []) {
            $staff->tournamentAssignments()->whereIn('tournament_id', $toRemove)->delete();
        }
    }

    private function saveCustomerSupportRates(StaffUser $staff, StaffUser $actor): void
    {
        $this->upsertOrDeactivateRule($staff, 'customer_support.coins_added', $this->csAddRate, $actor);
        $this->upsertOrDeactivateRule($staff, 'customer_support.coins_deducted', $this->csDeductRate, $actor);
        $this->upsertOrDeactivateRule($staff, 'customer_support.notification_sent', $this->csNotifyRate, $actor);
    }

    private function upsertRule(StaffUser $staff, string $actionType, string $amount, StaffUser $actor): void
    {
        StaffSalaryRule::updateOrCreate(
            ['staff_user_id' => $staff->id, 'action_type' => $actionType],
            ['amount_per_action' => $amount, 'is_active' => true, 'created_by_staff_id' => $actor->id],
        );
    }

    private function upsertOrDeactivateRule(StaffUser $staff, string $actionType, string $amount, StaffUser $actor): void
    {
        if (! $this->isPositiveAmount($amount)) {
            StaffSalaryRule::where('staff_user_id', $staff->id)->where('action_type', $actionType)->update(['is_active' => false]);

            return;
        }

        $this->upsertRule($staff, $actionType, $amount, $actor);
    }

    private function isPositiveAmount(string $value): bool
    {
        return is_numeric($value) && (float) $value > 0;
    }

    public function render()
    {
        $tournaments = collect();

        if (in_array($this->role, [RolePermissions::WORKER, RolePermissions::RESULT_MAKER], true)) {
            $tournaments = Tournament::query()
                ->with('game')
                ->whereIn('status', ['upcoming', 'ongoing'])
                ->when($this->gameFilterId, fn ($query) => $query->where('game_id', $this->gameFilterId))
                ->when($this->tournamentSearch !== '', fn ($query) => $query->where('title', 'like', '%'.$this->tournamentSearch.'%'))
                ->orderBy('scheduled_start_at')
                ->limit(100)
                ->get();
        }

        return view('livewire.admin.staff-management.role-form', [
            'roleLabel' => RolePermissions::label($this->role),
            'games' => Game::orderBy('name')->get(),
            'tournaments' => $tournaments,
            'selectedTournaments' => $this->selectedTournamentIds !== []
                ? Tournament::with('game')->whereIn('id', $this->selectedTournamentIds)->get()
                : collect(),
        ]);
    }
}

<?php

namespace App\Livewire\Admin\StaffManagement;

use App\Domain\Staff\SaveRoleScopedStaffAccountAction;
use App\Models\Game;
use App\Models\StaffGameAssignment;
use App\Models\StaffSalaryRule;
use App\Models\StaffUser;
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
 * differs is salary configuration and, for Worker/Result Maker, which game(s) they may act
 * on — handled here per role rather than via four near-identical components.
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

    // Worker / Result Maker: game assignment (Worker: exactly one; Result Maker: one or
    // more) + their one salary rate.
    /** @var array<int, int> */
    public array $selectedGameIds = [];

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
            $this->selectedGameIds = $staffUser->gameAssignments()->pluck('game_id')->all();
        } elseif ($role === RolePermissions::RESULT_MAKER) {
            $this->resultMakerRate = (string) ($rule('tournament.results_published') ?? '');
            $this->selectedGameIds = $staffUser->gameAssignments()->pluck('game_id')->all();
        } elseif ($role === RolePermissions::CUSTOMER_SUPPORT) {
            $this->csAddRate = (string) ($rule('customer_support.coins_added') ?? '');
            $this->csDeductRate = (string) ($rule('customer_support.coins_deducted') ?? '');
            $this->csNotifyRate = (string) ($rule('customer_support.notification_sent') ?? '');
        }
    }

    public function toggleGame(int $gameId): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('staff.manage'), 403);

        if ($this->role === RolePermissions::WORKER) {
            // A Worker may be assigned to exactly one game — picking a new one replaces it.
            $this->selectedGameIds = in_array($gameId, $this->selectedGameIds, true) ? [] : [$gameId];

            return;
        }

        if (in_array($gameId, $this->selectedGameIds, true)) {
            $this->selectedGameIds = array_values(array_diff($this->selectedGameIds, [$gameId]));
        } else {
            $this->selectedGameIds[] = $gameId;
        }
    }

    public function save(SaveRoleScopedStaffAccountAction $action): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('staff.manage'), 403);

        $this->formError = null;
        $actor = Auth::guard('staff')->user();
        $isCreate = $this->staffUser === null;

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

        if ($this->role === RolePermissions::WORKER) {
            if (! $this->isPositiveAmount($this->workerRate)) {
                $this->formError = 'Enter a salary-per-tournament amount greater than zero.';

                return;
            }
            if (count($this->selectedGameIds) !== 1) {
                $this->formError = 'Select exactly one game for this Worker account.';

                return;
            }
        }

        if ($this->role === RolePermissions::RESULT_MAKER) {
            if (! $this->isPositiveAmount($this->resultMakerRate)) {
                $this->formError = 'Enter a salary-per-result amount greater than zero.';

                return;
            }
            if ($this->selectedGameIds === []) {
                $this->formError = 'Select at least one game for this Result Updater account.';

                return;
            }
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
                RolePermissions::WORKER => $this->saveRateAndGameAssignments($staff, 'tournament.credentials_released', $this->workerRate, $actor),
                RolePermissions::RESULT_MAKER => $this->saveRateAndGameAssignments($staff, 'tournament.results_published', $this->resultMakerRate, $actor),
                RolePermissions::CUSTOMER_SUPPORT => $this->saveCustomerSupportRates($staff, $actor),
                default => null,
            };
        });

        session()->flash('status', "{$staff->display_name} saved.");

        if ($isCreate) {
            session()->flash('accountCreated', [
                'display_name' => $staff->display_name,
                'role_label' => RolePermissions::label($this->role),
                'login_url' => Portal::loginUrl($this->role),
                'username' => $staff->username,
            ]);
        }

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

    private function saveRateAndGameAssignments(StaffUser $staff, string $actionType, string $rate, StaffUser $actor): void
    {
        $this->upsertRule($staff, $actionType, $rate, $actor);

        $existing = $staff->gameAssignments()->pluck('game_id')->all();
        $toAdd = array_diff($this->selectedGameIds, $existing);
        $toRemove = array_diff($existing, $this->selectedGameIds);

        foreach ($toAdd as $gameId) {
            StaffGameAssignment::create([
                'staff_user_id' => $staff->id,
                'game_id' => $gameId,
                'assigned_by_staff_id' => $actor->id,
            ]);
        }

        if ($toRemove !== []) {
            $staff->gameAssignments()->whereIn('game_id', $toRemove)->delete();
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
        return view('livewire.admin.staff-management.role-form', [
            'roleLabel' => RolePermissions::label($this->role),
            'games' => Game::orderBy('name')->get(),
        ]);
    }
}

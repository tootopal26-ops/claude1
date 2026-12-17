<?php

namespace App\Livewire\Admin;

use App\Domain\Staff\CustomerSupportWalletAdjustmentAction;
use App\Domain\Wallet\InsufficientWalletBalanceException;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Portal;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class UserShow extends Component
{
    public User $user;

    public string $adjustDirection = 'add';

    public string $adjustAmount = '';

    public string $adjustBalance = 'deposit';

    public string $adjustReason = '';

    public ?string $adjustError = null;

    public string $fullNameInput = '';

    public string $newPassword = '';

    public string $newPassword_confirmation = '';

    public function mount(User $user): void
    {
        $this->user = $user;
        $this->fullNameInput = (string) $user->full_name;
    }

    /**
     * A player's full name is an optional annotation (the app never collects it at sign-up) —
     * gated the same as Ban/Unban since both are "change this account's basic standing",
     * not the narrower view-only users.view.
     */
    public function saveFullName(): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('users.ban'), 403);

        $this->validate(['fullNameInput' => ['nullable', 'string', 'max:255']]);

        $this->user->full_name = trim($this->fullNameInput) ?: null;
        $this->user->save();

        session()->flash('status', 'Full name updated.');
    }

    /**
     * Sets a new password via secure backend recovery and immediately revokes every
     * existing session (Sanctum token) for this player, the same way a staff password
     * reset invalidates that staff member's active sessions.
     */
    public function resetPassword(): void
    {
        $actor = Auth::guard('staff')->user();
        abort_unless($actor->hasPermission('passwords.reset'), 403);

        $this->validate(['newPassword' => ['required', 'string', 'min:8', 'confirmed']]);

        $this->user->password = $this->newPassword;
        $this->user->save();
        $this->user->tokens()->delete();

        AuditLog::record('user.password_reset', $actor, $this->user);

        $this->reset(['newPassword', 'newPassword_confirmation']);
        session()->flash('status', "{$this->user->username}'s password has been reset. They are signed out everywhere.");
    }

    /**
     * Soft deletes only — every wallet, deposit, withdrawal and tournament record this
     * player has stays in the database (financial/tournament history is never destroyed),
     * and the account simply stops resolving for sign-in or appearing in the active list.
     */
    public function deleteUser(): void
    {
        $actor = Auth::guard('staff')->user();
        abort_unless($actor->hasPermission('users.delete'), 403);

        $username = $this->user->username;

        AuditLog::record('user.deleted', $actor, $this->user, ['username' => $username]);

        $this->user->tokens()->delete();
        $this->user->delete();

        session()->flash('status', "\"{$username}\" was deleted.");

        $this->redirectRoute(Portal::routeName('users.index'), navigate: false);
    }

    public function toggleBan(): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('users.ban'), 403);

        $this->user->is_banned = ! $this->user->is_banned;
        $this->user->save();

        AuditLog::record(
            $this->user->is_banned ? 'user.banned' : 'user.unbanned',
            Auth::guard('staff')->user(),
            $this->user,
        );

        session()->flash('status', $this->user->is_banned
            ? "{$this->user->username} has been banned."
            : "{$this->user->username} has been unbanned.");
    }

    public function adjustWallet(CustomerSupportWalletAdjustmentAction $action): void
    {
        abort_unless(Auth::guard('staff')->user()->hasPermission('wallet.manage'), 403);

        $this->adjustError = null;

        $this->validate([
            'adjustAmount' => ['required', 'numeric', 'gt:0'],
            'adjustBalance' => ['required', 'in:deposit,winnings'],
            'adjustReason' => ['required', 'string', 'max:255'],
        ]);

        $signedAmount = $this->adjustDirection === 'subtract'
            ? bcmul($this->adjustAmount, '-1', 2)
            : bcadd($this->adjustAmount, '0', 2);

        try {
            // Enforces the Customer Support role's 25-coin-per-user-per-day addition limit
            // when the acting staff member holds that role; a no-op policy check for every
            // other staff member, who still goes through the same WalletService::
            // manualAdjust() underneath.
            $action->execute(
                $this->user,
                $signedAmount,
                $this->adjustBalance,
                $this->adjustReason,
                Auth::guard('staff')->user(),
            );
        } catch (InsufficientWalletBalanceException $exception) {
            $this->adjustError = $exception->getMessage();

            return;
        } catch (ValidationException $exception) {
            $this->adjustError = collect($exception->errors())->flatten()->first();

            return;
        }

        $this->reset(['adjustAmount', 'adjustReason']);
        session()->flash('status', 'Wallet adjustment applied.');
    }

    public function render()
    {
        $this->user->loadMissing('wallet', 'referredBy');

        $ledgerEntries = $this->user->wallet
            ? $this->user->wallet->ledgerEntries()->orderByDesc('created_at')->limit(20)->get()
            : collect();

        $tournamentEntries = $this->user->tournamentEntries()->with('tournament')->orderByDesc('created_at')->limit(10)->get();
        $depositHistory = $this->user->depositOrders()->orderByDesc('created_at')->limit(10)->get();
        $withdrawalHistory = $this->user->withdrawalRequests()->orderByDesc('created_at')->limit(10)->get();
        $referralsMadeCount = $this->user->referralsMade()->count();

        return view('livewire.admin.user-show', compact(
            'ledgerEntries', 'tournamentEntries', 'depositHistory', 'withdrawalHistory', 'referralsMadeCount',
        ));
    }
}

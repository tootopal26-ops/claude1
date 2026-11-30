<?php

namespace App\Domain\Staff;

use App\Domain\Wallet\InsufficientWalletBalanceException;
use App\Domain\Wallet\WalletService;
use App\Models\AuditLog;
use App\Models\StaffUser;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use App\Support\RolePermissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Wraps WalletService::manualAdjust() with the one rule specific to the Customer Support
 * role: a Customer Support-role account may never add more than 25 coins to the same user on
 * the same calendar day (Asia/Kolkata), counted per staff member per user — not a global cap,
 * and enforced against the ledger itself (every prior 'admin_adjustment' credit this exact
 * staff member made to this exact user today), so splitting one large addition into several
 * small ones can't bypass it. The limit applies only to adding coins, only for this role, and
 * only going forward: an admin or any other staff member with wallet.manage is unaffected.
 *
 * Also writes a second, role-specific audit entry ('customer_support.coins_added' /
 * '...coins_deducted' / '...coins_rejected') alongside WalletService's own generic
 * 'wallet.manual_adjustment' — this is what the Customer Support Activity report and this
 * role's salary rules (one rate for additions, a different one for deductions) key off, kept
 * separate from the shared admin-facing log so a rate change here can never affect a
 * non-Customer-Support adjustment.
 */
class CustomerSupportWalletAdjustmentAction
{
    public const int DAILY_ADD_LIMIT = 25;

    public function __construct(private readonly WalletService $wallet) {}

    /**
     * @throws ValidationException
     * @throws InsufficientWalletBalanceException
     */
    public function execute(User $user, string $signedAmount, string $balance, string $reason, StaffUser $actor): WalletLedgerEntry
    {
        $isAddition = bccomp($signedAmount, '0.00', 2) > 0;
        $isCustomerSupport = $actor->role === RolePermissions::CUSTOMER_SUPPORT;

        if (! ($isCustomerSupport && $isAddition)) {
            return $this->adjust($user, $signedAmount, $balance, $reason, $actor, $isCustomerSupport, $isAddition);
        }

        // The daily-limit check and the adjustment itself must be atomic: without this lock,
        // two concurrent additions for the same user by the same staff member could each read
        // "nothing added yet today", both pass the check, and together exceed the limit.
        // Locking the wallet row first — before reading today's total — serializes them; the
        // second request only proceeds once the first has committed its ledger entry, so it
        // sees the first one's amount already counted.
        return DB::transaction(function () use ($user, $signedAmount, $balance, $reason, $actor, $isCustomerSupport, $isAddition) {
            Wallet::query()->lockForUpdate()->firstOrCreate(['user_id' => $user->id]);

            $this->assertWithinDailyLimit($user, $signedAmount, $actor);

            return $this->adjust($user, $signedAmount, $balance, $reason, $actor, $isCustomerSupport, $isAddition);
        });
    }

    /**
     * @throws InsufficientWalletBalanceException
     */
    private function adjust(User $user, string $signedAmount, string $balance, string $reason, StaffUser $actor, bool $isCustomerSupport, bool $isAddition): WalletLedgerEntry
    {
        try {
            $entry = $this->wallet->manualAdjust($user, $signedAmount, $balance, $reason, $actor, (string) Str::uuid());
        } catch (InsufficientWalletBalanceException $exception) {
            if ($isCustomerSupport) {
                $this->logActivity($actor, $user, 'customer_support.coins_rejected', $signedAmount, 'failed', $exception->getMessage());
            }

            throw $exception;
        }

        if ($isCustomerSupport) {
            $this->logActivity($actor, $user, $isAddition ? 'customer_support.coins_added' : 'customer_support.coins_deducted', $signedAmount, 'success', null, $entry);
        }

        return $entry;
    }

    /**
     * @throws ValidationException
     */
    private function assertWithinDailyLimit(User $user, string $signedAmount, StaffUser $actor): void
    {
        $dayStart = now('Asia/Kolkata')->startOfDay();
        $dayEnd = now('Asia/Kolkata')->endOfDay();

        $alreadyAddedToday = (string) WalletLedgerEntry::query()
            ->where('type', 'admin_adjustment')
            ->where('created_by_staff_id', $actor->id)
            ->where('user_id', $user->id)
            ->where('amount', '>', 0)
            ->whereBetween('created_at', [$dayStart, $dayEnd])
            ->sum('amount');

        $wouldTotal = bcadd($alreadyAddedToday, $signedAmount, 2);

        if (bccomp($wouldTotal, (string) self::DAILY_ADD_LIMIT, 2) > 0) {
            $remaining = bcsub((string) self::DAILY_ADD_LIMIT, $alreadyAddedToday, 2);
            $remaining = bccomp($remaining, '0.00', 2) < 0 ? '0.00' : $remaining;

            $this->logActivity($actor, $user, 'customer_support.coins_rejected', $signedAmount, 'failed', "Daily limit exceeded (already added {$alreadyAddedToday} today; {$remaining} remaining).");

            throw ValidationException::withMessages([
                'adjustAmount' => "Daily limit reached: you may add at most {$remaining} more coin(s) to this player today.",
            ]);
        }
    }

    private function logActivity(StaffUser $actor, User $user, string $action, string $amount, string $status, ?string $failureReason, ?WalletLedgerEntry $entry = null): void
    {
        AuditLog::record($action, $actor, $user, array_filter([
            'amount' => $amount,
            'status' => $status,
            'failure_reason' => $failureReason,
            'ledger_entry_id' => $entry?->id,
        ], fn ($value) => $value !== null));
    }
}

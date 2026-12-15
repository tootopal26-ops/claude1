<?php

namespace App\Domain\Payments;

use App\Domain\Notifications\NotificationService;
use App\Domain\Referrals\ReferralService;
use App\Domain\Wallet\WalletService;
use App\Models\AuditLog;
use App\Models\DepositOrder;
use App\Models\PaymentProviderConfig;
use App\Models\PaymentWebhookEvent;
use App\Models\RiskAlert;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Orchestrates a deposit end to end: start an order with the gateway,
 * apply a webhook delivery exactly once, and reconcile via check-status
 * as the secure server-side fallback — the provider's own docs warn that
 * the browser callback redirect can be forged and must never be trusted
 * alone, which both handleWebhook() and reconcile() honor by always
 * confirming server-side before crediting anything.
 */
class DepositService
{
    public function __construct(
        private readonly PaymentGatewayInterface $gateway,
        private readonly WalletService $wallet,
        private readonly NotificationService $notifications,
        private readonly DepositBonusService $depositBonus,
        private readonly ReferralService $referrals,
    ) {}

    /**
     * @throws ValidationException
     */
    public function initiate(User $user, string $amount): DepositOrder
    {
        if (! is_numeric($amount) || bccomp($amount, '0.00', 2) <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Deposit amount must be greater than zero.',
            ]);
        }

        // Admin's "Payments active" switch (Admin > Payment Settings) must actually stop new
        // deposits, not just sit there — no row yet (fresh install, nobody's visited the page)
        // fails open, matching this provider's other admin-overridable default elsewhere in
        // this class (see AppServiceProvider's webhook_signature_header fallback).
        if (PaymentProviderConfig::where('provider', $this->gateway->providerName())->value('is_active') === false) {
            throw ValidationException::withMessages([
                'amount' => 'Deposits are temporarily unavailable. Please try again later.',
            ]);
        }

        $orderId = 'MM'.now()->format('Ymd').Str::upper(Str::random(8));

        $order = DepositOrder::create([
            'user_id' => $user->id,
            'amount' => $amount,
            'our_order_id' => $orderId,
            'provider' => $this->gateway->providerName(),
            'status' => 'pending',
        ]);

        try {
            $result = $this->gateway->createOrder($orderId, $amount, $user->username, $user->mobile);
        } catch (PaymentGatewayException $exception) {
            $order->status = 'failed';
            $order->save();

            throw ValidationException::withMessages([
                'amount' => "Could not start the deposit right now: {$exception->getMessage()}",
            ]);
        }

        $order->payment_url = $result['payment_url'];
        $order->provider_token = $result['token'];
        $order->expires_at = $result['expires_at'];
        $order->raw_create_response = $result['raw'];
        $order->save();

        AuditLog::record('deposit.initiated', $user, $order, ['amount' => $amount]);

        return $order;
    }

    /**
     * @throws PaymentGatewayException
     */
    public function handleWebhook(string $rawPayload, string $signature): void
    {
        if (! $this->gateway->verifyWebhookSignature($rawPayload, $signature)) {
            $attemptedOrderId = $this->extractOrderId($rawPayload);

            Log::warning('Payment webhook signature verification failed.', [
                'provider' => $this->gateway->providerName(),
                'order_id' => $attemptedOrderId,
            ]);

            // An invalid signature could be a misconfigured header name (see
            // PaymentProviderConfig) or someone probing the endpoint — either way it's worth
            // surfacing to staff, the same way a duplicate webhook is tracked below, rather
            // than only ever living in the application log.
            RiskAlert::create([
                'type' => 'payment_webhook_bad_signature',
                'risk_level' => 'medium',
                'target_user_id' => $attemptedOrderId !== null
                    ? DepositOrder::where('our_order_id', $attemptedOrderId)->value('user_id')
                    : null,
                'details' => ['provider' => $this->gateway->providerName(), 'order_id' => $attemptedOrderId],
            ]);

            throw new PaymentGatewayException('Webhook signature verification failed.');
        }

        $payload = json_decode($rawPayload, true);

        if (! is_array($payload) || ! isset($payload['order_id'])) {
            throw new PaymentGatewayException('Webhook payload is missing order_id.');
        }

        $orderId = (string) $payload['order_id'];
        $eventType = (string) ($payload['event'] ?? 'unknown');

        try {
            PaymentWebhookEvent::create([
                'provider' => $this->gateway->providerName(),
                'order_id' => $orderId,
                'event_type' => $eventType,
                'payload' => $payload,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Already processed this exact event — duplicate delivery. A
            // retried delivery is expected gateway behavior, not an
            // incident on its own, so this is low severity: visibility
            // for pattern tracking, not something that needs review.
            $order = DepositOrder::where('our_order_id', $orderId)->first();

            RiskAlert::create([
                'type' => 'duplicate_webhook',
                'risk_level' => 'low',
                'target_user_id' => $order?->user_id,
                'subject_type' => $order?->getMorphClass(),
                'subject_id' => $order?->id,
                'details' => ['provider' => $this->gateway->providerName(), 'order_id' => $orderId, 'event_type' => $eventType],
            ]);

            return;
        }

        $order = DepositOrder::where('our_order_id', $orderId)->first();

        if ($order === null) {
            return; // Webhook for an order we don't recognize.
        }

        if ($eventType === 'payment.success') {
            $this->markPaid(
                $order,
                isset($payload['utr']) ? (string) $payload['utr'] : null,
                null,
                isset($payload['amount']) ? number_format((float) $payload['amount'], 2, '.', '') : null,
            );
        }
    }

    public function reconcile(DepositOrder $order): DepositOrder
    {
        if ($order->status !== 'pending') {
            return $order;
        }

        // The gateway webhook (handleWebhook() above) is the primary way a
        // deposit gets marked paid; this check-status call is only a
        // same-request freshness check for whoever's polling. A gateway
        // hiccup here should leave the order exactly as it was — still
        // reconcilable on the next poll or by the webhook — rather than
        // failing the whole status request the player is waiting on.
        try {
            $status = $this->gateway->checkStatus($order->our_order_id);
        } catch (PaymentGatewayException $exception) {
            Log::warning('Deposit reconcile check-status call failed; returning the order\'s last-known state.', [
                'deposit_order_id' => $order->id,
                'our_order_id' => $order->our_order_id,
                'error' => $exception->getMessage(),
            ]);

            return $order;
        }

        if ($status['payment_status'] === 'success') {
            $this->markPaid($order, $status['utr'], $status['gateway_txn_id'], $status['amount']);
        } elseif (in_array($status['payment_status'], ['expired', 'failed'], true)) {
            $locked = DepositOrder::query()->lockForUpdate()->find($order->id);

            if ($locked !== null && $locked->status === 'pending') {
                $locked->status = $status['payment_status'];
                $locked->save();
            }
        }

        return $order->fresh();
    }

    private function extractOrderId(string $rawPayload): ?string
    {
        $payload = json_decode($rawPayload, true);

        return is_array($payload) && isset($payload['order_id']) ? (string) $payload['order_id'] : null;
    }

    private function markPaid(DepositOrder $order, ?string $utr, ?string $gatewayTxnId, ?string $reportedAmount): void
    {
        $bonusAmount = null;
        $releasedReferral = null;

        $credited = DB::transaction(function () use ($order, $utr, $gatewayTxnId, $reportedAmount, &$bonusAmount, &$releasedReferral) {
            $locked = DepositOrder::query()->lockForUpdate()->find($order->id);

            if ($locked === null || $locked->status === 'success') {
                return false;
            }

            if ($reportedAmount !== null && bccomp($reportedAmount, (string) $locked->amount, 2) !== 0) {
                RiskAlert::create([
                    'type' => 'deposit_amount_mismatch',
                    'risk_level' => 'high',
                    'target_user_id' => $locked->user_id,
                    'subject_type' => $locked->getMorphClass(),
                    'subject_id' => $locked->id,
                    'details' => [
                        'deposit_order_id' => $locked->id,
                        'expected_amount' => (string) $locked->amount,
                        'reported_amount' => $reportedAmount,
                    ],
                ]);
            }

            $locked->status = 'success';
            $locked->utr = $utr;
            $locked->gateway_txn_id = $gatewayTxnId;
            $locked->paid_at = now();
            $locked->save();

            // Always credit the amount WE recorded when the order was
            // created — never whatever the provider's webhook/status
            // response reports — see the mismatch alert above.
            $this->wallet->creditDeposit(
                $locked->user,
                (string) $locked->amount,
                "deposit.credit:{$locked->our_order_id}",
                $locked,
                'UPI deposit',
            );

            AuditLog::record('deposit.paid', null, $locked, ['utr' => $utr]);

            // A bonus ineligibility (disabled, below minimum, already claimed) is a normal
            // null return, never an exception — the player's actual deposit must always
            // land regardless of bonus eligibility, so nothing here is wrapped in a
            // try/catch that would hide a real bug instead.
            $award = $this->depositBonus->maybeAward($locked);
            if ($award !== null) {
                $bonusAmount = $award->amount;
            }

            // Releases a locked referral reward on this player's first deposit, if they
            // joined with a code — a no-op for every other deposit (see
            // ReferralService::releaseIfPending).
            $releasedReferral = $this->referrals->releaseIfPending($locked->user);

            return true;
        });

        if ($credited) {
            $order->refresh();

            $body = "Your deposit of {$order->amount} coins is now in your wallet.";
            if ($bonusAmount !== null) {
                $body .= " You also received a {$bonusAmount} coin first-deposit bonus!";
            }

            $this->notifications->notify(
                recipients: [$order->user],
                type: 'deposit.success',
                title: 'Deposit successful',
                body: $body,
                data: ['deposit_order_id' => (string) $order->id, 'deposit_bonus_amount' => $bonusAmount],
                idempotencyKey: "deposit.notify:{$order->id}",
            );

            if ($releasedReferral !== null) {
                $this->referrals->notifyReleased($releasedReferral);
            }
        }
    }
}

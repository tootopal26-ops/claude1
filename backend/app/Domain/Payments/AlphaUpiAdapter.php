<?php

namespace App\Domain\Payments;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Adapter for the Alpha UPI gateway, built against its documented REST API (base URL
 * https://alphaupi.site/api): POST /create-order and POST /check-order-status. Both are
 * authenticated by the merchant's `user_token`, sent in the JSON body — it is a secret and
 * lives only in the server's environment (services.alpha_upi.user_token), never in the
 * repository or the mobile app.
 *
 * Create order answers {"status": true, "result": {"orderId", "payment_url"}}, or
 * {"status": false, "message": "Order ID already exists"} when it refuses. Check order status
 * answers with a `result` carrying `txnStatus` and `status` (SUCCESS, or FAILURE once a
 * transaction has failed). Alpha UPI fails any order still pending after 30 minutes on its own.
 *
 * This gateway has no sandbox, so this adapter has not been exercised against the live
 * endpoint; do that deliberately, with a small real amount, before relying on it.
 *
 * The webhook half is unchanged: the documentation for this API describes no webhook, so
 * crediting is driven by the status check (DepositService::reconcile, run when a player polls
 * their deposit and by payments:reconcile-pending-deposits). The webhook route and its HMAC
 * signature check are kept for as long as the provider keeps sending them; the signature header
 * name is admin-configurable (see PaymentProviderConfig) because the provider's docs have been
 * inconsistent about it.
 */
class AlphaUpiAdapter implements PaymentGatewayInterface
{
    /** Alpha UPI marks an order FAILURE if it is still pending after this long. */
    public const int ORDER_TIMEOUT_MINUTES = 30;

    private const string DEFAULT_REMARK = 'Mini Max coin deposit';

    public function __construct(
        private readonly string $baseUrl,
        private readonly string $userToken,
        private readonly string $redirectUrl,
        private readonly string $webhookSecret,
        private readonly string $webhookSignatureHeader,
    ) {}

    public function providerName(): string
    {
        return 'alpha_upi';
    }

    public function createOrder(
        string $orderId,
        string $amount,
        string $customerName,
        ?string $customerMobile = null,
        ?string $description = null,
    ): array {
        $response = $this->post('/create-order', array_filter([
            'customer_mobile' => $customerMobile,
            'user_token' => $this->requireUserToken(),
            'amount' => $this->formatAmount($amount),
            'order_id' => $orderId,
            'redirect_url' => $this->redirectUrl,
            'remark1' => $description ?? self::DEFAULT_REMARK,
            'remark2' => $customerName,
        ], fn ($value) => $value !== null && $value !== ''), 'create-order');

        $body = $this->decodeOrFail($response, 'create-order');
        $result = is_array($body['result'] ?? null) ? $body['result'] : [];

        if (empty($result['payment_url'])) {
            throw new PaymentGatewayException('Alpha UPI create-order response is missing payment_url.');
        }

        if (isset($result['orderId']) && (string) $result['orderId'] !== $orderId) {
            throw new PaymentGatewayException('Alpha UPI create-order answered for a different order.');
        }

        return [
            'payment_url' => (string) $result['payment_url'],
            // This API returns no separate token (it is embedded in the payment URL) and no expiry:
            // the expiry is the documented 30-minute pending timeout.
            'token' => null,
            'expires_at' => now()->addMinutes(self::ORDER_TIMEOUT_MINUTES)->toDateTimeString(),
            'raw' => $body,
        ];
    }

    public function checkStatus(string $orderId): array
    {
        $response = $this->post('/check-order-status', [
            'user_token' => $this->requireUserToken(),
            'order_id' => $orderId,
        ], 'check-order-status');

        $body = $response->json();

        if (! is_array($body)) {
            throw new PaymentGatewayException(
                "Alpha UPI check-order-status request failed with status {$response->status()}: {$response->body()}",
            );
        }

        // A failed transaction still comes back with a `result` (status false, txnStatus FAILURE), so
        // the top-level flag alone can't be used to decide whether to throw.
        $result = is_array($body['result'] ?? null) ? $body['result'] : null;

        if ($result === null) {
            $reason = is_string($body['message'] ?? null) ? $body['message'] : $response->body();

            throw new PaymentGatewayException("Alpha UPI check-order-status returned no transaction: {$reason}");
        }

        if (isset($result['orderId']) && (string) $result['orderId'] !== $orderId) {
            throw new PaymentGatewayException('Alpha UPI check-order-status answered for a different order.');
        }

        return [
            'payment_status' => $this->normaliseStatus($body['status'] ?? null, $result),
            'amount' => isset($result['amount']) ? number_format((float) $result['amount'], 2, '.', '') : null,
            'utr' => isset($result['utr']) ? (string) $result['utr'] : null,
            // This API reports no gateway transaction id.
            'gateway_txn_id' => null,
            'paid_at' => isset($result['date']) ? (string) $result['date'] : null,
            'raw' => $body,
        ];
    }

    public function webhookSignatureHeader(): string
    {
        return $this->webhookSignatureHeader;
    }

    public function verifyWebhookSignature(string $rawPayload, string $signature): bool
    {
        if ($signature === '' || $this->webhookSecret === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawPayload, $this->webhookSecret);

        return hash_equals($expected, $signature);
    }

    /**
     * Maps the gateway's own words onto the three states DepositService acts on. An order is
     * only ever "success" when the top-level flag AND the transaction status both say so, so a
     * contradictory or unrecognised answer can never credit a wallet — it is an exception, which
     * leaves the order pending for the next check.
     *
     * @param  array<string, mixed>  $result
     *
     * @throws PaymentGatewayException
     */
    private function normaliseStatus(mixed $flag, array $result): string
    {
        $status = strtoupper((string) ($result['status'] ?? ''));
        $txnStatus = strtoupper((string) ($result['txnStatus'] ?? ''));

        if ($flag === true && $status === 'SUCCESS') {
            return 'success';
        }

        if ($status === 'FAILURE' || $txnStatus === 'FAILURE') {
            return 'failed';
        }

        if ($status === 'PENDING' || $txnStatus === 'PENDING') {
            return 'pending';
        }

        throw new PaymentGatewayException('Alpha UPI check-order-status returned an unrecognised transaction status.');
    }

    /**
     * The gateway's own example sends a whole amount as "149", so a whole amount is sent without
     * decimals and anything else with two ("149.50").
     */
    private function formatAmount(string $amount): string
    {
        $formatted = number_format((float) $amount, 2, '.', '');

        return str_ends_with($formatted, '.00') ? substr($formatted, 0, -3) : $formatted;
    }

    /**
     * The player sees a failed deposit's message, so the detail of what is misconfigured goes to
     * the log, not into the exception.
     *
     * @throws PaymentGatewayException
     */
    private function requireUserToken(): string
    {
        if ($this->userToken === '') {
            Log::error('Alpha UPI is not configured: ALPHA_UPI_USER_TOKEN is empty.');

            throw new PaymentGatewayException('The payment gateway is not configured.');
        }

        return $this->userToken;
    }

    private function client()
    {
        return Http::baseUrl($this->baseUrl)
            ->acceptJson()
            ->timeout(15);
    }

    /**
     * A DNS failure, connection refusal, TLS error, or timeout throws
     * Illuminate\Http\Client\ConnectionException before any Response
     * exists — distinct from decodeOrFail()'s handling of a Response
     * that came back but was an error. Both are "the gateway didn't
     * work", so both become the one exception type every caller of
     * this adapter already knows to catch.
     *
     * @param  array<string, mixed>  $data
     */
    private function post(string $endpoint, array $data, string $label): Response
    {
        try {
            return $this->client()->post($endpoint, $data);
        } catch (ConnectionException $exception) {
            throw new PaymentGatewayException("Could not reach Alpha UPI for {$label}: {$exception->getMessage()}");
        }
    }

    /**
     * @return array<string, mixed>
     *
     * @throws PaymentGatewayException
     */
    private function decodeOrFail(Response $response, string $endpoint): array
    {
        $body = $response->json();

        if (is_array($body) && ($body['status'] ?? null) === true) {
            return $body;
        }

        // A refusal ({"status": false, "message": "Order ID already exists"}) can arrive with a
        // 2xx or a 4xx HTTP status; the gateway's own message is the useful part either way.
        if (is_array($body) && is_string($body['message'] ?? null) && $body['message'] !== '') {
            throw new PaymentGatewayException("Alpha UPI {$endpoint} was refused: {$body['message']}");
        }

        throw new PaymentGatewayException(
            "Alpha UPI {$endpoint} request failed with status {$response->status()}: {$response->body()}",
        );
    }
}

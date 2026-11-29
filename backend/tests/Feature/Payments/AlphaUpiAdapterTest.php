<?php

namespace Tests\Feature\Payments;

use App\Domain\Payments\AlphaUpiAdapter;
use App\Domain\Payments\PaymentGatewayException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AlphaUpiAdapterTest extends TestCase
{
    use RefreshDatabase;

    private function adapter(string $userToken = 'test-user-token'): AlphaUpiAdapter
    {
        return new AlphaUpiAdapter(
            'https://alphaupi.site/api',
            $userToken,
            'https://ai.minimaxwork.site/payment/return',
            'test-webhook-secret',
            'X-PayIndia-Signature',
        );
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function fakeCheckOrderStatus(array $result, bool $flag, string $message = 'Transaction Successfully'): void
    {
        Http::fake(['alphaupi.site/api/check-order-status' => Http::response([
            'status' => $flag,
            'message' => $message,
            'result' => $result,
        ], 200)]);
    }

    public function test_create_order_posts_the_documented_payload_and_returns_the_payment_url(): void
    {
        Carbon::setTestNow('2026-11-29 10:00:00');
        Http::fake(['alphaupi.site/api/create-order' => Http::response([
            'status' => true,
            'message' => 'Order Created Successfully',
            'result' => ['orderId' => 'ORD1', 'payment_url' => 'https://alphaupi.site/pay/abc123'],
        ], 200)]);

        $result = $this->adapter()->createOrder('ORD1', '149.00', 'player_one', '9876543210');

        $this->assertSame('https://alphaupi.site/pay/abc123', $result['payment_url']);
        $this->assertNull($result['token']);
        $this->assertSame('2026-11-29 10:30:00', $result['expires_at']);

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://alphaupi.site/api/create-order'
                && $request->method() === 'POST'
                && $request['customer_mobile'] === '9876543210'
                && $request['user_token'] === 'test-user-token'
                && $request['amount'] === '149'
                && $request['order_id'] === 'ORD1'
                && $request['redirect_url'] === 'https://ai.minimaxwork.site/payment/return'
                && $request['remark1'] === 'Mini Max coin deposit'
                && $request['remark2'] === 'player_one'
                && ! $request->hasHeader('X-API-Key')
                && ! $request->hasHeader('X-API-Secret');
        });
    }

    public function test_a_whole_amount_is_sent_without_decimals_and_a_fractional_one_with_two(): void
    {
        Http::fake(['alphaupi.site/api/create-order' => Http::response([
            'status' => true,
            'result' => ['orderId' => 'ORD1', 'payment_url' => 'https://alphaupi.site/pay/abc123'],
        ], 200)]);

        $this->adapter()->createOrder('ORD1', '149.00', 'player_one');
        $this->adapter()->createOrder('ORD1', '149.5', 'player_one');

        Http::assertSent(fn (Request $request) => $request['amount'] === '149');
        Http::assertSent(fn (Request $request) => $request['amount'] === '149.50');
    }

    public function test_create_order_surfaces_the_gateways_own_refusal_message(): void
    {
        Http::fake(['alphaupi.site/api/create-order' => Http::response(['status' => false, 'message' => 'Order ID already exists'], 200)]);

        $this->expectException(PaymentGatewayException::class);
        $this->expectExceptionMessage('Order ID already exists');

        $this->adapter()->createOrder('ORD1', '100.00', 'player_one');
    }

    public function test_create_order_surfaces_a_refusal_that_arrives_with_an_error_status_code(): void
    {
        Http::fake(['alphaupi.site/api/create-order' => Http::response(['status' => false, 'message' => 'Invalid token'], 401)]);

        $this->expectException(PaymentGatewayException::class);
        $this->expectExceptionMessage('Invalid token');

        $this->adapter()->createOrder('ORD1', '100.00', 'player_one');
    }

    public function test_create_order_throws_on_a_failed_http_response_with_no_usable_body(): void
    {
        Http::fake(['alphaupi.site/api/create-order' => Http::response('Server error', 500)]);

        $this->expectException(PaymentGatewayException::class);
        $this->adapter()->createOrder('ORD1', '100.00', 'player_one');
    }

    public function test_create_order_throws_when_the_response_has_no_payment_url(): void
    {
        Http::fake(['alphaupi.site/api/create-order' => Http::response(['status' => true, 'result' => ['orderId' => 'ORD1']], 200)]);

        $this->expectException(PaymentGatewayException::class);
        $this->adapter()->createOrder('ORD1', '100.00', 'player_one');
    }

    public function test_create_order_throws_when_the_gateway_answers_for_a_different_order(): void
    {
        Http::fake(['alphaupi.site/api/create-order' => Http::response([
            'status' => true,
            'result' => ['orderId' => 'SOMEONE_ELSES', 'payment_url' => 'https://alphaupi.site/pay/abc123'],
        ], 200)]);

        $this->expectException(PaymentGatewayException::class);
        $this->adapter()->createOrder('ORD1', '100.00', 'player_one');
    }

    public function test_nothing_is_sent_to_the_gateway_without_a_user_token(): void
    {
        Http::fake();

        try {
            $this->adapter('')->createOrder('ORD1', '100.00', 'player_one');
            $this->fail('Expected a PaymentGatewayException.');
        } catch (PaymentGatewayException $exception) {
            $this->assertSame('The payment gateway is not configured.', $exception->getMessage());
        }

        try {
            $this->adapter('')->checkStatus('ORD1');
            $this->fail('Expected a PaymentGatewayException.');
        } catch (PaymentGatewayException) {
            Http::assertNothingSent();
        }
    }

    public function test_check_status_reports_success_with_the_amount_and_utr(): void
    {
        $this->fakeCheckOrderStatus([
            'txnStatus' => 'COMPLETED',
            'orderId' => 'ORD1',
            'status' => 'SUCCESS',
            'amount' => '149',
            'date' => '2024-01-12 13:22:08',
            'utr' => '412345678901',
        ], true);

        $result = $this->adapter()->checkStatus('ORD1');

        $this->assertSame('success', $result['payment_status']);
        $this->assertSame('149.00', $result['amount']);
        $this->assertSame('412345678901', $result['utr']);
        $this->assertNull($result['gateway_txn_id']);
        $this->assertSame('2024-01-12 13:22:08', $result['paid_at']);

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://alphaupi.site/api/check-order-status'
                && $request->method() === 'POST'
                && $request['user_token'] === 'test-user-token'
                && $request['order_id'] === 'ORD1';
        });
    }

    public function test_check_status_reports_a_failed_transaction_even_though_the_top_level_flag_is_false(): void
    {
        $this->fakeCheckOrderStatus([
            'txnStatus' => 'FAILURE',
            'orderId' => 'ORD1',
            'status' => 'FAILURE',
            'amount' => '149',
            'date' => '2024-01-12 13:22:08',
        ], false, 'Transaction Failed');

        $result = $this->adapter()->checkStatus('ORD1');

        $this->assertSame('failed', $result['payment_status']);
        $this->assertNull($result['utr']);
    }

    public function test_check_status_reports_a_pending_transaction(): void
    {
        $this->fakeCheckOrderStatus(['txnStatus' => 'PENDING', 'orderId' => 'ORD1', 'status' => 'PENDING', 'amount' => '149'], false, 'Transaction Pending');

        $this->assertSame('pending', $this->adapter()->checkStatus('ORD1')['payment_status']);
    }

    public function test_check_status_never_reports_success_unless_the_flag_and_the_status_agree(): void
    {
        // The top-level flag says "not successful" while the transaction says SUCCESS: contradictory.
        $this->fakeCheckOrderStatus(['txnStatus' => 'COMPLETED', 'orderId' => 'ORD1', 'status' => 'SUCCESS', 'amount' => '149'], false);

        $this->expectException(PaymentGatewayException::class);
        $this->adapter()->checkStatus('ORD1');
    }

    public function test_check_status_throws_for_an_unrecognised_transaction_status(): void
    {
        $this->fakeCheckOrderStatus(['txnStatus' => 'REVERSED', 'orderId' => 'ORD1', 'status' => 'REVERSED', 'amount' => '149'], true);

        $this->expectException(PaymentGatewayException::class);
        $this->adapter()->checkStatus('ORD1');
    }

    public function test_check_status_throws_when_the_answer_is_for_a_different_order(): void
    {
        $this->fakeCheckOrderStatus(['txnStatus' => 'COMPLETED', 'orderId' => 'ORD2', 'status' => 'SUCCESS', 'amount' => '149', 'utr' => '1'], true);

        $this->expectException(PaymentGatewayException::class);
        $this->adapter()->checkStatus('ORD1');
    }

    public function test_check_status_throws_when_the_gateway_returns_no_transaction(): void
    {
        Http::fake(['alphaupi.site/api/check-order-status' => Http::response(['status' => false, 'message' => 'Order not found'], 200)]);

        $this->expectException(PaymentGatewayException::class);
        $this->expectExceptionMessage('Order not found');

        $this->adapter()->checkStatus('ORD1');
    }

    public function test_check_status_throws_on_a_server_error(): void
    {
        Http::fake(['alphaupi.site/api/check-order-status' => Http::response('Server error', 500)]);

        $this->expectException(PaymentGatewayException::class);
        $this->adapter()->checkStatus('ORD1');
    }

    public function test_webhook_signature_header_returns_the_configured_header_name(): void
    {
        $this->assertSame('X-PayIndia-Signature', $this->adapter()->webhookSignatureHeader());
    }

    public function test_verify_webhook_signature_accepts_a_matching_hmac(): void
    {
        $payload = '{"event":"payment.success","order_id":"ORD1"}';
        $signature = hash_hmac('sha256', $payload, 'test-webhook-secret');

        $this->assertTrue($this->adapter()->verifyWebhookSignature($payload, $signature));
    }

    public function test_verify_webhook_signature_rejects_a_wrong_signature(): void
    {
        $payload = '{"event":"payment.success","order_id":"ORD1"}';

        $this->assertFalse($this->adapter()->verifyWebhookSignature($payload, 'not-the-right-signature'));
    }

    public function test_verify_webhook_signature_rejects_an_empty_signature(): void
    {
        $this->assertFalse($this->adapter()->verifyWebhookSignature('{}', ''));
    }
}

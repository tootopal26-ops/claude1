<?php

namespace Tests\Feature\Payments;

use App\Domain\Payments\DepositService;
use App\Domain\Payments\PaymentGatewayException;
use App\Models\DepositOrder;
use App\Models\Notification;
use App\Models\PaymentProviderConfig;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DepositServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The PaymentGatewayInterface binding is a singleton resolved lazily
        // on first use, so this must be set before any app(DepositService::class)
        // call in a test — otherwise the adapter sees an empty webhook secret
        // and rejects every signature.
        config(['services.alpha_upi.webhook_secret' => 'test-webhook-secret']);
    }

    private function fakeCreateOrderSuccess(?string $orderId = null): void
    {
        Http::fake(['alphaupi.site/api/create-order' => fn (Request $request) => Http::response([
            'status' => true,
            'message' => 'Order Created Successfully',
            'result' => ['orderId' => $request['order_id'], 'payment_url' => 'https://alphaupi.site/pay/token123'],
        ], 200)]);
    }

    public function test_initiating_a_deposit_creates_a_pending_order_with_the_payment_url(): void
    {
        $this->fakeCreateOrderSuccess();
        $user = User::factory()->create();

        $order = app(DepositService::class)->initiate($user, '50.00');

        $this->assertSame('pending', $order->status);
        $this->assertSame('50.00', $order->amount);
        $this->assertSame('https://alphaupi.site/pay/token123', $order->payment_url);
        $this->assertDatabaseHas('audit_logs', ['action' => 'deposit.initiated']);
    }

    public function test_initiating_a_non_positive_amount_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        app(DepositService::class)->initiate($user, '0.00');
    }

    public function test_initiating_a_deposit_is_blocked_when_the_provider_is_marked_inactive(): void
    {
        PaymentProviderConfig::create(['provider' => 'alpha_upi', 'is_active' => false]);
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        try {
            app(DepositService::class)->initiate($user, '50.00');
        } finally {
            $this->assertSame(0, DepositOrder::where('user_id', $user->id)->count());
        }
    }

    public function test_a_gateway_failure_marks_the_order_failed_and_raises_a_validation_error(): void
    {
        Http::fake(['alphaupi.site/api/create-order' => Http::response('Server error', 500)]);
        $user = User::factory()->create();

        try {
            app(DepositService::class)->initiate($user, '50.00');
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException) {
            // expected
        }

        $this->assertSame('failed', DepositOrder::where('user_id', $user->id)->first()->status);
    }

    public function test_a_gateway_connection_failure_marks_the_order_failed_and_raises_a_validation_error(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Could not resolve host.');
        });
        $user = User::factory()->create();

        try {
            app(DepositService::class)->initiate($user, '50.00');
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException) {
            // expected — a transport-level failure must not leak as an
            // uncaught 500/stack trace, same as an application-level one.
        }

        $this->assertSame('failed', DepositOrder::where('user_id', $user->id)->first()->status);
    }

    public function test_reconcile_returns_the_orders_current_state_when_the_gateway_is_unreachable(): void
    {
        $this->fakeCreateOrderSuccess();
        $user = User::factory()->create();
        $order = app(DepositService::class)->initiate($user, '50.00');

        Http::fake(function () {
            throw new ConnectionException('Connection timed out.');
        });

        $reconciled = app(DepositService::class)->reconcile($order);

        $this->assertSame('pending', $reconciled->status);
        $this->assertSame('0.00', $user->fresh()->wallet->deposit_balance);
    }

    public function test_a_valid_webhook_credits_the_wallet_exactly_once(): void
    {
        $this->fakeCreateOrderSuccess();
        $user = User::factory()->create();
        $order = app(DepositService::class)->initiate($user, '50.00');

        $payload = json_encode([
            'event' => 'payment.success',
            'order_id' => $order->our_order_id,
            'amount' => 50.00,
            'utr' => 'UTR12345',
            'status' => 'success',
        ]);
        $signature = hash_hmac('sha256', $payload, (string) config('services.alpha_upi.webhook_secret'));

        app(DepositService::class)->handleWebhook($payload, $signature);

        $this->assertSame('success', $order->fresh()->status);
        $this->assertSame('UTR12345', $order->fresh()->utr);
        $this->assertSame('50.00', $user->fresh()->wallet->deposit_balance);
        $this->assertSame(1, Notification::where('user_id', $user->id)->count());

        // Re-delivering the exact same event must not double-credit.
        app(DepositService::class)->handleWebhook($payload, $signature);
        $this->assertSame('50.00', $user->fresh()->wallet->deposit_balance);
        $this->assertDatabaseHas('risk_alerts', ['type' => 'duplicate_webhook', 'risk_level' => 'low', 'target_user_id' => $user->id]);
    }

    public function test_an_invalid_signature_is_rejected_and_changes_nothing(): void
    {
        $this->fakeCreateOrderSuccess();
        $user = User::factory()->create();
        $order = app(DepositService::class)->initiate($user, '50.00');

        $payload = json_encode(['event' => 'payment.success', 'order_id' => $order->our_order_id, 'amount' => 50.00]);

        $this->expectException(PaymentGatewayException::class);
        try {
            app(DepositService::class)->handleWebhook($payload, 'wrong-signature');
        } finally {
            $this->assertDatabaseHas('risk_alerts', ['type' => 'payment_webhook_bad_signature', 'risk_level' => 'medium']);
        }
    }

    public function test_a_webhook_for_an_unrecognized_order_is_silently_ignored(): void
    {
        $payload = json_encode(['event' => 'payment.success', 'order_id' => 'UNKNOWN', 'amount' => 50.00]);
        $signature = hash_hmac('sha256', $payload, (string) config('services.alpha_upi.webhook_secret'));

        app(DepositService::class)->handleWebhook($payload, $signature);

        $this->assertSame(0, DepositOrder::count());
    }

    public function test_an_amount_mismatch_raises_a_risk_alert_but_still_credits_our_own_recorded_amount(): void
    {
        $this->fakeCreateOrderSuccess();
        $user = User::factory()->create();
        $order = app(DepositService::class)->initiate($user, '50.00');

        $payload = json_encode([
            'event' => 'payment.success',
            'order_id' => $order->our_order_id,
            'amount' => 999.00, // tampered/mismatched amount
            'utr' => 'UTR12345',
        ]);
        $signature = hash_hmac('sha256', $payload, (string) config('services.alpha_upi.webhook_secret'));

        app(DepositService::class)->handleWebhook($payload, $signature);

        $this->assertSame('50.00', $user->fresh()->wallet->deposit_balance);
        $this->assertDatabaseHas('risk_alerts', ['type' => 'deposit_amount_mismatch']);
    }

    public function test_reconcile_credits_the_wallet_when_check_status_reports_success(): void
    {
        $this->fakeCreateOrderSuccess();
        $user = User::factory()->create();
        $order = app(DepositService::class)->initiate($user, '50.00');

        Http::fake(['alphaupi.site/api/check-order-status' => Http::response([
            'status' => true,
            'message' => 'Transaction Successfully',
            'result' => ['txnStatus' => 'COMPLETED', 'orderId' => $order->our_order_id, 'status' => 'SUCCESS', 'amount' => '50', 'date' => '2026-06-05 11:16:45', 'utr' => 'UTR999'],
        ], 200)]);

        $reconciled = app(DepositService::class)->reconcile($order);

        $this->assertSame('success', $reconciled->status);
        $this->assertSame('50.00', $user->fresh()->wallet->deposit_balance);
    }

    public function test_reconcile_marks_the_order_failed_when_check_status_reports_failed(): void
    {
        $this->fakeCreateOrderSuccess();
        $user = User::factory()->create();
        $order = app(DepositService::class)->initiate($user, '50.00');

        Http::fake(['alphaupi.site/api/check-order-status' => Http::response([
            'status' => false,
            'message' => 'Transaction Failed',
            'result' => ['txnStatus' => 'FAILURE', 'orderId' => $order->our_order_id, 'status' => 'FAILURE', 'amount' => '50', 'date' => '2026-06-05 11:16:45'],
        ], 200)]);

        $reconciled = app(DepositService::class)->reconcile($order);

        $this->assertSame('failed', $reconciled->status);
        $this->assertSame('0.00', $user->fresh()->wallet->deposit_balance);
    }

    public function test_reconcile_leaves_the_order_pending_while_the_gateway_still_reports_it_pending(): void
    {
        $this->fakeCreateOrderSuccess();
        $user = User::factory()->create();
        $order = app(DepositService::class)->initiate($user, '50.00');

        Http::fake(['alphaupi.site/api/check-order-status' => Http::response([
            'status' => false,
            'message' => 'Transaction Pending',
            'result' => ['txnStatus' => 'PENDING', 'orderId' => $order->our_order_id, 'status' => 'PENDING', 'amount' => '50'],
        ], 200)]);

        $reconciled = app(DepositService::class)->reconcile($order);

        $this->assertSame('pending', $reconciled->status);
        $this->assertSame('0.00', $user->fresh()->wallet->deposit_balance);
    }

    public function test_reconcile_credits_only_the_recorded_amount_and_raises_an_alert_when_the_gateway_reports_another(): void
    {
        $this->fakeCreateOrderSuccess();
        $user = User::factory()->create();
        $order = app(DepositService::class)->initiate($user, '50.00');

        Http::fake(['alphaupi.site/api/check-order-status' => Http::response([
            'status' => true,
            'message' => 'Transaction Successfully',
            'result' => ['txnStatus' => 'COMPLETED', 'orderId' => $order->our_order_id, 'status' => 'SUCCESS', 'amount' => '5000', 'date' => '2026-06-05 11:16:45', 'utr' => 'UTRBIG'],
        ], 200)]);

        app(DepositService::class)->reconcile($order);

        $this->assertSame('50.00', $user->fresh()->wallet->deposit_balance);
        $this->assertDatabaseHas('risk_alerts', ['type' => 'deposit_amount_mismatch']);
    }

    public function test_initiating_a_deposit_fails_cleanly_without_calling_the_gateway_when_it_is_not_configured(): void
    {
        config(['services.alpha_upi.user_token' => '']);
        Http::fake();
        $user = User::factory()->create();

        try {
            app(DepositService::class)->initiate($user, '50.00');
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('payment gateway is not configured', $exception->errors()['amount'][0]);
        }

        Http::assertNothingSent();
        $this->assertSame('failed', DepositOrder::where('user_id', $user->id)->first()->status);
    }

    public function test_reconcile_does_not_call_the_gateway_for_an_already_resolved_order(): void
    {
        $this->fakeCreateOrderSuccess();
        $user = User::factory()->create();
        $order = app(DepositService::class)->initiate($user, '50.00');
        $order->status = 'success';
        $order->save();

        Http::fake(); // any call here would be unexpected

        app(DepositService::class)->reconcile($order);

        Http::assertNothingSent();
    }

    /**
     * This is the one test in the suite that deliberately does NOT use
     * the sqlite in-memory connection PHPUnit otherwise runs under: an
     * in-process test can only ever hold a single DB connection, so it
     * can't actually exercise several webhook deliveries racing for the
     * same payment_webhook_events unique constraint. Instead it spawns
     * several real, independent PHP processes against the shared
     * `minimax_testing` MySQL database (each gets its own connection) —
     * exactly what a payment gateway's retried/duplicated delivery looks
     * like in production — and proves the wallet is still credited
     * exactly once.
     */
    public function test_simultaneous_duplicate_webhook_deliveries_never_double_credit(): void
    {
        if (! Process::run('mysql --version')->successful()) {
            $this->markTestSkipped('mysql client not available to prepare the concurrency fixture.');
        }

        $secret = 'test-webhook-concurrency-secret';
        $env = ['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'minimax_testing', 'ALPHA_UPI_WEBHOOK_SECRET' => $secret];

        $migrate = Process::env($env)->path(base_path())->run('php artisan migrate:fresh --no-interaction');
        $this->assertTrue($migrate->successful(), $migrate->errorOutput());

        $seed = Process::env($env)->path(base_path())->run('php artisan app:seed-deposit-concurrency-fixture 50.00');
        $this->assertTrue($seed->successful(), $seed->errorOutput());
        $fixture = json_decode(trim($seed->output()), true, flags: JSON_THROW_ON_ERROR);
        $userId = $fixture['user_id'];
        $orderId = $fixture['our_order_id'];

        $deliveries = 8;
        $results = Process::pool(function ($pool) use ($env, $orderId, $deliveries) {
            for ($i = 0; $i < $deliveries; $i++) {
                $pool->as((string) $i)
                    ->env($env)
                    ->path(base_path())
                    ->command("php artisan app:attempt-webhook-delivery {$orderId} 50.00");
            }
        })->start()->wait();

        foreach ($results as $result) {
            $this->assertTrue($result->successful(), $result->errorOutput());
        }

        config(['database.connections.concurrency_check' => array_merge(
            config('database.connections.mysql'),
            ['database' => 'minimax_testing'],
        )]);
        DB::purge('concurrency_check');

        $ledgerEntryCount = DB::connection('concurrency_check')
            ->table('wallet_ledger_entries')->where('user_id', $userId)->count();
        $this->assertSame(1, $ledgerEntryCount, 'Exactly one of the simultaneous duplicate webhook deliveries should credit the wallet.');

        $webhookEventCount = DB::connection('concurrency_check')
            ->table('payment_webhook_events')->where('order_id', $orderId)->count();
        $this->assertSame(1, $webhookEventCount, 'The unique constraint must dedup every delivery down to one event row.');

        $finalBalance = DB::connection('concurrency_check')
            ->table('wallets')->where('user_id', $userId)->value('deposit_balance');
        $this->assertSame('50.00', $finalBalance, 'The wallet must be credited exactly once, not once per duplicate delivery.');
    }
}

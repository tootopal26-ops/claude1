<?php

namespace Tests\Feature\Payments;

use App\Domain\Payments\DepositService;
use App\Models\DepositOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentReturnPageTest extends TestCase
{
    use RefreshDatabase;

    private function fakeCreateOrder(): void
    {
        Http::fake(['alphaupi.site/api/create-order' => fn (Request $request) => Http::response([
            'status' => true,
            'message' => 'Order Created Successfully',
            'result' => ['orderId' => $request['order_id'], 'payment_url' => 'https://alphaupi.site/pay/tok'],
        ], 200)]);
    }

    public function test_the_return_page_is_public_and_tells_the_player_to_go_back_to_the_app(): void
    {
        $this->get('/payment/return')
            ->assertOk()
            ->assertSee('Mini Max')
            ->assertSee('minimax://', false);
    }

    public function test_visiting_the_return_page_credits_nothing(): void
    {
        $user = User::factory()->create();
        $order = DepositOrder::create(['user_id' => $user->id, 'amount' => '50.00', 'our_order_id' => 'ORD-RETURN', 'provider' => 'alpha_upi', 'status' => 'pending']);

        $this->get('/payment/return?order_id=ORD-RETURN&status=SUCCESS')->assertOk();

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame('0.00', $user->fresh()->wallet->deposit_balance);
    }

    public function test_a_new_order_sends_this_apps_return_page_as_the_redirect_url_by_default(): void
    {
        $this->fakeCreateOrder();

        app(DepositService::class)->initiate(User::factory()->create(), '50.00');

        Http::assertSent(fn (Request $request) => $request['redirect_url'] === route('payments.return'));
    }

    public function test_a_configured_redirect_url_is_sent_instead(): void
    {
        config(['services.alpha_upi.redirect_url' => 'https://example.test/thanks']);
        $this->fakeCreateOrder();

        app(DepositService::class)->initiate(User::factory()->create(), '50.00');

        Http::assertSent(fn (Request $request) => $request['redirect_url'] === 'https://example.test/thanks');
    }

    public function test_the_players_username_and_mobile_number_go_to_the_gateway_with_the_order(): void
    {
        $this->fakeCreateOrder();
        $user = User::factory()->create(['username' => 'player_one', 'mobile' => '9876543210']);

        app(DepositService::class)->initiate($user, '149.00');

        Http::assertSent(fn (Request $request) => $request['customer_mobile'] === '9876543210'
            && $request['remark2'] === 'player_one'
            && $request['amount'] === '149'
            && $request['user_token'] === 'test-user-token');
    }
}

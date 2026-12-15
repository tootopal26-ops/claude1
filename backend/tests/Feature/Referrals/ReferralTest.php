<?php

namespace Tests\Feature\Referrals;

use App\Domain\Payments\DepositService;
use App\Domain\Referrals\ReferralService;
use App\Domain\Settings\PlatformSettingsService;
use App\Models\DepositOrder;
use App\Models\Notification;
use App\Models\Referral;
use App\Models\StaffUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReferralTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.alpha_upi.webhook_secret' => 'test-webhook-secret']);
    }

    private function enableReferrals(string $newPlayerReward = '20.00', string $referrerReward = '30.00', ?int $maxPerReferrer = null): void
    {
        app(PlatformSettingsService::class)->setMany([
            'referral_enabled' => true,
            'referral_new_player_reward' => $newPlayerReward,
            'referral_referrer_reward' => $referrerReward,
            'referral_max_per_referrer' => $maxPerReferrer,
        ], StaffUser::factory()->superAdmin()->create());
    }

    private function registerPayload(array $overrides = []): array
    {
        return array_merge([
            'username' => 'newplayer'.fake()->unique()->numberBetween(1, 999999),
            'mobile' => fake()->unique()->numerify('9#########'),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'accept_terms' => true,
        ], $overrides);
    }

    /** Simulates the new player's first (or next) successful deposit via the real webhook path. */
    private function deposit(User $user, string $amount = '100.00'): DepositOrder
    {
        Http::fake(['alphaupi.site/api/create-order' => fn (HttpRequest $request) => Http::response([
            'status' => true,
            'message' => 'Order Created Successfully',
            'result' => ['orderId' => $request['order_id'], 'payment_url' => 'https://alphaupi.site/pay/token123'],
        ], 200)]);

        $order = app(DepositService::class)->initiate($user, $amount);

        $payload = json_encode([
            'event' => 'payment.success',
            'order_id' => $order->our_order_id,
            'amount' => (float) $amount,
            'utr' => 'UTR'.$order->id,
        ]);
        $signature = hash_hmac('sha256', $payload, (string) config('services.alpha_upi.webhook_secret'));

        app(DepositService::class)->handleWebhook($payload, $signature);

        return $order->fresh();
    }

    public function test_every_registered_user_gets_a_unique_referral_code(): void
    {
        $users = User::factory()->count(20)->create();

        $this->assertSame(20, $users->pluck('referral_code')->unique()->count());
        $users->each(fn (User $user) => $this->assertNotNull($user->referral_code));
    }

    public function test_a_valid_referral_code_records_a_pending_referral_and_credits_nothing_yet(): void
    {
        $this->enableReferrals('20.00', '30.00');
        $referrer = User::factory()->create();

        $response = $this->postJson('/api/v1/auth/register', $this->registerPayload([
            'referral_code' => $referrer->referral_code,
        ]));

        $response->assertCreated();
        $response->assertJsonPath('data.referral.new_player_reward', '20.00');

        $newUser = User::where('username', $response->json('data.user.username'))->first();

        $this->assertSame((string) $referrer->id, (string) $newUser->referred_by_user_id);
        // Neither side is paid until the new player's first deposit.
        $this->assertSame('0.00', (string) $newUser->wallet->deposit_balance);
        $this->assertSame('0.00', (string) $referrer->refresh()->wallet->deposit_balance);

        $referral = Referral::where('referred_user_id', $newUser->id)->first();
        $this->assertNotNull($referral);
        $this->assertSame('pending', $referral->status);
        $this->assertSame($referrer->id, $referral->referrer_user_id);
        $this->assertNull($referral->new_player_wallet_ledger_entry_id);
        $this->assertNull($referral->referrer_wallet_ledger_entry_id);
    }

    public function test_the_new_players_first_deposit_releases_both_rewards(): void
    {
        $this->enableReferrals('20.00', '30.00');
        $referrer = User::factory()->create();
        $response = $this->postJson('/api/v1/auth/register', $this->registerPayload([
            'referral_code' => $referrer->referral_code,
        ]))->assertCreated();
        $newUser = User::where('username', $response->json('data.user.username'))->first();

        $this->deposit($newUser, '100.00');

        $this->assertSame('120.00', (string) $newUser->fresh()->wallet->deposit_balance); // 100 deposit + 20 referral reward
        $this->assertSame('30.00', (string) $referrer->fresh()->wallet->deposit_balance);

        $referral = Referral::where('referred_user_id', $newUser->id)->first();
        $this->assertSame('completed', $referral->status);
        $this->assertNotNull($referral->new_player_wallet_ledger_entry_id);
        $this->assertNotNull($referral->referrer_wallet_ledger_entry_id);
    }

    public function test_a_second_deposit_never_releases_the_reward_again(): void
    {
        $this->enableReferrals('20.00', '30.00');
        $referrer = User::factory()->create();
        $response = $this->postJson('/api/v1/auth/register', $this->registerPayload([
            'referral_code' => $referrer->referral_code,
        ]))->assertCreated();
        $newUser = User::where('username', $response->json('data.user.username'))->first();

        $this->deposit($newUser, '100.00');
        $this->deposit($newUser, '100.00');

        // 200 deposited + the 20 referral reward exactly once.
        $this->assertSame('220.00', (string) $newUser->fresh()->wallet->deposit_balance);
        $this->assertSame('30.00', (string) $referrer->fresh()->wallet->deposit_balance);
    }

    public function test_a_deposit_from_a_player_with_no_referral_is_unaffected(): void
    {
        $this->enableReferrals();
        $user = User::factory()->create();

        $this->deposit($user, '100.00');

        $this->assertSame('100.00', (string) $user->fresh()->wallet->deposit_balance);
        $this->assertSame(0, Referral::count());
    }

    public function test_referrals_me_shows_the_current_configured_reward_amounts_and_updates_live(): void
    {
        $this->enableReferrals('20.00', '30.00');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/v1/referrals/me');
        $response->assertOk();
        $response->assertJsonPath('data.referrer_reward', '30.00');
        $response->assertJsonPath('data.new_player_reward', '20.00');

        // The admin changes both amounts — the very next call must reflect them, never a
        // stale value cached anywhere on the device or the server.
        $this->enableReferrals('25.00', '40.00');

        $response = $this->actingAs($user)->getJson('/api/v1/referrals/me');
        $response->assertJsonPath('data.referrer_reward', '40.00');
        $response->assertJsonPath('data.new_player_reward', '25.00');
    }

    public function test_a_successful_referral_notifies_the_referrer_with_the_real_credited_amount(): void
    {
        $this->enableReferrals('20.00', '30.00');
        $referrer = User::factory()->create();

        $response = $this->postJson('/api/v1/auth/register', $this->registerPayload([
            'referral_code' => $referrer->referral_code,
        ]));
        $response->assertCreated();

        // Nothing is sent at signup — only once the new player's first deposit releases the reward.
        $this->assertSame(0, Notification::where('user_id', $referrer->id)->count());

        $newUser = User::where('username', $response->json('data.user.username'))->first();
        $this->deposit($newUser, '100.00');

        $notification = Notification::where('user_id', $referrer->id)->sole();
        $this->assertSame('Your referral earned you coins!', $notification->title);
        $this->assertStringContainsString('Your friend made their first deposit! You received 30.00 Coins.', $notification->body);
    }

    public function test_no_referrer_notification_when_the_referrer_reward_is_configured_at_zero(): void
    {
        $this->enableReferrals('20.00', '0.00');
        $referrer = User::factory()->create();

        $response = $this->postJson('/api/v1/auth/register', $this->registerPayload([
            'referral_code' => $referrer->referral_code,
        ]))->assertCreated();

        $newUser = User::where('username', $response->json('data.user.username'))->first();
        $this->deposit($newUser, '100.00');

        $this->assertSame(0, Notification::where('user_id', $referrer->id)->count());
    }

    public function test_an_invalid_referral_code_rejects_registration_and_credits_nothing(): void
    {
        $this->enableReferrals();
        $payload = $this->registerPayload(['referral_code' => 'DOES-NOT-EXIST']);

        $response = $this->postJson('/api/v1/auth/register', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('referral_code');
        // The whole registration transaction rolled back — an invalid code must not leave
        // a half-created account behind either.
        $this->assertDatabaseMissing('users', ['username' => $payload['username']]);
        $this->assertSame(0, Referral::count());
    }

    public function test_registration_still_succeeds_with_no_referral_code(): void
    {
        $response = $this->postJson('/api/v1/auth/register', $this->registerPayload());

        $response->assertCreated();
        $this->assertNull($response->json('data.referral'));
        $this->assertSame(0, Referral::count());
    }

    public function test_a_submitted_code_is_a_safe_no_op_while_the_system_is_disabled(): void
    {
        $referrer = User::factory()->create();

        $response = $this->postJson('/api/v1/auth/register', $this->registerPayload([
            'referral_code' => $referrer->referral_code,
        ]));

        $response->assertCreated();
        $this->assertNull($response->json('data.referral'));
        $this->assertSame(0, Referral::count());
        $this->assertSame('0.00', (string) $referrer->refresh()->wallet->deposit_balance);
    }

    public function test_a_player_cannot_refer_themselves(): void
    {
        $this->enableReferrals();
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        app(ReferralService::class)->applyReferral($user, $user->referral_code);
    }

    public function test_calling_apply_referral_twice_for_the_same_account_is_a_no_op(): void
    {
        $this->enableReferrals();
        $referrer = User::factory()->create();
        $newUser = User::factory()->create();

        $first = app(ReferralService::class)->applyReferral($newUser, $referrer->referral_code);
        $this->assertNotNull($first);

        $second = app(ReferralService::class)->applyReferral($newUser->refresh(), $referrer->referral_code);
        $this->assertNull($second);

        $this->assertSame(1, Referral::count());
        // Nothing is credited until a deposit releases the pending reward.
        $this->assertSame('0.00', (string) $referrer->refresh()->wallet->deposit_balance);
    }

    public function test_release_if_pending_is_a_no_op_for_a_user_with_no_referral(): void
    {
        $this->enableReferrals();
        $user = User::factory()->create();

        $released = app(ReferralService::class)->releaseIfPending($user);

        $this->assertNull($released);
    }

    public function test_release_if_pending_is_a_no_op_once_already_released(): void
    {
        $this->enableReferrals('20.00', '30.00');
        $referrer = User::factory()->create();
        $newUser = User::factory()->create();
        app(ReferralService::class)->applyReferral($newUser, $referrer->referral_code);

        $first = app(ReferralService::class)->releaseIfPending($newUser->refresh());
        $this->assertNotNull($first);

        $second = app(ReferralService::class)->releaseIfPending($newUser->refresh());
        $this->assertNull($second);

        // The reward was only ever credited once.
        $this->assertSame('20.00', (string) $newUser->fresh()->wallet->deposit_balance);
        $this->assertSame('30.00', (string) $referrer->fresh()->wallet->deposit_balance);
    }

    public function test_stats_separates_pending_from_completed_referrals(): void
    {
        $this->enableReferrals('20.00', '30.00');
        $referrer = User::factory()->create();
        $stillPending = User::factory()->create();
        $released = User::factory()->create();

        app(ReferralService::class)->applyReferral($stillPending, $referrer->referral_code);
        app(ReferralService::class)->applyReferral($released, $referrer->referral_code);
        $this->deposit($released, '100.00');

        $stats = app(ReferralService::class)->stats($referrer->refresh());

        $this->assertSame(1, $stats['successful_referrals']);
        $this->assertSame(1, $stats['pending_referrals']);
        $this->assertSame(0, bccomp($stats['total_coins_earned'], '30.00', 2));
    }

    public function test_referrals_history_endpoint_reflects_pending_then_completed_status(): void
    {
        $this->enableReferrals('20.00', '30.00');
        $referrer = User::factory()->create();

        $response = $this->postJson('/api/v1/auth/register', $this->registerPayload([
            'referral_code' => $referrer->referral_code,
        ]))->assertCreated();
        $newUser = User::where('username', $response->json('data.user.username'))->first();

        $history = $this->actingAs($referrer)->getJson('/api/v1/referrals/history');
        $history->assertOk();
        $history->assertJsonPath('data.0.status', 'pending');

        $this->deposit($newUser, '100.00');

        $history = $this->actingAs($referrer)->getJson('/api/v1/referrals/history');
        $history->assertJsonPath('data.0.status', 'completed');
    }

    public function test_changing_reward_amounts_does_not_affect_past_referrals(): void
    {
        $this->enableReferrals('20.00', '30.00');
        $referrer = User::factory()->create();
        $firstNewUser = User::factory()->create();

        $referral = app(ReferralService::class)->applyReferral($firstNewUser, $referrer->referral_code);

        $this->enableReferrals('50.00', '75.00');
        $secondNewUser = User::factory()->create();
        $second = app(ReferralService::class)->applyReferral($secondNewUser, $referrer->referral_code);

        $this->assertSame('20.00', (string) $referral->refresh()->new_player_reward);
        $this->assertSame('30.00', (string) $referral->refresh()->referrer_reward);
        $this->assertSame('50.00', (string) $second->new_player_reward);
        $this->assertSame('75.00', (string) $second->referrer_reward);
    }

    public function test_referral_max_per_referrer_is_enforced(): void
    {
        $this->enableReferrals(maxPerReferrer: 2);
        $referrer = User::factory()->create();

        app(ReferralService::class)->applyReferral(User::factory()->create(), $referrer->referral_code);
        app(ReferralService::class)->applyReferral(User::factory()->create(), $referrer->referral_code);

        $this->expectException(ValidationException::class);
        app(ReferralService::class)->applyReferral(User::factory()->create(), $referrer->referral_code);
    }

    public function test_concurrent_signups_never_exceed_the_referrer_cap(): void
    {
        if (! Process::run('mysql --version')->successful()) {
            $this->markTestSkipped('mysql client not available to prepare the concurrency fixture.');
        }

        $env = ['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'minimax_testing'];

        $migrate = Process::env($env)->path(base_path())->run('php artisan migrate:fresh --no-interaction');
        $this->assertTrue($migrate->successful(), $migrate->errorOutput());

        $seed = Process::env($env)->path(base_path())->run('php artisan app:seed-referral-concurrency-fixture 3');
        $this->assertTrue($seed->successful(), $seed->errorOutput());

        $fixture = json_decode(trim($seed->output()), true, flags: JSON_THROW_ON_ERROR);
        $code = $fixture['code'];

        $results = Process::pool(function ($pool) use ($env, $code) {
            for ($i = 0; $i < 10; $i++) {
                $pool->as((string) $i)
                    ->env($env)
                    ->path(base_path())
                    ->command("php artisan app:attempt-referral-signup {$code} {$i}");
            }
        })->start()->wait();

        $referred = collect($results)->filter(fn ($result) => str_contains($result->output(), 'REFERRED'));

        $this->assertCount(3, $referred, 'Exactly the configured cap of concurrent signups should be credited as referrals.');

        config(['database.connections.concurrency_check' => array_merge(
            config('database.connections.mysql'),
            ['database' => 'minimax_testing'],
        )]);
        DB::purge('concurrency_check');

        $referralRows = DB::connection('concurrency_check')->table('referrals')->count();
        $this->assertSame(3, $referralRows, 'The referrals table must never hold more rows than the configured cap, however many processes raced.');
    }
}

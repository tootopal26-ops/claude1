<?php

namespace Tests\Feature\Notifications;

use App\Domain\Notifications\NotificationService;
use App\Jobs\SendPushNotificationJob;
use App\Models\DevicePushToken;
use App\Models\Notification;
use App\Models\StaffUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Exception\Messaging\ServerUnavailable;
use Kreait\Firebase\Messaging\CloudMessage;
use Mockery;
use Tests\TestCase;

/**
 * Admin > Notifications is the only place staff can see whether a push actually went
 * anywhere. These tests drive a real send through NotificationService and the real
 * SendPushNotificationJob (QUEUE_CONNECTION=sync in testing, so jobs run inline), then
 * check the rendered page — not just the underlying counters — so a change to the view
 * that silently drops a figure or a warning would fail here.
 */
class AdminNotificationHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_staff_user_without_the_permission_is_denied(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => false]);

        $this->actingAs($staff, 'staff')->get(route('staff.notifications.index'))->assertForbidden();
    }

    /**
     * This is the exact "I sent a notification and nothing arrived" scenario: every
     * recipient has zero registered devices, so no push is even attempted. The page must
     * say so plainly, not show a blank or zeroed-out row indistinguishable from "all
     * pushes failed" or "nothing was sent."
     */
    public function test_zero_registered_devices_shows_the_recipients_got_nothing_pushed_warning(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);
        $users = User::factory()->count(3)->create();

        app(NotificationService::class)->notify($users, 'admin_broadcast', 'Hello', 'Body', idempotencyKey: 'b1');

        // A super-admin account belongs to the Admin portal (/admin/*), not /staff/*,
        // regardless of permissions — see EnsurePortalAccess.
        $this->actingAs($staff, 'staff')
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('0 of 3')
            ->assertSee('What these columns actually mean');
    }

    public function test_a_successfully_pushed_notification_shows_devices_and_accepted_counts(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);
        $this->mock(Messaging::class, function ($mock) {
            $mock->shouldReceive('send')->twice()->andReturn([]);
        });

        $user = User::factory()->create();
        DevicePushToken::factory()->for($user)->create();
        DevicePushToken::factory()->for($user)->create();

        app(NotificationService::class)->notify([$user], 'admin_broadcast', 'Hello', 'Body', idempotencyKey: 'b1');

        $response = $this->actingAs($staff, 'staff')->get(route('admin.notifications.index'))->assertOk();
        $response->assertSeeInOrder(['1', '2', '2']); // Recipients, Devices, Accepted — in that column order
    }

    /**
     * push_failed_count (the existing column) counts invalid-token failures too — the
     * history page must still break the two apart rather than lump an expired token in
     * with a genuine delivery failure.
     */
    public function test_invalid_tokens_and_other_failures_are_reported_separately(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);

        // notify() auto-dispatches a job per device, but a transient-failure job is
        // SUPPOSED to rethrow (so a real queue worker retries it) — letting that dispatch
        // run for real here would throw out of notify() itself. Bus::fake() lets the batch
        // and its notifications/tokens get created normally while each job is then driven
        // by hand below, exactly like SendPushNotificationJobTest's own established pattern.
        Bus::fake();

        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $tokenA = DevicePushToken::factory()->for($userA)->create(['token' => 'dead-token']);
        $tokenB = DevicePushToken::factory()->for($userB)->create(['token' => 'other-token']);

        $batch = app(NotificationService::class)->notify([$userA, $userB], 'admin_broadcast', 'Hello', 'Body', idempotencyKey: 'b1');
        $notificationA = Notification::where('notification_batch_id', $batch->id)->where('user_id', $userA->id)->firstOrFail();
        $notificationB = Notification::where('notification_batch_id', $batch->id)->where('user_id', $userB->id)->firstOrFail();

        // Matched by the token each message actually carries, not by call order — two
        // `send()` expectations on the same mocked method aren't guaranteed to be consumed
        // in definition order otherwise.
        $this->mock(Messaging::class, function ($mock) {
            $mock->shouldReceive('send')
                ->once()
                ->with(Mockery::on(fn (CloudMessage $message) => ($message->jsonSerialize()['token'] ?? null) === 'dead-token'))
                ->andThrow(NotFound::becauseTokenNotFound('dead-token'));
            $mock->shouldReceive('send')
                ->once()
                ->with(Mockery::on(fn (CloudMessage $message) => ($message->jsonSerialize()['token'] ?? null) === 'other-token'))
                ->andThrow(new ServerUnavailable('temporary outage'));
        });

        (new SendPushNotificationJob($notificationA->id, $tokenA->id))->handle(app(Messaging::class));

        $jobB = new SendPushNotificationJob($notificationB->id, $tokenB->id);
        try {
            $jobB->handle(app(Messaging::class));
            $this->fail('Expected the messaging exception to propagate so the queue retries the job.');
        } catch (ServerUnavailable) {
            // expected
        }
        // Not yet counted — only failed() (called once retries are exhausted) increments it.
        $jobB->failed(new ServerUnavailable('temporary outage'));

        $this->assertSame(2, $batch->fresh()->push_failed_count); // 1 invalid-token + 1 other, same column

        $this->actingAs($staff, 'staff')
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSeeInOrder(['2', '1', '1']); // Devices, Invalid token, Failed — split, not both "2"
    }
}

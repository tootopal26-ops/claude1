<?php

namespace App\Domain\Notifications;

use App\Domain\Storage\StorageService;
use App\Jobs\SendPushNotificationJob;
use App\Models\Notification;
use App\Models\NotificationBatch;
use App\Models\StaffUser;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Single entry point for creating a notification: it always writes the
 * durable in-app record first (the source of truth per the project's
 * notification policy — push delivery is best-effort on top of it), then
 * queues one push job per active device token. Every later phase that
 * needs to notify users on a real event (results published, a withdrawal
 * paid, ...) should call this rather than touching the tables directly.
 */
class NotificationService
{
    public function __construct(private readonly StorageService $storage) {}

    /**
     * @param  Collection<int, User>|array<int, User>  $recipients
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $audienceMeta
     */
    public function notify(
        iterable $recipients,
        string $type,
        string $title,
        string $body,
        array $data = [],
        string $audienceType = 'all',
        array $audienceMeta = [],
        ?StaffUser $createdByStaff = null,
        ?string $idempotencyKey = null,
        ?UploadedFile $image = null,
    ): NotificationBatch {
        if ($idempotencyKey !== null) {
            $existing = NotificationBatch::where('idempotency_key', $idempotencyKey)->first();

            if ($existing !== null) {
                return $existing;
            }
        }

        $sanitizedData = SanitizesNotificationData::sanitize($data);
        $recipients = collect($recipients)->unique('id')->values();

        return DB::transaction(function () use (
            $recipients, $type, $title, $body, $sanitizedData,
            $audienceType, $audienceMeta, $createdByStaff, $idempotencyKey, $image,
        ) {
            $batch = NotificationBatch::create([
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'data' => $sanitizedData,
                'audience_type' => $audienceType,
                'audience_meta' => $audienceMeta,
                'created_by_staff_id' => $createdByStaff?->id,
                'status' => 'pending',
                'idempotency_key' => $idempotencyKey,
            ]);

            if ($image !== null) {
                $asset = $this->storage->store($image, 'notification_images', $batch, $createdByStaff);
                $batch->image_asset_id = $asset->id;
            }

            $batch->recipient_count = $recipients->count();
            $batch->save();

            $devicesTargeted = 0;

            foreach ($recipients as $user) {
                $notification = Notification::create([
                    'notification_batch_id' => $batch->id,
                    'user_id' => $user->id,
                    'title' => $title,
                    'body' => $body,
                    'data' => $sanitizedData,
                ]);

                $deviceTokens = $user->devicePushTokens()->get();
                $devicesTargeted += $deviceTokens->count();

                foreach ($deviceTokens as $deviceToken) {
                    SendPushNotificationJob::dispatch($notification->id, $deviceToken->id)
                        ->afterCommit();
                }
            }

            // Known the instant the batch is created, unlike push_sent_count/push_failed_count
            // (which only fill in once the queue drains) — so staff can tell right away whether
            // any device was even targeted, before a single job has run.
            $batch->devices_targeted_count = $devicesTargeted;
            $batch->status = 'sent';
            $batch->sent_at = now();
            $batch->save();

            return $batch;
        });
    }
}

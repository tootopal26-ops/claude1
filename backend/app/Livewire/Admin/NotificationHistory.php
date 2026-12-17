<?php

namespace App\Livewire\Admin;

use App\Models\NotificationBatch;
use App\Models\PushDeliveryLog;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class NotificationHistory extends Component
{
    use WithPagination;

    public function render()
    {
        $batches = NotificationBatch::with(['createdByStaff', 'imageAsset'])
            ->orderByDesc('created_at')
            ->paginate(20);

        // push_failed_count (on the batch row) is every non-success attempt, invalid-token
        // ones included — see SendPushNotificationJob. This single grouped query (no N+1, one
        // query for the whole page) splits out just the invalid-token share of that, so the
        // view can show "expired token" separately from "failed for another reason" without
        // adding a second counter column that the job would have to keep in sync by hand.
        $invalidTokenCounts = PushDeliveryLog::query()
            ->join('notifications', 'notifications.id', '=', 'push_delivery_logs.notification_id')
            ->whereIn('notifications.notification_batch_id', $batches->pluck('id'))
            ->where('push_delivery_logs.status', 'invalid_token')
            ->selectRaw('notifications.notification_batch_id as batch_id, count(*) as invalid_count')
            ->groupBy('notifications.notification_batch_id')
            ->pluck('invalid_count', 'batch_id');

        return view('livewire.admin.notification-history', [
            'batches' => $batches,
            'invalidTokenCounts' => $invalidTokenCounts,
        ]);
    }
}

<div>
    <x-ui.flash />

    <x-ui.page-header title="Notifications" description="Every broadcast sent to players, with how many received it.">
        <x-slot:actions>
            <x-ui.button :href="portal_route('notifications.create')" icon="plus">Send notification</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.alert variant="info" class="mb-6" title="What these columns actually mean">
        <p>"Accepted" means Firebase Cloud Messaging accepted the push for delivery — it does not
        confirm the player's phone displayed it, which no provider reports back. "Devices"
        is how many of the recipients had a registered device at send time; if it's 0 while
        "Recipients" is not, none of those players' phones have ever completed push setup
        (commonly: this project has no real Firebase credentials configured yet, or the
        player denied the notification permission) — the notification still reached their
        in-app list regardless.</p>
    </x-ui.alert>

    <x-ui.table>
        <x-slot:head>
            <tr>
                <th>Notification</th>
                <th>Audience</th>
                <th class="text-right">Recipients</th>
                <th class="text-right">Devices</th>
                <th class="text-right">Accepted</th>
                <th class="text-right">Invalid token</th>
                <th class="text-right">Failed</th>
                <th>Sent by</th>
                <th>When</th>
            </tr>
        </x-slot:head>

        @forelse ($batches as $batch)
            @php
                $invalidTokenCount = (int) ($invalidTokenCounts[$batch->id] ?? 0);
                // push_failed_count already includes invalid-token failures (see
                // SendPushNotificationJob) — this is just the remainder, never negative.
                $otherFailedCount = max(0, $batch->push_failed_count - $invalidTokenCount);
            @endphp
            <tr wire:key="batch-{{ $batch->id }}">
                <td class="mm-cell-primary">
                    <div class="flex items-start gap-2">
                        @if ($batch->imageAsset?->publicUrl())
                            <img src="{{ $batch->imageAsset->publicUrl() }}" alt="" class="size-9 shrink-0 rounded-md border border-line object-cover">
                        @endif
                        <div class="min-w-0">
                            <span class="block max-w-[18rem] truncate" title="{{ $batch->title }}">{{ $batch->title }}</span>
                            <span class="block max-w-[18rem] truncate text-xs font-normal text-fg-3" title="{{ $batch->body }}">{{ Str::limit($batch->body, 60) }}</span>
                            @if (($batch->data['category'] ?? null) || ($batch->data['deep_link'] ?? null))
                                <span class="mt-1 flex flex-wrap items-center gap-1">
                                    @if ($batch->data['category'] ?? null)
                                        <x-ui.badge variant="neutral" :dot="false">{{ \App\Livewire\Admin\NotificationCompose::CATEGORIES[$batch->data['category']] ?? $batch->data['category'] }}</x-ui.badge>
                                    @endif
                                    @if ($batch->data['deep_link'] ?? null)
                                        <span class="inline-flex items-center gap-1 text-xs text-fg-3" title="Opens when tapped"><x-icon name="external" :size="12" />{{ $batch->data['deep_link'] }}</span>
                                    @endif
                                </span>
                            @endif
                        </div>
                    </div>
                </td>
                <td class="whitespace-nowrap">
                    {{ match($batch->audience_type) {
                        'all' => 'All active users',
                        'selected_users' => 'Selected users',
                        'tournament_participants' => 'Tournament participants',
                        default => $batch->audience_type,
                    } }}
                </td>
                <td class="text-right tabular-nums text-fg">{{ number_format($batch->recipient_count) }}</td>
                <td class="text-right tabular-nums" title="Recipients with at least one registered device at send time">
                    @if ($batch->devices_targeted_count === 0 && $batch->recipient_count > 0)
                        <x-ui.badge variant="warning" :dot="false">0 of {{ number_format($batch->recipient_count) }}</x-ui.badge>
                    @else
                        <span class="text-fg">{{ number_format($batch->devices_targeted_count) }}</span>
                    @endif
                </td>
                <td class="text-right tabular-nums text-success" title="Accepted by Firebase Cloud Messaging — not a confirmation the device displayed it">{{ number_format($batch->push_sent_count) }}</td>
                <td class="text-right tabular-nums">
                    @if ($invalidTokenCount > 0)
                        <x-ui.badge variant="warning" :dot="false" title="Device no longer registered with Firebase (app uninstalled, token rotated) — removed automatically">{{ number_format($invalidTokenCount) }}</x-ui.badge>
                    @else
                        <span class="text-fg-3">0</span>
                    @endif
                </td>
                <td class="text-right tabular-nums">
                    @if ($otherFailedCount > 0)
                        <x-ui.badge variant="danger" :dot="false">{{ number_format($otherFailedCount) }}</x-ui.badge>
                    @else
                        <span class="text-fg-3">0</span>
                    @endif
                </td>
                <td class="whitespace-nowrap">{{ $batch->createdByStaff->display_name ?? 'System' }}</td>
                <td class="whitespace-nowrap">
                    @if ($batch->sent_at)
                        <time datetime="{{ $batch->sent_at->toIso8601String() }}" title="{{ $batch->sent_at->format('d M Y, H:i:s') }}">{{ $batch->sent_at->format('d M, H:i') }}</time>
                    @else
                        <span class="text-fg-3">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <x-ui.table-empty :colspan="9" icon="notifications" title="No notifications sent yet" description="Broadcasts you send to players will be listed here with their delivery results.">
                <x-ui.button :href="portal_route('notifications.create')" icon="plus" size="sm">Send notification</x-ui.button>
            </x-ui.table-empty>
        @endforelse

        <x-slot:footer>{{ $batches->links() }}</x-slot:footer>
    </x-ui.table>
</div>

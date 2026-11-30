<div>
    <x-ui.page-header title="Customer Support Activity" description="Every wallet adjustment and notification sent by Customer Support staff, across all accounts." />

    <x-ui.card class="mb-4">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-ui.select label="Staff member" wire:model.live="staffUserId">
                <option value="">All Customer Support staff</option>
                @foreach ($staffMembers as $staffMember)
                    <option value="{{ $staffMember->id }}">{{ $staffMember->display_name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input label="Target username" wire:model.live.debounce.400ms="userSearch" placeholder="Search by username" />
            <x-ui.select label="Action" wire:model.live="action">
                <option value="">All actions</option>
                <option value="customer_support.coins_added">Coins added</option>
                <option value="customer_support.coins_deducted">Coins deducted</option>
                <option value="customer_support.coins_rejected">Rejected</option>
                <option value="customer_support.notification_sent">Notification sent</option>
            </x-ui.select>
            <x-ui.select label="Status" wire:model.live="status">
                <option value="">Success and failed</option>
                <option value="success">Success only</option>
                <option value="failed">Failed only</option>
            </x-ui.select>
            <x-ui.input label="From" type="date" wire:model.live="dateFrom" />
            <x-ui.input label="To" type="date" wire:model.live="dateTo" />
        </div>
        <div class="mt-4">
            <x-ui.button wire:click="exportCsv" variant="secondary" size="sm" icon="download">Export CSV</x-ui.button>
        </div>
    </x-ui.card>

    <x-ui.table label="Customer Support activity">
        <x-slot:head>
            <tr>
                <th>When</th>
                <th>Staff member</th>
                <th>Action</th>
                <th>Target</th>
                <th>Amount</th>
                <th>Status</th>
            </tr>
        </x-slot:head>
        @forelse ($logs as $log)
            <tr wire:key="activity-{{ $log->id }}">
                <td class="whitespace-nowrap">
                    <time datetime="{{ $log->created_at->toIso8601String() }}" title="{{ $log->created_at->format('d M Y, H:i:s') }}">{{ $log->created_at->format('d M, H:i:s') }}</time>
                </td>
                <td class="mm-cell-primary">{{ $log->actor?->display_name ?? '—' }}</td>
                <td>
                    {{ match ($log->action) {
                        'customer_support.coins_added' => 'Coins added',
                        'customer_support.coins_deducted' => 'Coins deducted',
                        'customer_support.coins_rejected' => 'Rejected',
                        'customer_support.notification_sent' => 'Notification sent',
                        default => $log->action,
                    } }}
                </td>
                <td class="text-fg-3">{{ $log->subject instanceof \App\Models\User ? $log->subject->username : ($log->metadata['recipient_count'] ?? 0).' recipient(s)' }}</td>
                <td class="tabular-nums">{{ isset($log->metadata['amount']) ? number_format((float) $log->metadata['amount'], 2) : '—' }}</td>
                <td>
                    <x-ui.badge :status="($log->metadata['status'] ?? 'success') === 'failed' ? 'failed' : 'success'" />
                    @if (($log->metadata['status'] ?? null) === 'failed' && ! empty($log->metadata['failure_reason']))
                        <span class="block text-xs text-fg-3" title="{{ $log->metadata['failure_reason'] }}">{{ \Illuminate\Support\Str::limit($log->metadata['failure_reason'], 40) }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <x-ui.table-empty :colspan="6" icon="audit" title="No activity matches these filters" description="Try a different staff member, action or date range." />
        @endforelse
        <x-slot:footer>{{ $logs->links() }}</x-slot:footer>
    </x-ui.table>
</div>

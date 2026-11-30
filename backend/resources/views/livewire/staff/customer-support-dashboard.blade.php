<div>
    <x-ui.flash />

    <x-ui.page-header title="Customer Support Dashboard" description="Search players, send notifications, and adjust wallets within your daily limit." />

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-ui.card title="Quick links">
            <div class="flex flex-wrap gap-2">
                <x-ui.button :href="portal_route('users.index')" variant="secondary" size="sm" icon="users">User Search &amp; Details</x-ui.button>
                <x-ui.button :href="portal_route('notifications.create')" variant="secondary" size="sm" icon="notifications">Send Notification</x-ui.button>
            </div>
            <p class="mt-3 text-xs text-fg-3">To adjust a player's wallet, open their profile from User Search — the "Wallet adjustment" form there is where additions and deductions happen.</p>
        </x-ui.card>
        <x-ui.card title="Daily limit">
            <p class="text-sm text-fg">You may add at most <strong>{{ $dailyAddLimit }}</strong> coins to any one player per calendar day (Asia/Kolkata). This limit is per staff member, per player, per day, and applies only to adding coins — deducting has no such limit, but still requires a reason and sufficient balance.</p>
        </x-ui.card>
    </div>

    <h2 class="mb-2 text-sm font-semibold text-fg">Salary Overview</h2>
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.card><p class="text-xs font-medium text-fg-3">Total earned</p><p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format((float) $totalEarned, 2) }}</p></x-ui.card>
        <x-ui.card><p class="text-xs font-medium text-fg-3">Pending</p><p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format((float) $pendingSalary, 2) }}</p></x-ui.card>
        <x-ui.card><p class="text-xs font-medium text-fg-3">Paid</p><p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format((float) $paidSalary, 2) }}</p></x-ui.card>
        <x-ui.card><p class="text-xs font-medium text-fg-3">Eligible actions</p><p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format($eligibleActions) }}</p></x-ui.card>
    </div>

    <h2 class="mb-2 text-sm font-semibold text-fg">Your Activity History</h2>
    <x-ui.table label="Your activity">
        <x-slot:head><tr><th>Action</th><th>Target</th><th>Amount</th><th>Status</th><th>When</th></tr></x-slot:head>
        @forelse ($activity as $log)
            <tr wire:key="activity-{{ $log->id }}">
                <td class="mm-cell-primary">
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
                <td><x-ui.badge :status="($log->metadata['status'] ?? 'success') === 'failed' ? 'failed' : 'success'" /></td>
                <td class="whitespace-nowrap text-fg-3">{{ $log->created_at->format('d M Y, H:i') }}</td>
            </tr>
        @empty
            <x-ui.table-empty :colspan="5" icon="audit" title="No activity yet" />
        @endforelse
        <x-slot:footer>{{ $activity->links() }}</x-slot:footer>
    </x-ui.table>
</div>

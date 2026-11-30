<div>
    <x-ui.flash />

    <x-ui.page-header title="Manager Dashboard" description="Tournament and user operations, plus your own salary." />

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.card title="Quick links" class="lg:col-span-4">
            <div class="flex flex-wrap gap-2">
                <x-ui.button :href="portal_route('users.index')" variant="secondary" size="sm" icon="users">User Management</x-ui.button>
                <x-ui.button :href="portal_route('tournaments.index')" variant="secondary" size="sm" icon="tournaments">Tournament Management ({{ $upcomingTournaments }} upcoming · {{ $ongoingTournaments }} live)</x-ui.button>
                <x-ui.button :href="portal_route('tournament-games.index')" variant="secondary" size="sm" icon="image">Tournament Games</x-ui.button>
                <x-ui.button :href="portal_route('templates.index')" variant="secondary" size="sm" icon="calendar">Recurring Templates</x-ui.button>
                <x-ui.button :href="portal_route('withdrawals.index')" variant="secondary" size="sm" icon="withdrawal">Withdrawal Management ({{ $pendingWithdrawals }} pending)</x-ui.button>
                <x-ui.button :href="portal_route('notifications.create')" variant="secondary" size="sm" icon="notifications">Send Notification</x-ui.button>
            </div>
        </x-ui.card>
    </div>

    <x-ui.card title="Automatic Tournament Creation" description="Every day at exactly 1:00 AM (Asia/Kolkata), generate the next occurrence for every active recurring template — same game, format, map, entry fee, prize pool, slots and per-kill reward; a fresh tournament ID; never the old Room ID/Password. Manage which templates are eligible from Recurring Templates above." class="mb-6">
        <form wire:submit="save">
            <x-ui.switch wire:model="autoGenerationEnabled" label="CREATE AUTOMATICALLY" hint="Off stops the 1:00 AM generation entirely, without touching any template's own settings." />
            <div class="mt-4 flex justify-end">
                <x-ui.button type="submit" loading="save" size="sm">Save</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <h2 class="mb-2 text-sm font-semibold text-fg">Salary Overview</h2>
    <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.card><p class="text-xs font-medium text-fg-3">Total earned</p><p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format((float) $totalEarned, 2) }}</p></x-ui.card>
        <x-ui.card><p class="text-xs font-medium text-fg-3">Pending</p><p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format((float) $pendingSalary, 2) }}</p></x-ui.card>
        <x-ui.card><p class="text-xs font-medium text-fg-3">Paid</p><p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format((float) $paidSalary, 2) }}</p></x-ui.card>
        <x-ui.card><p class="text-xs font-medium text-fg-3">Eligible actions</p><p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format($eligibleActions) }}</p></x-ui.card>
    </div>

    <x-ui.table label="Salary settlement history">
        <x-slot:head><tr><th>Period</th><th>Amount</th><th>Status</th><th>Paid</th></tr></x-slot:head>
        @forelse ($settlements as $settlement)
            <tr wire:key="settlement-{{ $settlement->id }}">
                <td class="whitespace-nowrap">{{ $settlement->period_start->format('d M') }} – {{ $settlement->period_end->copy()->subDay()->format('d M Y') }}</td>
                <td class="tabular-nums">{{ number_format((float) $settlement->total_amount, 2) }}</td>
                <td><x-ui.badge :status="$settlement->status" /></td>
                <td class="text-fg-3">{{ $settlement->paid_at?->format('d M Y') ?? '—' }}</td>
            </tr>
        @empty
            <x-ui.table-empty :colspan="4" icon="salary" title="No salary history yet" />
        @endforelse
    </x-ui.table>
</div>

<div>
    <x-ui.flash />

    <x-ui.page-header title="Automatic Tournament Cancellation" description="Cancels and fully refunds a tournament, across every game, if staff doesn't publish both the Room ID and Room Password within the grace period below. Manual cancellation is unaffected by this setting." />

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-ui.card>
            <p class="text-xs font-medium text-fg-3">Automatically cancelled (all-time)</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format($totalTournaments) }}</p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-xs font-medium text-fg-3">Players refunded</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format($totalRefundedPlayers) }}</p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-xs font-medium text-fg-3">Total refunded</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format((float) $totalRefundedAmount, 2) }}</p>
        </x-ui.card>
    </div>

    <form wire:submit="save" novalidate>
        @error('values')<x-ui.alert variant="danger" class="mb-4">{{ $message }}</x-ui.alert>@enderror
        <x-ui.form-section title="Settings" description="On by default. A change only affects tournaments that haven't already been cancelled.">
            @include('livewire.admin.settings._setting', ['key' => 'tournament_auto_cancel_enabled', 'wide' => true])
            @include('livewire.admin.settings._setting', ['key' => 'tournament_credentials_grace_minutes', 'hint' => 'Minutes after the scheduled start time that Room ID and Room Password may still be missing before this cancels the tournament.'])
            @include('livewire.admin.settings._setting', ['key' => 'tournament_history_retention_hours', 'hint' => 'How long a completed or cancelled tournament stays in the Completed history before it is hidden. Nothing is ever deleted — refunds, wallet records and audit logs are kept permanently.'])
        </x-ui.form-section>
        <div class="mb-6 flex justify-end"><x-ui.button type="submit" loading="save" icon="check">Save settings</x-ui.button></div>
    </form>

    @if ($failing->isNotEmpty())
        <x-ui.card title="Failing" description="Auto-cancellation keeps throwing for these — nothing was changed or refunded (a failed attempt rolls back in full), and it will keep retrying every minute until this is fixed." class="mb-6">
            <ul class="divide-y divide-line text-sm">
                @foreach ($failing as $tournament)
                    <li class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 py-2" wire:key="failing-{{ $tournament->id }}">
                        <span class="min-w-0 text-fg">{{ $tournament->title }} <span class="text-fg-3">({{ $tournament->game->name }})</span></span>
                        <span class="text-xs text-danger">{{ $tournament->auto_cancel_last_error }} · {{ $tournament->auto_cancel_failed_at->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif

    @if ($pending->isNotEmpty())
        <x-ui.card title="Pending" description="Past the cancellation deadline and still open — the scheduler runs every minute, so this should clear within a minute or two; if it lingers, check Failing above." class="mb-6">
            <ul class="divide-y divide-line text-sm">
                @foreach ($pending as $tournament)
                    <li class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 py-2" wire:key="pending-{{ $tournament->id }}">
                        <span class="min-w-0 text-fg">{{ $tournament->title }} <span class="text-fg-3">({{ $tournament->game->name }})</span></span>
                        <span class="text-xs text-fg-3">Started {{ $tournament->scheduled_start_at->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif

    <h2 class="mb-2 text-sm font-semibold text-fg">Automatically cancelled tournaments</h2>
    <x-ui.table label="Automatically cancelled tournaments">
        <x-slot:head><tr><th>Tournament</th><th>Reason</th><th>Cancelled</th><th>Players refunded</th><th>Refunded</th></tr></x-slot:head>
        @forelse ($autoCancelled as $tournament)
            <tr wire:key="auto-cancelled-{{ $tournament->id }}">
                <td class="mm-cell-primary">
                    <span class="block max-w-[18rem] truncate" title="{{ $tournament->title }}">{{ $tournament->title }}</span>
                    <span class="block text-xs font-normal text-fg-3">{{ $tournament->game->name }}</span>
                </td>
                <td class="max-w-[16rem] text-fg-3">{{ $tournament->cancellation_reason }}</td>
                <td class="whitespace-nowrap text-fg-3">{{ $tournament->completed_at?->format('d M Y, H:i') ?? '—' }}</td>
                <td class="tabular-nums">{{ $tournament->refunded_count }}</td>
                <td class="tabular-nums">{{ number_format((float) $tournament->refunded_amount, 2) }}</td>
            </tr>
        @empty
            <x-ui.table-empty :colspan="5" icon="tournaments" title="No automatic cancellations yet" description="Tournaments cancelled by either auto-cancel rule will be listed here." />
        @endforelse
        <x-slot:footer>{{ $autoCancelled->links() }}</x-slot:footer>
    </x-ui.table>

    @include('livewire.admin.settings._history')
</div>

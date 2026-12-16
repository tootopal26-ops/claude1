<div>
    <x-ui.flash />

    <x-ui.page-header title="Tournaments" description="Every scheduled, live and finished tournament, with how full each one is.">
        <x-slot:actions>
            @if (auth('staff')->user()->hasPermission('tournaments.manage'))
                <x-ui.button :href="portal_route('tournaments.create')" icon="plus">Create tournament</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.table>
        <x-slot:head>
            <tr>
                <th>Tournament</th>
                <th>Mode</th>
                <th>Entry fee</th>
                <th>Slots</th>
                <th>Status</th>
                <th>Starts</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </x-slot:head>

        @forelse ($tournaments as $tournament)
            @php($fill = $tournament->total_slots > 0 ? min(100, round($tournament->joined_count / $tournament->total_slots * 100)) : 0)
            <tr wire:key="tournament-{{ $tournament->id }}">
                <td class="mm-cell-primary">
                    <span class="block max-w-[18rem] truncate" title="{{ $tournament->title }}">{{ $tournament->title }}</span>
                    <span class="block text-xs font-normal text-fg-3">{{ $tournament->game->name }}</span>
                </td>
                <td class="uppercase">{{ $tournament->mode }}</td>
                <td class="whitespace-nowrap">
                    @if ($tournament->isFree())
                        <x-ui.badge variant="success" :dot="false">Free</x-ui.badge>
                    @else
                        <span class="inline-flex items-center gap-1.5 tabular-nums text-fg"><x-coin-asset :size="16" />{{ $tournament->entry_fee }}</span>
                    @endif
                </td>
                <td>
                    <div class="flex items-center gap-3">
                        <span class="w-14 text-xs tabular-nums text-fg">{{ $tournament->joined_count }}/{{ $tournament->total_slots }}</span>
                        <div class="h-1.5 w-20 overflow-hidden rounded-full bg-surface-3" role="img" aria-label="{{ $fill }}% full">
                            <div class="h-full rounded-full bg-brand" style="width: {{ $fill }}%"></div>
                        </div>
                    </div>
                </td>
                <td>
                    <x-ui.badge :status="$tournament->status" />
                    @if ($tournament->status === 'cancelled' && $tournament->cancellation_reason)
                        <span class="mt-1 block max-w-[14rem] text-xs text-fg-3">{{ $tournament->cancellation_reason }}</span>
                    @endif
                </td>
                <td class="whitespace-nowrap">{{ $tournament->scheduled_start_at->format('d M, H:i') }}</td>
                <td class="text-right whitespace-nowrap">
                    <x-ui.button :href="portal_route('tournaments.entries', $tournament)" variant="ghost" size="sm" icon="users">View entries</x-ui.button>
                    @if (auth('staff')->user()->hasPermission('tournaments.manage'))
                        @if ($tournament->status === 'upcoming')
                            <x-ui.button :href="portal_route('tournaments.edit', $tournament)" variant="ghost" size="sm" icon="edit">Edit</x-ui.button>
                        @endif
                        <x-ui.button wire:click="openCopy({{ $tournament->id }})" variant="ghost" size="sm" icon="copy">Copy</x-ui.button>
                        @if ($tournament->credential)
                            <x-ui.button wire:click="openEditCredentials({{ $tournament->id }})" variant="ghost" size="sm" icon="shield">Correct room details</x-ui.button>
                        @endif
                        @if ($tournament->status === 'upcoming' && $tournament->entries_count === 0)
                            <x-ui.button type="button" wire:click="deleteTournament({{ $tournament->id }})" loading="deleteTournament" variant="danger-ghost" size="sm" icon="trash" confirm="Delete &quot;{{ $tournament->title }}&quot;? This cannot be undone." confirm-title="Delete tournament" confirm-label="Delete">Delete</x-ui.button>
                        @endif
                        @if ($tournament->status === 'upcoming' && $tournament->entries_count > 0)
                            <span class="text-xs text-fg-3" title="Cancel the tournament instead — it has joined players.">Delete unavailable</span>
                        @endif
                    @endif
                </td>
            </tr>
        @empty
            <x-ui.table-empty :colspan="7" icon="tournaments" title="No tournaments yet" description="Tournaments you schedule will be listed here with their entries and results.">
                @if (auth('staff')->user()->hasPermission('tournaments.manage'))
                    <x-ui.button :href="portal_route('tournaments.create')" icon="plus" size="sm">Create tournament</x-ui.button>
                @endif
            </x-ui.table-empty>
        @endforelse

        <x-slot:footer>{{ $tournaments->links() }}</x-slot:footer>
    </x-ui.table>

    <div x-data x-effect="$wire.copyingTournament ? $dispatch('open-modal', 'copy-tournament') : $dispatch('close-modal', 'copy-tournament')">
        <x-ui.modal name="copy-tournament" title="Copy tournament" description="Creates a fresh tournament with the same configuration and a new ID. Room ID/Password, participants, results and payments are never copied.">
            @if ($copyingTournament)
                <form wire:submit="confirmCopy" class="space-y-4" novalidate>
                    <p class="text-sm text-fg-2">Copying <span class="font-medium text-fg">{{ $copyingTournament->title }}</span>.</p>
                    <x-ui.input label="New date and time" type="datetime-local" wire:model="copyScheduledAt" required hint="Must be in the future." />
                    <div class="flex justify-end gap-2">
                        <x-ui.button type="button" wire:click="cancelCopy" variant="secondary">Cancel</x-ui.button>
                        <x-ui.button type="submit" loading="confirmCopy">Confirm</x-ui.button>
                    </div>
                </form>
            @endif
        </x-ui.modal>
    </div>

    <div x-data x-effect="$wire.editingCredentialsTournament ? $dispatch('open-modal', 'edit-credentials') : $dispatch('close-modal', 'edit-credentials')">
        <x-ui.modal name="edit-credentials" title="Correct room details" description="An exceptional, fully audited correction — the Worker's own 5-minute window applies to them only, not to this.">
            @if ($editingCredentialsTournament)
                @if ($credentialError)<x-ui.alert variant="danger" class="mb-4">{{ $credentialError }}</x-ui.alert>@endif
                <form wire:submit="confirmEditCredentials" class="space-y-4" novalidate>
                    <p class="text-sm text-fg-2">Correcting <span class="font-medium text-fg">{{ $editingCredentialsTournament->title }}</span>.</p>
                    <x-ui.input label="New Room ID" wire:model="editRoomId" optional hint="Leave blank to keep the current Room ID." autocomplete="off" />
                    <x-ui.input label="New Room Password" wire:model="editRoomPassword" optional hint="Leave blank to keep the current password." autocomplete="off" />
                    <div class="flex justify-end gap-2">
                        <x-ui.button type="button" wire:click="cancelEditCredentials" variant="secondary">Cancel</x-ui.button>
                        <x-ui.button type="submit" loading="confirmEditCredentials">Confirm</x-ui.button>
                    </div>
                </form>
            @endif
        </x-ui.modal>
    </div>
</div>

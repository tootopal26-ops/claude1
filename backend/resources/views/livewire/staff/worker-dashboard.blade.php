<div>
    <x-ui.flash />

    <x-ui.page-header title="Worker Dashboard" description="Only tournaments assigned to you are shown here." />

    @if ($formError)<x-ui.alert variant="danger" class="mb-4">{{ $formError }}</x-ui.alert>@endif

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.card><p class="text-xs font-medium text-fg-3">Salary per tournament</p><p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format((float) $rate, 2) }}</p></x-ui.card>
        <x-ui.card><p class="text-xs font-medium text-fg-3">Tournaments completed (salary)</p><p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format($eligibleActions) }}</p></x-ui.card>
        <x-ui.card><p class="text-xs font-medium text-fg-3">Pending salary</p><p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format((float) $pendingSalary, 2) }}</p></x-ui.card>
        <x-ui.card><p class="text-xs font-medium text-fg-3">Paid salary</p><p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format((float) $paidSalary, 2) }}</p></x-ui.card>
    </div>

    <h2 class="mb-2 text-sm font-semibold text-fg">Upcoming <span class="text-fg-3">— room credentials not yet published</span></h2>
    <div class="mb-6 space-y-3">
        @forelse ($upcoming as $tournament)
            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold text-fg">{{ $tournament->title }}</p>
                        <p class="text-xs text-fg-3">{{ $tournament->game->name }} · {{ $tournament->scheduled_start_at->format('d M Y, H:i') }} · Entry {{ number_format((float) $tournament->entry_fee, 2) }} · Prize {{ number_format((float) $tournament->prize_pool, 2) }} · {{ $tournament->joined_slots_count }}/{{ $tournament->total_slots }} joined</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-ui.badge :status="$tournament->status" />
                        @if ($publishingTournamentId !== $tournament->id)
                            <x-ui.button wire:click="openPublish({{ $tournament->id }})" size="sm" icon="upload">Add Room ID &amp; Password</x-ui.button>
                        @endif
                    </div>
                </div>

                @if ($publishingTournamentId === $tournament->id)
                    <div class="mt-4 grid grid-cols-1 gap-3 border-t border-line pt-4 sm:grid-cols-2">
                        <x-ui.input label="Room ID" wire:model="roomId" required autocomplete="off" />
                        <x-ui.input label="Room Password" wire:model="roomPassword" required autocomplete="off" />
                        <div class="flex gap-2 sm:col-span-2">
                            <x-ui.button wire:click="publish" loading="publish" size="sm">Publish</x-ui.button>
                            <x-ui.button wire:click="$set('publishingTournamentId', null)" variant="secondary" size="sm">Cancel</x-ui.button>
                        </div>
                    </div>
                @endif
            </x-ui.card>
        @empty
            <x-ui.card><p class="text-sm text-fg-3">No upcoming assigned tournaments.</p></x-ui.card>
        @endforelse
    </div>

    <h2 class="mb-2 text-sm font-semibold text-fg">Ongoing <span class="text-fg-3">— room credentials published</span></h2>
    <div class="space-y-3">
        @forelse ($ongoing as $tournament)
            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold text-fg">{{ $tournament->title }}</p>
                        <p class="text-xs text-fg-3">{{ $tournament->game->name }} · {{ $tournament->scheduled_start_at->format('d M Y, H:i') }}</p>
                        <p class="mt-1 text-sm text-fg">Room ID: <span class="font-mono">{{ $tournament->credential->room_id }}</span> · Password: <span class="font-mono">{{ $tournament->credential->room_password }}</span></p>
                    </div>
                    @if ($updatingTournamentId !== $tournament->id)
                        <x-ui.button wire:click="openUpdate({{ $tournament->id }})" variant="secondary" size="sm" icon="edit">Update Credentials</x-ui.button>
                    @endif
                </div>

                @if ($updatingTournamentId === $tournament->id)
                    <div class="mt-4 grid grid-cols-1 gap-3 border-t border-line pt-4 sm:grid-cols-2">
                        <x-ui.input label="New Room ID" wire:model="updateRoomId" optional hint="Leave blank to keep the current Room ID." autocomplete="off" />
                        <x-ui.input label="New Room Password" wire:model="updateRoomPassword" optional hint="Leave blank to keep the current password." autocomplete="off" />
                        <div class="flex gap-2 sm:col-span-2">
                            <x-ui.button wire:click="update" loading="update" size="sm">Save</x-ui.button>
                            <x-ui.button wire:click="$set('updatingTournamentId', null)" variant="secondary" size="sm">Cancel</x-ui.button>
                        </div>
                    </div>
                @endif
            </x-ui.card>
        @empty
            <x-ui.card><p class="text-sm text-fg-3">No ongoing assigned tournaments.</p></x-ui.card>
        @endforelse
    </div>
</div>

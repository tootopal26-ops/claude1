<div>
    <x-ui.page-header title="Players" description="Look up a player to review their wallet, entries and account status." />

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="relative w-full sm:max-w-sm">
            <label for="player-search" class="sr-only">Search players by username, mobile number or email</label>
            <x-icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-fg-3" />
            <input
                id="player-search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search by username, mobile number or email…"
                autocomplete="off"
                class="mm-control pl-9"
            >
        </div>
        <span class="mm-spinner text-fg-3" wire:loading wire:target="search" role="status"><span class="sr-only">Searching…</span></span>
    </div>

    <x-ui.table wire:loading.class="opacity-60" wire:target="search">
        <x-slot:head>
            <tr>
                <th>Player</th>
                <th>Mobile</th>
                <th>Total balance</th>
                <th>Status</th>
                <th>Joined</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </x-slot:head>

        @forelse ($users as $user)
            <tr wire:key="user-{{ $user->id }}">
                <td class="mm-cell-primary">
                    <div class="flex items-center gap-3">
                        @if ($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" alt="" class="size-8 shrink-0 rounded-full object-cover">
                        @else
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-soft text-xs font-semibold text-brand-text" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->username, 0, 1)) }}</span>
                        @endif
                        <span class="block max-w-[16rem] truncate" title="{{ $user->username }}">{{ $user->username }}</span>
                    </div>
                </td>
                <td class="whitespace-nowrap tabular-nums">{{ \App\Support\MobileNumber::format($user->mobile) }}</td>
                <td class="whitespace-nowrap">
                    <span class="inline-flex items-center gap-1.5 tabular-nums text-fg"><x-coin-asset :size="16" />{{ $user->wallet?->totalBalance() ?? '0.00' }}</span>
                </td>
                <td>
                    @if ($user->is_banned)
                        <x-ui.badge status="banned" />
                    @else
                        <x-ui.badge status="active" />
                    @endif
                </td>
                <td class="whitespace-nowrap">{{ $user->created_at->format('d M Y') }}</td>
                <td class="text-right">
                    <x-ui.button :href="portal_route('users.show', $user)" variant="ghost" size="sm" icon="user">View profile</x-ui.button>
                </td>
            </tr>
        @empty
            @if ($search !== '')
                <x-ui.table-empty :colspan="6" icon="search" title="No players match your search" :description="'Nothing matched “'.$search.'”. Check the spelling or try part of the username, mobile number or email.'">
                    <x-ui.button variant="outline" size="sm" wire:click="$set('search', '')">Clear search</x-ui.button>
                </x-ui.table-empty>
            @else
                <x-ui.table-empty :colspan="6" icon="users" title="No players yet" description="Players appear here once they register in the app." />
            @endif
        @endforelse

        <x-slot:footer>{{ $users->links() }}</x-slot:footer>
    </x-ui.table>
</div>

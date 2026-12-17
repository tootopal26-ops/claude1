<div>
    <x-ui.flash />

    <x-ui.page-header title="Players" description="Look up a player to review their wallet, entries and account status." />

    <div class="mb-4 flex flex-wrap items-end gap-3">
        <div class="relative w-full sm:max-w-sm">
            <label for="player-search" class="sr-only">Search players by username, mobile number, email or user ID</label>
            <x-icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-fg-3" />
            <input
                id="player-search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search by username, mobile, email or user ID…"
                autocomplete="off"
                class="mm-control pl-9"
            >
        </div>

        <x-ui.select wire:model.live="filter" label="Filter" wrapperClass="w-full sm:w-56">
            <option value="all">All users</option>
            <option value="banned">Banned users</option>
            <option value="active">Active users</option>
            <option value="recent">Recently registered</option>
            <option value="high_deposit">High Deposit Wallet balance</option>
            <option value="high_withdrawal">High Withdrawal Wallet balance</option>
            <option value="with_deposits">Users with deposits</option>
            <option value="without_deposits">Users without deposits</option>
            <option value="with_withdrawals">Users with withdrawals</option>
            <option value="high_referral">High referral count</option>
        </x-ui.select>

        <x-ui.input type="date" wire:model.live="dateFrom" label="Joined from" wrapperClass="w-full sm:w-40" />
        <x-ui.input type="date" wire:model.live="dateTo" label="Joined to" wrapperClass="w-full sm:w-40" />

        @if ($filter !== 'all' || $dateFrom !== '' || $dateTo !== '' || $search !== '')
            <x-ui.button type="button" variant="outline" size="sm" wire:click="clearFilters">Clear filters</x-ui.button>
        @endif

        <span class="mm-spinner text-fg-3" wire:loading role="status"><span class="sr-only">Loading…</span></span>
    </div>

    <p class="mb-3 text-sm text-fg-3">{{ number_format($users->total()) }} {{ \Illuminate\Support\Str::plural('player', $users->total()) }} match{{ $users->total() === 1 ? 'es' : '' }} this filter.</p>

    <x-ui.table wire:loading.class="opacity-60">
        <x-slot:head>
            <tr>
                <th>Player</th>
                <th>Email</th>
                <th>Mobile</th>
                <th>Deposit balance</th>
                <th>Withdrawal balance</th>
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
                        <div class="min-w-0">
                            <span class="block max-w-[14rem] truncate" title="{{ $user->username }}">{{ $user->username }}</span>
                            @if ($user->full_name)
                                <span class="block max-w-[14rem] truncate text-xs text-fg-3" title="{{ $user->full_name }}">{{ $user->full_name }}</span>
                            @endif
                        </div>
                    </div>
                </td>
                <td class="max-w-[12rem] truncate">{{ $user->email }}</td>
                <td class="whitespace-nowrap tabular-nums">{{ \App\Support\MobileNumber::format($user->mobile) }}</td>
                <td class="whitespace-nowrap">
                    <span class="inline-flex items-center gap-1.5 tabular-nums text-fg"><x-coin-asset :size="16" />{{ $user->wallet?->deposit_balance ?? '0.00' }}</span>
                </td>
                <td class="whitespace-nowrap">
                    <span class="inline-flex items-center gap-1.5 tabular-nums text-fg"><x-coin-asset :size="16" />{{ $user->wallet?->eligible_winnings_balance ?? '0.00' }}</span>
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
                <x-ui.table-empty :colspan="8" icon="search" title="No players match your search" :description="'Nothing matched “'.$search.'”. Check the spelling or try part of the username, mobile number, email or user ID.'">
                    <x-ui.button variant="outline" size="sm" wire:click="$set('search', '')">Clear search</x-ui.button>
                </x-ui.table-empty>
            @else
                <x-ui.table-empty :colspan="8" icon="users" title="No players match this filter" description="Players appear here once they register in the app." />
            @endif
        @endforelse

        <x-slot:footer>{{ $users->links() }}</x-slot:footer>
    </x-ui.table>
</div>

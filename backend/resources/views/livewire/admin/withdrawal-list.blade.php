<div>
    <x-ui.page-header
        title="Withdrawals"
        description="Payout requests from players, from review through to settlement."
        :breadcrumbs="($from || $to) ? [['label' => 'Dashboard', 'url' => portal_route('home')], ['label' => 'Withdrawals']] : []"
    >
        <x-slot:actions>
            <x-ui.button wire:click="exportCsv" variant="secondary" icon="download">Export CSV</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        <x-ui.stat label="Requested" :value="number_format($stats['requests_count'])" icon="withdrawal" tone="neutral" :hint="number_format((float) $stats['requested_amount'], 2).' coins'" />
        <x-ui.stat label="Paid" :value="number_format((float) $stats['total_amount'], 2)" coin tone="success" :hint="$stats['successful_count'].' payout(s)'" />
        <x-ui.stat label="Pending" :value="number_format((float) $stats['pending_amount'], 2)" coin tone="warning" :hint="$stats['pending_count'].' request(s)'" />
        <x-ui.stat label="Rejected" :value="number_format((float) $stats['rejected_amount'], 2)" coin tone="danger" :hint="$stats['rejected_count'].' request(s)'" />
        <x-ui.stat label="In progress" :value="number_format($stats['in_progress_count'])" icon="clock" tone="brand" />
        <x-ui.stat label="Today" :value="number_format((float) $stats['today_amount'], 2)" coin tone="success" :hint="$stats['today_count'].' paid today'" />
    </div>

    <div class="mb-4 flex flex-wrap items-end gap-3">
        <div class="w-full max-w-xs">
            <x-ui.input type="search" label="Search" wire:model.live.debounce.300ms="search" placeholder="UPI ID, settlement ref or player" />
        </div>
        <div class="w-full sm:w-56">
            <label for="withdrawal-status" class="mb-1.5 block text-xs font-medium text-fg-2">Status</label>
            <select id="withdrawal-status" wire:model.live="statusFilter" class="mm-control">
                <option value="">All statuses</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="processing">Processing</option>
                <option value="paid">Paid</option>
                <option value="rejected">Rejected</option>
                <option value="failed">Failed</option>
            </select>
        </div>
        <span class="mm-spinner mb-2 text-fg-3" wire:loading wire:target="statusFilter,search" role="status"><span class="sr-only">Filtering…</span></span>
    </div>

    <x-ui.table wire:loading.class="opacity-60" wire:target="statusFilter,search">
        <x-slot:head>
            <tr>
                <th>#</th>
                <th>Player</th>
                <th>User ID</th>
                <th>Amount</th>
                <th>UPI ID</th>
                <th>Status</th>
                <th>Reviewed by</th>
                <th>Settlement</th>
                <th>Requested</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </x-slot:head>

        @forelse ($withdrawals as $withdrawal)
            <tr wire:key="withdrawal-{{ $withdrawal->id }}">
                <td class="tabular-nums text-fg-3">{{ $withdrawals->firstItem() + $loop->index }}</td>
                <td class="mm-cell-primary"><span class="block max-w-[14rem] truncate" title="{{ $withdrawal->user->username }}">{{ $withdrawal->user->username }}</span></td>
                <td class="tabular-nums text-fg-3">{{ $withdrawal->user_id }}</td>
                <td class="whitespace-nowrap" x-data="{ copied: false }">
                    <span class="inline-flex items-center gap-1.5 tabular-nums text-fg"><x-coin-asset :size="16" />{{ $withdrawal->amount }}</span>
                    <button
                        type="button"
                        class="ml-1.5 inline-flex size-6 items-center justify-center rounded-md text-fg-3 transition-colors hover:bg-surface-2 hover:text-fg"
                        x-on:click="navigator.clipboard.writeText('{{ $withdrawal->amount }}'); copied = true; setTimeout(() => copied = false, 1500)"
                        :aria-label="copied ? 'Amount copied' : 'Copy amount'"
                    >
                        <x-icon name="check" :size="14" x-show="copied" x-cloak class="text-success" />
                        <x-icon name="copy" :size="14" x-show="! copied" />
                    </button>
                </td>
                <td x-data="{ copied: false }">
                    <span class="inline-flex max-w-[16rem] items-center gap-1.5">
                        <span class="truncate" title="{{ $withdrawal->upi_id }}">{{ $withdrawal->upi_id }}</span>
                        <button
                            type="button"
                            class="inline-flex size-6 shrink-0 items-center justify-center rounded-md text-fg-3 transition-colors hover:bg-surface-2 hover:text-fg"
                            x-on:click="navigator.clipboard.writeText('{{ $withdrawal->upi_id }}'); copied = true; setTimeout(() => copied = false, 1500)"
                            :aria-label="copied ? 'UPI ID copied' : 'Copy UPI ID'"
                        >
                            <x-icon name="check" :size="14" x-show="copied" x-cloak class="text-success" />
                            <x-icon name="copy" :size="14" x-show="! copied" />
                        </button>
                    </span>
                </td>
                <td><x-ui.badge :status="$withdrawal->status" /></td>
                <td class="whitespace-nowrap">
                    @if ($withdrawal->reviewedByStaff)
                        <span class="block max-w-[10rem] truncate" title="{{ $withdrawal->reviewedByStaff->display_name }}">{{ $withdrawal->reviewedByStaff->display_name }}</span>
                        <span class="block text-xs text-fg-3">{{ $withdrawal->reviewed_at?->format('d M, H:i') }}</span>
                    @else
                        <span class="text-fg-3">—</span>
                    @endif
                </td>
                <td class="whitespace-nowrap">
                    @if ($withdrawal->settlement_reference)
                        <span class="block max-w-[10rem] truncate font-mono text-xs" title="{{ $withdrawal->settlement_reference }}">{{ $withdrawal->settlement_reference }}</span>
                        <span class="block text-xs text-fg-3">{{ $withdrawal->settledByStaff?->display_name ?? 'Unknown' }} · {{ $withdrawal->settled_at?->format('d M, H:i') }}</span>
                    @else
                        <span class="text-fg-3">—</span>
                    @endif
                </td>
                <td class="whitespace-nowrap">{{ $withdrawal->created_at->format('d M, H:i') }}</td>
                <td class="text-right">
                    <x-ui.button :href="portal_route('withdrawals.show', $withdrawal)" variant="ghost" size="sm" icon="chevron-right">Review</x-ui.button>
                </td>
            </tr>
        @empty
            @if ($statusFilter !== '' || trim($search) !== '')
                <x-ui.table-empty :colspan="10" icon="filter" title="No withdrawals match" description="Try another search term or status, or clear the filters to see every request.">
                    <x-ui.button variant="outline" size="sm" wire:click="clearFilters">Clear filters</x-ui.button>
                </x-ui.table-empty>
            @else
                <x-ui.table-empty :colspan="10" icon="withdrawal" title="No withdrawal requests" description="Requests appear here when a player asks to cash out their winnings." />
            @endif
        @endforelse

        <x-slot:footer>{{ $withdrawals->links() }}</x-slot:footer>
    </x-ui.table>
</div>

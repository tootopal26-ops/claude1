<div>
    <x-ui.page-header
        title="Deposits"
        description="Payment orders players have started, with the gateway's verdict on each."
        :breadcrumbs="($from || $to) ? [['label' => 'Dashboard', 'url' => portal_route('home')], ['label' => 'Deposits']] : []"
    >
        <x-slot:actions>
            <x-ui.button wire:click="exportCsv" variant="secondary" icon="download">Export CSV</x-ui.button>
            @if (auth('staff')->user()->hasPermission('payments.manage'))
                <x-ui.button :href="portal_route('payment-settings')" variant="outline" icon="settings">Payment settings</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        <x-ui.stat label="Total amount" :value="number_format((float) $stats['total_amount'], 2)" coin tone="success" />
        <x-ui.stat label="Successful" :value="number_format($stats['successful_count'])" icon="check-circle" tone="success" />
        <x-ui.stat label="Pending" :value="number_format($stats['pending_count'])" icon="clock" tone="warning" />
        <x-ui.stat label="Failed" :value="number_format($stats['failed_count'])" icon="x-circle" tone="danger" />
        <x-ui.stat label="Today" :value="number_format((float) $stats['today_amount'], 2)" coin tone="brand" :hint="$stats['today_count'].' order(s)'" />
        <x-ui.stat label="Average" :value="number_format((float) $stats['average_amount'], 2)" coin tone="neutral" />
    </div>

    <div class="mb-4 flex flex-wrap items-end gap-3">
        <div class="w-full max-w-xs">
            <x-ui.input type="search" label="Search" wire:model.live.debounce.300ms="search" placeholder="Order ID, UTR, gateway ref or player" />
        </div>
        <div class="w-full sm:w-56">
            <label for="deposit-status" class="mb-1.5 block text-xs font-medium text-fg-2">Status</label>
            <select id="deposit-status" wire:model.live="statusFilter" class="mm-control">
                <option value="">All statuses</option>
                <option value="pending">Pending</option>
                <option value="success">Success</option>
                <option value="failed">Failed</option>
                <option value="expired">Expired</option>
            </select>
        </div>
        <div class="w-full sm:w-56">
            <label for="deposit-provider" class="mb-1.5 block text-xs font-medium text-fg-2">Gateway</label>
            <select id="deposit-provider" wire:model.live="providerFilter" class="mm-control">
                <option value="">All gateways</option>
                @foreach ($providers as $provider)
                    <option value="{{ $provider }}">{{ \Illuminate\Support\Str::headline($provider) }}</option>
                @endforeach
            </select>
        </div>
        <span class="mm-spinner mb-2 text-fg-3" wire:loading wire:target="statusFilter,providerFilter,search" role="status"><span class="sr-only">Filtering…</span></span>
    </div>

    <x-ui.table wire:loading.class="opacity-60" wire:target="statusFilter,providerFilter,search">
        <x-slot:head>
            <tr>
                <th>#</th>
                <th>Player</th>
                <th>User ID</th>
                <th>Mobile</th>
                <th>Amount</th>
                <th>Order ID</th>
                <th>Provider</th>
                <th>Status</th>
                <th>UTR</th>
                <th>Created</th>
            </tr>
        </x-slot:head>

        @forelse ($deposits as $deposit)
            <tr wire:key="deposit-{{ $deposit->id }}">
                <td class="tabular-nums text-fg-3">{{ $loop->iteration + ($deposits->currentPage() - 1) * $deposits->perPage() }}</td>
                <td class="mm-cell-primary"><span class="block max-w-[14rem] truncate" title="{{ $deposit->user->username }}">{{ $deposit->user->username }}</span></td>
                <td class="tabular-nums text-fg-3">{{ $deposit->user_id }}</td>
                <td class="whitespace-nowrap text-fg-2">{{ $deposit->user->mobile }}</td>
                <td class="whitespace-nowrap">
                    <span class="inline-flex items-center gap-1.5 tabular-nums text-fg"><x-coin-asset :size="16" />{{ $deposit->amount }}</span>
                </td>
                <td>
                    <span class="block max-w-[14rem] truncate font-mono text-xs" title="{{ $deposit->our_order_id }}">{{ $deposit->our_order_id }}</span>
                    @if ($deposit->gateway_txn_id)
                        <span class="block max-w-[14rem] truncate font-mono text-[11px] text-fg-3" title="{{ $deposit->gateway_txn_id }}">Gateway: {{ $deposit->gateway_txn_id }}</span>
                    @endif
                </td>
                <td class="whitespace-nowrap text-fg-2">{{ \Illuminate\Support\Str::headline($deposit->provider) }}</td>
                <td><x-ui.badge :status="$deposit->status" /></td>
                <td>
                    @if ($deposit->utr)
                        <span class="block max-w-[12rem] truncate font-mono text-xs" title="{{ $deposit->utr }}">{{ $deposit->utr }}</span>
                    @else
                        <span class="text-fg-3">—</span>
                    @endif
                </td>
                <td class="whitespace-nowrap">
                    {{ $deposit->created_at->format('d M, H:i') }}
                    @if ($deposit->paid_at)
                        <span class="block text-xs text-fg-3">Paid {{ $deposit->paid_at->format('d M, H:i') }}</span>
                    @endif
                </td>
            </tr>
        @empty
            @if ($statusFilter !== '' || $providerFilter !== '' || trim($search) !== '')
                <x-ui.table-empty :colspan="10" icon="filter" title="No deposits match" description="Try another search term, status or gateway, or clear the filters to see every deposit.">
                    <x-ui.button variant="outline" size="sm" wire:click="clearFilters">Clear filters</x-ui.button>
                </x-ui.table-empty>
            @else
                <x-ui.table-empty :colspan="10" icon="deposit" title="No deposits yet" description="Deposits appear here as soon as a player starts a payment." />
            @endif
        @endforelse

        <x-slot:footer>{{ $deposits->links() }}</x-slot:footer>
    </x-ui.table>
</div>

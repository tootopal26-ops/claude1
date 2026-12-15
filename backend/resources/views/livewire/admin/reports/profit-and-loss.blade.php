@php
    $coin = fn ($value) => number_format((float) $value, 2);
    $num = fn ($value) => number_format((int) $value);
    $tone = fn ($value) => bccomp((string) $value, '0.00', 2) > 0 ? 'success' : (bccomp((string) $value, '0.00', 2) < 0 ? 'danger' : 'neutral');
    $deposits = $summary['deposits'];
    $withdrawals = $summary['withdrawals'];
    $tournamentStats = $summary['tournaments'];
    $pnl = $summary['pnl'];
    $rangeLabel = fn () => $summary['range']['start'] && $summary['range']['end']
        ? $summary['range']['start']->format('d M Y').' – '.$summary['range']['end']->format('d M Y')
        : 'All time';
@endphp
<div>
    <x-ui.page-header
        title="Profit & Loss"
        description="Real money movements only — successful deposits, paid withdrawals, and tournament entry fees/prizes/refunds from the existing database. Nothing here is estimated or invented."
        :breadcrumbs="[['label' => 'Dashboard', 'url' => portal_route('home')], ['label' => 'Profit & Loss']]"
    />

    <x-ui.card class="mb-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-ui.select label="Date range" wire:model.live="range">
                @foreach ($ranges as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </x-ui.select>
            @if ($range === 'custom')
                <x-ui.input label="From" type="date" wire:model="customFrom" />
                <x-ui.input label="To" type="date" wire:model="customTo" />
                <div class="flex items-end">
                    <x-ui.button wire:click="applyCustomRange" loading="applyCustomRange">Apply</x-ui.button>
                </div>
            @endif
        </div>
        @if ($rangeError)
            <x-ui.alert variant="danger" class="mt-3">{{ $rangeError }}</x-ui.alert>
        @endif
        <p class="mt-3 text-xs text-fg-3">Showing {{ $rangeLabel() }}.</p>
    </x-ui.card>

    <h2 class="mb-2 text-sm font-semibold text-fg">Profit & Loss summary</h2>
    @if ($pnl['is_provisional'])
        <x-ui.alert variant="warning" class="mb-4" title="Net Profit is provisional">
            No business expenses have been recorded yet (<a href="{{ portal_route('business-expenses.index') }}" class="font-medium underline underline-offset-2">record one</a>). Net Profit below reflects tournament earnings and other verified revenue only, with no operating costs subtracted — treat it as incomplete until at least one expense is logged.
        </x-ui.alert>
    @endif
    <div class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat
            label="A. Net tournament margin"
            :value="$coin($pnl['net_tournament_margin'])"
            coin
            :tone="$tone($pnl['net_tournament_margin'])"
            hint="Entry fees collected − prize money paid − tournament refunds. Completed/cancelled tournaments only."
        />
        <x-ui.stat
            label="B. Deposit vs withdrawal difference"
            :value="$coin($pnl['deposit_withdrawal_diff'])"
            coin
            tone="info"
            hint="Successful deposits − paid withdrawals. Net wallet cash flow — not business profit."
        />
        <x-ui.stat
            label="C. Total platform earnings"
            :value="$coin($pnl['total_platform_earnings'])"
            coin
            :tone="$tone($pnl['total_platform_earnings'])"
            hint="Tournament margin (A) + other verified revenue ({{ $coin($pnl['other_verified_revenue']) }} — no genuine source, e.g. retained gateway fees, is tracked yet)."
        />
        <x-ui.stat
            label="D. Overall net margin"
            :value="$pnl['overall_net_margin_percent'] === null ? '—' : $pnl['overall_net_margin_percent'].'%'"
            :tone="$pnl['overall_net_margin_percent'] === null ? 'neutral' : $tone($pnl['overall_net_margin_percent'])"
            hint="Total platform earnings (C) ÷ entry fees collected × 100."
        />
        <x-ui.stat
            label="E. Recorded business expenses"
            :value="$coin($pnl['business_expenses'])"
            coin
            tone="danger"
            :href="portal_route('business-expenses.index')"
            hint="Real operating costs an admin recorded in this range. Never assumed from withdrawals."
        />
        <x-ui.stat
            label="F. Net Profit"
            :value="$coin($pnl['net_profit']).($pnl['is_provisional'] ? ' (provisional)' : '')"
            coin
            :tone="$tone($pnl['net_profit'])"
            hint="Total platform earnings (C) − recorded business expenses (E). The true bottom line."
        />
    </div>

    <h2 class="mb-2 text-sm font-semibold text-fg">Deposit analytics</h2>
    <div class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Total deposits received" :value="$coin($deposits['total_amount'])" coin tone="success" hint="Successful orders only, selected range." />
        <x-ui.stat label="Successful deposits" :value="$num($deposits['successful_count'])" hint="Orders with status 'success'." />
        <x-ui.stat label="Pending deposits" :value="$num($deposits['pending_count'])" tone="warning" hint="Orders created in range, still pending." />
        <x-ui.stat label="Failed deposits" :value="$num($deposits['failed_count'])" tone="danger" hint="Failed or expired, created in range." />
        <x-ui.stat label="Today's deposits" :value="$coin($deposits['today_amount'])" coin hint="{{ $num($deposits['today_count']) }} successful order(s) today — independent of the range above." />
        <x-ui.stat label="This month's deposits" :value="$coin($deposits['this_month_amount'])" coin hint="{{ $num($deposits['this_month_count']) }} successful order(s) this month — independent of the range above." />
    </div>

    <h2 class="mb-2 text-sm font-semibold text-fg">Withdrawal analytics</h2>
    <div class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Total withdrawals paid" :value="$coin($withdrawals['total_amount'])" coin tone="danger" hint="Requests with status 'paid' only, selected range." />
        <x-ui.stat label="Successful withdrawals" :value="$num($withdrawals['successful_count'])" hint="Requests with status 'paid'." />
        <x-ui.stat label="Pending withdrawals" :value="$num($withdrawals['pending_count'])" tone="warning" hint="Requested in range, awaiting review." />
        <x-ui.stat label="In progress" :value="$num($withdrawals['in_progress_count'])" tone="info" hint="Approved or processing, requested in range." />
        <x-ui.stat label="Rejected withdrawals" :value="$num($withdrawals['rejected_count'])" tone="danger" hint="Requested in range, rejected." />
        <x-ui.stat label="Failed withdrawals" :value="$num($withdrawals['failed_count'])" tone="danger" hint="Requested in range, failed after processing." />
        <x-ui.stat label="Today's withdrawals" :value="$coin($withdrawals['today_amount'])" coin hint="{{ $num($withdrawals['today_count']) }} paid today — independent of the range above." />
        <x-ui.stat label="This month's withdrawals" :value="$coin($withdrawals['this_month_amount'])" coin hint="{{ $num($withdrawals['this_month_count']) }} paid this month — independent of the range above." />
    </div>

    <h2 class="mb-2 text-sm font-semibold text-fg">Tournament analytics</h2>
    <div class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Entry fees collected" :value="$coin($tournamentStats['entry_fees_collected'])" coin tone="success" hint="Confirmed + refunded entries' entry_fee_paid, by the tournament's own date." />
        <x-ui.stat label="Prize money distributed" :value="$coin($tournamentStats['prize_distributed'])" coin tone="danger" hint="Current (non-superseded) result rows only — a correction replaces, never adds." />
        <x-ui.stat label="Tournament refunds" :value="$coin($tournamentStats['refunds'])" coin tone="warning" hint="Entries refunded (e.g. an underfilled tournament auto-cancelled)." />
        <x-ui.stat label="Tournaments completed" :value="$num($tournamentStats['tournaments_completed'])" hint="Status 'completed', scheduled in range." />
        <x-ui.stat label="Unique players participated" :value="$num($tournamentStats['unique_players'])" hint="Distinct players with a confirmed or refunded entry in range." />
    </div>

    <x-ui.card title="Financial chart" description="Deposits, withdrawals, tournament entry collections, prize payouts and net tournament margin over time." class="mb-6">
        <x-ui.line-chart
            :data="$chart"
            :series="[
                ['key' => 'deposits', 'label' => 'Deposits', 'color' => 'var(--mm-success)'],
                ['key' => 'withdrawals', 'label' => 'Withdrawals', 'color' => 'var(--mm-danger)'],
                ['key' => 'entry_fees', 'label' => 'Entry collections', 'color' => 'var(--mm-info)'],
                ['key' => 'prizes', 'label' => 'Prize payouts', 'color' => 'var(--mm-warning)'],
                ['key' => 'net_tournament_margin', 'label' => 'Net tournament margin', 'color' => 'var(--mm-brand)'],
            ]"
            empty-description="This range has no successful deposits, paid withdrawals or tournaments."
        />
    </x-ui.card>

    <h2 class="mb-2 text-sm font-semibold text-fg">Tournament-wise revenue and prize distribution</h2>
    <x-ui.table label="Tournaments">
        <x-slot:head>
            <tr>
                <th>Tournament</th>
                <th>Date</th>
                <th>Status</th>
                <th class="text-right">Players</th>
                <th class="text-right">Entry fees</th>
                <th class="text-right">Prizes</th>
                <th class="text-right">Refunds</th>
                <th class="text-right">Net margin</th>
            </tr>
        </x-slot:head>

        @forelse ($tournaments as $tournament)
            <tr wire:key="pnl-tournament-{{ $tournament->id }}">
                <td class="mm-cell-primary"><span class="block max-w-[14rem] truncate" title="{{ $tournament->title }}">{{ $tournament->title }}</span></td>
                <td class="whitespace-nowrap">{{ $tournament->scheduled_start_at->format('d M Y') }}</td>
                <td><x-ui.badge :status="$tournament->status" /></td>
                <td class="text-right tabular-nums">{{ $num($tournament->pnl_players) }}</td>
                <td class="text-right tabular-nums">{{ $coin($tournament->pnl_entry_fees_collected) }}</td>
                <td class="text-right tabular-nums">{{ $coin($tournament->pnl_prize_distributed) }}</td>
                <td class="text-right tabular-nums">{{ $coin($tournament->pnl_refunds) }}</td>
                <td class="text-right tabular-nums {{ $tone($tournament->pnl_net_margin) === 'success' ? 'text-success' : ($tone($tournament->pnl_net_margin) === 'danger' ? 'text-danger' : '') }}">{{ $coin($tournament->pnl_net_margin) }}</td>
            </tr>
        @empty
            <x-ui.table-empty :colspan="8" icon="tournaments" title="No tournaments in this range" description="Pick a wider date range to see tournament-wise figures." />
        @endforelse

        <x-slot:footer>{{ $tournaments->links() }}</x-slot:footer>
    </x-ui.table>
</div>

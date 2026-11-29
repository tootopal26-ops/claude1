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
    <x-ui.page-header title="Profit & Loss" description="Real money movements only — successful deposits, paid withdrawals, and tournament entry fees/prizes/refunds from the existing database. Nothing here is estimated or invented." />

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
    <div class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat
            label="A. Net tournament margin"
            :value="$coin($pnl['net_tournament_margin'])"
            coin
            :tone="$tone($pnl['net_tournament_margin'])"
            hint="Entry fees collected − prize money paid − tournament refunds."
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
            hint="Tournament margin (A) + payment processing fees earned ({{ $coin($pnl['payment_fees_earned']) }} — not tracked in this system, see report)."
        />
        <x-ui.stat
            label="D. Overall net margin"
            :value="$pnl['overall_net_margin_percent'] === null ? '—' : $pnl['overall_net_margin_percent'].'%'"
            :tone="$pnl['overall_net_margin_percent'] === null ? 'neutral' : $tone($pnl['overall_net_margin_percent'])"
            hint="Total platform earnings (C) ÷ entry fees collected × 100."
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

    <x-ui.card title="Financial chart" description="Deposits, withdrawals, tournament entry collections, prize payouts and net tournament margin over time." class="mb-6" :x-data="'pnlChart('.\Illuminate\Support\Js::from($chart)->toHtml().')'">
        @if (empty($chart['daily']))
            <x-ui.empty-state icon="leaderboard" title="Nothing to chart yet" description="This range has no successful deposits, paid withdrawals or tournaments." />
        @else
            <div class="mb-3 flex flex-wrap gap-2">
                <template x-for="opt in ['daily', 'weekly', 'monthly']" :key="opt">
                    <button
                        type="button"
                        @click="g = opt"
                        :class="g === opt ? 'bg-brand text-on-brand' : 'border border-line-strong text-fg hover:bg-surface-2'"
                        class="h-8 rounded-lg px-3 text-xs font-medium capitalize transition-colors"
                        x-text="opt"
                    ></button>
                </template>
            </div>

            <div class="relative h-56 w-full">
                {{-- Five fixed series, bound individually rather than via x-for: a <template> inside <svg>
                     does not clone reliably across the SVG namespace in every browser. --}}
                <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="h-full w-full overflow-visible">
                    <line x1="0" :y1="zeroY()" x2="100" :y2="zeroY()" stroke="currentColor" class="text-line-strong" stroke-width="0.5" vector-effect="non-scaling-stroke" />
                    <path :d="path('deposits')" fill="none" :stroke="colors.deposits" stroke-width="2" vector-effect="non-scaling-stroke" x-show="visible.deposits" />
                    <path :d="path('withdrawals')" fill="none" :stroke="colors.withdrawals" stroke-width="2" vector-effect="non-scaling-stroke" x-show="visible.withdrawals" />
                    <path :d="path('entry_fees')" fill="none" :stroke="colors.entry_fees" stroke-width="2" vector-effect="non-scaling-stroke" x-show="visible.entry_fees" />
                    <path :d="path('prizes')" fill="none" :stroke="colors.prizes" stroke-width="2" vector-effect="non-scaling-stroke" x-show="visible.prizes" />
                    <path :d="path('net_tournament_margin')" fill="none" :stroke="colors.net_tournament_margin" stroke-width="2" vector-effect="non-scaling-stroke" x-show="visible.net_tournament_margin" />
                </svg>
            </div>

            <div class="mt-3 flex flex-wrap gap-x-4 gap-y-2 text-xs">
                <template x-for="key in keys" :key="key">
                    <label class="inline-flex cursor-pointer select-none items-center gap-1.5">
                        <input type="checkbox" x-model="visible[key]" class="sr-only">
                        <span class="size-2.5 rounded-sm" :style="{ backgroundColor: colors[key] }" :class="visible[key] ? '' : 'opacity-30'"></span>
                        <span :class="visible[key] ? 'text-fg' : 'text-fg-3 line-through'" x-text="labels[key]"></span>
                    </label>
                </template>
            </div>
        @endif
    </x-ui.card>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('pnlChart', (chart) => ({
                g: 'daily',
                visible: { deposits: true, withdrawals: true, entry_fees: true, prizes: true, net_tournament_margin: true },
                data: chart,
                colors: { deposits: 'var(--mm-success)', withdrawals: 'var(--mm-danger)', entry_fees: 'var(--mm-info)', prizes: 'var(--mm-warning)', net_tournament_margin: 'var(--mm-brand)' },
                labels: { deposits: 'Deposits', withdrawals: 'Withdrawals', entry_fees: 'Entry collections', prizes: 'Prize payouts', net_tournament_margin: 'Net tournament margin' },
                get points() {
                    return this.data[this.g] ?? [];
                },
                get keys() {
                    return Object.keys(this.labels);
                },
                scale() {
                    let min = 0;
                    let max = 0;
                    for (const row of this.points) {
                        for (const k of this.keys) {
                            if (!this.visible[k]) continue;
                            const v = parseFloat(row[k]);
                            min = Math.min(min, v);
                            max = Math.max(max, v);
                        }
                    }
                    if (min === max) {
                        max = min + 1;
                    }
                    const pad = (max - min) * 0.08;
                    return { min: min - pad, max: max + pad };
                },
                y(v) {
                    const { min, max } = this.scale();
                    return (100 - ((v - min) / (max - min)) * 100).toFixed(2);
                },
                path(key) {
                    const pts = this.points;
                    if (pts.length <= 1) return '';
                    return pts.map((row, i) => {
                        const x = (i / (pts.length - 1) * 100).toFixed(2);
                        const point = (i === 0 ? 'M' : 'L') + x + ',' + this.y(parseFloat(row[key]));
                        return point;
                    }).join(' ');
                },
                zeroY() {
                    const { min, max } = this.scale();
                    if (min >= 0) return '100';
                    if (max <= 0) return '0';
                    return this.y(0);
                },
            }));
        });
    </script>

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

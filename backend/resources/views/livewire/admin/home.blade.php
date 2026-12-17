<div>
    <x-ui.page-header
        :title="$isAdminConsole ? 'Dashboard' : 'Your workspace'"
        :description="$isAdminConsole
            ? 'Live financial analytics — every figure from real, verified database records. Nothing here is estimated or invented.'
            : 'Welcome back, '.$user->display_name.'. Here is what you can work on.'"
    >
        @if ($isAdminConsole)
            <x-slot:actions>
                <x-ui.button wire:click="$refresh" variant="secondary" size="sm" icon="refresh" loading="$refresh">Refresh</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if ($isAdminConsole)
        @php
            $coin = fn ($value) => number_format((float) $value, 2);
            $num = fn ($value) => number_format((int) $value);
            $pnl = $dashboard['pnl'];
            $deposits = $dashboard['deposits'];
            $withdrawals = $dashboard['withdrawals'];
            $usersStats = $dashboard['users'];
            $referrals = $dashboard['referrals'];
            $previous = $dashboard['previous'];

            $pct = function (string $current, ?string $previous) {
                if ($previous === null || bccomp($previous, '0.00', 2) === 0) {
                    return null;
                }
                $diff = bcsub($current, $previous, 4);

                return round((float) bcdiv(bcmul($diff, '100', 4), $previous, 4), 1);
            };

            $vsLabel = function (?float $change) {
                if ($change === null) {
                    return 'No comparable prior period.';
                }

                return ($change >= 0 ? '+' : '').number_format($change, 1).'% vs previous period';
            };

            $rangeLabel = $rangeStart && $rangeEnd
                ? $rangeStart->copy()->timezone('Asia/Kolkata')->format('d M Y').' – '.$rangeEnd->copy()->timezone('Asia/Kolkata')->format('d M Y')
                : 'All time';

            // Deposits/withdrawals drill-through preserves the exact resolved window and pins
            // the status filter to the one the card's own total actually reflects (success/paid)
            // — never the unfiltered list, which would show a different total than the card.
            $depositHref = portal_route('deposits.index', array_filter([
                'statusFilter' => 'success',
                'from' => $rangeStart?->toISOString(),
                'to' => $rangeEnd?->toISOString(),
            ]));
            $withdrawalHref = portal_route('withdrawals.index', array_filter([
                'statusFilter' => 'paid',
                'from' => $rangeStart?->toISOString(),
                'to' => $rangeEnd?->toISOString(),
            ]));
            $profitHref = $rangeStart && $rangeEnd
                ? portal_route('reports.profit-loss', [
                    'range' => 'custom',
                    'customFrom' => $rangeStart->copy()->timezone('Asia/Kolkata')->toDateString(),
                    'customTo' => $rangeEnd->copy()->subSecond()->timezone('Asia/Kolkata')->toDateString(),
                ])
                : portal_route('reports.profit-loss', ['range' => 'all_time']);

            // "Today" is always literally today (Asia/Kolkata), independent of whatever range
            // is selected above — matching the "today_amount"/"today_count" figures these two
            // cards show, which are never scoped to the selected filter either.
            [$todayStart, $todayEnd] = \App\Domain\Reports\DashboardDateRange::resolve('today', null, null);
            $todayDepositHref = portal_route('deposits.index', [
                'statusFilter' => 'success',
                'from' => $todayStart->toISOString(),
                'to' => $todayEnd->toISOString(),
            ]);
            $todayWithdrawalHref = portal_route('withdrawals.index', [
                'statusFilter' => 'paid',
                'from' => $todayStart->toISOString(),
                'to' => $todayEnd->toISOString(),
            ]);
        @endphp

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
            <p class="mt-3 text-xs text-fg-3">Showing {{ $rangeLabel }} (Asia/Kolkata).</p>
        </x-ui.card>

        @if ($pnl['is_provisional'])
            <x-ui.alert variant="warning" class="mb-6" title="Net Profit is provisional">
                No business expenses have been recorded yet. <a href="{{ portal_route('business-expenses.index') }}" class="font-medium underline underline-offset-2">Record one</a> — until then, Net Profit reflects tournament earnings only, with no operating costs subtracted.
            </x-ui.alert>
        @endif

        <div class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat
                label="Total users"
                :value="$num($usersStats['total'])"
                icon="users"
                tone="info"
                size="lg"
                :href="portal_route('users.index')"
                :hint="'+'.$num($usersStats['new_in_period']).' new in this period'"
            />
            <x-ui.stat
                label="Total active users"
                :value="$num($usersStats['active'])"
                icon="activity"
                tone="success"
                size="lg"
                :href="portal_route('users.index')"
                hint="Tournament play or a verified transaction, this period."
            />
            <x-ui.stat
                label="Total deposit amount"
                :value="$coin($deposits['total_amount'])"
                coin
                icon="wallet"
                tone="success"
                size="lg"
                :href="$depositHref"
                :hint="$num($deposits['successful_count']).' successful · '.$vsLabel($pct($deposits['total_amount'], $previous['deposits_total'] ?? null))"
            />
            <x-ui.stat
                label="Total withdrawal amount"
                :value="$coin($withdrawals['total_amount'])"
                coin
                icon="wallet-cards"
                tone="warning"
                size="lg"
                :href="$withdrawalHref"
                :hint="$num($withdrawals['successful_count']).' paid · '.$vsLabel($pct($withdrawals['total_amount'], $previous['withdrawals_total'] ?? null))"
            />
            <x-ui.stat
                label="Total profit"
                :value="$coin($pnl['net_profit']).($pnl['is_provisional'] ? ' (provisional)' : '')"
                coin
                icon="chart-combo"
                size="lg"
                :tone="bccomp($pnl['net_profit'], '0.00', 2) > 0 ? 'success' : (bccomp($pnl['net_profit'], '0.00', 2) < 0 ? 'danger' : 'neutral')"
                :href="$profitHref"
                :hint="$vsLabel($pct($pnl['net_profit'], $previous['net_profit'] ?? null))"
            />
            <x-ui.stat
                label="Total referrals"
                :value="$num($referrals['registrations'])"
                icon="user-plus"
                tone="violet"
                size="lg"
                :href="portal_route('referrals.history')"
                :hint="$coin($referrals['unlocked_coins']).' unlocked · '.$coin($referrals['locked_coins']).' locked · '.$vsLabel($pct((string) $referrals['registrations'], isset($previous['referrals_count']) ? (string) $previous['referrals_count'] : null))"
            />
            <x-ui.stat
                label="Today's deposits"
                :value="$coin($deposits['today_amount'])"
                coin
                icon="deposit"
                tone="success"
                size="lg"
                :href="$todayDepositHref"
                :hint="$num($deposits['today_count']).' successful order(s) today — independent of the filter above.'"
            />
            <x-ui.stat
                label="Today's withdrawals"
                :value="$coin($withdrawals['today_amount'])"
                coin
                icon="withdrawal"
                tone="warning"
                size="lg"
                :href="$todayWithdrawalHref"
                :hint="$num($withdrawals['today_count']).' paid today — independent of the filter above.'"
            />
        </div>

        <x-ui.card title="Deposits, withdrawals & tournament revenue" description="Reacts to the date filter above." class="mb-6">
            <x-ui.line-chart
                :data="$moneyChart"
                :series="[
                    ['key' => 'deposits', 'label' => 'Deposits', 'color' => 'var(--mm-success)'],
                    ['key' => 'withdrawals', 'label' => 'Withdrawals', 'color' => 'var(--mm-danger)'],
                    ['key' => 'entry_fees', 'label' => 'Tournament revenue', 'color' => 'var(--mm-info)'],
                    ['key' => 'prizes', 'label' => 'Prize money distributed', 'color' => 'var(--mm-warning)'],
                    ['key' => 'net_tournament_margin', 'label' => 'Net profit trend', 'color' => 'var(--mm-brand)'],
                ]"
                empty-description="This range has no successful deposits, paid withdrawals or settled tournaments."
            />
        </x-ui.card>

        <x-ui.card title="New user & referral registrations" description="Reacts to the date filter above." class="mb-6">
            <x-ui.line-chart
                :data="$registrationChart"
                :series="[
                    ['key' => 'new_registrations', 'label' => 'New registrations', 'color' => 'var(--mm-brand)'],
                    ['key' => 'referral_registrations', 'label' => 'Referral registrations', 'color' => 'var(--mm-info)'],
                ]"
                :granularity="false"
                empty-description="No registrations in this range."
            />
        </x-ui.card>
    @endif

    @if ($sections->isEmpty())
        <x-ui.card>
            <x-ui.empty-state icon="shield" title="No sections available" description="Your account doesn't have access to any section yet. Contact an administrator to have a permission preset assigned." />
        </x-ui.card>
    @else
        @if (! $isAdminConsole && count($stats))
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 {{ [1 => 'xl:grid-cols-1', 2 => 'xl:grid-cols-2', 3 => 'xl:grid-cols-3', 4 => 'xl:grid-cols-4'][count($stats)] ?? 'xl:grid-cols-5' }}">
                @foreach ($stats as $stat)
                    <x-ui.stat :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" :icon="$stat['icon']" :tone="$stat['tone']" :href="$stat['href']" />
                @endforeach
            </div>
        @endif

        <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
            <div class="space-y-6 xl:col-span-2">
                @if ($user->hasPermission('tournaments.view'))
                    <x-ui.card title="Upcoming tournaments" description="Next scheduled starts" :padding="false">
                        <x-slot:actions>
                            <x-ui.button :href="portal_route('tournaments.index')" variant="ghost" size="sm">View all</x-ui.button>
                        </x-slot:actions>

                        <x-ui.table class="rounded-none border-0">
                            <x-slot:head>
                                <tr>
                                    <th>Tournament</th>
                                    <th>Mode</th>
                                    <th>Slots</th>
                                    <th>Starts</th>
                                </tr>
                            </x-slot:head>
                            @forelse ($upcomingTournaments as $tournament)
                                <tr>
                                    <td class="mm-cell-primary"><a href="{{ portal_route('tournaments.entries', $tournament) }}" class="block max-w-[16rem] truncate hover:text-brand-text" title="{{ $tournament->title }}">{{ $tournament->title }}</a></td>
                                    <td class="uppercase">{{ $tournament->mode }}</td>
                                    <td class="tabular-nums">{{ $tournament->joined_count }}/{{ $tournament->total_slots }}</td>
                                    <td class="whitespace-nowrap">{{ $tournament->scheduled_start_at->format('d M, H:i') }}</td>
                                </tr>
                            @empty
                                <x-ui.table-empty :colspan="4" icon="tournaments" title="No upcoming tournaments" description="Scheduled tournaments will appear here." />
                            @endforelse
                        </x-ui.table>
                    </x-ui.card>
                @endif

                <x-ui.card :title="$canSeeAllActivity ? 'Recent activity' : 'Your recent activity'" :description="$canSeeAllActivity ? 'The latest administrative actions across the platform' : 'The latest actions you performed'" :padding="false">
                    @if ($canSeeAllActivity)
                        <x-slot:actions>
                            <x-ui.button :href="portal_route('audit-logs.index')" variant="ghost" size="sm">Audit log</x-ui.button>
                        </x-slot:actions>
                    @endif

                    @if ($activity->isEmpty())
                        <x-ui.empty-state icon="audit" title="No activity yet" description="Actions will be listed here as they happen." />
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($activity as $entry)
                                <li class="flex items-start gap-3 px-5 py-3">
                                    <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-surface-2 text-fg-3"><x-icon name="audit" :size="14" /></span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-fg" title="{{ $entry->action }}">{{ $entry->action }}</p>
                                        <p class="truncate text-xs text-fg-3">{{ $entry->actorLabel() }} · {{ $entry->subjectLabel() }}</p>
                                    </div>
                                    <time class="shrink-0 whitespace-nowrap text-xs text-fg-3" datetime="{{ $entry->created_at->toIso8601String() }}" title="{{ $entry->created_at->format('d M Y, H:i:s') }}">{{ $entry->created_at->diffForHumans() }}</time>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            </div>

            <div class="space-y-6">
                <x-ui.card title="Needs attention" description="Work waiting on you">
                    @if ($attention->isEmpty())
                        <p class="flex items-center gap-2 text-sm text-fg-2"><x-icon name="check-circle" :size="16" class="text-success" /> You're all caught up.</p>
                    @else
                        <ul class="-my-1 divide-y divide-line">
                            @foreach ($attention as $item)
                                <li>
                                    <a href="{{ $item['href'] }}" class="-mx-2 flex items-center justify-between gap-3 rounded-lg px-2 py-2.5 text-sm text-fg-2 transition-colors hover:bg-surface-2 hover:text-fg">
                                        <span class="min-w-0 truncate">{{ $item['label'] }}</span>
                                        <x-ui.badge variant="warning" :dot="false">{{ $item['count'] }}</x-ui.badge>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>

                @unless ($isAdminConsole)
                <x-ui.card title="Your sections" :padding="false">
                    <ul class="divide-y divide-line">
                        @foreach ($sections as $section)
                            <li>
                                <a href="{{ route($section['route']) }}" class="flex items-center gap-3 px-5 py-3 transition-colors hover:bg-surface-2">
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-surface-2 text-fg-2"><x-icon :name="$section['icon']" :size="16" /></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium text-fg">{{ $section['label'] }}</span>
                                        <span class="block truncate text-xs text-fg-3">{{ $section['description'] }}</span>
                                    </span>
                                    <x-icon name="chevron-right" :size="14" class="shrink-0 text-fg-3" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
                @endunless
            </div>
        </div>
    @endif
</div>

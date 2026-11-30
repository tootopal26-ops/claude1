<div>
    <x-ui.flash />

    <x-ui.page-header title="Result Maker Dashboard" description="Only tournaments assigned to you are shown here." />

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.card><p class="text-xs font-medium text-fg-3">Salary per result published</p><p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format((float) $rate, 2) }}</p></x-ui.card>
        <x-ui.card><p class="text-xs font-medium text-fg-3">Results published (salary)</p><p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format($eligibleActions) }}</p></x-ui.card>
        <x-ui.card><p class="text-xs font-medium text-fg-3">Pending salary</p><p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format((float) $pendingSalary, 2) }}</p></x-ui.card>
        <x-ui.card><p class="text-xs font-medium text-fg-3">Paid salary</p><p class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ number_format((float) $paidSalary, 2) }}</p></x-ui.card>
    </div>

    <h2 class="mb-2 text-sm font-semibold text-fg">Upcoming <span class="text-fg-3">— not yet ready to score</span></h2>
    <div class="mb-6 space-y-3">
        @forelse ($upcoming as $tournament)
            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold text-fg">{{ $tournament->title }}</p>
                        <p class="text-xs text-fg-3">{{ $tournament->game->name }} · {{ $tournament->scheduled_start_at->format('d M Y, H:i') }} · Prize {{ number_format((float) $tournament->prize_pool, 2) }} · {{ $tournament->joined_slots_count }}/{{ $tournament->total_slots }} joined</p>
                    </div>
                    <x-ui.badge :status="$tournament->status" />
                </div>
            </x-ui.card>
        @empty
            <x-ui.card><p class="text-sm text-fg-3">No upcoming assigned tournaments.</p></x-ui.card>
        @endforelse
    </div>

    <h2 class="mb-2 text-sm font-semibold text-fg">Ongoing <span class="text-fg-3">— ready to score</span></h2>
    <div class="space-y-3">
        @forelse ($ongoing as $tournament)
            <x-ui.card>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold text-fg">{{ $tournament->title }}</p>
                        <p class="text-xs text-fg-3">{{ $tournament->game->name }} · {{ $tournament->scheduled_start_at->format('d M Y, H:i') }} · Prize {{ number_format((float) $tournament->prize_pool, 2) }} · {{ $tournament->joined_slots_count }}/{{ $tournament->total_slots }} joined</p>
                    </div>
                    <x-ui.button :href="portal_route('tournaments.results', $tournament)" size="sm" icon="edit">Enter Results</x-ui.button>
                </div>
            </x-ui.card>
        @empty
            <x-ui.card><p class="text-sm text-fg-3">No ongoing assigned tournaments.</p></x-ui.card>
        @endforelse
    </div>
</div>

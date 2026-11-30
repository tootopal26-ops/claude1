<div>
    <x-ui.flash />

    <x-ui.page-header title="Staff Management" description="Create and manage Manager, Worker, Result Maker and Customer Support accounts — each role sees only its own dashboard and data." />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @php($icons = ['manager' => 'dashboard', 'worker' => 'ticket', 'result_maker' => 'leaderboard', 'customer_support' => 'notifications'])
        @foreach ($cards as $card)
            <x-ui.card>
                <div class="mb-4 flex items-center gap-3">
                    <div class="flex size-10 items-center justify-center rounded-lg bg-brand-soft text-brand-text">
                        <x-icon :name="$icons[$card['role']]" :size="20" />
                    </div>
                    <h3 class="text-base font-semibold text-fg">{{ $card['label'] }}</h3>
                </div>

                <dl class="mb-4 space-y-2 text-sm">
                    <div class="flex items-center justify-between"><dt class="text-fg-3">Total accounts</dt><dd class="font-semibold tabular-nums text-fg">{{ number_format($card['total']) }}</dd></div>
                    <div class="flex items-center justify-between"><dt class="text-fg-3">Active accounts</dt><dd class="font-semibold tabular-nums text-fg">{{ number_format($card['active']) }}</dd></div>
                    <div class="flex items-center justify-between"><dt class="text-fg-3">Total salary earned</dt><dd class="font-semibold tabular-nums text-fg">{{ number_format((float) $card['total_salary'], 2) }}</dd></div>
                </dl>

                <div class="flex gap-2">
                    <x-ui.button :href="portal_route('staff-management.role.create', ['role' => $card['role']])" size="sm" icon="plus" class="flex-1">Add New</x-ui.button>
                    <x-ui.button :href="portal_route('staff-management.role', ['role' => $card['role']])" variant="secondary" size="sm" class="flex-1">View Staff</x-ui.button>
                </div>
            </x-ui.card>
        @endforeach
    </div>
</div>

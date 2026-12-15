<div>
    <x-ui.flash />

    <x-ui.page-header title="Business Expenses" description="Real, recorded operating costs — the only expenses Net Profit (Dashboard and Profit &amp; Loss) ever subtracts. Nothing is estimated or invented here.">
        <x-slot:actions>
            <x-ui.button :href="portal_route('business-expenses.create')" icon="plus">Record expense</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($totalRecorded === 0)
        <x-ui.alert variant="warning" title="No expenses recorded yet" class="mb-6">
            Until at least one expense is recorded here, every Net Profit figure on the Dashboard and the Profit &amp; Loss report is shown as provisional — it reflects tournament earnings only, with no operating costs subtracted.
        </x-ui.alert>
    @endif

    <x-ui.table label="Business expenses">
        <x-slot:head>
            <tr>
                <th>Date incurred</th>
                <th>Title</th>
                <th>Category</th>
                <th class="text-right">Amount</th>
                <th>Recorded by</th>
                <th class="w-px"></th>
            </tr>
        </x-slot:head>

        @forelse ($expenses as $expense)
            <tr wire:key="expense-{{ $expense->id }}">
                <td class="whitespace-nowrap">{{ $expense->expense_date->format('d M Y') }}</td>
                <td class="mm-cell-primary"><span class="block max-w-[16rem] truncate" title="{{ $expense->title }}">{{ $expense->title }}</span></td>
                <td>{{ $expense->category ?: '—' }}</td>
                <td class="text-right tabular-nums">
                    <span class="inline-flex items-center gap-1.5"><x-coin-asset :size="16" />{{ number_format((float) $expense->amount, 2) }}</span>
                </td>
                <td>{{ $expense->recordedByStaff?->display_name ?? '—' }}</td>
                <td class="whitespace-nowrap">
                    <div class="flex items-center justify-end gap-2">
                        <x-ui.button :href="portal_route('business-expenses.edit', $expense)" variant="outline" size="sm" icon="edit">Edit</x-ui.button>
                        <x-ui.button type="button" variant="danger-ghost" size="sm" icon="trash" wire:click="delete({{ $expense->id }})" loading="delete" confirm="Delete this expense record permanently? Net Profit will be recalculated without it." confirm-title="Delete expense" confirm-label="Delete">Delete</x-ui.button>
                    </div>
                </td>
            </tr>
        @empty
            <x-ui.table-empty :colspan="6" icon="wallet" title="No expenses recorded" description="Record a business expense to start subtracting real costs from Net Profit." />
        @endforelse

        <x-slot:footer>{{ $expenses->links() }}</x-slot:footer>
    </x-ui.table>
</div>

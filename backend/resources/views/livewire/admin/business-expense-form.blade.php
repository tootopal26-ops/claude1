<div>
    <x-ui.page-header
        :title="$expense ? 'Edit expense' : 'Record expense'"
        description="This amount is subtracted from Tournament Earnings to compute Net Profit on the Dashboard and the Profit &amp; Loss report."
        :breadcrumbs="[
            ['label' => 'Business expenses', 'url' => portal_route('business-expenses.index')],
            ['label' => $expense ? 'Edit expense' : 'Record expense'],
        ]"
    />

    <form wire:submit="save" class="max-w-xl space-y-6" novalidate>
        <x-ui.card title="Expense">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-ui.input label="Date incurred" type="date" wire:model="expenseDate" required />
                <x-ui.input label="Amount" type="number" step="0.01" min="0.01" wire:model="amount" required />
                <x-ui.input label="Title" wire:model="title" required wrapperClass="sm:col-span-2" />
                <x-ui.input label="Category" wire:model="category" optional hint="e.g. Hosting, Marketing, Gateway fees, Salaries." wrapperClass="sm:col-span-2" />
                <x-ui.textarea label="Notes" wire:model="notes" optional rows="3" wrapperClass="sm:col-span-2" />
            </div>
        </x-ui.card>

        <div class="flex items-center justify-end gap-2">
            <x-ui.button :href="portal_route('business-expenses.index')" variant="ghost">Cancel</x-ui.button>
            <x-ui.button type="submit" loading="save" icon="check">Save expense</x-ui.button>
        </div>
    </form>
</div>

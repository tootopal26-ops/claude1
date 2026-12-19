<div>
    <x-ui.flash />

    <x-ui.page-header
        :title="($staffUser ? 'Edit ' : 'Add ').$roleLabel"
        :breadcrumbs="[['label' => 'Staff Management', 'url' => portal_route('staff-management.index')], ['label' => $roleLabel, 'url' => portal_route('staff-management.role', ['role' => $role])], ['label' => $staffUser ? 'Edit' : 'Add new']]"
    />

    @if ($formError)<x-ui.alert variant="danger" class="mb-4">{{ $formError }}</x-ui.alert>@endif

    <form wire:submit="save" novalidate>
        <x-ui.form-section title="Account" description="{{ $roleLabel }} accounts sign in at their own separate portal — never the Main Admin login — with their own username and password.">
            <x-ui.input label="Full Name" wire:model="displayName" required wrapperClass="sm:col-span-2" />
            <x-ui.input label="Username" wire:model="username" required autocomplete="off" spellcheck="false" />
            <x-ui.input label="Password" type="password" wire:model="password" :required="! $staffUser" :optional="(bool) $staffUser" autocomplete="new-password" :hint="$staffUser ? 'Leave blank to keep the current password.' : 'At least 8 characters.'" />
            <div class="sm:col-span-2"><x-ui.switch wire:model="isActive" label="Account Status: Active" hint="Off disables sign-in immediately." /></div>
        </x-ui.form-section>

        @if ($role === 'manager')
            <x-ui.form-section title="Salary configuration" description="Set when this account is created, and changeable here any time — a rate change never rewrites salary already earned.">
                <div class="sm:col-span-2 space-y-2">
                    <x-ui.radio name="managerSalaryType" value="fixed_monthly" wire:model.live="managerSalaryType" label="Fixed Monthly Salary" />
                    <x-ui.radio name="managerSalaryType" value="per_action" wire:model.live="managerSalaryType" label="Per Tournament Created" />
                    <x-ui.radio name="managerSalaryType" value="custom" wire:model.live="managerSalaryType" label="Custom (configure manually from Salary Rules)" />
                </div>
                @if ($managerSalaryType === 'fixed_monthly')
                    <x-ui.input label="Fixed monthly amount" type="number" step="0.01" min="0.01" wire:model="managerFixedAmount" wrapperClass="sm:col-span-2" />
                @elseif ($managerSalaryType === 'per_action')
                    <x-ui.input label="Amount per tournament created" type="number" step="0.01" min="0.01" wire:model="managerPerTournamentRate" wrapperClass="sm:col-span-2" hint="Only successfully created tournaments count — a failed attempt never generates salary." />
                @endif
            </x-ui.form-section>
        @endif

        @if (in_array($role, ['worker', 'result_maker']))
            <x-ui.form-section title="Salary configuration" description="Paid once per tournament the first time this account successfully publishes {{ $role === 'worker' ? 'room credentials' : 'a result' }} — updating or revising it later never pays again.">
                <x-ui.input
                    :label="$role === 'worker' ? 'Salary per tournament (credentials published)' : 'Salary per successful result update'"
                    type="number" step="0.01" min="0.01"
                    wire:model="{{ $role === 'worker' ? 'workerRate' : 'resultMakerRate' }}"
                    wrapperClass="sm:col-span-2"
                />
            </x-ui.form-section>

            <x-ui.form-section
                title="Game assignment"
                :description="$role === 'worker' ? 'Select the one game this Worker will handle — after login they see and may act on only that game\'s tournaments.' : 'Select every game this Result Updater may publish results for.'"
            >
                <div class="sm:col-span-2 rounded-lg border border-line divide-y divide-line">
                    @forelse ($games as $game)
                        <label class="flex cursor-pointer items-center gap-3 px-3 py-2 hover:bg-surface-2">
                            <input
                                type="{{ $role === 'worker' ? 'radio' : 'checkbox' }}"
                                name="assigned-game"
                                wire:click="toggleGame({{ $game->id }})"
                                @checked(in_array($game->id, $selectedGameIds))
                                class="size-4 shrink-0 rounded border-line-strong bg-surface-2 accent-brand"
                            >
                            <span class="text-sm text-fg">{{ $game->name }}</span>
                        </label>
                    @empty
                        <p class="px-3 py-4 text-sm text-fg-3">No games exist yet.</p>
                    @endforelse
                </div>
            </x-ui.form-section>
        @endif

        @if ($role === 'customer_support')
            <x-ui.form-section title="Salary configuration" description="Different rates for different eligible actions — each pays once per successful action, never for a failed or duplicate one.">
                <x-ui.input label="Per successful coin addition" type="number" step="0.01" min="0" wire:model="csAddRate" hint="Leave blank for no rate." />
                <x-ui.input label="Per successful coin deduction" type="number" step="0.01" min="0" wire:model="csDeductRate" hint="Leave blank for no rate." />
                <x-ui.input label="Per notification sent" type="number" step="0.01" min="0" wire:model="csNotifyRate" wrapperClass="sm:col-span-2" hint="Leave blank for no rate." />
            </x-ui.form-section>
        @endif

        <div class="mm-glass-bar sticky bottom-0 z-10 -mx-4 mt-2 flex items-center justify-end gap-2 border-t border-line px-4 py-3 sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
            <x-ui.button :href="portal_route('staff-management.role', ['role' => $role])" variant="secondary">Cancel</x-ui.button>
            <x-ui.button type="submit" loading="save">Save</x-ui.button>
        </div>
    </form>
</div>

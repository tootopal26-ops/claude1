<div>
    <x-ui.flash />

    <x-ui.page-header
        :title="($staffUser ? 'Edit ' : 'Add ').$roleLabel"
        :breadcrumbs="[['label' => 'Staff Management', 'url' => portal_route('staff-management.index')], ['label' => $roleLabel, 'url' => portal_route('staff-management.role', ['role' => $role])], ['label' => $staffUser ? 'Edit' : 'Add new']]"
    />

    @if ($formError)<x-ui.alert variant="danger" class="mb-4">{{ $formError }}</x-ui.alert>@endif

    <form wire:submit="save" novalidate>
        <x-ui.form-section title="Account" description="Every staff member logs in through the Staff portal with their own username and password.">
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

            <x-ui.form-section title="Tournament assignment" description="This account sees and may act on only these tournaments — nothing else.">
                <div class="sm:col-span-2 flex flex-wrap items-end gap-3">
                    <x-ui.select label="Filter by game" wire:model.live="gameFilterId" wrapperClass="w-56">
                        <option value="">All games</option>
                        @foreach ($games as $game)
                            <option value="{{ $game->id }}">{{ $game->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.input label="Search tournaments" wire:model.live.debounce.400ms="tournamentSearch" wrapperClass="w-64" />
                </div>

                <div class="sm:col-span-2 max-h-80 overflow-y-auto rounded-lg border border-line divide-y divide-line">
                    @forelse ($tournaments as $tournament)
                        <label class="flex cursor-pointer items-center gap-3 px-3 py-2 hover:bg-surface-2">
                            <input type="checkbox" wire:click="toggleTournament({{ $tournament->id }})" @checked(in_array($tournament->id, $selectedTournamentIds)) class="size-4 shrink-0 rounded border-line-strong bg-surface-2 accent-brand">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm text-fg">{{ $tournament->title }}</span>
                                <span class="block text-xs text-fg-3">{{ $tournament->game->name }} · {{ $tournament->scheduled_start_at->format('d M, H:i') }} · <x-ui.badge :status="$tournament->status" /></span>
                            </span>
                        </label>
                    @empty
                        <p class="px-3 py-4 text-sm text-fg-3">No upcoming or ongoing tournaments match.</p>
                    @endforelse
                </div>

                <div class="sm:col-span-2">
                    <p class="mb-1.5 text-xs font-medium text-fg-3">Assigned tournaments ({{ count($selectedTournamentIds) }})</p>
                    @if ($selectedTournaments->isEmpty())
                        <p class="text-sm text-fg-3">None selected yet.</p>
                    @else
                        <div class="flex flex-wrap gap-2">
                            @foreach ($selectedTournaments as $tournament)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-surface-2 px-2.5 py-1 text-xs text-fg">
                                    {{ $tournament->title }}
                                    <button type="button" wire:click="toggleTournament({{ $tournament->id }})" class="text-fg-3 hover:text-fg" aria-label="Remove {{ $tournament->title }}">
                                        <x-icon name="close" :size="12" />
                                    </button>
                                </span>
                            @endforeach
                        </div>
                    @endif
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

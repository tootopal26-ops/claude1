<div x-data="{ copied: false }">
    <x-ui.flash />

    <x-ui.page-header title="Payment Gateway" description="Configure the credentials each payment gateway uses, and verify them against the real provider before relying on them." />

    <div class="mb-6 grid grid-cols-1 gap-4 lg:grid-cols-2">
        @foreach ($gateways as $provider => $gateway)
            <x-ui.card class="flex flex-col gap-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-fg">{{ $gateway['label'] }}</h3>
                        <p class="mt-1 text-xs text-fg-3">
                            Last updated {{ $gateway['updated_at']?->diffForHumans() ?? 'never' }}
                        </p>
                    </div>
                    <div class="flex flex-col items-end gap-1.5">
                        <x-ui.badge
                            :variant="match ($gateway['status']) { 'configured' => 'success', 'incomplete' => 'warning', default => 'neutral' }"
                        >{{ match ($gateway['status']) { 'configured' => 'Configured', 'incomplete' => 'Configuration incomplete', default => 'Not configured' } }}</x-ui.badge>
                        @if ($gateway['last_test_status'])
                            <x-ui.badge :variant="$gateway['last_test_status'] === 'success' ? 'success' : 'danger'">
                                {{ $gateway['last_test_status'] === 'success' ? 'Connection successful' : 'Connection failed' }}
                            </x-ui.badge>
                        @endif
                    </div>
                </div>

                @if ($gateway['last_tested_at'])
                    <p class="-mt-2 text-xs text-fg-3">
                        Last tested {{ $gateway['last_tested_at']->diffForHumans() }} — "{{ $gateway['last_test_message'] }}"
                    </p>
                @endif

                <div class="rounded-lg border border-line bg-surface-2 px-3 py-2">
                    <x-ui.switch wire:model.live="isActive" wire:change="save" label="Active" hint="Players can start new deposits through this gateway." />
                </div>

                <div class="flex flex-wrap gap-2">
                    <x-ui.button wire:click="openConfigure('{{ $provider }}')" variant="secondary" size="sm" icon="settings">Configure</x-ui.button>
                    <x-ui.button wire:click="testConnection('{{ $provider }}')" loading="testConnection('{{ $provider }}')" variant="outline" size="sm" icon="shield">Test Connection</x-ui.button>
                </div>
            </x-ui.card>
        @endforeach
    </div>

    <x-ui.form-section title="Payment limits" description="Applied to every deposit and withdrawal request, enforced on the backend.">
        @include('livewire.admin.settings._setting', ['key' => 'payment_minimum_deposit_amount', 'hint' => 'The smallest amount a player may deposit.'])
        @include('livewire.admin.settings._setting', ['key' => 'payment_maximum_withdrawal_amount', 'hint' => 'The most a player may withdraw in a single request.'])

        <div class="flex justify-end sm:col-span-2">
            <x-ui.button wire:click="saveLimits" loading="saveLimits">Save limits</x-ui.button>
        </div>
    </x-ui.form-section>

    <x-ui.form-section title="Webhook" description="The gateway signs every payment notification so we can tell real ones from forged ones.">
        <div class="sm:col-span-2">
            <label class="mb-1.5 block text-sm font-medium text-fg-2">Webhook URL</label>
            <div class="flex gap-2">
                <input type="text" readonly value="{{ $webhookUrl }}" class="mm-control flex-1 font-mono text-xs" onclick="this.select()">
                <x-ui.button
                    type="button"
                    variant="secondary"
                    size="sm"
                    x-on:click="navigator.clipboard.writeText('{{ $webhookUrl }}'); copied = true; setTimeout(() => copied = false, 1500)"
                >
                    <span x-show="! copied">Copy</span>
                    <span x-show="copied" x-cloak>Copied</span>
                </x-ui.button>
            </div>
            <p class="mt-1.5 text-xs text-fg-3">Give this exact URL to the gateway as its payment-notification webhook.</p>
        </div>

        <x-ui.input
            label="Webhook signature header"
            wire:model="webhookSignatureHeader"
            required
            autocomplete="off"
            spellcheck="false"
            wrapperClass="sm:col-span-2"
            hint="The provider's own docs disagree on this header's real name — confirm it against a real webhook delivery and correct it here if needed. No code change or deploy required."
        />

        <div class="flex justify-end sm:col-span-2">
            <x-ui.button wire:click="save" loading="save">Save</x-ui.button>
        </div>
    </x-ui.form-section>

    {{-- Always rendered (its content is conditional on $configuring, the modal element itself
         is not — see the x-effect below). x-ui.modal only opens/closes on a window event whose
         detail is the bare modal name string: Alpine's own $dispatch() sends a value as-is, but
         Livewire's server-side dispatch() always wraps positional params in an array instead, so
         driving this modal from a PHP property (open the moment $configuring is set, close the
         moment any server action — Cancel, a successful save — clears it back to null, from any
         of several different code paths) is done with one reactive effect here instead of
         chasing down every place that could change it. --}}
    <div x-data x-effect="$wire.configuring ? $dispatch('open-modal', 'configure-gateway') : $dispatch('close-modal', 'configure-gateway')">
        <x-ui.modal name="configure-gateway" :title="($gateways[$configuring] ?? null)['label'] ?? '' " description="Fields left blank keep whatever is already saved — nothing is cleared by accident.">
        @if ($configuring)
            @php($gateway = $gateways[$configuring])
            <div class="space-y-4">
                @foreach ($gateway['fields'] as $key => $field)
                    <div x-data="{ show: false }">
                        <label class="mb-1.5 flex items-center justify-between text-sm font-medium text-fg-2">
                            <span>{{ $field['label'] }}@if ($field['required'])<span class="text-danger"> *</span>@endif</span>
                            @if ($field['configured'])
                                <span class="text-xs font-normal text-success">{{ $field['secret'] ? 'Saved — hidden' : '' }}</span>
                            @else
                                <span class="text-xs font-normal text-fg-3">Not set</span>
                            @endif
                        </label>
                        <div class="relative">
                            <input
                                wire:model="formValues.{{ $key }}"
                                :type="{{ $field['secret'] ? "show ? 'text' : 'password'" : "'text'" }}"
                                autocomplete="off"
                                spellcheck="false"
                                placeholder="{{ $field['secret'] && $field['configured'] ? '•'.str_repeat('•', 11).' (unchanged)' : '' }}"
                                class="mm-control w-full {{ $field['secret'] ? 'pr-12' : '' }}"
                            >
                            @if ($field['secret'])
                                <button type="button" @click="show = ! show" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-fg-3 hover:text-fg" :aria-label="show ? 'Hide value' : 'Show value'">
                                    <x-icon name="eye" :size="16" x-show="! show" />
                                    <x-icon name="eye-off" :size="16" x-show="show" x-cloak />
                                </button>
                            @endif
                        </div>
                        @if ($field['hint'])<p class="mt-1 text-xs text-fg-3">{{ $field['hint'] }}</p>@endif
                        @error("formValues.{$key}")<p class="mt-1 text-xs text-danger">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <x-ui.button wire:click="closeConfigure" variant="secondary">Cancel</x-ui.button>
                <x-ui.button wire:click="saveCredentials" loading="saveCredentials">Save Configuration</x-ui.button>
            </div>
        @endif
        </x-ui.modal>
    </div>
</div>

<x-ui.form-section title="Appearance" description="Light or Dark. This is personal to your account and switches instantly — it does not affect anyone else signed in to this or any other portal.">
    <div class="sm:col-span-2">
        <x-ui.switch wire:model.live="isDark" :hint="$isDark ? 'Dark is on.' : 'Light is on — the default for every new account.'">
            <span class="inline-flex items-center gap-1.5">
                <x-icon :name="$isDark ? 'moon' : 'sun'" :size="16" />
                Dark theme
            </span>
        </x-ui.switch>
    </div>
</x-ui.form-section>

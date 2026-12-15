<div x-data="unsavedGuard" x-on:input="markDirty()" x-on:change="markDirty()" x-on:submit="clean()">
    <x-ui.page-header
        :title="$image ? 'Edit picture' : 'New picture'"
        description="Offered to players as a profile picture, free or bought with coins."
        :breadcrumbs="[
            ['label' => 'Profile pictures', 'url' => portal_route('profile-images.index')],
            ['label' => $image ? 'Edit picture' : 'New picture'],
        ]"
    />

    <form wire:submit="save" novalidate>
        <x-ui.form-section title="Picture" description="A square picture, centered and cropped automatically. It can't be changed after it's saved — hide the picture and add a new one instead.">
            @if ($image)
                <div class="sm:col-span-2 flex items-center gap-3">
                    <div class="size-20 shrink-0 overflow-hidden rounded-full border border-line bg-surface-2">
                        @if ($currentUrl)
                            <img src="{{ $currentUrl }}" alt="Current profile picture" class="size-full object-cover">
                        @else
                            <div class="flex size-full items-center justify-center text-fg-3"><x-icon name="image" :size="18" /></div>
                        @endif
                    </div>
                    <p class="text-xs text-fg-3">This picture is fixed. To offer a different image, hide this one and add a new picture.</p>
                </div>
            @else
                <div
                    x-data="{ uploading: false, progress: 0 }"
                    x-on:livewire-upload-start="uploading = true; progress = 0"
                    x-on:livewire-upload-progress="progress = $event.detail.progress"
                    x-on:livewire-upload-finish="uploading = false"
                    x-on:livewire-upload-error="uploading = false"
                    x-on:livewire-upload-cancel="uploading = false"
                    class="sm:col-span-2 space-y-3"
                >
                    <div class="flex items-baseline gap-1.5 text-xs font-medium text-fg-2">
                        <span id="file-label">Picture</span>
                        <span class="text-danger" aria-hidden="true">*</span><span class="sr-only">(required)</span>
                    </div>

                    <div class="relative size-40 overflow-hidden rounded-full border border-line-strong bg-surface-2">
                        @if ($previewUrl)
                            <img src="{{ $previewUrl }}" alt="Preview of the picture as players will see it" class="size-full object-cover">
                        @else
                            <div class="flex size-full flex-col items-center justify-center gap-2 text-fg-3">
                                <x-icon name="upload" :size="26" />
                                <span class="text-xs">Preview</span>
                            </div>
                        @endif

                        <div x-show="uploading" x-cloak class="mm-glass-bar absolute inset-x-0 bottom-0 p-2" role="progressbar" aria-label="Upload progress" :aria-valuenow="progress" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-1.5 overflow-hidden rounded-full bg-surface-3"><div class="h-full rounded-full bg-brand transition-[width]" :style="`width: ${progress}%`"></div></div>
                        </div>
                    </div>

                    <input
                        type="file"
                        id="file"
                        wire:model="file"
                        accept="image/jpeg,image/png,image/webp"
                        aria-labelledby="file-label"
                        @if ($errors->has('file')) aria-invalid="true" aria-describedby="file-error" @endif
                        class="mm-control max-w-xl"
                    >

                    <p class="max-w-xl text-xs text-fg-3">JPEG, PNG or WebP, up to 10 MB. Cropped to a centered square automatically.</p>
                    @error('file')
                        <p id="file-error" class="flex max-w-xl items-start gap-1.5 text-xs text-danger" role="alert"><x-icon name="x-circle" :size="14" class="mt-px shrink-0" /><span>{{ $message }}</span></p>
                    @enderror
                </div>
            @endif
        </x-ui.form-section>

        <x-ui.form-section title="Price &amp; visibility" description="Charged once from the player's wallet — deposit balance first, then winnings.">
            <x-ui.coin-input label="Price" wire:model="priceCoins" required hint="0 means free." />

            <x-ui.input label="Display order" type="number" wire:model="displayOrder" min="1" max="9999" required hint="1 shows first." />

            <div class="self-end pb-1">
                <x-ui.switch wire:model="isActive" label="Offered in the app" hint="Turn off to hide it without deleting." />
            </div>
        </x-ui.form-section>

        <div class="mm-glass-bar sticky bottom-0 z-10 -mx-4 mt-2 flex items-center justify-between gap-3 border-t border-line px-4 py-3 sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
            <p x-show="dirty" x-cloak class="text-xs text-warning" role="status">You have unsaved changes.</p>
            <span x-show="! dirty" class="hidden"></span>
            <div class="ml-auto flex items-center gap-2">
                <x-ui.button :href="portal_route('profile-images.index')" variant="ghost" data-discard>Cancel</x-ui.button>
                <x-ui.button type="submit" loading="save,file">Save picture</x-ui.button>
            </div>
        </div>
    </form>
</div>

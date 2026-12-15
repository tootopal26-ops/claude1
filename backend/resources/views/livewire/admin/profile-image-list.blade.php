<div>
    <x-ui.flash />

    <x-ui.page-header title="Profile pictures" description="Pictures players can pick for their account instead of uploading their own — free, or bought once with coins.">
        <x-slot:actions>
            <x-ui.button :href="portal_route('profile-images.create')" icon="plus">New picture</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <p class="mb-4 max-w-2xl text-sm text-fg-2">Shown to players in the order below. Hidden pictures stay here but are not offered in the app; players who already picked one keep it. A picture already bought or in use can't be deleted — hide it instead.</p>

    @if ($deleteError)
        <x-ui.alert variant="danger" class="mb-4" title="Can't delete this picture">{{ $deleteError }}</x-ui.alert>
    @endif

    <x-ui.table>
        <x-slot:head>
            <tr>
                <th class="w-12">#</th>
                <th>Picture</th>
                <th>Price</th>
                <th class="text-right">Bought by</th>
                <th>Status</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </x-slot:head>

        @forelse ($images as $image)
            <tr wire:key="profile-image-{{ $image->id }}">
                <td class="tabular-nums text-fg-3">{{ $image->display_order }}</td>
                <td class="mm-cell-primary">
                    <div class="size-14 shrink-0 overflow-hidden rounded-full border border-line bg-surface-2">
                        @if ($image->imageAsset?->publicUrl())
                            <img src="{{ $image->imageAsset->publicUrl() }}" alt="Profile picture" class="size-full object-cover" loading="lazy">
                        @else
                            <div class="flex size-full items-center justify-center text-fg-3"><x-icon name="image" :size="18" /></div>
                        @endif
                    </div>
                </td>
                <td>
                    @if ($image->isFree())
                        <x-ui.badge variant="neutral">Free</x-ui.badge>
                    @else
                        <span class="inline-flex items-center gap-1.5 text-sm tabular-nums text-fg">
                            <x-coin-asset :size="15" />{{ number_format($image->price_coins) }}
                        </span>
                    @endif
                </td>
                <td class="text-right tabular-nums">{{ number_format($image->unlocks_count) }}</td>
                <td>
                    @if ($image->is_active)
                        <x-ui.badge variant="success">Offered</x-ui.badge>
                    @else
                        <x-ui.badge variant="neutral">Hidden</x-ui.badge>
                    @endif
                </td>
                <td class="text-right">
                    <div class="flex items-center justify-end gap-1">
                        <x-ui.button type="button" variant="ghost" size="sm" icon-only icon="chevron-up" wire:click="moveUp({{ $image->id }})" aria-label="Move picture {{ $image->display_order }} earlier" :disabled="$loop->first && $images->onFirstPage()" />
                        <x-ui.button type="button" variant="ghost" size="sm" icon-only icon="chevron-down" wire:click="moveDown({{ $image->id }})" aria-label="Move picture {{ $image->display_order }} later" :disabled="$loop->last && ! $images->hasMorePages()" />
                        <x-ui.button type="button" variant="ghost" size="sm" wire:click="toggle({{ $image->id }})" loading="toggle">{{ $image->is_active ? 'Hide' : 'Show' }}</x-ui.button>
                        <x-ui.button :href="portal_route('profile-images.edit', $image)" variant="ghost" size="sm" icon="edit">Edit</x-ui.button>
                        <x-ui.button type="button" variant="danger-ghost" size="sm" icon="trash" wire:click="delete({{ $image->id }})" loading="delete" confirm="Delete this picture permanently?" confirm-title="Delete picture" confirm-label="Delete">Delete</x-ui.button>
                    </div>
                </td>
            </tr>
        @empty
            <x-ui.table-empty :colspan="6" icon="image" title="No pictures yet" description="Add a picture to offer it to players.">
                <x-ui.button :href="portal_route('profile-images.create')" icon="plus" size="sm">New picture</x-ui.button>
            </x-ui.table-empty>
        @endforelse

        <x-slot:footer>{{ $images->links() }}</x-slot:footer>
    </x-ui.table>
</div>

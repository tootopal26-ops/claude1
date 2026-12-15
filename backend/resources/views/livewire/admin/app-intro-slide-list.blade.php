<div>
    <x-ui.flash />

    <x-ui.page-header title="App intro" description="The onboarding carousel shown before sign-in, the first time the app is opened.">
        <x-slot:actions>
            <x-ui.button :href="portal_route('app-intro.create')" icon="plus">New slide</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <p class="mb-4 max-w-2xl text-sm text-fg-2">Slides are shown full-screen, in the order below, only to a player who hasn't seen them yet. Hidden slides stay here but are not shown in the app.</p>

    <x-ui.table>
        <x-slot:head>
            <tr>
                <th class="w-12">#</th>
                <th>Slide</th>
                <th>Status</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </x-slot:head>

        @forelse ($slides as $slide)
            <tr wire:key="slide-{{ $slide->id }}">
                <td class="tabular-nums text-fg-3">{{ $slide->display_order }}</td>
                <td class="mm-cell-primary">
                    <div class="flex items-center gap-3">
                        <div class="aspect-video w-36 shrink-0 overflow-hidden rounded-lg border border-line bg-surface-2">
                            @if ($slide->thumbnailAsset?->publicUrl())
                                <img src="{{ $slide->thumbnailAsset->publicUrl() }}" alt="{{ $slide->title }}" class="size-full object-cover" loading="lazy">
                            @else
                                <div class="flex size-full items-center justify-center text-fg-3"><x-icon name="image" :size="18" /></div>
                            @endif
                        </div>
                        <div class="max-w-[20rem]">
                            <span class="block truncate font-medium" title="{{ $slide->title }}">{{ $slide->title }}</span>
                            @if ($slide->subtitle)
                                <span class="block truncate text-xs text-fg-3" title="{{ $slide->subtitle }}">{{ $slide->subtitle }}</span>
                            @endif
                        </div>
                    </div>
                </td>
                <td>
                    @if ($slide->is_active)
                        <x-ui.badge variant="success">Visible</x-ui.badge>
                    @else
                        <x-ui.badge variant="neutral">Hidden</x-ui.badge>
                    @endif
                </td>
                <td class="text-right">
                    <div class="flex items-center justify-end gap-1">
                        <x-ui.button type="button" variant="ghost" size="sm" icon-only icon="chevron-up" wire:click="moveUp({{ $slide->id }})" aria-label="Move slide {{ $slide->display_order }} earlier" :disabled="$loop->first && $slides->onFirstPage()" />
                        <x-ui.button type="button" variant="ghost" size="sm" icon-only icon="chevron-down" wire:click="moveDown({{ $slide->id }})" aria-label="Move slide {{ $slide->display_order }} later" :disabled="$loop->last && ! $slides->hasMorePages()" />
                        <x-ui.button type="button" variant="ghost" size="sm" wire:click="toggle({{ $slide->id }})" loading="toggle">{{ $slide->is_active ? 'Hide' : 'Show' }}</x-ui.button>
                        <x-ui.button :href="portal_route('app-intro.edit', $slide)" variant="ghost" size="sm" icon="edit">Edit</x-ui.button>
                        <x-ui.button type="button" variant="danger-ghost" size="sm" icon="trash" wire:click="delete({{ $slide->id }})" loading="delete" confirm="Delete this slide and its picture permanently?" confirm-title="Delete slide" confirm-label="Delete">Delete</x-ui.button>
                    </div>
                </td>
            </tr>
        @empty
            <x-ui.table-empty :colspan="4" icon="image" title="No slides yet" description="Add a slide to show the onboarding carousel before sign-in.">
                <x-ui.button :href="portal_route('app-intro.create')" icon="plus" size="sm">New slide</x-ui.button>
            </x-ui.table-empty>
        @endforelse

        <x-slot:footer>{{ $slides->links() }}</x-slot:footer>
    </x-ui.table>
</div>

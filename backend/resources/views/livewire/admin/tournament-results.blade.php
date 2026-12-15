<?php
    // The Result Maker portal has no tournaments.index/entries list — just its own
    // dashboard — so the breadcrumb/back link there points home instead of a page
    // that doesn't exist on that portal (see routes/results.php).
    $hasEntriesPage = \Illuminate\Support\Facades\Route::has(\App\Support\Portal::routeName('tournaments.entries'));
    $backLabel = $hasEntriesPage ? 'Tournaments' : 'Dashboard';
    $backUrl = $hasEntriesPage ? portal_route('tournaments.entries', $tournament) : portal_route('home');
?>
<div>
    <x-ui.flash />

    <x-ui.page-header
        title="Results"
        :description="$tournament->title.' · '.ucfirst($tournament->mode).'. Kills, position and prize are each optional — leave any blank.'"
        :breadcrumbs="[
            ['label' => $backLabel, 'url' => $backUrl],
            ['label' => $tournament->title, 'url' => $backUrl],
            ['label' => 'Results'],
        ]"
    >
        <x-slot:actions>
            <x-ui.badge :status="$tournament->status" class="px-3 py-1 text-sm" />
            <x-ui.button :href="$backUrl" variant="outline" icon="arrow-left">{{ $hasEntriesPage ? 'Back to entries' : 'Back to dashboard' }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($editableUntil && ! $editLocked)
        <x-ui.alert variant="warning" class="mb-4">Editable for {{ now()->diffForHumans($editableUntil, true) }} more (until {{ $editableUntil->format('H:i') }}).</x-ui.alert>
    @elseif ($editLocked)
        <x-ui.alert variant="danger" class="mb-4">The 30-minute edit window has passed — these results are now locked.</x-ui.alert>
    @endif

    <x-ui.card title="Overview">
        <dl class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-4">
            <x-ui.kv label="Prize pool">
                <span class="inline-flex items-center gap-1.5 text-lg font-semibold tabular-nums"><x-coin-asset :size="18" />{{ $tournament->prize_pool }}</span>
            </x-ui.kv>
            <x-ui.kv label="Per-kill reward">
                <span class="text-lg font-semibold tabular-nums">{{ $tournament->per_kill_reward }}</span>
                <span class="block text-xs text-fg-3">Added automatically per kill</span>
            </x-ui.kv>
            <x-ui.kv label="Remaining pool">
                <span @class(['text-lg font-semibold tabular-nums', 'text-danger' => bccomp($this->remainingPool, '0.00', 2) < 0])>{{ $this->remainingPool }}</span>
                <span class="block text-xs text-fg-3">Updates as you type</span>
            </x-ui.kv>
            <x-ui.kv label="Teams to score">
                <span class="text-lg font-semibold tabular-nums">{{ count($rows) }}</span>
                <span class="block text-xs text-fg-3">Confirmed entries</span>
            </x-ui.kv>
        </dl>
    </x-ui.card>

    @if ($submitError)
        <x-ui.alert variant="danger" title="Results weren't saved" class="mt-6">{{ $submitError }}</x-ui.alert>
    @endif

    <form wire:submit="submit" class="mt-6" novalidate>
        <fieldset @disabled($editLocked)>
        <div class="mb-3 max-w-xs">
            <x-ui.input type="search" wire:model.live.debounce.300ms="search" label="Search joined users" placeholder="Username" />
        </div>

        <x-ui.table>
            <x-slot:head>
                <tr class="max-sm:hidden">
                    <th>Account</th>
                    <th>Position (optional)</th>
                    <th>Kills (optional)</th>
                    <th>Prize awarded (optional)</th>
                </tr>
            </x-slot:head>

            @forelse ($this->filteredRowIndexes as $index)
                @php($row = $rows[$index])
                <tr wire:key="result-row-{{ $row['tournament_entry_id'] }}" class="max-sm:grid max-sm:grid-cols-3 max-sm:gap-3 max-sm:px-4 max-sm:py-4">
                    <td class="mm-cell-primary max-sm:col-span-3 max-sm:p-0!"><span class="block max-w-[16rem] truncate" title="{{ $row['username'] }}">{{ $row['username'] }}</span></td>
                    <td class="align-top max-sm:p-0!"><span class="mb-1 block text-xs font-medium text-fg-3 sm:hidden" aria-hidden="true">Position</span><x-ui.input type="number" min="1" wire:model="rows.{{ $index }}.rank" :aria-label="'Position for '.$row['username']" class="sm:w-24" /></td>
                    <td class="align-top max-sm:p-0!"><span class="mb-1 block text-xs font-medium text-fg-3 sm:hidden" aria-hidden="true">Kills</span><x-ui.input type="number" min="0" wire:model.live="rows.{{ $index }}.kills" :aria-label="'Kills for '.$row['username']" class="sm:w-24" /></td>
                    <td class="align-top max-sm:p-0!"><span class="mb-1 block text-xs font-medium text-fg-3 sm:hidden" aria-hidden="true">Prize</span><x-ui.input type="number" step="0.01" min="0" wire:model.live="rows.{{ $index }}.prize_awarded" :aria-label="'Prize awarded to '.$row['username']" class="sm:w-36" /></td>
                </tr>
            @empty
                <x-ui.table-empty :colspan="4" icon="users" title="No confirmed entries to score" description="Results can be entered once teams have joined this tournament." />
            @endforelse
        </x-ui.table>

        <x-ui.textarea label="Tournament Result Notice (optional)" wire:model="notice" rows="3" class="mt-4" hint="Shown to players below the results in the Completed tab. Leave blank for no notice." />

        @if (count($rows) > 0)
            <div class="mm-glass-bar sticky bottom-0 z-10 -mx-4 mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line px-4 py-3 sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
                <p class="text-xs text-fg-3">Prize changes (including the automatic kill reward) are applied to player wallets immediately.</p>
                <x-ui.button type="submit" icon="check" loading="submit" confirm="Save these results? Prize changes affect player wallets immediately." confirm-title="Save results" confirm-label="Save results">Save results</x-ui.button>
            </div>
        @endif
        </fieldset>
    </form>

    @if (auth('staff')->user()->hasPermission('results.upload_attachments'))
        <x-ui.card title="Result evidence" description="Screenshots or recordings that back up the published results." class="mt-8">
            @if ($evidenceError)
                <x-ui.alert variant="danger" title="Upload failed" class="mb-4">{{ $evidenceError }}</x-ui.alert>
            @endif

            <form wire:submit="uploadEvidence" class="flex flex-col gap-3 sm:flex-row sm:items-start" novalidate>
                <div class="min-w-0 flex-1">
                    <x-ui.input type="file" wire:model="evidenceFile" aria-label="Evidence file" />
                </div>
                <x-ui.button type="submit" icon="upload" loading="evidenceFile,uploadEvidence">Upload</x-ui.button>
            </form>

            <ul class="mt-5 divide-y divide-line rounded-lg border border-line">
                @forelse ($this->evidence as $asset)
                    <li wire:key="evidence-{{ $asset->id }}" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <a href="{{ portal_route('storage-assets.download', $asset) }}" class="block max-w-[22rem] truncate text-sm font-medium text-brand-text hover:underline" title="{{ $asset->original_filename }}">{{ $asset->original_filename }}</a>
                            <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-fg-3">
                                <span>{{ number_format($asset->size_bytes / 1024, 0) }} KB</span>
                                <span aria-hidden="true">&middot;</span>
                                <span>{{ $asset->created_at->diffForHumans() }}</span>
                                @if ($asset->isRetained())
                                    <x-ui.badge variant="warning" :dot="false">Retained: {{ $asset->retained_reason }}</x-ui.badge>
                                @endif
                            </p>
                        </div>
                        <x-ui.button type="button" variant="danger-ghost" size="sm" icon="trash" wire:click="deleteEvidence({{ $asset->id }})" loading="deleteEvidence" confirm="Delete this evidence file permanently?" confirm-title="Delete evidence" confirm-label="Delete">Delete</x-ui.button>
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-sm text-fg-3">No evidence uploaded yet.</li>
                @endforelse
            </ul>
        </x-ui.card>
    @endif
</div>

<div x-data="{ copied: false }">
    <x-ui.flash />

    @if (session('accountCreated'))
        @php($created = session('accountCreated'))
        <x-ui.alert variant="success" title="Account created" class="mb-4">
            <dl class="grid grid-cols-1 gap-x-4 gap-y-1.5 sm:grid-cols-2">
                <div><dt class="text-fg-3">Staff name</dt><dd class="text-fg">{{ $created['display_name'] }}</dd></div>
                <div><dt class="text-fg-3">Assigned role</dt><dd class="text-fg">{{ $created['role_label'] }}</dd></div>
                <div><dt class="text-fg-3">Username</dt><dd class="font-mono text-fg">{{ $created['username'] }}</dd></div>
                <div><dt class="text-fg-3">Login URL</dt><dd class="break-all font-mono text-fg">{{ $created['login_url'] }}</dd></div>
            </dl>
        </x-ui.alert>
    @endif

    <x-ui.page-header
        :title="$roleLabel.' accounts'"
        :breadcrumbs="[['label' => 'Staff Management', 'url' => portal_route('staff-management.index')], ['label' => $roleLabel]]"
    >
        <x-slot:actions>
            <x-ui.button :href="portal_route('staff-management.role.create', ['role' => $role])" icon="plus">Add New</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <p class="text-sm font-medium text-fg">{{ $roleLabel }} accounts sign in here</p>
            <p class="text-xs text-fg-3">Share this link — never the Main Admin login — with {{ $roleLabel }} staff.</p>
        </div>
        <div class="flex gap-2">
            <input type="text" readonly value="{{ $loginUrl }}" class="mm-control w-64 flex-1 font-mono text-xs sm:w-72" onclick="this.select()">
            <x-ui.button
                type="button"
                variant="secondary"
                size="sm"
                x-on:click="navigator.clipboard.writeText('{{ $loginUrl }}'); copied = true; setTimeout(() => copied = false, 1500)"
            >
                <span x-show="! copied">Copy</span>
                <span x-show="copied" x-cloak>Copied</span>
            </x-ui.button>
        </div>
    </x-ui.card>

    <x-ui.table>
        <x-slot:head><tr><th>Name</th><th>Username</th><th>Status</th><th>Salary earned</th><th><span class="sr-only">Actions</span></th></tr></x-slot:head>
        @forelse ($staff as $member)
            <tr wire:key="staff-{{ $member->id }}">
                <td class="mm-cell-primary">{{ $member->display_name }}</td>
                <td class="text-fg-3">{{ $member->username }}</td>
                <td><x-ui.badge :status="$member->is_active ? 'active' : 'inactive'" /></td>
                <td class="tabular-nums">{{ number_format((float) ($earnedByStaffId[$member->id] ?? 0), 2) }}</td>
                <td class="text-right">
                    <x-ui.button :href="portal_route('staff-management.role.edit', ['role' => $role, 'staffUser' => $member])" variant="ghost" size="sm" icon="edit">Edit</x-ui.button>
                    <x-ui.button
                        type="button"
                        variant="danger-ghost"
                        size="sm"
                        icon="trash"
                        wire:click="deleteStaff({{ $member->id }})"
                        wire:key="delete-{{ $member->id }}"
                        loading="deleteStaff"
                        confirm="Delete {{ $member->display_name }}'s account permanently? They will no longer be able to sign in; their salary and activity history is kept."
                        confirm-title="Delete staff account"
                        confirm-label="Delete"
                    >Delete</x-ui.button>
                </td>
            </tr>
        @empty
            <x-ui.table-empty :colspan="5" icon="users" :title="'No '.$roleLabel.' accounts yet'">
                <x-ui.button :href="portal_route('staff-management.role.create', ['role' => $role])" icon="plus" size="sm">Add New</x-ui.button>
            </x-ui.table-empty>
        @endforelse
        <x-slot:footer>{{ $staff->links() }}</x-slot:footer>
    </x-ui.table>
</div>

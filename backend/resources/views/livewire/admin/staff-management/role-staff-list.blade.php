<div>
    <x-ui.flash />

    <x-ui.page-header
        :title="$roleLabel.' accounts'"
        :breadcrumbs="[['label' => 'Staff Management', 'url' => portal_route('staff-management.index')], ['label' => $roleLabel]]"
    >
        <x-slot:actions>
            <x-ui.button :href="portal_route('staff-management.role.create', ['role' => $role])" icon="plus">Add New</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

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

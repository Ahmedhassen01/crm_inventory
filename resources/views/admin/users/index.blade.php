<x-layouts.app title="Team & roles">
    <x-slot:header>
        <x-ui.page-header
            title="Team & roles"
            description="Invite staff, assign roles and control branch access."
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('admin.users.create') }}">
                    <x-icon name="plus" class="h-4 w-4" />
                    Invite staff
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <x-ui.card>
        <form method="GET" action="{{ route('admin.users.index') }}" class="mb-5 flex flex-col gap-3 sm:flex-row">
            <div class="relative flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <x-icon name="search" class="h-5 w-5" />
                </span>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search by name, email or employee code"
                    class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-brand-500"
                >
            </div>
            <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
            @if ($search !== '')
                <x-ui.button href="{{ route('admin.users.index') }}" variant="ghost">Clear</x-ui.button>
            @endif
        </form>

        @if ($users->isEmpty())
            <x-ui.empty-state icon="users" title="No team members found" description="Invite your first staff member to get started.">
                <x-slot:action>
                    <x-ui.button href="{{ route('admin.users.create') }}" size="sm">Invite staff</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <div class="-mx-5 overflow-x-auto sm:-mx-6">
                <table class="min-w-full text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-5 py-3 sm:px-6">Member</th>
                            <th class="px-5 py-3">Role</th>
                            <th class="px-5 py-3">Branch</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Last login</th>
                            <th class="px-5 py-3 text-right sm:px-6">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $member)
                            <tr class="table-row">
                                <td class="px-5 py-3 sm:px-6">
                                    <div class="flex items-center gap-3">
                                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-slate-900 text-xs font-bold text-white">
                                            {{ str($member->name)->substr(0, 1)->upper() }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-slate-900">{{ $member->name }}</p>
                                            <p class="truncate text-xs text-slate-500">{{ $member->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    <x-ui.badge tone="brand">{{ $member->roleLabel() }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-3 text-slate-500">{{ $member->branch?->name ?? '—' }}</td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :tone="$member->status === 'active' ? 'emerald' : ($member->status === 'invited' ? 'amber' : 'rose')">
                                        {{ ucfirst($member->status) }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-3 text-slate-500">
                                    {{ $member->last_login_at?->diffForHumans() ?? 'Never' }}
                                </td>
                                <td class="px-5 py-3 text-right sm:px-6">
                                    <div class="inline-flex items-center gap-2">
                                        <x-ui.button href="{{ route('admin.users.edit', $member) }}" size="sm" variant="secondary">Edit</x-ui.button>

                                        @if ($member->status === 'invited')
                                            <form method="POST" action="{{ route('admin.users.resend-invitation', $member) }}">
                                                @csrf
                                                <x-ui.button type="submit" size="sm" variant="ghost">Resend</x-ui.button>
                                            </form>
                                        @endif

                                        <form
                                            method="POST"
                                            action="{{ route('admin.users.destroy', $member) }}"
                                            @click="if (! confirm('Remove {{ $member->name }} from the team?')) $event.preventDefault()"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" size="sm" variant="danger">Remove</x-ui.button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5">
                {{ $users->links() }}
            </div>
        @endif
    </x-ui.card>
</x-layouts.app>

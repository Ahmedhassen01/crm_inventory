<x-layouts.app title="Branches">
    <x-slot:header>
        <x-ui.page-header
            title="Branches"
            description="Manage locations, contact details and operating status."
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('branches.create') }}">
                    <x-icon name="plus" class="h-4 w-4" />
                    Add branch
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-ui.stat-card label="Active branches" value="{{ number_format($activeCount) }}" hint="Open for business" icon="box" tone="emerald" />
        <x-ui.stat-card label="Inactive branches" value="{{ number_format($inactiveCount) }}" hint="Paused locations" icon="warning" tone="amber" />
        <x-ui.stat-card label="Total branches" value="{{ number_format($branches->total()) }}" hint="Matching current filters" icon="chart" tone="brand" />
    </div>

    <x-ui.card>
        <form method="GET" action="{{ route('branches.index') }}" class="mb-5 flex flex-col gap-3 sm:flex-row">
            <div class="relative flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <x-icon name="search" class="h-5 w-5" />
                </span>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search name, code or address"
                    class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-brand-500"
                >
            </div>
            <div class="flex gap-2">
                <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
                <x-ui.button href="{{ route('branches.index') }}" variant="ghost">Reset</x-ui.button>
            </div>
        </form>

        @if ($branches->isEmpty())
            <x-ui.empty-state icon="box" title="No branches found" description="Create your first branch or adjust the filters.">
                <x-slot:action>
                    <x-ui.button href="{{ route('branches.create') }}" size="sm">Add branch</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <div class="-mx-5 overflow-x-auto sm:-mx-6">
                <table class="min-w-full text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-5 py-3 sm:px-6">Branch</th>
                            <th class="px-5 py-3">Contact</th>
                            <th class="px-5 py-3 text-right">Staff</th>
                            <th class="px-5 py-3 text-right">Stock lines</th>
                            <th class="px-5 py-3 text-right">Sales</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right sm:px-6">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($branches as $branch)
                            <tr class="table-row">
                                <td class="px-5 py-3 sm:px-6">
                                    <p class="font-semibold text-slate-900">{{ $branch->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $branch->code ?? 'No code' }} · {{ $branch->address }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-500">
                                    <p>{{ $branch->phone ?? 'No phone' }}</p>
                                    <p class="text-xs">{{ $branch->email ?? 'No email' }}</p>
                                </td>
                                <td class="px-5 py-3 text-right text-slate-700">{{ number_format($branch->users_count) }}</td>
                                <td class="px-5 py-3 text-right text-slate-700">{{ number_format($branch->inventories_count) }}</td>
                                <td class="px-5 py-3 text-right text-slate-700">{{ number_format($branch->sales_count) }}</td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :tone="$branch->is_active ? 'emerald' : 'slate'">
                                        {{ $branch->is_active ? 'Active' : 'Inactive' }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-3 text-right sm:px-6">
                                    <div class="inline-flex items-center gap-2">
                                        <x-ui.button href="{{ route('branches.edit', $branch) }}" size="sm" variant="secondary">Edit</x-ui.button>
                                        <form
                                            method="POST"
                                            action="{{ route('branches.destroy', $branch) }}"
                                            @click="if (! confirm('Delete {{ $branch->name }}? Branches with staff, stock or history cannot be deleted.')) $event.preventDefault()"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" size="sm" variant="danger">Delete</x-ui.button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5">{{ $branches->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>

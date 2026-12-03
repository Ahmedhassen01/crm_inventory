<x-layouts.app title="Suppliers">
    <x-slot:header>
        <x-ui.page-header
            title="Suppliers"
            description="Manage vendors used for purchase orders and stock replenishment."
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('suppliers.create') }}">
                    <x-icon name="plus" class="h-4 w-4" />
                    Add supplier
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-ui.stat-card label="Active suppliers" value="{{ number_format($activeCount) }}" hint="Available for purchasing" icon="users" tone="emerald" />
        <x-ui.stat-card label="Suppliers in view" value="{{ number_format($suppliers->total()) }}" hint="Matching current filters" icon="box" tone="brand" />
        <x-ui.stat-card label="Purchase orders" value="{{ number_format($suppliers->sum('purchase_orders_count')) }}" hint="Across listed suppliers" icon="cart" tone="sky" />
    </div>

    <x-ui.card>
        <form method="GET" action="{{ route('suppliers.index') }}" class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="relative lg:col-span-2">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <x-icon name="search" class="h-5 w-5" />
                </span>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search name, contact, email or phone"
                    class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-brand-500"
                >
            </div>

            <select name="status" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Any status</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
            </select>

            <div class="flex gap-2">
                <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
                <x-ui.button href="{{ route('suppliers.index') }}" variant="ghost">Reset</x-ui.button>
            </div>
        </form>

        @if ($suppliers->isEmpty())
            <x-ui.empty-state icon="users" title="No suppliers found" description="Add a supplier or adjust the filters.">
                <x-slot:action>
                    <x-ui.button href="{{ route('suppliers.create') }}" size="sm">Add supplier</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <div class="-mx-5 overflow-x-auto sm:-mx-6">
                <table class="min-w-full text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-5 py-3 sm:px-6">Supplier</th>
                            <th class="px-5 py-3">Contact</th>
                            <th class="px-5 py-3">Address</th>
                            <th class="px-5 py-3 text-right">Orders</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right sm:px-6">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($suppliers as $supplier)
                            <tr class="table-row">
                                <td class="px-5 py-3 sm:px-6">
                                    <p class="font-semibold text-slate-900">{{ $supplier->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $supplier->notes ? str($supplier->notes)->limit(60) : 'No notes' }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-500">
                                    <p>{{ $supplier->contact_name ?? '—' }}</p>
                                    <p class="text-xs">{{ $supplier->email ?? 'No email' }}</p>
                                    <p class="text-xs">{{ $supplier->phone ?? 'No phone' }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-500">{{ $supplier->address ?? '—' }}</td>
                                <td class="px-5 py-3 text-right text-slate-700">{{ number_format($supplier->purchase_orders_count) }}</td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :tone="$supplier->is_active ? 'emerald' : 'slate'">
                                        {{ $supplier->is_active ? 'Active' : 'Inactive' }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-3 text-right sm:px-6">
                                    <div class="inline-flex items-center gap-2">
                                        <x-ui.button href="{{ route('suppliers.edit', $supplier) }}" size="sm" variant="secondary">Edit</x-ui.button>
                                        <form
                                            method="POST"
                                            action="{{ route('suppliers.destroy', $supplier) }}"
                                            @click="if (! confirm('Delete {{ $supplier->name }}? Suppliers with purchase orders cannot be deleted.')) $event.preventDefault()"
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

            <div class="mt-5">{{ $suppliers->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>

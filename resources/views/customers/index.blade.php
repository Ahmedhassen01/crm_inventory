<x-layouts.app title="Customers">
    <x-slot:header>
        <x-ui.page-header
            title="Customers"
            description="Search, segment and follow up every customer relationship."
        >
            @can('create', App\Models\Customer::class)
                <x-slot:actions>
                    <x-ui.button href="{{ route('customers.create') }}">
                        <x-icon name="plus" class="h-4 w-4" />
                        Add customer
                    </x-ui.button>
                </x-slot:actions>
            @endcan
        </x-ui.page-header>
    </x-slot:header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-ui.stat-card label="Customers" value="{{ number_format($totalCustomers) }}" hint="Visible to you" icon="users" tone="brand" />
        <x-ui.stat-card label="Inactive" value="{{ number_format($inactiveCustomers) }}" hint="No purchase in 90+ days" icon="warning" tone="amber" />
        <x-ui.stat-card label="Portal accounts" value="{{ number_format($portalCustomers) }}" hint="Linked self-service logins" icon="user" tone="sky" />
    </div>

    <x-ui.card>
        <form method="GET" action="{{ route('customers.index') }}" class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="relative lg:col-span-2">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <x-icon name="search" class="h-5 w-5" />
                </span>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search name, email or phone"
                    class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-brand-500"
                >
            </div>

            <select name="status" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Any engagement</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
            </select>

            <div class="flex gap-3">
                <select name="assignment" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Any assignment</option>
                    <option value="assigned" @selected($assignment === 'assigned')>Assigned</option>
                    <option value="unassigned" @selected($assignment === 'unassigned')>Unassigned</option>
                </select>
                <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
            </div>
        </form>

        @if ($customers->isEmpty())
            <x-ui.empty-state icon="users" title="No customers found" description="Add a customer or adjust the filters.">
                @can('create', App\Models\Customer::class)
                    <x-slot:action>
                        <x-ui.button href="{{ route('customers.create') }}" size="sm">Add customer</x-ui.button>
                    </x-slot:action>
                @endcan
            </x-ui.empty-state>
        @else
            <div class="-mx-5 overflow-x-auto sm:-mx-6">
                <table class="min-w-full text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-5 py-3 sm:px-6">Customer</th>
                            <th class="px-5 py-3">Assigned to</th>
                            <th class="px-5 py-3 text-right">Sales</th>
                            <th class="px-5 py-3">Last purchase</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right sm:px-6">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($customers as $customer)
                            <tr class="table-row">
                                <td class="px-5 py-3 sm:px-6">
                                    <div class="flex items-center gap-3">
                                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-slate-900 text-xs font-bold text-white">
                                            {{ str($customer->name)->substr(0, 1)->upper() }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-slate-900">{{ $customer->name }}</p>
                                            <p class="truncate text-xs text-slate-500">{{ $customer->email }}</p>
                                        </div>
                                        @if ($customer->user_id)
                                            <x-ui.badge tone="sky">Portal</x-ui.badge>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-slate-500">{{ $customer->assignedEmployee?->name ?? 'Unassigned' }}</td>
                                <td class="px-5 py-3 text-right font-medium text-slate-900">{{ number_format($customer->sales_count) }}</td>
                                <td class="px-5 py-3 text-slate-500">
                                    {{ $customer->last_purchase_at?->format('M j, Y') ?? 'Never' }}
                                </td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :tone="$customer->isInactive() ? 'amber' : 'emerald'">
                                        {{ $customer->isInactive() ? 'Follow up' : 'Active' }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-3 text-right sm:px-6">
                                    <div class="inline-flex items-center gap-2">
                                        <x-ui.button href="{{ route('customers.show', $customer) }}" size="sm" variant="secondary">View</x-ui.button>
                                        @can('update', $customer)
                                            <x-ui.button href="{{ route('customers.edit', $customer) }}" size="sm" variant="ghost">Edit</x-ui.button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5">{{ $customers->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>

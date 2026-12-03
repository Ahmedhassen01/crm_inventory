<x-layouts.app title="Purchase orders">
    <x-slot:header>
        <x-ui.page-header
            title="Purchase orders"
            description="Draft, order and receive stock from suppliers."
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('purchase-orders.create') }}">
                    <x-icon name="plus" class="h-4 w-4" />
                    New purchase order
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat-card label="Orders in view" value="{{ number_format($totalCount) }}" hint="Matching current filters" icon="cart" tone="brand" />
        <x-ui.stat-card label="Drafts" value="{{ number_format($draftCount) }}" hint="Not yet ordered" icon="info" tone="amber" />
        <x-ui.stat-card label="Ordered" value="{{ number_format($orderedCount) }}" hint="Awaiting delivery" icon="trending" tone="sky" />
        <x-ui.stat-card label="Outstanding value" value="${{ number_format($outstandingValue, 2) }}" hint="Draft + ordered" icon="money" tone="rose" />
    </div>

    <x-ui.card>
        <form method="GET" action="{{ route('purchase-orders.index') }}" class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="relative lg:col-span-2">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <x-icon name="search" class="h-5 w-5" />
                </span>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search reference or supplier"
                    class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-brand-500"
                >
            </div>

            <select name="status" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Any status</option>
                <option value="draft" @selected($status === 'draft')>Draft</option>
                <option value="ordered" @selected($status === 'ordered')>Ordered</option>
                <option value="received" @selected($status === 'received')>Received</option>
                <option value="cancelled" @selected($status === 'cancelled')>Cancelled</option>
            </select>

            <div class="flex gap-2">
                <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
                <x-ui.button href="{{ route('purchase-orders.index') }}" variant="ghost">Reset</x-ui.button>
            </div>
        </form>

        @if ($orders->isEmpty())
            <x-ui.empty-state icon="cart" title="No purchase orders found" description="Create a purchase order or adjust the filters.">
                <x-slot:action>
                    <x-ui.button href="{{ route('purchase-orders.create') }}" size="sm">New purchase order</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <div class="-mx-5 overflow-x-auto sm:-mx-6">
                <table class="min-w-full text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-5 py-3 sm:px-6">Reference</th>
                            <th class="px-5 py-3">Supplier</th>
                            <th class="px-5 py-3">Branch</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Lines</th>
                            <th class="px-5 py-3 text-right">Total</th>
                            <th class="px-5 py-3 text-right sm:px-6">Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr class="table-row">
                                <td class="px-5 py-3 sm:px-6">
                                    <a href="{{ route('purchase-orders.show', $order) }}" class="font-semibold text-brand-700 hover:underline">{{ $order->reference }}</a>
                                </td>
                                <td class="px-5 py-3 text-slate-500">{{ $order->supplier?->name ?? 'Internal' }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ $order->branch?->name ?? '—' }}</td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :tone="$order->statusTone()">{{ $order->statusLabel() }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-3 text-right text-slate-700">{{ number_format($order->items_count) }}</td>
                                <td class="px-5 py-3 text-right font-semibold text-slate-900">${{ number_format((float) $order->total_amount, 2) }}</td>
                                <td class="px-5 py-3 text-right text-slate-500 sm:px-6">{{ $order->created_at->format('M j, Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5">{{ $orders->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>

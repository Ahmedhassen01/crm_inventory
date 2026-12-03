<x-layouts.app title="Stock transfers">
    <x-slot:header>
        <x-ui.page-header
            title="Stock transfers"
            description="Move inventory between branches with a recorded request and completion step."
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('stock-transfers.create') }}">
                    <x-icon name="plus" class="h-4 w-4" />
                    New transfer
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-ui.stat-card label="Pending" value="{{ number_format($pendingCount) }}" hint="Awaiting completion" icon="warning" tone="amber" />
        <x-ui.stat-card label="Completed" value="{{ number_format($completedCount) }}" hint="Stock moved" icon="check" tone="emerald" />
        <x-ui.stat-card label="Transfers in view" value="{{ number_format($transfers->total()) }}" hint="Matching current filters" icon="chart" tone="brand" />
    </div>

    <x-ui.card>
        <form method="GET" action="{{ route('stock-transfers.index') }}" class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="relative lg:col-span-2">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <x-icon name="search" class="h-5 w-5" />
                </span>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search product or SKU"
                    class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-brand-500"
                >
            </div>

            <select name="status" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Any status</option>
                <option value="pending" @selected($status === 'pending')>Pending</option>
                <option value="completed" @selected($status === 'completed')>Completed</option>
                <option value="cancelled" @selected($status === 'cancelled')>Cancelled</option>
            </select>

            <div class="flex gap-2">
                <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
                <x-ui.button href="{{ route('stock-transfers.index') }}" variant="ghost">Reset</x-ui.button>
            </div>
        </form>

        @if ($transfers->isEmpty())
            <x-ui.empty-state icon="chart" title="No stock transfers found" description="Create a transfer or adjust the filters.">
                <x-slot:action>
                    <x-ui.button href="{{ route('stock-transfers.create') }}" size="sm">New transfer</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <div class="-mx-5 overflow-x-auto sm:-mx-6">
                <table class="min-w-full text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-5 py-3 sm:px-6">Product</th>
                            <th class="px-5 py-3">From</th>
                            <th class="px-5 py-3">To</th>
                            <th class="px-5 py-3 text-right">Quantity</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right sm:px-6">Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transfers as $transfer)
                            <tr class="table-row">
                                <td class="px-5 py-3 sm:px-6">
                                    <a href="{{ route('stock-transfers.show', $transfer) }}" class="font-semibold text-brand-700 hover:underline">{{ $transfer->product?->name ?? 'Deleted product' }}</a>
                                    <p class="text-xs text-slate-500">{{ $transfer->product?->sku }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-500">{{ $transfer->fromBranch?->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ $transfer->toBranch?->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-right text-slate-700">{{ number_format($transfer->quantity) }}</td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :tone="$transfer->statusTone()">{{ $transfer->statusLabel() }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-3 text-right text-slate-500 sm:px-6">{{ $transfer->created_at->format('M j, Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5">{{ $transfers->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>

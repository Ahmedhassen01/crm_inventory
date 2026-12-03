<x-layouts.app title="Sales & invoices">
    <x-slot:header>
        <x-ui.page-header
            title="Sales & invoices"
            description="Review transactions, payment methods and refunds."
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('staff.dashboard') }}#new-sale">
                    <x-icon name="plus" class="h-4 w-4" />
                    New sale
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-ui.stat-card label="Net revenue" value="${{ number_format($revenue, 2) }}" hint="Completed sales" icon="money" tone="brand" />
        <x-ui.stat-card label="Outstanding" value="${{ number_format($outstanding, 2) }}" hint="Unpaid balances" icon="warning" tone="amber" />
        <x-ui.stat-card label="Transactions" value="{{ number_format($salesCount) }}" hint="All records in view" icon="cart" tone="emerald" />
        <x-ui.stat-card label="Average sale" value="${{ number_format($averageSale, 2) }}" hint="Completed sales" icon="trending" tone="sky" />
        <x-ui.stat-card label="Refunded" value="{{ number_format($refundedCount) }}" hint="Full refunds issued" icon="warning" tone="rose" />
    </div>

    <x-ui.card>
        <form method="GET" action="{{ route('sales.index') }}" class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="relative lg:col-span-2">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <x-icon name="search" class="h-5 w-5" />
                </span>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Invoice, customer name or email"
                    class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-brand-500"
                >
            </div>

            <select name="status" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Any status</option>
                <option value="completed" @selected($status === 'completed')>Completed</option>
                <option value="refunded" @selected($status === 'refunded')>Refunded</option>
            </select>

            <select name="payment_method" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Any payment</option>
                <option value="cash" @selected($method === 'cash')>Cash</option>
                <option value="card" @selected($method === 'card')>Card</option>
                <option value="bank" @selected($method === 'bank')>Bank transfer</option>
                <option value="mobile" @selected($method === 'mobile')>Mobile money</option>
            </select>

            @if (auth()->user()->isAdmin())
                <select name="branch" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">All branches</option>
                    @foreach ($branches as $option)
                        <option value="{{ $option->id }}" @selected((int) $branchId === $option->id)>{{ $option->name }}</option>
                    @endforeach
                </select>
            @endif

            <div class="flex gap-2 lg:col-span-2">
                <input type="date" name="from" value="{{ $from }}" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <input type="date" name="to" value="{{ $to }}" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>

            <div class="flex gap-2">
                <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
                <x-ui.button href="{{ route('sales.index') }}" variant="ghost">Reset</x-ui.button>
            </div>
        </form>

        @if ($sales->isEmpty())
            <x-ui.empty-state icon="cart" title="No sales found" description="Record a sale or adjust the filters." />
        @else
            <div class="-mx-5 overflow-x-auto sm:-mx-6">
                <table class="min-w-full text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-5 py-3 sm:px-6">Invoice</th>
                            <th class="px-5 py-3">Date</th>
                            <th class="px-5 py-3">Customer</th>
                            <th class="px-5 py-3">Seller</th>
                            <th class="px-5 py-3">Payment</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right sm:px-6">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sales as $sale)
                            <tr class="table-row">
                                <td class="px-5 py-3 sm:px-6">
                                    <a href="{{ route('sales.show', $sale) }}" class="font-semibold text-brand-700 hover:underline">
                                        {{ $sale->invoice_number }}
                                    </a>
                                    <p class="text-xs text-slate-500">{{ $sale->items_count }} item line(s)</p>
                                </td>
                                <td class="px-5 py-3 text-slate-500">{{ $sale->created_at->format('M j, Y') }}</td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-900">{{ $sale->customer?->name ?? '—' }}</p>
                                    <p class="text-xs text-slate-500">{{ $sale->customer?->email }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-500">{{ $sale->seller?->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-slate-500">
                                    {{ $sale->payment_method_label }}
                                    <div class="mt-1">
                                        <x-ui.badge :tone="$sale->paymentStatusTone()">{{ $sale->payment_status_label }}</x-ui.badge>
                                    </div>
                                    @if ($sale->balance_due > 0)
                                        <p class="mt-1 text-xs font-medium text-amber-600">${{ number_format($sale->balance_due, 2) }} due</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :tone="$sale->isRefunded() ? 'rose' : 'emerald'">
                                        {{ $sale->isRefunded() ? 'Refunded' : 'Completed' }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-3 text-right font-semibold text-slate-900 sm:px-6">
                                    ${{ number_format((float) $sale->total_amount, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5">{{ $sales->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>

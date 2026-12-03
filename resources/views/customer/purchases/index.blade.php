<x-layouts.app title="Purchase history">
    <x-slot:header>
        <x-ui.page-header
            title="Purchase history"
            description="Every invoice linked to your customer account."
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('customer.tickets.index') }}" variant="secondary">
                    <x-icon name="ticket" class="h-4 w-4" />
                    Support tickets
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-ui.stat-card label="Total spent" value="${{ number_format($totalSpent, 2) }}" hint="Completed purchases" icon="money" tone="brand" />
        <x-ui.stat-card label="Purchases" value="{{ number_format($purchaseCount) }}" hint="All invoices" icon="cart" tone="emerald" />
        <x-ui.stat-card label="Refunded" value="{{ number_format($refundedCount) }}" hint="Invoices refunded" icon="warning" tone="amber" />
    </div>

    <x-ui.card title="All purchases" description="Open an invoice to view or print it.">
        @if ($sales->isEmpty())
            <x-ui.empty-state icon="cart" title="No purchases yet" description="Your receipts will appear here after your first purchase." />
        @else
            <div class="-mx-5 overflow-x-auto sm:-mx-6">
                <table class="min-w-full text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-5 py-3 sm:px-6">Invoice</th>
                            <th class="px-5 py-3">Date</th>
                            <th class="px-5 py-3">Branch</th>
                            <th class="px-5 py-3">Items</th>
                            <th class="px-5 py-3">Payment</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right sm:px-6">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sales as $sale)
                            <tr class="table-row">
                                <td class="px-5 py-3 sm:px-6">
                                    <a href="{{ route('customer.purchases.show', $sale) }}" class="font-semibold text-brand-700 hover:underline">
                                        {{ $sale->invoice_number }}
                                    </a>
                                </td>
                                <td class="px-5 py-3 text-slate-500">{{ $sale->created_at->format('M j, Y') }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ $sale->branch?->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ $sale->items_count }} line(s)</td>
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

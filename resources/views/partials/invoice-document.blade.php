@php
    $company = \App\Models\Setting::companyName();
    $subtotal = $sale->items->sum(fn ($item) => (float) $item->subtotal);
    $units = $sale->items->sum('quantity');
@endphp

<div class="rounded-xl border border-slate-200 bg-white shadow-card">
    <div class="flex flex-col gap-6 border-b border-slate-100 p-6 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex items-center gap-3">
            <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-brand-600 text-white">
                <x-icon name="sparkles" class="h-6 w-6" />
            </span>
            <div>
                <p class="text-lg font-bold text-slate-900">{{ $company }}</p>
                <p class="text-xs text-slate-500">Sales, inventory & customer care</p>
                <p class="text-xs text-slate-500">{{ $sale->branch?->name }}{{ $sale->branch?->address ? ' · '.$sale->branch->address : '' }}</p>
            </div>
        </div>

        <div class="text-left sm:text-right">
            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">Invoice</p>
            <p class="text-xl font-bold text-slate-900">{{ $sale->invoice_number }}</p>
            <p class="mt-1 text-xs text-slate-500">Issued {{ $sale->created_at->format('F j, Y') }}</p>
            <div class="mt-2 flex sm:justify-end">
                <x-ui.badge :tone="$sale->paymentStatusTone()">
                    {{ $sale->payment_status_label }}
                </x-ui.badge>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 border-b border-slate-100 p-6 sm:grid-cols-2">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">Billed to</p>
            <p class="mt-2 text-sm font-semibold text-slate-900">{{ $sale->customer?->name ?? 'Walk-in customer' }}</p>
            <p class="text-sm text-slate-500">{{ $sale->customer?->email }}</p>
            @if ($sale->customer?->phone)
                <p class="text-sm text-slate-500">{{ $sale->customer->phone }}</p>
            @endif
            @if ($sale->customer?->address || $sale->customer?->city)
                <p class="text-sm text-slate-500">
                    {{ $sale->customer->address }}{{ $sale->customer->city ? ', '.$sale->customer->city : '' }}
                </p>
            @endif
        </div>

        <div class="sm:text-right">
            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">Payment</p>
            <p class="mt-2 text-sm font-semibold text-slate-900">{{ $sale->payment_method_label }}</p>
            @if ($sale->payment_reference)
                <p class="text-sm text-slate-500">Ref: {{ $sale->payment_reference }}</p>
            @endif
            <p class="text-sm text-slate-500">Sold by {{ $sale->seller?->name ?? '—' }}</p>
            <p class="text-sm text-slate-500">{{ number_format($units) }} unit(s)</p>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="table-head">
                <tr>
                    <th class="px-6 py-3">Item</th>
                    <th class="px-6 py-3 text-right">Qty</th>
                    <th class="px-6 py-3 text-right">Unit price</th>
                    <th class="px-6 py-3 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sale->items as $item)
                    <tr class="table-row">
                        <td class="px-6 py-3">
                            <p class="font-semibold text-slate-900">{{ $item->product?->name ?? 'Deleted product' }}</p>
                            <p class="text-xs text-slate-500">{{ $item->product?->sku }}</p>
                        </td>
                        <td class="px-6 py-3 text-right text-slate-700">{{ $item->quantity }}</td>
                        <td class="px-6 py-3 text-right text-slate-700">${{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="px-6 py-3 text-right font-semibold text-slate-900">${{ number_format((float) $item->subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex justify-end border-t border-slate-100 p-6">
        <dl class="w-full space-y-2 sm:max-w-xs">
            <div class="flex items-center justify-between text-sm">
                <dt class="text-slate-500">Subtotal</dt>
                <dd class="font-medium text-slate-900">${{ number_format($subtotal, 2) }}</dd>
            </div>
            <div class="flex items-center justify-between text-sm">
                <dt class="text-slate-500">Tax</dt>
                <dd class="font-medium text-slate-900">$0.00</dd>
            </div>
            <div class="flex items-center justify-between text-sm">
                <dt class="text-slate-500">Amount paid</dt>
                <dd class="font-medium text-emerald-600">${{ number_format((float) $sale->amount_paid, 2) }}</dd>
            </div>
            @if ($sale->balance_due > 0)
                <div class="flex items-center justify-between text-sm text-amber-600">
                    <dt>Balance due</dt>
                    <dd class="font-semibold">${{ number_format($sale->balance_due, 2) }}</dd>
                </div>
            @endif
            @if ($sale->isRefunded())
                <div class="flex items-center justify-between text-sm text-rose-600">
                    <dt>Refunded</dt>
                    <dd class="font-semibold">−${{ number_format((float) $sale->refund_amount, 2) }}</dd>
                </div>
            @endif
            <div class="flex items-center justify-between border-t border-slate-200 pt-2 text-base">
                <dt class="font-semibold text-slate-900">Invoice total</dt>
                <dd class="font-bold text-slate-900">${{ number_format((float) $sale->total_amount, 2) }}</dd>
            </div>
        </dl>
    </div>

    @if ($sale->notes)
        <div class="border-t border-slate-100 px-6 py-4">
            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">Notes</p>
            <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $sale->notes }}</p>
        </div>
    @endif

    <div class="border-t border-slate-100 px-6 py-4 text-center text-xs text-slate-400">
        {{ \App\Models\Setting::invoiceFooter() }}
    </div>
</div>

<x-layouts.app title="{{ $sale->invoice_number }}">
    <x-slot:header>
        <x-ui.page-header
            title="{{ $sale->invoice_number }}"
            description="{{ $sale->customer?->name }} · {{ $sale->created_at->format('F j, Y') }} · {{ $sale->branch?->name }}"
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('sales.index') }}" variant="ghost">Back to sales</x-ui.button>
                <x-ui.button type="button" variant="secondary" onclick="window.print()">
                    <x-icon name="download" class="h-4 w-4" />
                    Print / save PDF
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    @if ($sale->isRefunded())
        <x-ui.alert tone="warning">
            This sale was fully refunded on {{ $sale->refunded_at?->format('F j, Y') }}. Stock has been restored.
        </x-ui.alert>
    @endif

    <div class="no-print">
        <x-ui.alert tone="info">
            Use “Print / save PDF” to produce a customer-ready document. The sidebar and controls are hidden in print.
        </x-ui.alert>
    </div>

    @include('partials.invoice-document', ['sale' => $sale])

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-ui.card title="Payment history" description="Every manual payment recorded against this invoice.">
            @if ($sale->payments->isEmpty())
                <x-ui.empty-state icon="money" title="No payments recorded" description="Record the first payment below." />
            @else
                <div class="-mx-5 overflow-x-auto sm:-mx-6">
                    <table class="min-w-full text-sm">
                        <thead class="table-head">
                            <tr>
                                <th class="px-5 py-3 sm:px-6">Date</th>
                                <th class="px-5 py-3">Method</th>
                                <th class="px-5 py-3">Received by</th>
                                <th class="px-5 py-3 text-right sm:px-6">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sale->payments as $payment)
                                <tr class="table-row">
                                    <td class="px-5 py-3 text-slate-500">{{ $payment->paid_at?->format('M j, Y g:i A') ?? $payment->created_at->format('M j, Y') }}</td>
                                    <td class="px-5 py-3">
                                        <p class="font-medium text-slate-900">{{ $payment->method_label }}</p>
                                        @if ($payment->reference)
                                            <p class="text-xs text-slate-500">Ref: {{ $payment->reference }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-slate-500">{{ $payment->receiver?->name ?? '—' }}</td>
                                    <td class="px-5 py-3 text-right font-semibold text-slate-900 sm:px-6">${{ number_format((float) $payment->amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card title="Balance" description="Invoice total, amount paid and outstanding balance.">
            <dl class="space-y-3 text-sm">
                <div class="flex items-center justify-between">
                    <dt class="text-slate-500">Invoice total</dt>
                    <dd class="font-semibold text-slate-900">${{ number_format((float) $sale->total_amount, 2) }}</dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-slate-500">Amount paid</dt>
                    <dd class="font-semibold text-emerald-600">${{ number_format((float) $sale->amount_paid, 2) }}</dd>
                </div>
                <div class="flex items-center justify-between border-t border-slate-200 pt-3">
                    <dt class="font-semibold text-slate-900">Balance due</dt>
                    <dd class="text-lg font-bold {{ $sale->balance_due > 0 ? 'text-amber-600' : 'text-emerald-600' }}">${{ number_format($sale->balance_due, 2) }}</dd>
                </div>
                <div class="pt-1">
                    <x-ui.badge :tone="$sale->paymentStatusTone()">{{ $sale->payment_status_label }}</x-ui.badge>
                </div>
            </dl>
        </x-ui.card>
    </div>

    @if ($canRecordPayment && $sale->balance_due > 0 && ! $sale->isRefunded())
        <x-ui.card title="Record a payment" description="Capture a cash, card, bank or mobile payment against the outstanding balance." class="no-print">
            <form method="POST" action="{{ route('sales.payments.store', $sale) }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @csrf
                <x-ui.input name="amount" label="Amount" type="number" step="0.01" min="0.01" max="{{ $sale->balance_due }}" :value="$sale->balance_due" required />
                <x-ui.select name="method" label="Payment method" selected="cash" required>
                    <option value="cash" @selected(old('method', 'cash') === 'cash')>Cash</option>
                    <option value="card" @selected(old('method') === 'card')>Card</option>
                    <option value="bank" @selected(old('method') === 'bank')>Bank transfer</option>
                    <option value="mobile" @selected(old('method') === 'mobile')>Mobile money</option>
                </x-ui.select>
                <x-ui.input name="reference" label="Reference" placeholder="Optional transaction / receipt number" />
                <x-ui.input name="notes" label="Notes" placeholder="Optional note" />
                <div class="sm:col-span-2">
                    <x-ui.button type="submit" variant="success">
                        <x-icon name="money" class="h-4 w-4" />
                        Record payment
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    @endif

    @if ($canRefund && ! $sale->isRefunded())
        <x-ui.card title="Refund this sale" description="A full refund restores stock to the branch and marks the invoice refunded." class="no-print">
            <form
                method="POST"
                action="{{ route('sales.refund', $sale) }}"
                class="flex flex-col gap-3 sm:flex-row sm:items-end"
                @click="if (! confirm('Refund {{ $sale->invoice_number }} for ${{ number_format((float) $sale->total_amount, 2) }}?')) $event.preventDefault()"
            >
                @csrf
                <div class="flex-1">
                    <x-ui.input name="refund_reason" label="Reason (optional)" placeholder="Damaged item, customer request…" />
                </div>
                <x-ui.button type="submit" variant="danger">
                    Refund ${{ number_format((float) $sale->total_amount, 2) }}
                </x-ui.button>
            </form>
        </x-ui.card>
    @endif
</x-layouts.app>

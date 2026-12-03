<x-layouts.app title="{{ $order->reference }}">
    <x-slot:header>
        <x-ui.page-header
            title="{{ $order->reference }}"
            description="{{ $order->supplier?->name ?? 'Internal order' }} · {{ $order->branch?->name }} · created {{ $order->created_at->format('M j, Y') }}"
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('purchase-orders.index') }}" variant="ghost">Back to orders</x-ui.button>
                <x-ui.badge :tone="$order->statusTone()">{{ $order->statusLabel() }}</x-ui.badge>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    @if ($order->isReceived())
        <x-ui.alert tone="success">
            This order was received on {{ $order->received_at?->format('F j, Y g:i A') }}. Stock has been added to {{ $order->branch?->name }}.
        </x-ui.alert>
    @elseif ($order->isCancelled())
        <x-ui.alert tone="warning">
            This purchase order was cancelled and cannot be received.
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-ui.card title="Order lines" description="{{ $order->items->count() }} line(s)">
                <div class="-mx-5 overflow-x-auto sm:-mx-6">
                    <table class="min-w-full text-sm">
                        <thead class="table-head">
                            <tr>
                                <th class="px-5 py-3 sm:px-6">Product</th>
                                <th class="px-5 py-3 text-right">Quantity</th>
                                <th class="px-5 py-3 text-right">Unit cost</th>
                                <th class="px-5 py-3 text-right sm:px-6">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr class="table-row">
                                    <td class="px-5 py-3 sm:px-6">
                                        <p class="font-semibold text-slate-900">{{ $item->product?->name ?? 'Deleted product' }}</p>
                                        <p class="text-xs text-slate-500">{{ $item->product?->sku }}</p>
                                    </td>
                                    <td class="px-5 py-3 text-right text-slate-700">{{ number_format($item->quantity) }}</td>
                                    <td class="px-5 py-3 text-right text-slate-700">${{ number_format((float) $item->unit_cost, 2) }}</td>
                                    <td class="px-5 py-3 text-right font-semibold text-slate-900 sm:px-6">${{ number_format((float) $item->subtotal, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex justify-end border-t border-slate-100 pt-4">
                    <dl class="w-full max-w-xs space-y-2 text-sm">
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-500">Lines</dt>
                            <dd class="font-medium text-slate-900">{{ number_format($order->items->count()) }}</dd>
                        </div>
                        <div class="flex items-center justify-between border-t border-slate-200 pt-2 text-base">
                            <dt class="font-semibold text-slate-900">Order total</dt>
                            <dd class="font-bold text-slate-900">${{ number_format((float) $order->total_amount, 2) }}</dd>
                        </div>
                    </dl>
                </div>
            </x-ui.card>

            @if ($order->notes)
                <x-ui.card title="Notes">
                    <p class="whitespace-pre-line text-sm text-slate-600">{{ $order->notes }}</p>
                </x-ui.card>
            @endif

            @if ($canEdit || $canOrder || $canReceive || $canCancel)
                <x-ui.card title="Actions" description="Move this order through its lifecycle." class="no-print">
                    <div class="flex flex-wrap gap-3">
                        @if ($canEdit)
                            <x-ui.button href="{{ route('purchase-orders.edit', $order) }}" variant="secondary">
                                <x-icon name="check" class="h-4 w-4" />
                                Edit draft
                            </x-ui.button>
                        @endif

                        @if ($canOrder)
                            <form method="POST" action="{{ route('purchase-orders.order', $order) }}" @click="if (! confirm('Mark {{ $order->reference }} as ordered?')) $event.preventDefault()">
                                @csrf
                                <x-ui.button type="submit" variant="secondary">
                                    <x-icon name="cart" class="h-4 w-4" />
                                    Mark as ordered
                                </x-ui.button>
                            </form>
                        @endif

                        @if ($canReceive)
                            <form method="POST" action="{{ route('purchase-orders.receive', $order) }}" @click="if (! confirm('Receive {{ $order->reference }} into stock? This cannot be undone.')) $event.preventDefault()">
                                @csrf
                                <x-ui.button type="submit" variant="success">
                                    <x-icon name="check" class="h-4 w-4" />
                                    Receive stock
                                </x-ui.button>
                            </form>
                        @endif

                        @if ($canCancel)
                            <form method="POST" action="{{ route('purchase-orders.cancel', $order) }}" @click="if (! confirm('Cancel {{ $order->reference }}?')) $event.preventDefault()">
                                @csrf
                                <x-ui.button type="submit" variant="danger">
                                    <x-icon name="close" class="h-4 w-4" />
                                    Cancel order
                                </x-ui.button>
                            </form>
                        @endif
                    </div>
                </x-ui.card>
            @endif
        </div>

        <div class="space-y-6">
            <x-ui.card title="Supplier">
                @if ($order->supplier)
                    <p class="text-sm font-semibold text-slate-900">{{ $order->supplier->name }}</p>
                    <p class="text-sm text-slate-500">{{ $order->supplier->contact_name ?? 'No contact person' }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $order->supplier->email ?? 'No email' }}</p>
                    <p class="text-sm text-slate-500">{{ $order->supplier->phone ?? 'No phone' }}</p>
                @else
                    <p class="text-sm text-slate-500">No supplier linked to this order.</p>
                @endif
            </x-ui.card>

            <x-ui.card title="Order details">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Branch</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $order->branch?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Created by</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $order->creator?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Created</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $order->created_at->format('M j, Y g:i A') }}</dd>
                    </div>
                    @if ($order->ordered_at)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ordered</dt>
                            <dd class="mt-0.5 text-slate-700">{{ $order->ordered_at->format('M j, Y g:i A') }}</dd>
                        </div>
                    @endif
                    @if ($order->received_at)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Received</dt>
                            <dd class="mt-0.5 text-slate-700">{{ $order->received_at->format('M j, Y g:i A') }}</dd>
                        </div>
                    @endif
                </dl>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>

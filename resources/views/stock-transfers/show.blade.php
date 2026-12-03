<x-layouts.app title="Transfer #{{ $transfer->id }}">
    <x-slot:header>
        <x-ui.page-header
            title="Transfer #{{ $transfer->id }}"
            description="{{ $transfer->product?->name }} · {{ $transfer->fromBranch?->name }} → {{ $transfer->toBranch?->name }}"
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('stock-transfers.index') }}" variant="ghost">Back to transfers</x-ui.button>
                <x-ui.badge :tone="$transfer->statusTone()">{{ $transfer->statusLabel() }}</x-ui.badge>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    @if ($transfer->status === \App\Models\StockTransfer::STATUS_COMPLETED)
        <x-ui.alert tone="success">
            This transfer was completed on {{ $transfer->completed_at?->format('F j, Y g:i A') }}. Stock has moved to {{ $transfer->toBranch?->name }}.
        </x-ui.alert>
    @elseif ($transfer->status === \App\Models\StockTransfer::STATUS_CANCELLED)
        <x-ui.alert tone="warning">
            This transfer was cancelled. No stock was moved.
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-ui.card title="Transfer details">
                <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Product</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $transfer->product?->name ?? 'Deleted product' }}</dd>
                        <dd class="text-xs text-slate-500">{{ $transfer->product?->sku }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Quantity</dt>
                        <dd class="mt-1 text-lg font-bold text-slate-900">{{ number_format($transfer->quantity) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">From branch</dt>
                        <dd class="mt-1 text-sm text-slate-700">{{ $transfer->fromBranch?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">To branch</dt>
                        <dd class="mt-1 text-sm text-slate-700">{{ $transfer->toBranch?->name ?? '—' }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            @if ($transfer->notes)
                <x-ui.card title="Notes">
                    <p class="whitespace-pre-line text-sm text-slate-600">{{ $transfer->notes }}</p>
                </x-ui.card>
            @endif

            @if ($canComplete || $canCancel)
                <x-ui.card title="Actions" description="Complete the transfer to move stock, or cancel it." class="no-print">
                    <div class="flex flex-wrap gap-3">
                        @if ($canComplete)
                            <form method="POST" action="{{ route('stock-transfers.complete', $transfer) }}" @click="if (! confirm('Complete this transfer and move {{ $transfer->quantity }} unit(s) of {{ $transfer->product?->name }}?')) $event.preventDefault()">
                                @csrf
                                <x-ui.button type="submit" variant="success">
                                    <x-icon name="check" class="h-4 w-4" />
                                    Complete transfer
                                </x-ui.button>
                            </form>
                        @endif

                        @if ($canCancel)
                            <form method="POST" action="{{ route('stock-transfers.cancel', $transfer) }}" @click="if (! confirm('Cancel this transfer?')) $event.preventDefault()">
                                @csrf
                                <x-ui.button type="submit" variant="danger">
                                    <x-icon name="close" class="h-4 w-4" />
                                    Cancel transfer
                                </x-ui.button>
                            </form>
                        @endif
                    </div>
                </x-ui.card>
            @endif
        </div>

        <div class="space-y-6">
            <x-ui.card title="Timeline">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Created</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $transfer->created_at->format('M j, Y g:i A') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Created by</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $transfer->creator?->name ?? '—' }}</dd>
                    </div>
                    @if ($transfer->completed_at)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Completed</dt>
                            <dd class="mt-0.5 text-slate-700">{{ $transfer->completed_at->format('M j, Y g:i A') }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</dt>
                        <dd class="mt-1"><x-ui.badge :tone="$transfer->statusTone()">{{ $transfer->statusLabel() }}</x-ui.badge></dd>
                    </div>
                </dl>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>

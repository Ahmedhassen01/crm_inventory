<x-layouts.app title="{{ $sale->invoice_number }}">
    <x-slot:header>
        <x-ui.page-header
            title="{{ $sale->invoice_number }}"
            description="{{ $sale->created_at->format('F j, Y') }} · {{ $sale->branch?->name }}"
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('customer.purchases.index') }}" variant="ghost">Back to purchases</x-ui.button>
                <x-ui.button type="button" variant="secondary" onclick="window.print()">
                    <x-icon name="download" class="h-4 w-4" />
                    Print / save PDF
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    @if ($sale->isRefunded())
        <x-ui.alert tone="warning">
            This purchase was refunded on {{ $sale->refunded_at?->format('F j, Y') }}. Contact support if you have questions.
        </x-ui.alert>
    @elseif ($sale->balance_due > 0)
        <x-ui.alert tone="warning">
            A balance of ${{ number_format($sale->balance_due, 2) }} is still due on this invoice. Contact the branch to arrange payment.
        </x-ui.alert>
    @endif

    @include('partials.invoice-document', ['sale' => $sale])

    <div class="no-print">
        <x-ui.card title="Need help with this order?" description="Open a support ticket and our team will follow up.">
            <x-ui.button href="{{ route('customer.tickets.create') }}" variant="secondary">
                <x-icon name="ticket" class="h-4 w-4" />
                Contact support
            </x-ui.button>
        </x-ui.card>
    </div>
</x-layouts.app>

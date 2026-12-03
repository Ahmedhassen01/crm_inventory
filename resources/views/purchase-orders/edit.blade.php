<x-layouts.app title="Edit {{ $order->reference }}">
    <x-slot:header>
        <x-ui.page-header
            title="Edit {{ $order->reference }}"
            description="Update the draft order before it is ordered or received."
        />
    </x-slot:header>

    <x-ui.card>
        <form method="POST" action="{{ route('purchase-orders.update', $order) }}">
            @csrf
            @method('PUT')
            @include('purchase-orders._form', ['submitLabel' => 'Save changes'])
        </form>
    </x-ui.card>
</x-layouts.app>

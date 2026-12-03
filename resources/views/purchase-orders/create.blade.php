<x-layouts.app title="New purchase order">
    <x-slot:header>
        <x-ui.page-header
            title="New purchase order"
            description="Draft a replenishment order. Receiving it later adds stock to the destination branch."
        />
    </x-slot:header>

    <x-ui.card>
        <form method="POST" action="{{ route('purchase-orders.store') }}">
            @csrf
            @include('purchase-orders._form', ['submitLabel' => 'Create purchase order'])
        </form>
    </x-ui.card>
</x-layouts.app>

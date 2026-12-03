<x-layouts.app title="Edit {{ $supplier->name }}">
    <x-slot:header>
        <x-ui.page-header
            title="Edit {{ $supplier->name }}"
            description="Update supplier contact details and availability."
        />
    </x-slot:header>

    <x-ui.card>
        <form method="POST" action="{{ route('suppliers.update', $supplier) }}">
            @csrf
            @method('PUT')
            @include('suppliers._form', ['submitLabel' => 'Save changes'])
        </form>
    </x-ui.card>
</x-layouts.app>

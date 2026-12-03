<x-layouts.app title="Add product">
    <x-slot:header>
        <x-ui.page-header
            title="Add product"
            description="Create a new catalog item. Inventory is managed per branch."
        />
    </x-slot:header>

    <x-ui.card>
        <form method="POST" action="{{ route('products.store') }}">
            @csrf
            @include('products._form', ['submitLabel' => 'Create product'])
        </form>
    </x-ui.card>
</x-layouts.app>

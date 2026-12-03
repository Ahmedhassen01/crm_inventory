<x-layouts.app title="Edit product">
    <x-slot:header>
        <x-ui.page-header
            title="Edit product"
            description="{{ $product->name }} · {{ $product->sku }}"
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('products.index') }}" variant="secondary">Back to products</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <x-ui.card>
        <form method="POST" action="{{ route('products.update', $product) }}">
            @csrf
            @method('PUT')
            @include('products._form', ['submitLabel' => 'Update product'])
        </form>
    </x-ui.card>
</x-layouts.app>

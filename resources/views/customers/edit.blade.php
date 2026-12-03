<x-layouts.app title="Edit customer">
    <x-slot:header>
        <x-ui.page-header
            title="Edit customer"
            description="{{ $customer->name }} · {{ $customer->email }}"
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('customers.show', $customer) }}" variant="secondary">Back to customer</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <x-ui.card>
        <form method="POST" action="{{ route('customers.update', $customer) }}">
            @csrf
            @method('PUT')
            @include('customers._form', ['submitLabel' => 'Update customer'])
        </form>
    </x-ui.card>
</x-layouts.app>

<x-layouts.app title="Add supplier">
    <x-slot:header>
        <x-ui.page-header
            title="Add supplier"
            description="Create a vendor record for purchasing and replenishment."
        />
    </x-slot:header>

    <x-ui.card>
        <form method="POST" action="{{ route('suppliers.store') }}">
            @csrf
            @include('suppliers._form', ['submitLabel' => 'Create supplier'])
        </form>
    </x-ui.card>
</x-layouts.app>

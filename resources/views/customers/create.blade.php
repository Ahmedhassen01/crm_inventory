<x-layouts.app title="Add customer">
    <x-slot:header>
        <x-ui.page-header
            title="Add customer"
            description="Create a CRM record. Customers can link a portal account later with the same email."
        />
    </x-slot:header>

    <x-ui.card>
        <form method="POST" action="{{ route('customers.store') }}">
            @csrf
            @include('customers._form', ['submitLabel' => 'Create customer'])
        </form>
    </x-ui.card>
</x-layouts.app>

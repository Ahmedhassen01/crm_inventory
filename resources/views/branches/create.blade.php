<x-layouts.app title="Add branch">
    <x-slot:header>
        <x-ui.page-header
            title="Add branch"
            description="Create a new operating location. Inventory and staff can be assigned to it."
        />
    </x-slot:header>

    <x-ui.card>
        <form method="POST" action="{{ route('branches.store') }}">
            @csrf
            @include('branches._form', ['submitLabel' => 'Create branch'])
        </form>
    </x-ui.card>
</x-layouts.app>

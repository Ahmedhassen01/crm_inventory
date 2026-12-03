<x-layouts.app title="Edit {{ $branch->name }}">
    <x-slot:header>
        <x-ui.page-header
            title="Edit {{ $branch->name }}"
            description="Update location details and operating status."
        />
    </x-slot:header>

    <x-ui.card>
        <form method="POST" action="{{ route('branches.update', $branch) }}">
            @csrf
            @method('PUT')
            @include('branches._form', ['submitLabel' => 'Save changes'])
        </form>
    </x-ui.card>
</x-layouts.app>

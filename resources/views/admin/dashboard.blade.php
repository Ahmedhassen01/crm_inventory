<x-layouts.app title="Admin dashboard">
    <x-slot:header>
        <x-ui.page-header
            title="Admin dashboard"
            description="Company-wide sales, inventory and customer health."
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('admin.users.create') }}" variant="secondary">
                    <x-icon name="plus" class="h-4 w-4" />
                    Invite staff
                </x-ui.button>
                <x-ui.button href="#new-sale">
                    <x-icon name="cart" class="h-4 w-4" />
                    New sale
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    @include('partials.dashboard-body')
</x-layouts.app>

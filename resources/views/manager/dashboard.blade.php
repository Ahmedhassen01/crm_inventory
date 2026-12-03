<x-layouts.app title="Branch dashboard">
    <x-slot:header>
        <x-ui.page-header
            title="Branch dashboard"
            :description="$branch ? $branch->name.' · branch performance and customer health' : 'Assign a branch to this manager to see scoped metrics.'"
        >
            <x-slot:actions>
                <x-ui.button href="#new-sale">
                    <x-icon name="cart" class="h-4 w-4" />
                    New sale
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    @include('partials.dashboard-body')
</x-layouts.app>

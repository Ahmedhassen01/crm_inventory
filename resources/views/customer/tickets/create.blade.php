<x-layouts.app title="New support ticket">
    <x-slot:header>
        <x-ui.page-header
            title="New support ticket"
            description="Tell us what happened and our team will get back to you."
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('customer.tickets.index') }}" variant="ghost">Back to tickets</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <x-ui.card>
        <form method="POST" action="{{ route('customer.tickets.store') }}" class="space-y-5">
            @csrf

            <x-ui.input name="subject" label="Subject" required placeholder="Brief summary of the issue" />

            <x-ui.select name="priority" label="Priority" selected="normal" required>
                @foreach (App\Models\SupportTicket::PRIORITIES as $option)
                    <option value="{{ $option }}" @selected(old('priority', 'normal') === $option)>{{ ucfirst($option) }}</option>
                @endforeach
            </x-ui.select>

            <x-ui.textarea name="body" label="Describe the issue" rows="6" required hint="Include the invoice number if your question is about an order." />

            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button type="submit">
                    <x-icon name="ticket" class="h-4 w-4" />
                    Open ticket
                </x-ui.button>
                <x-ui.button href="{{ route('customer.tickets.index') }}" variant="ghost">Cancel</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts.app>

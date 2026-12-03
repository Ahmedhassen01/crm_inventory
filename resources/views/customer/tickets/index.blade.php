<x-layouts.app title="Support tickets">
    <x-slot:header>
        <x-ui.page-header
            title="Support tickets"
            description="Ask a question, report an issue or follow up on an order."
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('customer.tickets.create') }}">
                    <x-icon name="plus" class="h-4 w-4" />
                    New ticket
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-ui.stat-card label="Open tickets" value="{{ number_format($openCount) }}" hint="Open or pending" icon="ticket" tone="brand" />
        <x-ui.stat-card label="All tickets" value="{{ number_format($tickets->total()) }}" hint="Full history" icon="chart" tone="sky" />
    </div>

    <x-ui.card>
        <form method="GET" action="{{ route('customer.tickets.index') }}" class="mb-5 flex flex-col gap-3 sm:flex-row">
            <select name="status" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:max-w-xs">
                <option value="">Any status</option>
                @foreach (App\Models\SupportTicket::STATUSES as $option)
                    <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst($option) }}</option>
                @endforeach
            </select>
            <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
            @if ($status !== '')
                <x-ui.button href="{{ route('customer.tickets.index') }}" variant="ghost">Clear</x-ui.button>
            @endif
        </form>

        @if ($tickets->isEmpty())
            <x-ui.empty-state icon="ticket" title="No support tickets" description="Open a ticket if you need help with an order or your account.">
                <x-slot:action>
                    <x-ui.button href="{{ route('customer.tickets.create') }}" size="sm">New ticket</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <div class="-mx-5 overflow-x-auto sm:-mx-6">
                <table class="min-w-full text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-5 py-3 sm:px-6">Ticket</th>
                            <th class="px-5 py-3">Priority</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Replies</th>
                            <th class="px-5 py-3 text-right sm:px-6">Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tickets as $ticket)
                            <tr class="table-row">
                                <td class="px-5 py-3 sm:px-6">
                                    <a href="{{ route('customer.tickets.show', $ticket) }}" class="font-semibold text-slate-900 hover:text-brand-700">
                                        {{ $ticket->subject }}
                                    </a>
                                    <p class="text-xs text-slate-500">{{ $ticket->ticket_number }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :tone="$ticket->priorityTone()">{{ ucfirst($ticket->priority) }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :tone="$ticket->statusTone()">{{ ucfirst($ticket->status) }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-3 text-right text-slate-500">{{ number_format($ticket->replies_count) }}</td>
                                <td class="px-5 py-3 text-right text-slate-500 sm:px-6">{{ $ticket->updated_at->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5">{{ $tickets->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>

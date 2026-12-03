<x-layouts.app title="Support tickets">
    <x-slot:header>
        <x-ui.page-header
            title="Support tickets"
            description="Triage customer questions and keep every conversation on record."
        />
    </x-slot:header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-ui.stat-card label="Open / pending" value="{{ number_format($openCount) }}" hint="Waiting on the team" icon="ticket" tone="brand" />
        <x-ui.stat-card label="Urgent" value="{{ number_format($urgentCount) }}" hint="High-priority attention" icon="warning" tone="rose" />
        <x-ui.stat-card label="Resolved" value="{{ number_format($resolvedCount) }}" hint="Closed successfully" icon="check" tone="emerald" />
    </div>

    <x-ui.card>
        <form method="GET" action="{{ route('tickets.index') }}" class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="relative lg:col-span-2">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <x-icon name="search" class="h-5 w-5" />
                </span>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search subject or customer"
                    class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-brand-500"
                >
            </div>

            <select name="status" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Any status</option>
                @foreach (App\Models\SupportTicket::STATUSES as $option)
                    <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst($option) }}</option>
                @endforeach
            </select>

            <div class="flex gap-2">
                <select name="priority" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Any priority</option>
                    @foreach (App\Models\SupportTicket::PRIORITIES as $option)
                        <option value="{{ $option }}" @selected($priority === $option)>{{ ucfirst($option) }}</option>
                    @endforeach
                </select>
                <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
            </div>
        </form>

        @if ($tickets->isEmpty())
            <x-ui.empty-state icon="ticket" title="No support tickets" description="Customer tickets will appear here." />
        @else
            <div class="-mx-5 overflow-x-auto sm:-mx-6">
                <table class="min-w-full text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-5 py-3 sm:px-6">Ticket</th>
                            <th class="px-5 py-3">Customer</th>
                            <th class="px-5 py-3">Priority</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Assignee</th>
                            <th class="px-5 py-3 text-right sm:px-6">Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tickets as $ticket)
                            <tr class="table-row">
                                <td class="px-5 py-3 sm:px-6">
                                    <a href="{{ route('tickets.show', $ticket) }}" class="font-semibold text-slate-900 hover:text-brand-700">
                                        {{ $ticket->subject }}
                                    </a>
                                    <p class="text-xs text-slate-500">
                                        {{ $ticket->ticket_number }} · {{ $ticket->replies_count }} repl{{ $ticket->replies_count === 1 ? 'y' : 'ies' }}
                                    </p>
                                </td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-900">{{ $ticket->customer?->name ?? '—' }}</p>
                                    <p class="text-xs text-slate-500">{{ $ticket->customer?->email }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :tone="$ticket->priorityTone()">{{ ucfirst($ticket->priority) }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :tone="$ticket->statusTone()">{{ ucfirst($ticket->status) }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-3 text-slate-500">{{ $ticket->assignee?->name ?? 'Unassigned' }}</td>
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

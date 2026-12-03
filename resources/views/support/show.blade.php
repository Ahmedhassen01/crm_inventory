<x-layouts.app title="{{ $ticket->ticket_number }}">
    <x-slot:header>
        <x-ui.page-header
            title="{{ $ticket->subject }}"
            description="{{ $ticket->ticket_number }} · opened {{ $ticket->created_at->diffForHumans() }}"
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('tickets.index') }}" variant="ghost">Back to tickets</x-ui.button>
                <x-ui.badge :tone="$ticket->priorityTone()">{{ ucfirst($ticket->priority) }}</x-ui.badge>
                <x-ui.badge :tone="$ticket->statusTone()">{{ ucfirst($ticket->status) }}</x-ui.badge>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-ui.card>
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-900 text-sm font-bold text-white">
                        {{ str($ticket->customer?->name ?? 'C')->substr(0, 1)->upper() }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold text-slate-900">{{ $ticket->customer?->name ?? 'Customer' }}</p>
                                <p class="text-xs text-slate-500">{{ $ticket->created_at->format('M j, Y g:i A') }}</p>
                            </div>
                            <x-ui.badge tone="slate">Customer</x-ui.badge>
                        </div>
                        <p class="mt-3 whitespace-pre-line text-sm text-slate-600">{{ $ticket->body }}</p>
                    </div>
                </div>
            </x-ui.card>

            @foreach ($ticket->replies as $reply)
                <x-ui.card :class="$reply->is_internal ? 'border-amber-200 bg-amber-50/40' : ''">
                    <div class="flex items-start gap-3">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $reply->user_id === $ticket->customer?->user_id ? 'bg-slate-900' : 'bg-brand-600' }} text-sm font-bold text-white">
                            {{ str($reply->user?->name ?? 'S')->substr(0, 1)->upper() }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-sm font-semibold text-slate-900">{{ $reply->user?->name ?? 'Staff' }}</p>
                                    <p class="text-xs text-slate-500">{{ $reply->created_at->format('M j, Y g:i A') }}</p>
                                </div>
                                @if ($reply->is_internal)
                                    <x-ui.badge tone="amber">Internal note</x-ui.badge>
                                @elseif ($reply->user_id === $ticket->customer?->user_id)
                                    <x-ui.badge tone="slate">Customer</x-ui.badge>
                                @else
                                    <x-ui.badge tone="brand">Staff</x-ui.badge>
                                @endif
                            </div>
                            <p class="mt-3 whitespace-pre-line text-sm text-slate-600">{{ $reply->body }}</p>
                        </div>
                    </div>
                </x-ui.card>
            @endforeach

            <x-ui.card title="Reply" description="Responses are visible to the customer unless marked internal.">
                <form method="POST" action="{{ route('tickets.reply', $ticket) }}" class="space-y-4">
                    @csrf
                    <x-ui.textarea name="body" label="Message" rows="4" required />
                    @if (auth()->user()->isAdmin())
                        <x-ui.checkbox name="is_internal" label="Internal note (hidden from the customer)" />
                    @endif
                    <x-ui.button type="submit">
                        <x-icon name="mail" class="h-4 w-4" />
                        Send reply
                    </x-ui.button>
                </form>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Customer">
                <p class="text-sm font-semibold text-slate-900">{{ $ticket->customer?->name ?? '—' }}</p>
                <p class="text-sm text-slate-500">{{ $ticket->customer?->email }}</p>
                @if ($ticket->customer)
                    <p class="mt-1 text-sm text-slate-500">{{ $ticket->customer->phone ?? 'No phone' }}</p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $ticket->customer->assignedEmployee?->name ? 'Assigned to '.$ticket->customer->assignedEmployee->name : 'No account owner' }}
                    </p>
                    <div class="mt-3">
                        <x-ui.button href="{{ route('customers.show', $ticket->customer) }}" variant="secondary" size="sm">Open customer</x-ui.button>
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="Manage ticket" description="Status, priority and ownership">
                <form method="POST" action="{{ route('tickets.update', $ticket) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <x-ui.select name="status" label="Status" :selected="$ticket->status" required>
                        @foreach (App\Models\SupportTicket::STATUSES as $option)
                            <option value="{{ $option }}" @selected($ticket->status === $option)>{{ ucfirst($option) }}</option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.select name="priority" label="Priority" :selected="$ticket->priority" required>
                        @foreach (App\Models\SupportTicket::PRIORITIES as $option)
                            <option value="{{ $option }}" @selected($ticket->priority === $option)>{{ ucfirst($option) }}</option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.select name="assigned_to" label="Assign to" :selected="$ticket->assigned_to" placeholder="Unassigned">
                        @foreach ($assignees as $employee)
                            <option value="{{ $employee->id }}" @selected($ticket->assigned_to === $employee->id)>{{ $employee->name }}</option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.button type="submit" class="w-full">Save changes</x-ui.button>
                </form>
            </x-ui.card>

            <x-ui.card title="Timeline">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Opened</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $ticket->created_at->format('M j, Y g:i A') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Last updated</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $ticket->updated_at->diffForHumans() }}</dd>
                    </div>
                    @if ($ticket->resolved_at)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Resolved</dt>
                            <dd class="mt-0.5 text-slate-700">{{ $ticket->resolved_at->format('M j, Y g:i A') }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Created by</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $ticket->creator?->name ?? 'Customer' }}</dd>
                    </div>
                </dl>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>

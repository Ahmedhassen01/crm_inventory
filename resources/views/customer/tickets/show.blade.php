<x-layouts.app title="{{ $ticket->ticket_number }}">
    <x-slot:header>
        <x-ui.page-header
            title="{{ $ticket->subject }}"
            description="{{ $ticket->ticket_number }} · opened {{ $ticket->created_at->diffForHumans() }}"
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('customer.tickets.index') }}" variant="ghost">Back to tickets</x-ui.button>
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
                        {{ str($customer->name)->substr(0, 1)->upper() }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold text-slate-900">{{ $customer->name }}</p>
                                <p class="text-xs text-slate-500">{{ $ticket->created_at->format('M j, Y g:i A') }}</p>
                            </div>
                            <x-ui.badge tone="slate">You</x-ui.badge>
                        </div>
                        <p class="mt-3 whitespace-pre-line text-sm text-slate-600">{{ $ticket->body }}</p>
                    </div>
                </div>
            </x-ui.card>

            @foreach ($ticket->replies as $reply)
                <x-ui.card>
                    <div class="flex items-start gap-3">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $reply->user_id === auth()->id() ? 'bg-slate-900' : 'bg-brand-600' }} text-sm font-bold text-white">
                            {{ str($reply->user?->name ?? 'S')->substr(0, 1)->upper() }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-sm font-semibold text-slate-900">
                                        {{ $reply->user_id === auth()->id() ? 'You' : ($reply->user?->name ?? 'Support team') }}
                                    </p>
                                    <p class="text-xs text-slate-500">{{ $reply->created_at->format('M j, Y g:i A') }}</p>
                                </div>
                                <x-ui.badge :tone="$reply->user_id === auth()->id() ? 'slate' : 'brand'">
                                    {{ $reply->user_id === auth()->id() ? 'Customer' : 'Support' }}
                                </x-ui.badge>
                            </div>
                            <p class="mt-3 whitespace-pre-line text-sm text-slate-600">{{ $reply->body }}</p>
                        </div>
                    </div>
                </x-ui.card>
            @endforeach

            <x-ui.card title="Add a reply" description="Replying to a closed ticket reopens it.">
                <form method="POST" action="{{ route('customer.tickets.reply', $ticket) }}" class="space-y-4">
                    @csrf
                    <x-ui.textarea name="body" label="Message" rows="4" required />
                    <x-ui.button type="submit">
                        <x-icon name="mail" class="h-4 w-4" />
                        Send reply
                    </x-ui.button>
                </form>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Ticket details">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</dt>
                        <dd class="mt-1"><x-ui.badge :tone="$ticket->statusTone()">{{ ucfirst($ticket->status) }}</x-ui.badge></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Priority</dt>
                        <dd class="mt-1"><x-ui.badge :tone="$ticket->priorityTone()">{{ ucfirst($ticket->priority) }}</x-ui.badge></dd>
                    </div>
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
                </dl>

                @if (! $ticket->isClosed())
                    <form
                        method="POST"
                        action="{{ route('customer.tickets.close', $ticket) }}"
                        class="mt-4"
                        @click="if (! confirm('Close this ticket?')) $event.preventDefault()"
                    >
                        @csrf
                        <x-ui.button type="submit" variant="secondary" class="w-full">Close ticket</x-ui.button>
                    </form>
                @endif
            </x-ui.card>

            <x-ui.card title="Need more help?">
                <p class="text-sm text-slate-500">
                    Our support team replies inside this ticket. You can also review your
                    <a href="{{ route('customer.purchases.index') }}" class="font-semibold text-brand-700 hover:underline">purchase history</a>.
                </p>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>

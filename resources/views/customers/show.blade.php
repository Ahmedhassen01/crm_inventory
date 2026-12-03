<x-layouts.app title="{{ $customer->name }}">
    <x-slot:header>
        <x-ui.page-header
            title="{{ $customer->name }}"
            description="{{ $customer->email }}{{ $customer->phone ? ' · '.$customer->phone : '' }}"
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('customers.index') }}" variant="ghost">Back</x-ui.button>
                @can('update', $customer)
                    <x-ui.button href="{{ route('customers.edit', $customer) }}" variant="secondary">Edit</x-ui.button>
                @endcan
                @can('delete', $customer)
                    <form
                        method="POST"
                        action="{{ route('customers.destroy', $customer) }}"
                        @click="if (! confirm('Delete {{ $customer->name }}? This cannot be undone.')) $event.preventDefault()"
                    >
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger">Delete</x-ui.button>
                    </form>
                @endcan
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat-card label="Lifetime spend" value="${{ number_format($totalSpent, 2) }}" hint="{{ $purchaseCount }} purchase(s)" icon="money" tone="brand" />
        <x-ui.stat-card label="Purchases" value="{{ number_format($purchaseCount) }}" hint="Completed and refunded" icon="cart" tone="emerald" />
        <x-ui.stat-card label="Last purchase" value="{{ $customer->last_purchase_at?->format('M j, Y') ?? 'Never' }}" hint="{{ $customer->last_purchase_at?->diffForHumans() ?? 'No purchase yet' }}" icon="trending" tone="sky" />
        <x-ui.stat-card label="Engagement" value="{{ $customer->isInactive() ? 'Follow up' : 'Active' }}" hint="{{ $customer->isInactive() ? '90+ days without a purchase' : 'Purchased within 90 days' }}" icon="users" tone="{{ $customer->isInactive() ? 'amber' : 'emerald' }}" />
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <x-ui.card title="Customer profile" description="Contact and portal details" class="xl:col-span-2">
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email</dt>
                    <dd class="mt-1 text-sm text-slate-900">{{ $customer->email }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Phone</dt>
                    <dd class="mt-1 text-sm text-slate-900">{{ $customer->phone ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Address</dt>
                    <dd class="mt-1 text-sm text-slate-900">
                        {{ $customer->address ?? '—' }}{{ $customer->city ? ', '.$customer->city : '' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Portal account</dt>
                    <dd class="mt-1">
                        <x-ui.badge :tone="$customer->user_id ? 'sky' : 'slate'">
                            {{ $customer->user_id ? 'Linked' : 'Not linked' }}
                        </x-ui.badge>
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Internal notes</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $customer->notes ?? 'No notes yet.' }}</dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card title="Assignment" description="Owner for follow-up and KPI credit">
            <p class="text-sm text-slate-600">
                Currently assigned to
                <span class="font-semibold text-slate-900">{{ $customer->assignedEmployee?->name ?? 'nobody' }}</span>.
            </p>

            @can('assign', App\Models\Customer::class)
                <form method="POST" action="{{ route('customers.assign', $customer) }}" class="mt-4 space-y-3">
                    @csrf
                    <x-ui.select name="user_id" label="Assign to" :selected="$customer->assigned_user_id" required>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected($customer->assigned_user_id === $employee->id)>
                                {{ $employee->name }}{{ $employee->branch ? ' · '.$employee->branch->name : '' }}
                            </option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.button type="submit" variant="secondary" class="w-full">Update assignment</x-ui.button>
                </form>
            @endcan
        </x-ui.card>
    </div>

    <x-ui.card title="Purchase history" description="Invoices linked to this customer">
        @if ($sales->isEmpty())
            <x-ui.empty-state icon="cart" title="No purchases yet" description="Sales recorded for this customer will appear here." />
        @else
            <div class="-mx-5 overflow-x-auto sm:-mx-6">
                <table class="min-w-full text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-5 py-3 sm:px-6">Invoice</th>
                            <th class="px-5 py-3">Date</th>
                            <th class="px-5 py-3">Seller</th>
                            <th class="px-5 py-3">Items</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right sm:px-6">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sales as $sale)
                            <tr class="table-row">
                                <td class="px-5 py-3 sm:px-6">
                                    <a href="{{ route('sales.show', $sale) }}" class="font-semibold text-brand-700 hover:underline">
                                        {{ $sale->invoice_number }}
                                    </a>
                                </td>
                                <td class="px-5 py-3 text-slate-500">{{ $sale->created_at->format('M j, Y') }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ $sale->seller?->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ $sale->items->sum('quantity') }} unit(s)</td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :tone="$sale->isRefunded() ? 'rose' : 'emerald'">
                                        {{ $sale->isRefunded() ? 'Refunded' : 'Completed' }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-3 text-right font-semibold text-slate-900 sm:px-6">
                                    ${{ number_format((float) $sale->total_amount, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5">{{ $sales->links() }}</div>
        @endif
    </x-ui.card>

    @if ($tickets->isNotEmpty())
        <x-ui.card title="Recent support" description="Latest tickets opened by this customer">
            <ul class="divide-y divide-slate-100">
                @foreach ($tickets as $ticket)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <a href="{{ route('tickets.show', $ticket) }}" class="font-semibold text-slate-900 hover:text-brand-700">
                                {{ $ticket->subject }}
                            </a>
                            <p class="text-xs text-slate-500">{{ $ticket->ticket_number }} · {{ $ticket->created_at->diffForHumans() }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-ui.badge :tone="$ticket->priorityTone()">{{ ucfirst($ticket->priority) }}</x-ui.badge>
                            <x-ui.badge :tone="$ticket->statusTone()">{{ $ticketStatuses[$ticket->status] ?? ucfirst($ticket->status) }}</x-ui.badge>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif
</x-layouts.app>

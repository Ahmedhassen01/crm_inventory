<x-layouts.app title="My account">
    <x-slot:header>
        <x-ui.page-header
            title="Welcome back, {{ str($user->name)->before(' ') }}"
            description="Your purchases, spending and account at a glance."
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('customer.purchases.index') }}" variant="secondary" size="sm">
                    <x-icon name="cart" class="h-4 w-4" />
                    Purchase history
                </x-ui.button>
                <x-ui.button href="{{ route('customer.tickets.index') }}" variant="secondary" size="sm">
                    <x-icon name="ticket" class="h-4 w-4" />
                    Support
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    @if (! $customer)
        <x-ui.card>
            <x-ui.empty-state
                icon="user"
                title="Your customer profile is being prepared"
                description="Contact support if this message persists so we can link your purchases."
            />
        </x-ui.card>
    @else
        <div class="rounded-xl border border-slate-200 bg-gradient-to-br from-slate-900 via-slate-900 to-brand-900 p-6 text-white shadow-card sm:p-8">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <span class="inline-flex h-14 w-14 items-center justify-center rounded-full bg-white/10 text-xl font-bold ring-1 ring-white/20">
                        {{ str($customer->name)->substr(0, 1)->upper() }}
                    </span>
                    <div>
                        <p class="text-lg font-bold">{{ $customer->name }}</p>
                        <p class="text-sm text-slate-300">{{ $customer->email }}</p>
                        <p class="mt-1 text-xs text-slate-400">
                            Member since {{ $customer->created_at->format('F Y') }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <x-ui.badge tone="emerald">Active customer</x-ui.badge>
                    <x-ui.button href="{{ route('profile.edit') }}" variant="secondary" size="sm">
                        Manage account
                    </x-ui.button>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-ui.stat-card label="Total spent" value="${{ number_format($totalSpent, 2) }}" hint="Lifetime purchases" icon="money" tone="brand" />
            <x-ui.stat-card label="Purchases" value="{{ number_format($purchaseCount) }}" hint="Completed transactions" icon="cart" tone="emerald" />
            <x-ui.stat-card
                label="Last purchase"
                value="{{ $customer->last_purchase_at?->format('M j, Y') ?? '—' }}"
                hint="{{ $customer->last_purchase_at?->diffForHumans() ?? 'No purchases yet' }}"
                icon="trending"
                tone="sky"
            />
        </div>

        <x-ui.card title="Purchase history" description="Every invoice linked to your account">
            @if (! $sales || $sales->isEmpty())
                <x-ui.empty-state icon="cart" title="No purchases yet" description="Your receipts will appear here after your first purchase." />
            @else
                <div class="-mx-5 overflow-x-auto sm:-mx-6">
                    <table class="min-w-full text-sm">
                        <thead class="table-head">
                            <tr>
                                <th class="px-5 py-3 sm:px-6">Invoice</th>
                                <th class="px-5 py-3">Date</th>
                                <th class="px-5 py-3">Branch</th>
                                <th class="px-5 py-3">Items</th>
                                <th class="px-5 py-3 text-right sm:px-6">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sales as $sale)
                                <tr class="table-row">
                                    <td class="px-5 py-3 font-semibold sm:px-6">
                                        <a href="{{ route('customer.purchases.show', $sale) }}" class="text-brand-700 hover:underline">
                                            {{ $sale->invoice_number }}
                                        </a>
                                    </td>
                                    <td class="px-5 py-3 text-slate-500">{{ $sale->created_at->format('M j, Y') }}</td>
                                    <td class="px-5 py-3 text-slate-500">{{ $sale->branch?->name ?? '—' }}</td>
                                    <td class="px-5 py-3 text-slate-500">
                                        {{ $sale->items->sum('quantity') }} unit(s)
                                    </td>
                                    <td class="px-5 py-3 text-right font-semibold text-slate-900 sm:px-6">
                                        ${{ number_format($sale->total_amount, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $sales->links() }}
                </div>
            @endif
        </x-ui.card>
    @endif
</x-layouts.app>

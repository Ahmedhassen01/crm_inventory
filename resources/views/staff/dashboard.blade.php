<x-layouts.app title="My workspace">
    <x-slot:header>
        <x-ui.page-header
            title="My workspace"
            :description="$branch ? 'Selling from '.$branch->name : 'Your personal sales and customer follow-ups.'"
        >
            <x-slot:actions>
                <x-ui.button href="#new-sale">
                    <x-icon name="cart" class="h-4 w-4" />
                    New sale
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat-card label="My revenue" value="${{ number_format($salesTotal, 2) }}" hint="Lifetime sales" icon="money" tone="brand" />
        <x-ui.stat-card label="My sales" value="{{ number_format($salesCount) }}" hint="Transactions recorded" icon="cart" tone="emerald" />
        <x-ui.stat-card label="Assigned customers" value="{{ number_format($assignedCount) }}" hint="Follow-up portfolio" icon="users" tone="sky" />
        <x-ui.stat-card label="KPI score" value="{{ number_format($user->kpi_score) }}" hint="Re-engagement points" icon="trending" tone="amber" />
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <x-ui.card title="My assigned customers" description="Oldest contact first" class="xl:col-span-2">
            @if ($assignedCustomers->isEmpty())
                <x-ui.empty-state icon="users" title="No customers assigned" description="A manager can assign customers to you for follow-up." />
            @else
                <div class="-mx-5 overflow-x-auto sm:-mx-6">
                    <table class="min-w-full text-sm">
                        <thead class="table-head">
                            <tr>
                                <th class="px-5 py-3 sm:px-6">Customer</th>
                                <th class="px-5 py-3">Last purchase</th>
                                <th class="px-5 py-3 text-right sm:px-6">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($assignedCustomers as $customer)
                                @php($isInactive = $customer->last_purchase_at === null || $customer->last_purchase_at->lt(now()->subDays($inactiveDays)))
                                <tr class="table-row">
                                    <td class="px-5 py-3 sm:px-6">
                                        <p class="font-semibold text-slate-900">{{ $customer->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $customer->email }}</p>
                                    </td>
                                    <td class="px-5 py-3 text-slate-500">
                                        {{ $customer->last_purchase_at?->format('M j, Y') ?? 'Never' }}
                                    </td>
                                    <td class="px-5 py-3 text-right sm:px-6">
                                        <x-ui.badge :tone="$isInactive ? 'amber' : 'emerald'">
                                            {{ $isInactive ? 'Follow up' : 'Active' }}
                                        </x-ui.badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card title="My recent sales" description="Last 5 transactions">
            @if ($recentSales->isEmpty())
                <x-ui.empty-state icon="cart" title="No sales yet" description="Record your first sale to start tracking revenue." />
            @else
                <ul class="space-y-3">
                    @foreach ($recentSales as $sale)
                        <li class="rounded-lg border border-slate-100 bg-slate-50/70 p-3">
                            <div class="flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900">{{ $sale->customer?->name ?? 'Customer' }}</p>
                                    <p class="text-xs text-slate-500">
                                        #{{ $sale->id }} · {{ $sale->created_at->format('M j, Y') }}
                                    </p>
                                </div>
                                <p class="shrink-0 text-sm font-bold text-slate-900">${{ number_format($sale->total_amount, 2) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>

    <x-ui.card id="new-sale" title="Record a sale" description="Your sale, your KPI. Stock is validated before checkout.">
        @if ($customers->isEmpty() || $products->isEmpty() || $branches->isEmpty())
            <x-ui.empty-state icon="cart" title="Setup required" description="Ask an administrator to add branches, products and customers." />
        @else
            <form method="POST" action="{{ route('sales.store') }}" class="space-y-5">
                @csrf

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <x-ui.select name="customer_id" label="Customer" required>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                                {{ $customer->name }} · {{ $customer->last_purchase_at?->diffForHumans() ?? 'never purchased' }}
                            </option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.select name="branch_id" label="Branch" required>
                        @foreach ($branches as $option)
                            <option value="{{ $option->id }}" @selected(old('branch_id', $branch?->id) == $option->id)>
                                {{ $option->name }}
                            </option>
                        @endforeach
                    </x-ui.select>

                    <input type="hidden" name="user_id" value="{{ $user->id }}">

                    <div class="grid grid-cols-2 gap-5">
                        <x-ui.select name="product_id" label="Product" required>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>
                                    {{ $product->name }} · {{ $product->available_stock ?? 0 }} in stock
                                </option>
                            @endforeach
                        </x-ui.select>

                        <x-ui.input name="quantity" label="Quantity" type="number" min="1" value="1" required />
                    </div>

                    <x-ui.select name="payment_method" label="Payment method" selected="cash" required>
                        <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Cash</option>
                        <option value="card" @selected(old('payment_method') === 'card')>Card</option>
                        <option value="bank" @selected(old('payment_method') === 'bank')>Bank transfer</option>
                        <option value="mobile" @selected(old('payment_method') === 'mobile')>Mobile money</option>
                    </x-ui.select>

                    <x-ui.input name="payment_reference" label="Payment reference" placeholder="Optional transaction / receipt number" />

                    <x-ui.input
                        name="amount_paid"
                        label="Amount paid now"
                        type="number"
                        step="0.01"
                        min="0"
                        placeholder="Leave blank to record the full total"
                        hint="Enter a lower amount to leave a balance due on the invoice."
                    />

                    <div class="md:col-span-2">
                        <x-ui.textarea name="notes" label="Sale notes" rows="2" placeholder="Optional notes about this transaction" />
                    </div>

                    <div class="flex items-end md:col-span-2">
                        <x-ui.button type="submit" variant="success" class="w-full">
                            <x-icon name="cart" class="h-4 w-4" />
                            Complete sale
                        </x-ui.button>
                    </div>
                </div>
            </form>
        @endif
    </x-ui.card>
</x-layouts.app>

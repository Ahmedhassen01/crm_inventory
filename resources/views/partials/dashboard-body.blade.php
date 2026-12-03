@php
    $scopeLabel = $branch?->name ?? 'All branches';
    $topProductLabels = $topProducts->map(fn ($item) => $item->product?->name ?? 'Unknown')->values();
    $topProductUnits = $topProducts->map(fn ($item) => (int) $item->sold_quantity)->values();
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-ui.stat-card
        label="Total revenue"
        value="${{ number_format($totalSales, 2) }}"
        hint="{{ $scopeLabel }}"
        icon="money"
        tone="brand"
    />
    <x-ui.stat-card
        label="Sales recorded"
        value="{{ number_format($salesCount) }}"
        hint="All completed transactions"
        icon="cart"
        tone="emerald"
    />
    <x-ui.stat-card
        label="Customers"
        value="{{ number_format($customersCount) }}"
        hint="{{ number_format($inactiveCount) }} inactive / at risk"
        icon="users"
        tone="sky"
    />
    <x-ui.stat-card
        label="Low stock items"
        value="{{ number_format($lowStock->count()) }}"
        hint="At or below 5 units"
        icon="warning"
        tone="amber"
    />
</div>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <x-ui.card title="Revenue trend" description="Last 7 days" class="xl:col-span-2">
        <div
            data-chart="area"
            data-height="300"
            data-labels="{{ Js::from($revenueTrend['labels']) }}"
            data-series="{{ Js::from([['name' => 'Revenue', 'data' => $revenueTrend['data']]]) }}"
        ></div>
    </x-ui.card>

    <x-ui.card title="Top products" description="Units sold">
        @if ($topProducts->isEmpty())
            <x-ui.empty-state icon="box" title="No product sales yet" description="Sales will populate this ranking." />
        @else
            <div
                data-chart="bar"
                data-height="300"
                data-labels="{{ Js::from($topProductLabels) }}"
                data-series="{{ Js::from([['name' => 'Units sold', 'data' => $topProductUnits]]) }}"
            ></div>
        @endif
    </x-ui.card>
</div>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <x-ui.card title="Recent sales" description="Latest transactions" class="xl:col-span-2">
        @if ($recentSales->isEmpty())
            <x-ui.empty-state icon="cart" title="No sales yet" description="Complete your first sale to see it here." />
        @else
            <div class="-mx-5 overflow-x-auto sm:-mx-6">
                <table class="min-w-full text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-5 py-3 sm:px-6">Invoice</th>
                            <th class="px-5 py-3">Customer</th>
                            <th class="px-5 py-3">Seller</th>
                            <th class="px-5 py-3">Branch</th>
                            <th class="px-5 py-3 text-right sm:px-6">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentSales as $sale)
                            <tr class="table-row">
                                <td class="px-5 py-3 font-semibold sm:px-6">
                                    <a href="{{ route('sales.show', $sale) }}" class="text-brand-700 hover:underline">
                                        {{ $sale->invoice_number }}
                                    </a>
                                </td>
                                <td class="px-5 py-3">{{ $sale->customer?->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ $sale->user?->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ $sale->branch?->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-right font-semibold text-slate-900 sm:px-6">${{ number_format($sale->total_amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <x-ui.card title="KPI leaderboard" description="Top performers">
        @if ($employees->isEmpty())
            <x-ui.empty-state icon="chart" title="No team activity" description="KPI points appear when staff re-engage customers." />
        @else
            <ol class="space-y-3">
                @foreach ($employees as $employee)
                    <li class="flex items-center gap-3 rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2.5">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white text-xs font-bold text-slate-500 ring-1 ring-slate-200">
                            {{ $loop->iteration }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $employee->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $employee->roleLabel() }}</p>
                        </div>
                        <x-ui.badge tone="brand">{{ $employee->kpi_score }} pts</x-ui.badge>
                    </li>
                @endforeach
            </ol>
        @endif
    </x-ui.card>
</div>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
    <x-ui.card title="Low stock" description="Products at or below 5 units">
        @if ($lowStock->isEmpty())
            <x-ui.empty-state icon="check" title="Stock levels are healthy" description="No products need replenishment right now." />
        @else
            <div class="-mx-5 overflow-x-auto sm:-mx-6">
                <table class="min-w-full text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-5 py-3 sm:px-6">Product</th>
                            <th class="px-5 py-3">SKU</th>
                            <th class="px-5 py-3 text-right sm:px-6">Available</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lowStock as $product)
                            <tr class="table-row">
                                <td class="px-5 py-3 font-semibold text-slate-900 sm:px-6">{{ $product->name }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ $product->sku }}</td>
                                <td class="px-5 py-3 text-right sm:px-6">
                                    <x-ui.badge :tone="($product->available_stock ?? 0) <= 0 ? 'rose' : 'amber'">
                                        {{ $product->available_stock ?? 0 }} units
                                    </x-ui.badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <x-ui.card title="Inactive customers" description="No purchase in 90+ days">
        @if ($inactiveCustomers->isEmpty())
            <x-ui.empty-state icon="check" title="Everyone is engaged" description="No customers are currently at risk." />
        @else
            <div class="-mx-5 overflow-x-auto sm:-mx-6">
                <table class="min-w-full text-sm">
                    <thead class="table-head">
                        <tr>
                            <th class="px-5 py-3 sm:px-6">Customer</th>
                            <th class="px-5 py-3">Last purchase</th>
                            <th class="px-5 py-3 text-right sm:px-6">Assign</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($inactiveCustomers as $customer)
                            <tr class="table-row">
                                <td class="px-5 py-3 sm:px-6">
                                    <p class="font-semibold text-slate-900">{{ $customer->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $customer->email }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-500">
                                    {{ $customer->last_purchase_at?->format('M j, Y') ?? 'Never' }}
                                </td>
                                <td class="px-5 py-3 text-right sm:px-6">
                                    <form method="POST" action="{{ route('customers.assign', $customer) }}" class="inline-flex items-center gap-2">
                                        @csrf
                                        <select name="user_id" class="rounded-md border-slate-300 py-1 pl-2 pr-7 text-xs focus:border-brand-500 focus:ring-brand-500">
                                            @foreach ($employeesForSale as $employee)
                                                <option value="{{ $employee->id }}" @selected($customer->assigned_user_id === $employee->id)>
                                                    {{ $employee->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <x-ui.button type="submit" size="sm" variant="secondary">Assign</x-ui.button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
</div>

<x-ui.card id="new-sale" title="Record a sale" description="Stock is checked and deducted atomically.">
    @if ($customers->isEmpty() || $products->isEmpty() || $branches->isEmpty())
        <x-ui.empty-state icon="cart" title="Setup required" description="Add branches, products and customers before recording a sale." />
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

                <x-ui.select name="user_id" label="Sold by" required>
                    @foreach ($employeesForSale as $employee)
                        <option value="{{ $employee->id }}" @selected(old('user_id', $selectedUserId) == $employee->id)>
                            {{ $employee->name }} · {{ $employee->roleLabel() }}
                        </option>
                    @endforeach
                </x-ui.select>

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
            </div>

            <div class="flex justify-end">
                <x-ui.button type="submit" variant="success">
                    <x-icon name="cart" class="h-4 w-4" />
                    Complete sale
                </x-ui.button>
            </div>
        </form>
    @endif
</x-ui.card>

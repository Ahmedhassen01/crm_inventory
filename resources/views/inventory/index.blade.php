<x-layouts.app title="Inventory">
    <x-slot:header>
        <x-ui.page-header
            title="Inventory"
            description="{{ $branch ? 'Stock levels for '.$branch->name : 'Select a branch to manage stock.' }}"
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('products.index') }}" variant="secondary">
                    <x-icon name="box" class="h-4 w-4" />
                    Manage products
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    @if ($branch)
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat-card label="Units in stock" value="{{ number_format($totalUnits) }}" hint="{{ $branch->name }}" icon="box" tone="brand" />
            <x-ui.stat-card label="Products tracked" value="{{ number_format($products->total()) }}" hint="Matching current filters" icon="chart" tone="sky" />
            <x-ui.stat-card label="Low stock" value="{{ number_format($lowStockCount) }}" hint="At or below reorder level" icon="warning" tone="amber" />
            <x-ui.stat-card label="Out of stock" value="{{ number_format($outOfStockCount) }}" hint="Needs replenishment" icon="warning" tone="rose" />
        </div>
    @endif

    <x-ui.card>
        @if ($branches->isEmpty())
            <x-ui.empty-state icon="box" title="No branches available" description="Create a branch before managing inventory." />
        @else
            <form method="GET" action="{{ route('inventory.index') }}" class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="relative lg:col-span-2">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <x-icon name="search" class="h-5 w-5" />
                    </span>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search product or SKU"
                        class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-brand-500"
                    >
                </div>

                @if ($branches->count() > 1)
                    <select name="branch" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        @foreach ($branches as $option)
                            <option value="{{ $option->id }}" @selected($branchId === $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                @else
                    <input type="hidden" name="branch" value="{{ $branchId }}">
                @endif

                <div class="flex gap-3">
                    <select name="filter" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">All stock</option>
                        <option value="low" @selected($filter === 'low')>Low stock</option>
                        <option value="out" @selected($filter === 'out')>Out of stock</option>
                    </select>
                    <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
                </div>
            </form>

            @if (! $branch)
                <x-ui.empty-state icon="box" title="No branch selected" description="Choose a branch to view stock levels." />
            @elseif ($products->isEmpty())
                <x-ui.empty-state icon="box" title="No products found" description="Add products or adjust the filters to manage stock.">
                    <x-slot:action>
                        <x-ui.button href="{{ route('products.create') }}" size="sm">Add product</x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            @else
                <div class="-mx-5 overflow-x-auto sm:-mx-6">
                    <table class="min-w-full text-sm">
                        <thead class="table-head">
                            <tr>
                                <th class="px-5 py-3 sm:px-6">Product</th>
                                <th class="px-5 py-3 text-right">On hand</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right sm:px-6">Adjust stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $product)
                                @php
                                    $inventory = $product->inventories->first();
                                    $quantity = $inventory?->stock_quantity ?? 0;
                                    $reorder = $inventory?->reorder_level ?? $defaultReorderLevel;
                                    $state = $quantity === 0 ? 'Out of stock' : ($quantity <= $reorder ? 'Low stock' : 'Healthy');
                                    $tone = $quantity === 0 ? 'rose' : ($quantity <= $reorder ? 'amber' : 'emerald');
                                @endphp
                                <tr class="table-row">
                                    <td class="px-5 py-3 sm:px-6">
                                        <p class="font-semibold text-slate-900">{{ $product->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $product->sku }} · reorder at {{ $reorder }}</p>
                                    </td>
                                    <td class="px-5 py-3 text-right text-base font-bold text-slate-900">{{ number_format($quantity) }}</td>
                                    <td class="px-5 py-3">
                                        <x-ui.badge :tone="$tone">{{ $state }}</x-ui.badge>
                                    </td>
                                    <td class="px-5 py-3 sm:px-6">
                                        <form method="POST" action="{{ route('inventory.update') }}" class="flex flex-wrap items-center justify-end gap-2">
                                            @csrf
                                            <input type="hidden" name="branch_id" value="{{ $branch->id }}">
                                            <input type="hidden" name="product_id" value="{{ $product->id }}">

                                            <label class="sr-only" for="stock-{{ $product->id }}">Stock quantity</label>
                                            <input
                                                id="stock-{{ $product->id }}"
                                                type="number"
                                                name="stock_quantity"
                                                value="{{ $quantity }}"
                                                min="0"
                                                required
                                                class="w-20 rounded-lg border border-slate-300 px-2.5 py-1.5 text-right text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500"
                                            >

                                            <label class="sr-only" for="reorder-{{ $product->id }}">Reorder level</label>
                                            <input
                                                id="reorder-{{ $product->id }}"
                                                type="number"
                                                name="reorder_level"
                                                value="{{ $reorder }}"
                                                min="0"
                                                class="w-20 rounded-lg border border-slate-300 px-2.5 py-1.5 text-right text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500"
                                            >

                                            <x-ui.button type="submit" size="sm" variant="secondary">Save</x-ui.button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-5">{{ $products->links() }}</div>
            @endif
        @endif
    </x-ui.card>
</x-layouts.app>

<x-layouts.app title="Products">
    <x-slot:header>
        <x-ui.page-header
            title="Products"
            description="Manage the catalog, pricing and availability across the business."
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('products.create') }}">
                    <x-icon name="plus" class="h-4 w-4" />
                    Add product
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <x-ui.card>
        <form method="GET" action="{{ route('products.index') }}" class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="relative lg:col-span-2">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <x-icon name="search" class="h-5 w-5" />
                </span>
                <input
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search name, SKU or category"
                    class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-brand-500 focus:ring-brand-500"
                >
            </div>

            <select name="category" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">All categories</option>
                @foreach ($categories as $option)
                    <option value="{{ $option }}" @selected($category === $option)>{{ $option }}</option>
                @endforeach
            </select>

            <div class="flex gap-3">
                <select name="status" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Any status</option>
                    <option value="active" @selected($status === 'active')>Active</option>
                    <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                </select>
                <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
            </div>
        </form>

        @if ($products->isEmpty())
            <x-ui.empty-state icon="box" title="No products found" description="Add your first product or adjust the filters.">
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
                            <th class="px-5 py-3">Category</th>
                            <th class="px-5 py-3 text-right">Price</th>
                            <th class="px-5 py-3 text-right">Stock</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right sm:px-6">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr class="table-row">
                                <td class="px-5 py-3 sm:px-6">
                                    <p class="font-semibold text-slate-900">{{ $product->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $product->sku }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-500">{{ $product->category ?? '—' }}</td>
                                <td class="px-5 py-3 text-right font-medium text-slate-900">
                                    ${{ number_format((float) $product->price, 2) }}
                                </td>
                                <td class="px-5 py-3 text-right">
                                    @php($stock = (int) ($product->available_stock ?? 0))
                                    <span class="{{ $stock === 0 ? 'font-semibold text-rose-600' : ($stock <= $lowStockThreshold ? 'font-semibold text-amber-600' : 'text-slate-700') }}">
                                        {{ number_format($stock) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :tone="$product->is_active ? 'emerald' : 'slate'">
                                        {{ $product->is_active ? 'Active' : 'Inactive' }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-3 text-right sm:px-6">
                                    <div class="inline-flex items-center gap-2">
                                        <x-ui.button href="{{ route('products.edit', $product) }}" size="sm" variant="secondary">Edit</x-ui.button>
                                        <form
                                            method="POST"
                                            action="{{ route('products.destroy', $product) }}"
                                            @click="if (! confirm('Delete {{ $product->name }}? Products with sales history cannot be deleted.')) $event.preventDefault()"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" size="sm" variant="danger">Delete</x-ui.button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-5">{{ $products->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>

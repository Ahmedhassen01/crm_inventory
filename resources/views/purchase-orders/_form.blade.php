@php
    $order = $order ?? null;
    $initialItems = old('items');

    if ($initialItems === null) {
        $initialItems = $order?->items?->map(fn ($item) => [
            'product_id' => $item->product_id,
            'quantity' => $item->quantity,
            'unit_cost' => (float) $item->unit_cost,
        ])->all() ?? [];
    }

    if (empty($initialItems)) {
        $initialItems = [['product_id' => '', 'quantity' => 1, 'unit_cost' => 0]];
    }

    $selectedSupplier = old('supplier_id', $order?->supplier_id);
    $selectedBranch = old('branch_id', $order?->branch_id);
@endphp

<div
    x-data='{
        items: {{ Js::from($initialItems) }},
        addItem() {
            this.items.push({ product_id: "", quantity: 1, unit_cost: 0 });
        },
        removeItem(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
            }
        },
        total() {
            return this.items.reduce((sum, item) => sum + ((parseFloat(item.quantity) || 0) * (parseFloat(item.unit_cost) || 0)), 0);
        }
    }'
    class="space-y-5"
>
    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
        <x-ui.select name="supplier_id" label="Supplier" :selected="$selectedSupplier" placeholder="No supplier / internal">
            @foreach ($suppliers as $supplier)
                <option value="{{ $supplier->id }}" @selected((string) $selectedSupplier === (string) $supplier->id)>{{ $supplier->name }}</option>
            @endforeach
        </x-ui.select>

        <x-ui.select name="branch_id" label="Deliver to branch" required>
            @foreach ($branches as $branch)
                <option value="{{ $branch->id }}" @selected((string) $selectedBranch === (string) $branch->id)>{{ $branch->name }}</option>
            @endforeach
        </x-ui.select>
    </div>

    <div>
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <div>
                <p class="text-sm font-semibold text-slate-900">Order lines</p>
                <p class="text-xs text-slate-500">Costs are entered per unit. Stock is only added when the order is received.</p>
            </div>
            <x-ui.button type="button" variant="secondary" size="sm" @click="addItem()">
                <x-icon name="plus" class="h-4 w-4" />
                Add line
            </x-ui.button>
        </div>

        @error('items')
            <p class="mb-2 text-xs font-medium text-rose-600">{{ $message }}</p>
        @enderror

        <div class="space-y-3">
            <template x-for="(item, index) in items" :key="index">
                <div class="grid grid-cols-1 gap-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3 sm:grid-cols-12">
                    <div class="sm:col-span-6">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Product</label>
                        <select
                            :name="'items[' + index + '][product_id]'"
                            x-model="item.product_id"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500"
                            required
                        >
                            <option value="">Select a product</option>
                            @foreach ($products as $product)
                                <option :value="{{ $product->id }}">{{ $product->name }} · {{ $product->sku }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Quantity</label>
                        <input
                            type="number"
                            :name="'items[' + index + '][quantity]'"
                            x-model="item.quantity"
                            min="1"
                            required
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500"
                        >
                    </div>

                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Unit cost</label>
                        <input
                            type="number"
                            :name="'items[' + index + '][unit_cost]'"
                            x-model="item.unit_cost"
                            min="0"
                            step="0.01"
                            required
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:border-brand-500 focus:ring-brand-500"
                        >
                    </div>

                    <div class="flex items-end justify-between gap-2 sm:col-span-2">
                        <div class="text-right">
                            <p class="text-xs text-slate-500">Subtotal</p>
                            <p class="text-sm font-semibold text-slate-900" x-text="'$' + (((parseFloat(item.quantity) || 0) * (parseFloat(item.unit_cost) || 0)).toFixed(2))"></p>
                        </div>
                        <button type="button" class="text-xs font-semibold text-rose-600 hover:text-rose-700" @click="removeItem(index)">Remove</button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white p-4">
        <p class="text-sm text-slate-500">Order total is calculated from the lines above.</p>
        <p class="text-lg font-bold text-slate-900" x-text="'$' + total().toFixed(2)"></p>
    </div>

    <x-ui.textarea name="notes" label="Notes" :value="$order?->notes" rows="3" placeholder="Delivery instructions, terms or internal notes" />
</div>

<div class="mt-6 flex flex-wrap items-center gap-3">
    <x-ui.button type="submit">
        <x-icon name="check" class="h-4 w-4" />
        {{ $submitLabel ?? 'Save purchase order' }}
    </x-ui.button>
    <x-ui.button href="{{ $order ? route('purchase-orders.show', $order) : route('purchase-orders.index') }}" variant="ghost">Cancel</x-ui.button>
</div>

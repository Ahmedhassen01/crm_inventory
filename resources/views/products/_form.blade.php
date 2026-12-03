@php($product = $product ?? null)

<div class="grid grid-cols-1 gap-5 md:grid-cols-2">
    <x-ui.input name="sku" label="SKU" :value="$product?->sku" required hint="Unique stock keeping unit, e.g. LAP-001." />
    <x-ui.input name="name" label="Product name" :value="$product?->name" required />

    <x-ui.input name="category" label="Category" :value="$product?->category" placeholder="e.g. Laptops" />
    <x-ui.input name="price" label="Unit price" type="number" step="0.01" min="0" :value="$product?->price" required />

    <div class="md:col-span-2">
        <x-ui.textarea name="description" label="Description" :value="$product?->description" rows="4" hint="Optional details shown to staff." />
    </div>

    <div class="md:col-span-2">
        <x-ui.checkbox name="is_active" label="Active product (available for new sales)" :checked="$product?->is_active ?? true" />
    </div>
</div>

<div class="mt-6 flex flex-wrap items-center gap-3">
    <x-ui.button type="submit">
        <x-icon name="check" class="h-4 w-4" />
        {{ $submitLabel ?? 'Save product' }}
    </x-ui.button>
    <x-ui.button href="{{ route('products.index') }}" variant="ghost">Cancel</x-ui.button>
</div>

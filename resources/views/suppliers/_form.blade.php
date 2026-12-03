@php($supplier = $supplier ?? null)

<div class="grid grid-cols-1 gap-5 md:grid-cols-2">
    <x-ui.input name="name" label="Supplier name" :value="$supplier?->name" required />
    <x-ui.input name="contact_name" label="Contact person" :value="$supplier?->contact_name" />

    <x-ui.input name="email" label="Email" type="email" :value="$supplier?->email" />
    <x-ui.input name="phone" label="Phone" :value="$supplier?->phone" />

    <div class="md:col-span-2">
        <x-ui.input name="address" label="Address" :value="$supplier?->address" />
    </div>

    <div class="md:col-span-2">
        <x-ui.textarea name="notes" label="Notes" :value="$supplier?->notes" rows="3" hint="Lead times, payment terms or other purchasing notes." />
    </div>

    <div class="md:col-span-2">
        <x-ui.checkbox name="is_active" label="Active supplier (available for new purchase orders)" :checked="$supplier?->is_active ?? true" />
    </div>
</div>

<div class="mt-6 flex flex-wrap items-center gap-3">
    <x-ui.button type="submit">
        <x-icon name="check" class="h-4 w-4" />
        {{ $submitLabel ?? 'Save supplier' }}
    </x-ui.button>
    <x-ui.button href="{{ route('suppliers.index') }}" variant="ghost">Cancel</x-ui.button>
</div>

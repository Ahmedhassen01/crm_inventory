@php($branch = $branch ?? null)

<div class="grid grid-cols-1 gap-5 md:grid-cols-2">
    <x-ui.input name="name" label="Branch name" :value="$branch?->name" required />
    <x-ui.input name="code" label="Branch code" :value="$branch?->code" placeholder="e.g. MAIN" hint="Optional short code used on documents." />

    <div class="md:col-span-2">
        <x-ui.input name="address" label="Address" :value="$branch?->address" required />
    </div>

    <x-ui.input name="phone" label="Phone" :value="$branch?->phone" />
    <x-ui.input name="email" label="Email" type="email" :value="$branch?->email" />

    <div class="md:col-span-2">
        <x-ui.checkbox name="is_active" label="Active branch (available for sales, stock and transfers)" :checked="$branch?->is_active ?? true" />
    </div>
</div>

<div class="mt-6 flex flex-wrap items-center gap-3">
    <x-ui.button type="submit">
        <x-icon name="check" class="h-4 w-4" />
        {{ $submitLabel ?? 'Save branch' }}
    </x-ui.button>
    <x-ui.button href="{{ route('branches.index') }}" variant="ghost">Cancel</x-ui.button>
</div>

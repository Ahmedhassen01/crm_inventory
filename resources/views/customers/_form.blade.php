@php($customer = $customer ?? null)

<div class="grid grid-cols-1 gap-5 md:grid-cols-2">
    <x-ui.input name="name" label="Full name" :value="$customer?->name" required />
    <x-ui.input name="email" label="Email address" type="email" :value="$customer?->email" required />
    <x-ui.input name="phone" label="Phone" :value="$customer?->phone" placeholder="+1 555 0100" />
    <x-ui.input name="city" label="City" :value="$customer?->city" placeholder="e.g. Jimma" />

    <div class="md:col-span-2">
        <x-ui.input name="address" label="Address" :value="$customer?->address" placeholder="Street, building, landmark" />
    </div>

    <x-ui.select name="assigned_user_id" label="Assign to staff member" :selected="$customer?->assigned_user_id" placeholder="Unassigned">
        @foreach ($employees as $employee)
            <option value="{{ $employee->id }}" @selected((int) old('assigned_user_id', $customer?->assigned_user_id) === $employee->id)>
                {{ $employee->name }} · {{ $employee->roleLabel() }}{{ $employee->branch ? ' · '.$employee->branch->name : '' }}
            </option>
        @endforeach
    </x-ui.select>

    <div class="md:col-span-2">
        <x-ui.textarea name="notes" label="Internal notes" :value="$customer?->notes" rows="4" hint="Visible to staff only." />
    </div>
</div>

<div class="mt-6 flex flex-wrap items-center gap-3">
    <x-ui.button type="submit">
        <x-icon name="check" class="h-4 w-4" />
        {{ $submitLabel ?? 'Save customer' }}
    </x-ui.button>
    <x-ui.button href="{{ $customer ? route('customers.show', $customer) : route('customers.index') }}" variant="ghost">Cancel</x-ui.button>
</div>

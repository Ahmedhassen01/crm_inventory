<x-layouts.app title="My profile">
    <x-slot:header>
        <x-ui.page-header
            title="My profile"
            description="Keep your contact details up to date for invoices and support."
        >
            <x-slot:actions>
                <x-ui.button href="{{ route('profile.edit') }}" variant="secondary">Password & security</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot:header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <x-ui.card title="Contact details" description="These details appear on your invoices and support tickets." class="xl:col-span-2">
            <form method="POST" action="{{ route('customer.profile.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <x-ui.input name="name" label="Full name" :value="$customer->name" required />
                    <x-ui.input name="email" label="Email" type="email" :value="$customer->email" disabled hint="Contact support if you need to change your sign-in email." />

                    <x-ui.input name="phone" label="Phone" :value="$customer->phone" />
                    <x-ui.input name="city" label="City" :value="$customer->city" />

                    <div class="md:col-span-2">
                        <x-ui.input name="address" label="Address" :value="$customer->address" />
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.button type="submit">
                        <x-icon name="check" class="h-4 w-4" />
                        Save profile
                    </x-ui.button>
                    <x-ui.button href="{{ route('customer.dashboard') }}" variant="ghost">Cancel</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card title="Account">
            <dl class="space-y-3 text-sm">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Customer since</dt>
                    <dd class="mt-0.5 text-slate-700">{{ $customer->created_at->format('F j, Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Last purchase</dt>
                    <dd class="mt-0.5 text-slate-700">{{ $customer->last_purchase_at?->format('F j, Y') ?? 'No purchases yet' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Assigned advisor</dt>
                    <dd class="mt-0.5 text-slate-700">{{ $customer->assignedEmployee?->name ?? 'Not assigned' }}</dd>
                </div>
            </dl>
        </x-ui.card>
    </div>
</x-layouts.app>

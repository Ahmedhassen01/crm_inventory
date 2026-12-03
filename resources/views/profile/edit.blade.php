<x-layouts.app title="Profile & security">
    <x-slot:header>
        <x-ui.page-header
            title="Profile & security"
            description="Keep your account details and password up to date."
        />
    </x-slot:header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-ui.card title="Account details" description="This information appears across the workspace.">
                <form method="POST" action="{{ route('profile.update') }}" class="space-y-5">
                    @csrf
                    @method('PATCH')

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <x-ui.input name="name" label="Full name" :value="$user->name" required />
                        <x-ui.input name="email" label="Email address" type="email" :value="$user->email" required />
                    </div>

                    <x-ui.input name="phone" label="Phone number" type="tel" :value="$user->phone" placeholder="+1 555 000 0000" />

                    @if (! $user->hasVerifiedEmail())
                        <x-ui.alert tone="warning">
                            Your email is unverified. Changing it will require verification again.
                        </x-ui.alert>
                    @endif

                    <div class="flex justify-end">
                        <x-ui.button type="submit">Save details</x-ui.button>
                    </div>
                </form>
            </x-ui.card>

            <x-ui.card title="Change password" description="Use at least 8 characters.">
                <form method="POST" action="{{ route('profile.password') }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <x-ui.input name="current_password" label="Current password" type="password" required autocomplete="current-password" />

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <x-ui.input name="password" label="New password" type="password" required autocomplete="new-password" />
                        <x-ui.input name="password_confirmation" label="Confirm new password" type="password" required autocomplete="new-password" />
                    </div>

                    <div class="flex justify-end">
                        <x-ui.button type="submit">Update password</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Account summary">
                <dl class="space-y-4 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">Role</dt>
                        <dd><x-ui.badge tone="brand">{{ $user->roleLabel() }}</x-ui.badge></dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">Status</dt>
                        <dd><x-ui.badge :tone="$user->status === 'active' ? 'emerald' : 'amber'">{{ ucfirst($user->status) }}</x-ui.badge></dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">Branch</dt>
                        <dd class="font-medium text-slate-900">{{ $user->branch?->name ?? 'Unassigned' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">Email verified</dt>
                        <dd>
                            <x-ui.badge :tone="$user->hasVerifiedEmail() ? 'emerald' : 'amber'">
                                {{ $user->hasVerifiedEmail() ? 'Verified' : 'Pending' }}
                            </x-ui.badge>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">Last login</dt>
                        <dd class="font-medium text-slate-900">{{ $user->last_login_at?->diffForHumans() ?? '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-500">KPI score</dt>
                        <dd class="font-semibold text-slate-900">{{ number_format($user->kpi_score) }} pts</dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card title="Session">
                <p class="text-sm text-slate-500">Sign out of this device when you are done.</p>
                <form method="POST" action="{{ route('logout') }}" class="mt-4">
                    @csrf
                    <x-ui.button type="submit" variant="danger" class="w-full">
                        <x-icon name="logout" class="h-4 w-4" />
                        Sign out
                    </x-ui.button>
                </form>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>

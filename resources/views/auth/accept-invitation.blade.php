<x-layouts.auth title="Accept invitation">
    <div class="mb-8">
        <span class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-600">
            <x-icon name="shield" class="h-6 w-6" />
        </span>
        <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Set your password</h1>
        <p class="mt-2 text-sm text-slate-500">
            Welcome, {{ $user->name }}. Choose a password for <span class="font-semibold text-slate-700">{{ $user->email }}</span> to activate your account.
        </p>
    </div>

    <form method="POST" action="{{ route('invitation.store', $user) }}" class="space-y-5">
        @csrf

        <x-ui.input name="password" label="Password" type="password" required autofocus autocomplete="new-password" />
        <x-ui.input name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />

        <x-ui.button type="submit" class="w-full">Activate account</x-ui.button>
    </form>
</x-layouts.auth>

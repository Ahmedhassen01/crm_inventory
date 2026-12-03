<x-layouts.auth title="Verify email">
    <div class="mb-8">
        <span class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-600">
            <x-icon name="mail" class="h-6 w-6" />
        </span>
        <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Verify your email</h1>
        <p class="mt-2 text-sm text-slate-500">
            We sent a verification link to <span class="font-semibold text-slate-700">{{ auth()->user()?->email }}</span>.
            Open it to activate all account features.
        </p>
    </div>

    @if (session('status') === 'verification-link-sent')
        <x-ui.alert tone="success" class="mb-5">
            A new verification link has been sent to your email address.
        </x-ui.alert>
    @endif

    <div class="space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-ui.button type="submit" class="w-full">Resend verification email</x-ui.button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" variant="secondary" class="w-full">Sign out</x-ui.button>
        </form>
    </div>
</x-layouts.auth>

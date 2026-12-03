<x-layouts.auth title="Forgot password">
    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Reset your password</h1>
        <p class="mt-2 text-sm text-slate-500">Enter your email and we will send you a secure reset link.</p>
    </div>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <x-ui.input name="email" label="Email address" type="email" required autofocus autocomplete="username" placeholder="you@company.com" />

        <x-ui.button type="submit" class="w-full">Email reset link</x-ui.button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-700">Back to sign in</a>
    </p>
</x-layouts.auth>

<x-layouts.auth title="Sign in">
    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Welcome back</h1>
        <p class="mt-2 text-sm text-slate-500">Sign in to your workspace to continue.</p>
    </div>

    @if (session('status'))
        <x-ui.alert tone="info" class="mb-5">{{ session('status') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <x-ui.input name="email" label="Email address" type="email" required autofocus autocomplete="username" placeholder="you@company.com" />
        <x-ui.input name="password" label="Password" type="password" required autocomplete="current-password" placeholder="••••••••" />

        <div class="flex items-center justify-between">
            <x-ui.checkbox name="remember" label="Remember me" />

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700">
                    Forgot password?
                </a>
            @endif
        </div>

        <x-ui.button type="submit" class="w-full">Sign in</x-ui.button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        New customer?
        <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:text-brand-700">Create an account</a>
    </p>

    <div class="mt-8 rounded-xl border border-slate-200 bg-white p-4">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Demo accounts</p>
        <div class="mt-2 space-y-1 text-xs text-slate-600">
            <p><span class="font-semibold text-slate-800">Admin:</span> admin@example.com / password</p>
            <p><span class="font-semibold text-slate-800">Manager:</span> manager@example.com / password</p>
            <p><span class="font-semibold text-slate-800">Employee:</span> employee@example.com / password</p>
            <p><span class="font-semibold text-slate-800">Customer:</span> customer@example.com / password</p>
        </div>
    </div>
</x-layouts.auth>

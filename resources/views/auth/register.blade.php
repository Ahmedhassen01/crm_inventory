<x-layouts.auth title="Create account">
    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Create your customer account</h1>
        <p class="mt-2 text-sm text-slate-500">Track purchases, download invoices and get support in one place.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <x-ui.input name="name" label="Full name" required autofocus autocomplete="name" placeholder="Jane Doe" />
        <x-ui.input name="email" label="Email address" type="email" required autocomplete="username" placeholder="you@company.com" />
        <x-ui.input name="phone" label="Phone number" type="tel" autocomplete="tel" placeholder="+1 555 000 0000" />

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-ui.input name="password" label="Password" type="password" required autocomplete="new-password" />
            <x-ui.input name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />
        </div>

        <x-ui.checkbox name="terms" label="I agree to the terms of service and privacy policy." />

        <x-ui.button type="submit" class="w-full">Create account</x-ui.button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Already have an account?
        <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-700">Sign in</a>
    </p>
</x-layouts.auth>

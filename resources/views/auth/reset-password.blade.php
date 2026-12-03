<x-layouts.auth title="Choose a new password">
    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Choose a new password</h1>
        <p class="mt-2 text-sm text-slate-500">Set a strong password you have not used before.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-ui.input name="email" label="Email address" type="email" :value="$email" required autocomplete="username" />
        <x-ui.input name="password" label="New password" type="password" required autocomplete="new-password" />
        <x-ui.input name="password_confirmation" label="Confirm new password" type="password" required autocomplete="new-password" />

        <x-ui.button type="submit" class="w-full">Reset password</x-ui.button>
    </form>
</x-layouts.auth>

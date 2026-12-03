<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Account' }} · {{ config('app.name', 'CRM') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-slate-100 font-sans">
    <div class="flex min-h-screen">
        {{-- Brand panel --}}
        <aside class="relative hidden w-1/2 flex-col justify-between overflow-hidden bg-slate-900 p-12 lg:flex">
            <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-brand-600/30 blur-3xl"></div>
            <div class="absolute -bottom-32 -left-16 h-96 w-96 rounded-full bg-emerald-500/20 blur-3xl"></div>

            <a href="{{ route('dashboard') }}" class="relative flex items-center gap-3">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-white">
                    <x-icon name="sparkles" class="h-6 w-6" />
                </span>
                <span class="text-lg font-bold tracking-tight text-white">{{ config('app.name', 'CRM') }}</span>
            </a>

            <div class="relative max-w-md">
                <h2 class="text-3xl font-bold leading-tight text-white">
                    Run sales, inventory and customer relationships from one place.
                </h2>
                <p class="mt-4 text-sm leading-relaxed text-slate-300">
                    Role-aware dashboards, stock control, customer follow-ups and KPI tracking — built for teams that move fast.
                </p>

                <div class="mt-8 grid grid-cols-2 gap-4">
                    <div class="rounded-xl border border-white/10 bg-white/5 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Stock accuracy</p>
                        <p class="mt-1 text-lg font-bold text-white">Real-time</p>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/5 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Access control</p>
                        <p class="mt-1 text-lg font-bold text-white">Role-based</p>
                    </div>
                </div>
            </div>

            <p class="relative text-xs text-slate-500">&copy; {{ now()->year }} {{ config('app.name', 'CRM') }}. All rights reserved.</p>
        </aside>

        {{-- Form panel --}}
        <main class="flex w-full flex-col justify-center px-6 py-10 lg:w-1/2 lg:px-16">
            <div class="mx-auto w-full max-w-md">
                <a href="{{ route('dashboard') }}" class="mb-8 flex items-center gap-2.5 lg:hidden">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-brand-600 text-white">
                        <x-icon name="sparkles" class="h-5 w-5" />
                    </span>
                    <span class="text-base font-bold text-slate-900">{{ config('app.name', 'CRM') }}</span>
                </a>

                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>

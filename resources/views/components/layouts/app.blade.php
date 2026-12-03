@php
    $user = auth()->user();

    $main = [];

    if ($user?->isAdmin()) {
        $main[] = ['route' => 'admin.dashboard', 'label' => 'Admin Dashboard', 'icon' => 'dashboard'];
        $main[] = ['route' => 'staff.dashboard', 'label' => 'Sales Workspace', 'icon' => 'cart'];
        $main[] = ['route' => 'products.index', 'label' => 'Products', 'icon' => 'box', 'active' => 'products.*'];
        $main[] = ['route' => 'inventory.index', 'label' => 'Inventory', 'icon' => 'chart', 'active' => 'inventory.*'];
        $main[] = ['route' => 'customers.index', 'label' => 'Customers', 'icon' => 'users', 'active' => 'customers.*'];
        $main[] = ['route' => 'sales.index', 'label' => 'Sales & invoices', 'icon' => 'money', 'active' => 'sales.*'];
        $main[] = ['route' => 'reports.index', 'label' => 'Reports', 'icon' => 'trending', 'active' => 'reports.*'];
        $main[] = ['route' => 'tickets.index', 'label' => 'Support tickets', 'icon' => 'ticket', 'active' => 'tickets.*'];
        $main[] = ['route' => 'suppliers.index', 'label' => 'Suppliers', 'icon' => 'users', 'active' => 'suppliers.*'];
        $main[] = ['route' => 'purchase-orders.index', 'label' => 'Purchase orders', 'icon' => 'cart', 'active' => 'purchase-orders.*'];
        $main[] = ['route' => 'stock-transfers.index', 'label' => 'Stock transfers', 'icon' => 'chart', 'active' => 'stock-transfers.*'];
        $main[] = ['route' => 'branches.index', 'label' => 'Branches', 'icon' => 'box', 'active' => 'branches.*'];
        $main[] = ['route' => 'admin.users.index', 'label' => 'Team & Roles', 'icon' => 'shield', 'active' => 'admin.users.*'];
        $main[] = ['route' => 'settings.edit', 'label' => 'Settings', 'icon' => 'shield', 'active' => 'settings.*'];
    } elseif ($user?->isManager()) {
        $main[] = ['route' => 'manager.dashboard', 'label' => 'Branch Dashboard', 'icon' => 'dashboard'];
        $main[] = ['route' => 'staff.dashboard', 'label' => 'Sales Workspace', 'icon' => 'cart'];
        $main[] = ['route' => 'products.index', 'label' => 'Products', 'icon' => 'box', 'active' => 'products.*'];
        $main[] = ['route' => 'inventory.index', 'label' => 'Inventory', 'icon' => 'chart', 'active' => 'inventory.*'];
        $main[] = ['route' => 'customers.index', 'label' => 'Customers', 'icon' => 'users', 'active' => 'customers.*'];
        $main[] = ['route' => 'sales.index', 'label' => 'Sales & invoices', 'icon' => 'money', 'active' => 'sales.*'];
        $main[] = ['route' => 'reports.index', 'label' => 'Reports', 'icon' => 'trending', 'active' => 'reports.*'];
        $main[] = ['route' => 'tickets.index', 'label' => 'Support tickets', 'icon' => 'ticket', 'active' => 'tickets.*'];
        $main[] = ['route' => 'suppliers.index', 'label' => 'Suppliers', 'icon' => 'users', 'active' => 'suppliers.*'];
        $main[] = ['route' => 'purchase-orders.index', 'label' => 'Purchase orders', 'icon' => 'cart', 'active' => 'purchase-orders.*'];
        $main[] = ['route' => 'stock-transfers.index', 'label' => 'Stock transfers', 'icon' => 'chart', 'active' => 'stock-transfers.*'];
    } elseif ($user?->isEmployee()) {
        $main[] = ['route' => 'staff.dashboard', 'label' => 'My Workspace', 'icon' => 'dashboard'];
        $main[] = ['route' => 'customers.index', 'label' => 'My customers', 'icon' => 'users', 'active' => 'customers.*'];
        $main[] = ['route' => 'sales.index', 'label' => 'My sales', 'icon' => 'money', 'active' => 'sales.*'];
    } elseif ($user?->isCustomer()) {
        $main[] = ['route' => 'customer.dashboard', 'label' => 'My Account', 'icon' => 'dashboard'];
        $main[] = ['route' => 'customer.purchases.index', 'label' => 'Purchase history', 'icon' => 'cart', 'active' => 'customer.purchases.*'];
        $main[] = ['route' => 'customer.tickets.index', 'label' => 'Support tickets', 'icon' => 'ticket', 'active' => 'customer.tickets.*'];
        $main[] = ['route' => 'customer.profile.edit', 'label' => 'My profile', 'icon' => 'user', 'active' => 'customer.profile.*'];
    }

    $account = [
        ['route' => 'profile.edit', 'label' => 'Profile & Security', 'icon' => 'user'],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Dashboard' }} · {{ config('app.name', 'CRM') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-slate-50 font-sans" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen lg:flex">
        {{-- Mobile backdrop --}}
        <div
            x-cloak
            x-show="sidebarOpen"
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-sm lg:hidden"
        ></div>

        {{-- Sidebar --}}
        <aside
            x-cloak
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col bg-slate-900 transition-transform duration-200 ease-in-out lg:static lg:translate-x-0"
        >
            <div class="flex h-16 items-center justify-between px-5">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-brand-600 text-white">
                        <x-icon name="sparkles" class="h-5 w-5" />
                    </span>
                    <span class="text-base font-bold tracking-tight text-white">{{ config('app.name', 'CRM') }}</span>
                </a>

                <button type="button" @click="sidebarOpen = false" class="text-slate-400 hover:text-white lg:hidden" aria-label="Close navigation">
                    <x-icon name="close" class="h-5 w-5" />
                </button>
            </div>

            <nav class="scrollbar-thin flex-1 space-y-6 overflow-y-auto px-3 py-4">
                <div>
                    <p class="px-3 pb-2 text-[0.68rem] font-semibold uppercase tracking-widest text-slate-500">Workspace</p>
                    <div class="space-y-1">
                        @foreach ($main as $item)
                            <a
                                href="{{ route($item['route']) }}"
                                class="sidebar-link {{ request()->routeIs($item['active'] ?? $item['route']) ? 'sidebar-link-active' : '' }}"
                            >
                                <x-icon :name="$item['icon']" class="h-5 w-5" />
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <div>
                    <p class="px-3 pb-2 text-[0.68rem] font-semibold uppercase tracking-widest text-slate-500">Account</p>
                    <div class="space-y-1">
                        @foreach ($account as $item)
                            <a
                                href="{{ route($item['route']) }}"
                                class="sidebar-link {{ request()->routeIs($item['active'] ?? $item['route']) ? 'sidebar-link-active' : '' }}"
                            >
                                <x-icon :name="$item['icon']" class="h-5 w-5" />
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </nav>

            <div class="border-t border-white/10 p-3">
                <div class="flex items-center gap-3 rounded-lg bg-white/5 px-3 py-2.5">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-brand-600 text-sm font-bold text-white">
                        {{ str($user?->name ?? 'U')->substr(0, 1)->upper() }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-white">{{ $user?->name }}</p>
                        <p class="truncate text-xs text-slate-400">{{ $user?->roleLabel() }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-slate-400 transition hover:text-white" title="Sign out" aria-label="Sign out">
                            <x-icon name="logout" class="h-5 w-5" />
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Main column --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur">
                <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                    <button type="button" @click="sidebarOpen = true" class="text-slate-500 hover:text-slate-900 lg:hidden" aria-label="Open navigation">
                        <x-icon name="menu" class="h-6 w-6" />
                    </button>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $title ?? 'Dashboard' }}</p>
                        <p class="truncate text-xs text-slate-500">{{ now()->format('l, F j, Y') }}</p>
                    </div>

                    <button type="button" class="relative hidden rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 sm:inline-flex" aria-label="Notifications">
                        <x-icon name="bell" class="h-5 w-5" />
                        <span class="absolute right-1.5 top-1.5 h-2 w-2 rounded-full bg-rose-500 ring-2 ring-white"></span>
                    </button>

                    <div class="relative" x-data="{ open: false }">
                        <button
                            type="button"
                            @click="open = ! open"
                            class="flex items-center gap-2 rounded-lg p-1.5 transition hover:bg-slate-100"
                        >
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-slate-900 text-xs font-bold text-white">
                                {{ str($user?->name ?? 'U')->substr(0, 1)->upper() }}
                            </span>
                            <span class="hidden text-left sm:block">
                                <span class="block text-sm font-semibold leading-tight text-slate-900">{{ $user?->name }}</span>
                                <span class="block text-xs leading-tight text-slate-500">{{ $user?->roleLabel() }}</span>
                            </span>
                            <x-icon name="chevron-down" class="hidden h-4 w-4 text-slate-400 sm:block" />
                        </button>

                        <div
                            x-cloak
                            x-show="open"
                            @click.outside="open = false"
                            x-transition
                            class="absolute right-0 z-50 mt-2 w-56 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-raised"
                        >
                            <div class="border-b border-slate-100 px-4 py-3">
                                <p class="text-sm font-semibold text-slate-900">{{ $user?->name }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $user?->email }}</p>
                            </div>
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50">
                                <x-icon name="user" class="h-4 w-4" /> Profile & security
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2 px-4 py-2.5 text-left text-sm text-rose-600 hover:bg-rose-50">
                                    <x-icon name="logout" class="h-4 w-4" /> Sign out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto w-full max-w-7xl space-y-6">
                    @if (session('success'))
                        <x-ui.alert tone="success" dismissible>{{ session('success') }}</x-ui.alert>
                    @endif

                    @if (session('error'))
                        <x-ui.alert tone="error" dismissible>{{ session('error') }}</x-ui.alert>
                    @endif

                    @if (session('status'))
                        <x-ui.alert tone="info" dismissible>{{ session('status') }}</x-ui.alert>
                    @endif

                    @if ($user && ! $user->hasVerifiedEmail())
                        <x-ui.alert tone="warning">
                            Your email address is not verified.
                            <form method="POST" action="{{ route('verification.send') }}" class="mt-2">
                                @csrf
                                <button type="submit" class="font-semibold underline underline-offset-2">Resend verification email</button>
                            </form>
                        </x-ui.alert>
                    @endif

                    {{ $header ?? '' }}

                    {{ $slot }}
                </div>
            </main>

            <footer class="border-t border-slate-200 bg-white px-4 py-4 text-center text-xs text-slate-400 sm:px-6 lg:px-8">
                &copy; {{ now()->year }} {{ config('app.name', 'CRM') }}. All rights reserved.
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>

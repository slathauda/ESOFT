<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Simple Inventory</title>

    <!-- Tailwind CSS (CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Alpine.js (CDN) -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        /* Mobile Bottom Nav Padding Fix */
        @media (max-width: 1024px) {
            body { padding-bottom: 4rem; }
        }
    </style>
</head>
@php
    $isPosLayout = request()->routeIs('invoices.pos');
    $isEmbedded = request()->boolean('embed');
    $isFullScreenPos = $isPosLayout && \App\Models\Setting::get('pos.screen_layout', 'layout_01') === 'layout_02';
@endphp
<body
    x-data="{ mobileMenuOpen: false }"
    @keydown.escape.window="mobileMenuOpen = false"
    class="bg-gray-50 text-gray-800 font-sans antialiased flex flex-col {{ $isEmbedded ? '' : 'lg:flex-row' }} min-h-screen text-sm md:text-base leading-relaxed {{ $isPosLayout ? 'is-pos-page' : '' }}"
>

@php $user = auth()->user(); @endphp

    @if(!$isEmbedded)
    <!-- Mobile: full menu (hamburger + slide-out drawer) -->
    <header class="lg:hidden fixed top-0 left-0 right-0 z-40 h-14 bg-white/95 backdrop-blur border-b border-gray-200 flex items-center px-3 shadow-sm">
        <button
            type="button"
            @click="mobileMenuOpen = true"
            class="p-2 -ml-1 rounded-lg text-gray-700 hover:bg-gray-100 active:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500/40"
            aria-label="Open full menu"
        >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
            </svg>
        </button>
        <span class="ml-2 font-semibold text-gray-800 truncate">INWED POS</span>
        @if($user)
            <div class="ml-auto flex items-center gap-2">
                <span class="text-xs text-gray-500 hidden sm:inline truncate max-w-[120px]">{{ $user->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-xs text-red-500 hover:text-red-700 px-2 py-1">Logout</button>
                </form>
            </div>
        @endif
    </header>

    <div
        x-show="mobileMenuOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="lg:hidden fixed inset-0 bg-black/40 z-[60]"
        @click="mobileMenuOpen = false"
        x-cloak
    ></div>

    <aside
        x-show="mobileMenuOpen"
        x-transition:enter="transition transform ease-out duration-200"
        x-transition:enter-start="-translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition transform ease-in duration-150"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full"
        class="lg:hidden fixed inset-y-0 left-0 z-[70] w-[min(20rem,88vw)] max-w-full bg-white shadow-xl flex flex-col border-r border-gray-100"
        role="dialog"
        aria-modal="true"
        aria-label="Full navigation menu"
        x-cloak
    >
        <div class="p-4 border-b border-gray-100 flex items-center justify-between shrink-0">
            <div>
                <p class="font-bold text-blue-600">INWED POS</p>
                @if($user)
                    <p class="text-[10px] text-gray-400 font-medium">{{ $user->name }} &middot; {{ str_replace('_', ' ', ucfirst($user->role)) }}</p>
                @endif
            </div>
            <button
                type="button"
                @click="mobileMenuOpen = false"
                class="p-2 rounded-lg text-gray-500 hover:bg-gray-100"
                aria-label="Close menu"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        <nav class="flex-1 overflow-y-auto p-3 space-y-1 pb-safe">
            <p class="px-3 pt-1 text-[10px] font-bold text-gray-400 uppercase tracking-wider">Navigate</p>
            <a href="/" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('/') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">Dashboard</a>

            @if($user && !$user->isCashier())
            <a href="{{ route('suppliers.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('suppliers*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">Suppliers</a>
            <a href="{{ route('supplier-payments.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2 ml-3 rounded-lg text-sm {{ request()->is('supplier-payments*') ? 'bg-blue-50 text-blue-700 font-medium' : 'text-gray-500 hover:bg-gray-50' }}">↳ Payments</a>
            <a href="{{ route('banks.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2 ml-3 rounded-lg text-sm {{ request()->is('banks*') ? 'bg-blue-50 text-blue-700 font-medium' : 'text-gray-500 hover:bg-gray-50' }}">↳ Banks</a>
            <a href="{{ route('customers.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('customers*') || request()->is('customer-types*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">Customers</a>
            <a href="{{ route('customer-types.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2 ml-3 rounded-lg text-sm {{ request()->is('customer-types*') ? 'bg-blue-50 text-blue-700 font-medium' : 'text-gray-500 hover:bg-gray-50' }}">↳ Types</a>
            <a href="{{ route('categories.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('categories*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">Categories</a>
            <a href="{{ route('brands.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('brands*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">Brands</a>
            <a href="{{ route('products.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('products*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">Products</a>
            <a href="{{ route('grns.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('grns*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">GRN</a>
            @endif

            <a href="{{ route('stock.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('stock*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">Stock</a>
            <a href="{{ route('invoices.create') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('invoices*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">Invoices</a>
            <a href="{{ route('returns.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('returns*') ? 'bg-rose-50 text-rose-700' : 'text-gray-700 hover:bg-gray-50' }}">Returns</a>
            <a href="{{ route('cash-registry.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('cash-registry*') ? 'bg-orange-50 text-orange-700' : 'text-gray-700 hover:bg-gray-50' }}">Cash Registry</a>

            @if($user && !$user->isCashier())
            <a href="{{ route('expenses.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('expenses*') && !request()->is('expense-categories*') ? 'bg-red-50 text-red-800' : 'text-red-600 hover:bg-red-50' }}">Expenses</a>
            <a href="{{ route('expense-categories.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('expense-categories*') ? 'bg-red-50 text-red-800' : 'text-gray-700 hover:bg-gray-50' }}">Expense categories</a>
            @endif

            @if($user && !$user->isCashier())
            <div class="pt-3 mt-2 border-t border-gray-100">
                <p class="px-3 mb-1 text-[10px] font-bold text-gray-400 uppercase tracking-wider">Reports</p>
                <a href="{{ route('reports.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->routeIs('reports.*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">Reports</a>
            </div>
            @endif

            {{-- Settings --}}
            <div class="pt-3 mt-2 border-t border-gray-100">
                <p class="px-3 mb-1 text-[10px] font-bold text-gray-400 uppercase tracking-wider">Settings</p>
                @if($user && $user->canManageUsers())
                    <a href="{{ route('settings.users.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('settings/users*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">User Management</a>
                    <a href="{{ route('settings.products.import') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('settings/products/import*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">Product Import</a>
                    <a href="{{ route('settings.opening-balance.import') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('settings/opening-balance/import*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">Opening Balance Import</a>
                    <a href="{{ route('settings.barcode.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('settings/barcode*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">Barcode Settings</a>
                    <a href="{{ route('settings.printer.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('settings/printer*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">Printer Settings</a>
                    <a href="{{ route('settings.invoice.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('settings/invoice*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">Invoice Settings</a>
                    <a href="{{ route('settings.pos.index') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('settings/pos*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">POS Settings</a>
                @endif
                <a href="{{ route('profile.edit') }}" @click="mobileMenuOpen = false" class="block px-3 py-2.5 rounded-lg text-sm font-medium {{ request()->is('profile*') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">Profile</a>
            </div>

            {{-- Logout --}}
            @if($user)
            <div class="pt-2 mt-1 border-t border-gray-100">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" @click="mobileMenuOpen = false" class="w-full text-left px-3 py-2.5 rounded-lg text-sm font-medium text-red-600 hover:bg-red-50 transition-colors">
                        Sign out
                    </button>
                </form>
            </div>
            @endif
        </nav>
    </aside>

    <!-- Desktop Sidebar (icon-only on POS for maximum workspace) -->
    <aside class="{{ $isFullScreenPos ? 'hidden' : 'hidden lg:flex' }} lg:flex-col {{ $isPosLayout ? 'w-16' : 'w-64' }} h-screen max-h-screen bg-white border-r shadow-sm fixed inset-y-0 left-0 z-10 transition-all duration-200 min-h-0">
        <div class="shrink-0 {{ $isPosLayout ? 'p-2' : 'p-5' }} border-b flex flex-col items-center justify-center">
            @if($isPosLayout)
                <a href="{{ route('invoices.pos') }}" title="POS" class="w-10 h-10 rounded-xl bg-blue-600 text-white font-bold text-sm flex items-center justify-center shrink-0">POS</a>
                <span class="sr-only">INWED POS v2.0.2</span>
            @else
                <h1 class="text-lg font-bold text-blue-600">INWED POS</h1>
                <span class="text-[11px] text-gray-400 mt-0.5 font-medium">v2.0.2</span>
            @endif
        </div>
        <nav class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden {{ $isPosLayout ? 'px-1.5' : 'px-2.5' }} py-3 space-y-0.5 pb-4">

            {{-- Dashboard --}}
            <a href="/" title="Dashboard" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->is('/') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Dashboard</span>
            </a>

            {{-- Admin+ only sections --}}
            @if($user && !$user->isCashier())
            <a href="{{ route('suppliers.index') }}" title="Suppliers" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->is('suppliers*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Suppliers</span>
            </a>
            <a href="{{ route('supplier-payments.index') }}" title="Supplier payments" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2 pl-6 pr-2.5' }} py-1.5 rounded-lg text-[12px] leading-snug hover:bg-gray-100 {{ request()->is('supplier-payments*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-600' }}">
                <svg class="w-3.5 h-3.5 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Payments</span>
            </a>
            <a href="{{ route('banks.index') }}" title="Banks" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2 pl-6 pr-2.5' }} py-1.5 rounded-lg text-[12px] leading-snug hover:bg-gray-100 {{ request()->is('banks*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-600' }}">
                <svg class="w-3.5 h-3.5 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Banks</span>
            </a>
            <a href="{{ route('customers.index') }}" title="Customers" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->is('customers*') || request()->is('customer-types*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Customers</span>
            </a>
            <a href="{{ route('customer-types.index') }}" title="Customer types" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2 pl-6 pr-2.5' }} py-1.5 rounded-lg text-[12px] leading-snug hover:bg-gray-100 {{ request()->is('customer-types*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-600' }}">
                <svg class="w-3.5 h-3.5 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Types</span>
            </a>
            <a href="{{ route('categories.index') }}" title="Categories" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->is('categories*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Categories</span>
            </a>
            <a href="{{ route('brands.index') }}" title="Brands" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->is('brands*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Brands</span>
            </a>
            <a href="{{ route('products.index') }}" title="Products" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->is('products*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Products</span>
            </a>
            <a href="{{ route('grns.index') }}" title="GRN" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->is('grns*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span class="{{ $isPosLayout ? 'sr-only' : '' }}">GRN</span>
            </a>
            @endif

            {{-- Stock & Invoices: all roles --}}
            <a href="{{ route('stock.index') }}" title="Stock" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->is('stock*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
                <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Stock</span>
            </a>
            <a href="{{ route('invoices.create') }}" title="Invoices" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->is('invoices*') && !request()->routeIs('invoices.pos') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v3m-7 11l3-3m0 0l3 3m-3-3v6M9 14l-3-3m0 0l-3 3m3-3v6"></path></svg>
                <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Invoices</span>
            </a>
            <a href="{{ route('invoices.pos') }}" title="POS" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2 pl-6 pr-2.5' }} py-1.5 rounded-lg text-[12px] leading-snug hover:bg-gray-100 {{ request()->routeIs('invoices.pos') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-600' }}">
                <svg class="w-3.5 h-3.5 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h5M5 6h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z"></path></svg>
                <span class="{{ $isPosLayout ? 'sr-only' : '' }}">POS</span>
            </a>
            <a href="{{ route('returns.index') }}" title="Returns" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-rose-50 {{ request()->is('returns*') ? 'bg-rose-50 text-rose-700 font-semibold' : 'text-gray-700' }}">
                <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"></path></svg>
                <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Returns</span>
            </a>
            <a href="{{ route('cash-registry.index') }}" title="Cash Registry" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-orange-50 {{ request()->is('cash-registry*') ? 'bg-orange-50 text-orange-700 font-semibold' : 'text-gray-700' }}">
                <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Cash Registry</span>
            </a>

            {{-- Expenses & Reports: admin+ only --}}
            @if($user && !$user->isCashier())
            <a href="{{ route('expenses.index') }}" title="Expenses" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug text-red-600 hover:bg-red-50 hover:text-red-700 {{ request()->is('expenses*') || request()->is('expense-categories*') ? 'bg-red-50 text-red-800 font-semibold' : '' }}">
                <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Expenses</span>
            </a>
            <div class="pt-2 mt-1.5 border-t border-gray-100">
                <p class="{{ $isPosLayout ? 'sr-only' : 'px-2.5 mb-1 text-[9px] font-bold text-gray-400 uppercase tracking-wider' }}">Reports</p>
                <a href="{{ route('reports.index') }}" title="Reports" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->routeIs('reports.*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                    <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                    <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Reports</span>
                </a>
            </div>
            @endif

            {{-- Settings section --}}
            <div class="pt-2 mt-1.5 border-t border-gray-100">
                <p class="{{ $isPosLayout ? 'sr-only' : 'px-2.5 mb-1 text-[9px] font-bold text-gray-400 uppercase tracking-wider' }}">Settings</p>

                @if($user && $user->canManageUsers())
                    <a href="{{ route('settings.users.index') }}" title="User management" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->is('settings/users*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                        <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                        <span class="{{ $isPosLayout ? 'sr-only' : '' }}">User Management</span>
                    </a>
                    <a href="{{ route('settings.products.import') }}" title="Product import" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->is('settings/products/import*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                        <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                        <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Product Import</span>
                    </a>
                    <a href="{{ route('settings.opening-balance.import') }}" title="Opening balance import" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->is('settings/opening-balance/import*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                        <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"></path></svg>
                        <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Opening Balance Import</span>
                    </a>
                    <a href="{{ route('settings.barcode.index') }}" title="Barcode settings" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->is('settings/barcode*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                        <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                        <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Barcode Settings</span>
                    </a>
                    <a href="{{ route('settings.printer.index') }}" title="Printer settings" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->is('settings/printer*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                        <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Printer Settings</span>
                    </a>
                    <a href="{{ route('settings.invoice.index') }}" title="Invoice settings" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->is('settings/invoice*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                        <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Invoice Settings</span>
                    </a>
                    <a href="{{ route('settings.pos.index') }}" title="POS settings" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->is('settings/pos*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                        <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 11h.01M12 11h.01M15 11h.01M4 19h16a2 2 0 002-2V7a2 2 0 00-2-2H4a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span class="{{ $isPosLayout ? 'sr-only' : '' }}">POS Settings</span>
                    </a>
                @endif

                <a href="{{ route('profile.edit') }}" title="Profile" class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug hover:bg-gray-100 {{ request()->is('profile*') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-700' }}">
                    <svg class="w-4 h-4 shrink-0 text-current opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                    <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Profile</span>
                </a>
            </div>

            {{-- User info + logout --}}
            @if($user)
            <div class="pt-2 mt-1 border-t border-gray-100">
                <div class="flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 mb-1" title="{{ $user->name }}">
                    <div class="w-7 h-7 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-xs shrink-0">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 {{ $isPosLayout ? 'hidden' : '' }}">
                        <p class="text-[12px] font-semibold text-gray-700 truncate">{{ $user->name }}</p>
                        <p class="text-[10px] text-gray-400">{{ str_replace('_', ' ', ucfirst($user->role)) }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Sign out" class="w-full flex items-center {{ $isPosLayout ? 'justify-center px-0' : 'gap-2.5 px-2.5' }} py-2 rounded-lg text-[13px] leading-snug text-red-600 hover:bg-red-50 transition-colors">
                        <svg class="w-4 h-4 shrink-0 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                        <span class="{{ $isPosLayout ? 'sr-only' : '' }}">Sign out</span>
                    </button>
                </form>
            </div>
            @endif

        </nav>
    </aside>
    @endif

    <!-- Main Content Area -->
    <main class="flex-1 w-full min-w-0 {{ $isEmbedded || $isFullScreenPos ? '' : ($isPosLayout ? 'lg:ml-16' : 'lg:ml-64') }} {{ $isFullScreenPos ? 'p-0' : 'px-3' }} {{ $isEmbedded ? 'pt-3 pb-3 sm:px-4 sm:pt-4 sm:pb-4 lg:px-6 lg:pt-6 lg:pb-6' : ($isFullScreenPos ? '' : 'pt-14 pb-6 sm:px-4 sm:pt-16 sm:pb-8') }} {{ $isEmbedded || $isFullScreenPos ? '' : ($isPosLayout ? 'lg:px-4 lg:pt-4 lg:pb-0 lg:overflow-hidden' : 'lg:px-8 lg:pt-8 lg:pb-10') }}">
        @yield('content')
    </main>

    @if(!$isEmbedded)
    <!-- Mobile Bottom Navigation -->
    <nav class="lg:hidden fixed bottom-0 inset-x-0 bg-white border-t border-gray-200 shadow-lg z-50 flex justify-between items-stretch px-1 pb-safe pt-2 text-[10px] sm:text-xs">
        <a href="/" class="flex flex-col items-center justify-center py-2 flex-1 min-w-0 text-center {{ request()->is('/') ? 'text-blue-600 font-semibold' : 'text-gray-500' }}">
            <svg class="w-5 h-5 mb-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            <span class="leading-tight">Home</span>
        </a>
        <a href="{{ route('invoices.create') }}" class="flex flex-col items-center justify-center py-2 flex-1 min-w-0 text-center {{ request()->is('invoices*') ? 'text-blue-600 font-semibold' : 'text-gray-500' }}">
            <svg class="w-5 h-5 mb-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v3m-7 11l3-3m0 0l3 3m-3-3v6M9 14l-3-3m0 0l-3 3m3-3v6"></path></svg>
            <span class="leading-tight">Invoices</span>
        </a>
        <a href="{{ route('stock.index') }}" class="flex flex-col items-center justify-center py-2 flex-1 min-w-0 text-center {{ request()->is('stock*') ? 'text-blue-600 font-semibold' : 'text-gray-500' }}">
            <svg class="w-5 h-5 mb-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>
            <span class="leading-tight">Stock</span>
        </a>
        @if($user && !$user->isCashier())
        <a href="{{ route('expenses.index') }}" class="flex flex-col items-center justify-center py-2 flex-1 min-w-0 text-center {{ request()->is('expenses*') || request()->is('expense-categories*') ? 'text-red-700 font-semibold' : 'text-red-600' }}">
            <svg class="w-5 h-5 mb-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            <span class="leading-tight">Expenses</span>
        </a>
        <a href="{{ route('reports.index') }}" class="flex flex-col items-center justify-center py-2 flex-1 min-w-0 text-center {{ request()->routeIs('reports.*') ? 'text-blue-600 font-semibold' : 'text-gray-500' }}">
            <svg class="w-5 h-5 mb-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
            <span class="leading-tight">Reports</span>
        </a>
        @else
        <a href="{{ route('profile.edit') }}" class="flex flex-col items-center justify-center py-2 flex-1 min-w-0 text-center {{ request()->is('profile*') ? 'text-blue-600 font-semibold' : 'text-gray-500' }}">
            <svg class="w-5 h-5 mb-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
            <span class="leading-tight">Profile</span>
        </a>
        @endif
    </nav>
    @endif

    <x-toast />
</body>
</html>

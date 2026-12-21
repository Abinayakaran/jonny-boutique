@props(['title' => 'Admin', 'heading' => null, 'subheading' => null])
@php
    $user = auth()->user();
    $nav = [
        ['Overview', [
            ['admin.dashboard', 'Dashboard', 'dashboard', null, 'admin.dashboard'],
            ['admin.analytics', 'Analytics', 'chart', 'analytics.view', 'admin.analytics*'],
        ]],
        ['Shop', [
            ['admin.orders.index', 'Orders', 'receipt', 'orders.manage', 'admin.orders.*'],
            ['admin.customers.index', 'Customers', 'users', 'orders.manage', 'admin.customers.*'],
            ['admin.stock.index', 'Stock', 'layers', 'catalog.manage', 'admin.stock.*'],
        ]],
        ['Catalogue', [
            ['admin.products.index', 'Products', 'box', 'catalog.manage', 'admin.products.*'],
            ['admin.categories.index', 'Categories', 'folder', 'catalog.manage', 'admin.categories.*'],
            ['admin.reviews.index', 'Reviews', 'sparkle', 'catalog.manage', 'admin.reviews.*'],
            ['admin.marketplaces', 'Marketplace links', 'link', 'catalog.manage', 'admin.marketplaces'],
            ['admin.imports.index', 'Import & export', 'download', 'catalog.manage', 'admin.imports.*'],
        ]],
        ['Content', [
            ['admin.home.edit', 'Home page', 'dashboard', 'content.manage', 'admin.home.*'],
            ['admin.banners.index', 'Home banners', 'image', 'content.manage', 'admin.banners.*'],
            ['admin.pages.index', 'Pages', 'file', 'content.manage', 'admin.pages.*'],
        ]],
        ['Administration', [
            ['admin.settings', 'Store settings', 'settings', 'settings.manage', 'admin.settings*'],
            ['admin.integrations.index', 'Marketplace connections', 'store', 'settings.manage', 'admin.integrations.*'],
            ['admin.users.index', 'Team & roles', 'users', 'users.manage', 'admin.users.*'],
            ['admin.activity', 'Activity log', 'clock', 'audit.view', 'admin.activity'],
            ['admin.security', 'My security', 'lock', null, 'admin.security'],
        ]],
    ];
@endphp
<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#132569">
    <title>{{ $title }} · Style Journey Admin</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="min-h-screen bg-[#fbf8f1] text-ink" x-data="toggle">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[100] focus:rounded-full focus:bg-white focus:px-4 focus:py-2">Skip to content</a>

    {{-- Mobile top bar --}}
    <div class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-line bg-white px-4 lg:hidden">
        <button type="button" class="-ml-2 rounded-full p-2 text-ink hover:bg-brand-50" @click="toggle" aria-label="Open navigation" :aria-expanded="open">
            <x-icon name="menu" class="size-6" />
        </button>
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 text-ink">
            <img src="{{ asset('images/logo-128.png') }}" alt="" width="32" height="32" class="size-8 shrink-0 rounded-full">
            <span class="text-[17px] font-bold">Style <span class="text-gold-shine">Journey</span></span>
        </a>
        <a href="{{ route('home') }}" class="rounded-full p-2 text-ink hover:bg-brand-50" aria-label="View store" target="_blank" rel="noopener"><x-icon name="external" class="size-5" /></a>
    </div>

    {{-- Backdrop for mobile drawer --}}
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-ink/40 lg:hidden" @click="close"></div>

    <aside class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-line bg-white transition-transform duration-300 lg:translate-x-0"
           :class="open ? 'translate-x-0' : '-translate-x-full'" aria-label="Admin navigation">
        <div class="flex h-[76px] items-center justify-between px-5">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 text-ink">
                <img src="{{ asset('images/logo-128.png') }}" alt="" width="40" height="40" class="size-10 shrink-0 rounded-full">
                <span class="leading-none">
                    <span class="block text-[17px] font-bold">Style <span class="text-gold-shine">Journey</span></span>
                    <span class="script mt-0.5 block text-[18px] text-gold">Admin studio</span>
                </span>
            </a>
            <button type="button" class="rounded-full p-1.5 text-ink hover:bg-brand-50 lg:hidden" @click="close" aria-label="Close navigation"><x-icon name="close" /></button>
        </div>

        <nav class="flex-1 space-y-5 overflow-y-auto px-3 pb-6 pt-3">
            @foreach ($nav as [$group, $items])
                @php $visible = array_filter($items, fn ($i) => $i[3] === null || $user->can($i[3])); @endphp
                @if ($visible)
                    <div>
                        <p class="mb-1.5 px-4 text-[11px] font-semibold uppercase tracking-[0.16em] text-gold">{{ $group }}</p>
                        <ul class="space-y-1">
                            @foreach ($visible as [$route, $label, $icon, $ability, $pattern])
                                @php $active = request()->routeIs($pattern); @endphp
                                <li>
                                    <a href="{{ route($route) }}" @class(['admin-nav-link', 'admin-nav-active' => $active]) @if ($active) aria-current="page" @endif>
                                        <x-icon :name="$icon" class="size-[18px] shrink-0" /> {{ $label }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach
        </nav>

        <div class="border-t border-line p-3">
            <div class="flex items-center gap-3 rounded-2xl bg-blushbg px-3 py-2.5">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-700 text-sm font-bold uppercase text-white">{{ mb_substr($user->name, 0, 1) }}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-ink">{{ $user->name }}</p>
                    <p class="truncate text-xs text-muted">{{ $user->role->label() }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-full p-2 text-muted hover:bg-white hover:text-brand-700" aria-label="Sign out" title="Sign out"><x-icon name="logout" class="size-5" /></button>
                </form>
            </div>
        </div>
    </aside>

    <div class="lg:pl-64">
        {{-- Desktop top bar --}}
        <div class="sticky top-0 z-20 hidden h-[76px] items-center justify-between border-b border-line bg-white/90 px-8 backdrop-blur lg:flex">
            <p class="text-sm text-muted">{{ now()->format('l, j F Y') }}</p>
            <div class="flex items-center gap-3">
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="inline-flex h-10 items-center gap-2 rounded-full border border-line px-5 text-sm font-medium text-ink transition hover:border-brand-700 hover:text-brand-700">
                    <x-icon name="external" class="size-4" /> View storefront
                </a>
                <a href="{{ route('admin.security') }}" class="grid size-10 place-items-center rounded-full bg-brand-700 text-sm font-bold uppercase text-white" title="My security" aria-label="My security">{{ mb_substr($user->name, 0, 1) }}</a>
            </div>
        </div>

        <main id="main" class="mx-auto max-w-[1400px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            @if ($heading || isset($actions))
                <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                    <div class="min-w-0">
                        @isset($breadcrumb)<div class="mb-1 text-sm text-muted">{{ $breadcrumb }}</div>@endisset
                        <h1 class="text-[1.7rem] font-bold tracking-tight text-ink">{{ $heading ?? $title }}</h1>
                        @if ($subheading)<p class="mt-1 text-sm text-muted">{{ $subheading }}</p>@endif
                    </div>
                    @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
                </div>
            @endif

            @foreach (['success' => 'border-brand-500/30 bg-brand-50 text-brand-800', 'status' => 'border-brand-500/30 bg-brand-50 text-brand-800', 'warning' => 'border-amber-300 bg-amber-50 text-amber-900', 'error' => 'border-red-200 bg-red-50 text-deal'] as $key => $style)
                @if (session($key))
                    <div class="mb-5 flex items-start gap-3 rounded-2xl border px-4 py-3 text-sm {{ $style }}" role="status">
                        <x-icon :name="$key === 'warning' || $key === 'error' ? 'alert' : 'check'" class="mt-0.5 size-4 shrink-0" />
                        <span>{{ session($key) === 'two-factor-authentication-enabled' ? 'Scan the QR code below, then confirm with a code from your app.' : (session($key) === 'two-factor-authentication-confirmed' ? 'Two-factor authentication is now active on your account.' : (session($key) === 'two-factor-authentication-disabled' ? 'Two-factor authentication has been turned off.' : (session($key) === 'recovery-codes-generated' ? 'New recovery codes generated. Store them somewhere safe.' : (session($key) === 'password-updated' ? 'Your password has been changed.' : session($key))))) }}</span>
                    </div>
                @endif
            @endforeach

            @if ($errors->any())
                <div class="mb-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-deal" role="alert">
                    <p class="font-semibold">Please fix the highlighted {{ Str::plural('field', $errors->count()) }}:</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach (array_slice($errors->all(), 0, 6) as $message)<li>{{ $message }}</li>@endforeach
                    </ul>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</body>
</html>

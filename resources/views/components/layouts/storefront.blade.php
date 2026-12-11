@props(['seo' => null])
<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1a463b">
    <meta name="format-detection" content="telephone=no">
    <x-seo.head :seo="$seo ?? \App\Support\Seo\SeoData::make($settings['site_name'])" :settings="$settings" />
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-512.png') }}">
    @stack('preload')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-[100] focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:shadow-lift">Skip to content</a>

    @include('partials.header')

    <main id="main" class="flex-1">
        @if (session('bag_status'))
            <div class="container-page pt-3" role="status">
                <p class="flex items-center gap-3 rounded-2xl bg-[linear-gradient(110deg,#2a0614,#8f1747_60%,#ff5c8a)] px-4 py-3 text-sm font-medium text-white shadow-card">
                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-white/15"><x-icon name="bag" class="size-4" /></span>
                    <span class="flex-1">{{ session('bag_status') }}</span>
                    @if (session('bag_added'))
                        <a href="{{ route('cart.index') }}" class="shrink-0 rounded-full bg-white px-4 py-1.5 text-[13px] font-semibold text-brand-800 transition hover:bg-brand-50">View bag</a>
                    @endif
                </p>
            </div>
        @endif
        {{ $slot }}
    </main>

    @include('partials.footer')
    @stack('scripts')
</body>
</html>

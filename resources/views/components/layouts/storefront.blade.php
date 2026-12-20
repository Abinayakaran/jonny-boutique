@props(['seo' => null])
<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#06103a">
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
                <p class="flex items-center gap-3 rounded-2xl bg-[linear-gradient(110deg,#06103a,#132569_60%,#e0a93b)] px-4 py-3 text-sm font-medium text-white shadow-card">
                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-white/15"><x-icon name="bag" class="size-4" /></span>
                    <span class="flex-1">{{ session('bag_status') }}</span>
                    @if (session('bag_added'))
                        <a href="{{ route('cart.index') }}" class="shrink-0 rounded-full bg-white px-4 py-1.5 text-[13px] font-semibold text-brand-800 transition hover:bg-brand-50">View cart</a>
                    @endif
                </p>
            </div>
        @endif
        {{ $slot }}
    </main>

    @include('partials.footer')

    @php
        $waDigits = preg_replace('/\D/', '', $settings['contact_phone'] ?? '');
        if (strlen($waDigits) === 10) { $waDigits = '91'.$waDigits; }
    @endphp
    @if ($waDigits)
        {{-- Floating WhatsApp chat button; sits above the mobile buy bar on product pages --}}
        <a href="https://wa.me/{{ $waDigits }}?text={{ rawurlencode('Hi '.$settings['site_name'].', I have a question.') }}"
           target="_blank" rel="noopener"
           aria-label="Chat with us on WhatsApp"
           title="Chat with us on WhatsApp"
           class="fixed right-4 z-50 grid size-14 place-items-center rounded-full bg-[#25D366] text-white shadow-lift transition hover:scale-105 hover:bg-[#1ebe5b] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#25D366] sm:right-6 {{ request()->routeIs('product.show') ? 'bottom-32 lg:bottom-6' : 'bottom-5 sm:bottom-6' }}"
           style="margin-bottom: env(safe-area-inset-bottom)">
            <svg viewBox="0 0 32 32" class="size-8" fill="currentColor" aria-hidden="true"><path d="M16.04 3C9.4 3 4 8.36 4 14.96c0 2.12.56 4.18 1.62 6L4 29l8.26-2.16a12.1 12.1 0 0 0 3.78.6h.01C22.68 27.44 28 22.08 28 15.48 28 8.86 22.68 3 16.04 3Zm0 21.9h-.01a10 10 0 0 1-5.1-1.4l-.36-.22-4.9 1.28 1.3-4.78-.24-.38a9.9 9.9 0 0 1-1.52-5.3c0-5.5 4.5-9.98 10.04-9.98 2.68 0 5.2 1.04 7.1 2.94a9.9 9.9 0 0 1 2.94 7.06c0 5.5-4.5 9.98-10.04 9.98Zm5.5-7.48c-.3-.15-1.78-.88-2.06-.98-.27-.1-.47-.15-.67.15-.2.3-.77.98-.94 1.18-.17.2-.35.22-.65.07-.3-.15-1.27-.47-2.42-1.49a9.1 9.1 0 0 1-1.67-2.08c-.18-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.18.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.6-.92-2.2-.24-.58-.49-.5-.67-.5h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.2 5.08 4.48.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.78-.73 2.03-1.43.25-.7.25-1.3.17-1.43-.07-.12-.27-.2-.57-.35Z"/></svg>
        </a>
    @endif

    @stack('scripts')
</body>
</html>

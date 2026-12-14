@props(['title' => 'Sign in', 'heading' => null, 'intro' => null])
<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#102070">
    <title>{{ $title }} · Style Journey Admin</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="relative grid min-h-screen place-items-center overflow-hidden bg-blushbg px-4 py-10">
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <span class="absolute -left-40 -top-40 size-[34rem] rounded-full bg-brand-100"></span>
        <span class="absolute -bottom-48 -right-32 size-[30rem] rounded-full border border-dashed border-brand-500/30"></span>
    </div>
    <main class="relative w-full max-w-md animate-fade-up">
        <div class="mb-6 text-center">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-ink">
                <img src="{{ asset('images/logo-128.png') }}" alt="" width="48" height="48" class="size-12 shrink-0 rounded-full">
                <span class="text-left leading-none">
                    <span class="block text-[1.4rem] font-bold">Style <span class="text-gold-shine">Journey</span></span>
                    <span class="script mt-0.5 block text-[18px] text-gold">Admin studio</span>
                </span>
            </a>
        </div>
        <div class="rounded-[1.75rem] bg-white p-6 shadow-lift sm:p-8">
            <h1 class="text-[1.4rem] font-bold text-ink">{{ $heading ?? $title }}</h1>
            @if ($intro)<p class="mt-1.5 text-sm text-muted">{{ $intro }}</p>@endif

            @if (session('status'))
                <div class="mt-4 rounded-xl border border-brand-500/30 bg-brand-50 px-3 py-2 text-sm text-brand-800" role="status">{{ session('status') }}</div>
            @endif

            <div class="mt-6">{{ $slot }}</div>
        </div>
        <p class="mt-6 flex items-center justify-center gap-1.5 text-center text-xs text-muted"><x-icon name="lock" class="size-3.5" /> Protected area. Access is logged.</p>
    </main>
</body>
</html>

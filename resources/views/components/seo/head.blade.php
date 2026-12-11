@props(['seo', 'settings' => []])
@php
    /** @var \App\Support\Seo\SeoData $seo */
    $siteName = $settings['site_name'] ?? config('app.name');
    $ogImage = $seo->image ?: asset('images/og-default.jpg');
@endphp
<title>{{ $seo->fullTitle() }}</title>
<meta name="description" content="{{ $seo->description }}">
<meta name="robots" content="{{ $seo->robots() }}">
@if ($seo->canonical)
    <link rel="canonical" href="{{ $seo->canonical }}">
@endif
@if ($seo->prevUrl)
    <link rel="prev" href="{{ $seo->prevUrl }}">
@endif
@if ($seo->nextUrl)
    <link rel="next" href="{{ $seo->nextUrl }}">
@endif

{{-- Open Graph / social sharing --}}
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:locale" content="en_IN">
<meta property="og:type" content="{{ $seo->type === 'product' ? 'product' : 'website' }}">
<meta property="og:title" content="{{ $seo->title }}">
<meta property="og:description" content="{{ $seo->description }}">
<meta property="og:url" content="{{ $seo->canonical ?? url()->current() }}">
<meta property="og:image" content="{{ $ogImage }}">
@if ($seo->imageAlt)
    <meta property="og:image:alt" content="{{ $seo->imageAlt }}">
@endif
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seo->title }}">
<meta name="twitter:description" content="{{ $seo->description }}">
<meta name="twitter:image" content="{{ $ogImage }}">

@if (! empty($settings['google_site_verification']))
    <meta name="google-site-verification" content="{{ $settings['google_site_verification'] }}">
@endif
@if (! empty($settings['bing_site_verification']))
    <meta name="msvalidate.01" content="{{ $settings['bing_site_verification'] }}">
@endif

@foreach ($seo->schema as $graph)
    <script type="application/ld+json" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">{!! json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endforeach

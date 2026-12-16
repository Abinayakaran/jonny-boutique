<x-layouts.storefront :seo="$seo">
    <div class="container-page max-w-4xl py-6">
        <x-breadcrumbs :crumbs="$crumbs" class="mb-4" />
        <article class="card p-6 sm:p-10">
            <h1 class="text-4xl font-bold tracking-tight">{{ $page->title }}</h1>
            <p class="mt-1 text-xs text-muted">Last updated {{ $page->updated_at->format('j F Y') }}</p>
            <div class="prose-boutique mt-6">{!! $page->body !!}</div>
        </article>
        @if ($page->slug === 'contact-us')
            @if (filled($settings['social_instagram'] ?? null))
                <a href="{{ $settings['social_instagram'] }}" rel="noopener me" target="_blank" class="mt-6 inline-flex items-center gap-3 rounded-full border-2 border-brand-800 px-5 py-2.5 text-sm font-semibold text-brand-900 transition hover:bg-brand-800 hover:text-white">
                    <x-icon name="instagram" class="size-5" /> Follow us on Instagram <span class="font-normal text-muted">@stylejourney.in</span>
                </a>
            @endif
            @include('storefront.partials.contact-form')
        @endif
    </div>
</x-layouts.storefront>

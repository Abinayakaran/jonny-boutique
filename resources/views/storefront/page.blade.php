<x-layouts.storefront :seo="$seo">
    <div class="container-page max-w-4xl py-6">
        <x-breadcrumbs :crumbs="$crumbs" class="mb-4" />
        <article class="card p-6 sm:p-10">
            <h1 class="text-4xl font-bold tracking-tight">{{ $page->title }}</h1>
            <p class="mt-1 text-xs text-muted">Last updated {{ $page->updated_at->format('j F Y') }}</p>
            <div class="prose-boutique mt-6">{!! $page->body !!}</div>
        </article>
        @if ($page->slug === 'contact-us')
            @include('storefront.partials.contact-form')
        @endif
    </div>
</x-layouts.storefront>

<x-layouts.storefront :seo="$seo">
    <div class="container-page py-5">
        <h1 class="mb-8 mt-4 text-[2rem] font-bold tracking-[-0.01em] text-ink sm:text-[2.6rem]">
            @if ($term)
                Results for <span class="text-brand-700">“{{ $term }}”</span>
            @elseif ($browsing)
                @php $f = $query->filters; @endphp
                @if ($f['max'] !== null && $f['min'] === null)
                    Styles under <span class="text-brand-700">₹{{ number_format((float) $f['max']) }}</span>
                @elseif ($f['sort'] === 'newest' && ! $query->hasFilters())
                    New <span class="script text-[1.3em] font-normal text-brand-700">arrivals</span>
                @else
                    Shop the collection
                @endif
            @else
                Search our collection
            @endif
        </h1>

        @if ($browsing)
            @include('partials.listing', ['action' => route('search')])
        @else
            <div class="rounded-2xl bg-blushbg p-10 text-center text-muted">Type a product name, colour or fabric in the search box above.</div>
        @endif
    </div>
</x-layouts.storefront>

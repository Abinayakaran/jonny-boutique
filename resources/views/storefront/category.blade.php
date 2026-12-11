<x-layouts.storefront :seo="$seo">
    <div class="container-page py-5">
        <x-breadcrumbs :crumbs="$crumbs" class="mb-3" />

        @php
            $cover = $category->media ?? $products->first()?->primaryImage;
            $words = preg_split('/\s+/', trim($category->name));
            $lastWord = count($words) > 1 ? array_pop($words) : null;
            $parent = $category->parent_id ? $category->parent : null;
        @endphp
        <header class="enter relative mb-10 overflow-hidden rounded-[2rem] bg-blushbg px-6 py-10 sm:px-10 md:py-12 {{ $cover ? 'md:pr-[22rem] lg:pr-[26rem]' : '' }}">
            <div class="relative">
                <p class="eyebrow">{{ $products->total() }} {{ \Illuminate\Support\Str::plural('style', $products->total()) }} to compare</p>
                <h1 class="mt-3 text-[2.5rem] font-bold leading-[1.1] tracking-[-0.02em] text-ink sm:text-[3.2rem]">
                    {{ implode(' ', $words) }}@if ($lastWord) <span class="script text-[1.25em] font-normal leading-[0.9] text-brand-700">{{ $lastWord }}</span>@endif
                </h1>
                <p class="mt-3 max-w-lg text-[15px] leading-relaxed text-muted">Every style priced on Amazon, Flipkart and Meesho. Pick the lowest and buy where you trust.</p>
                @if ($category->children->isNotEmpty() || $parent)
                    <nav aria-label="Sub-categories" class="mt-6 flex flex-wrap gap-2.5">
                        @if ($parent)
                            <a href="{{ $parent->url() }}" class="chip gap-1.5 transition hover:border-brand-700 hover:text-brand-700"><x-icon name="chevron-left" class="size-4" /> All {{ $parent->name }}</a>
                        @else
                            <span class="chip chip-active" aria-current="page">All</span>
                        @endif
                        @foreach ($category->children as $child)
                            <a href="{{ $child->url() }}" class="chip transition hover:border-brand-700 hover:text-brand-700">{{ $child->name }}</a>
                        @endforeach
                    </nav>
                @endif
            </div>
            @if ($cover)
                <div class="absolute bottom-0 right-8 top-6 hidden w-[17rem] md:block lg:right-14 lg:w-[19rem]" aria-hidden="true">
                    <span class="absolute left-1/2 top-1/2 size-[19rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-100 lg:size-[21rem]"></span>
                    <div class="absolute inset-x-0 bottom-0 top-0 overflow-hidden rounded-t-full border-[5px] border-b-0 border-white shadow-lift">
                        <x-picture :image="$cover" :width="400" sizes="19rem" alt="" class="size-full object-cover object-top" />
                    </div>
                </div>
            @endif
        </header>

        @include('partials.listing', ['action' => $category->url()])

        {{-- Unique, crawlable category copy (only on page 1, to avoid duplicate text across pages). --}}
        @if ($category->description && $products->currentPage() === 1)
            <section class="prose-boutique mt-10 rounded-2xl bg-cream p-6 sm:p-8" aria-labelledby="about-category">
                <h2 id="about-category" class="!mt-0">About {{ $category->name }}</h2>
                {!! nl2br(e($category->description)) !!}
            </section>
        @endif
    </div>
</x-layouts.storefront>

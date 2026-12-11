@props(['title', 'products', 'href' => null, 'linkLabel' => 'See all', 'eyebrow' => null])
@if ($products->isNotEmpty())
    <section class="py-8" x-data="scroller" aria-labelledby="{{ $id = 'row-'.\Illuminate\Support\Str::slug($title) }}">
        <div class="mb-6 flex items-end justify-between gap-3">
            <div>
                @if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
                <h2 id="{{ $id }}" class="title-display">{{ $title }}</h2>
            </div>
            <div class="flex items-center gap-2">
                @if ($href)
                    <a href="{{ $href }}" class="link-draw mr-2 text-sm font-semibold text-brand-700">{{ $linkLabel }}</a>
                @endif
                <button type="button" class="hidden size-11 place-items-center rounded-full border border-line bg-white transition hover:-translate-x-0.5 hover:border-brand-500 hover:text-brand-600 md:grid" data-dir="-1" @click="scroll" aria-label="Scroll {{ $title }} left"><x-icon name="chevron-left" /></button>
                <button type="button" class="hidden size-11 place-items-center rounded-full border border-line bg-white transition hover:translate-x-0.5 hover:border-brand-500 hover:text-brand-600 md:grid" data-dir="1" @click="scroll" aria-label="Scroll {{ $title }} right"><x-icon name="chevron-right" /></button>
            </div>
        </div>
        <div class="scroll-row px-1 pt-1" x-ref="row">
            @foreach ($products as $product)
                <x-product-card :product="$product" class="w-[62%] shrink-0 sm:w-[38%] md:w-[28%] lg:w-[21%] xl:w-[18.5%]" />
            @endforeach
        </div>
    </section>
@endif

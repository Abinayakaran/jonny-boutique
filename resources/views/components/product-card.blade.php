@props(['product', 'priority' => false, 'compact' => false])
@php
    /** @var \App\Models\Product $product */
    $best = $product->bestOffer();
    $discount = $product->discountPercent();
    $image = $product->primaryImage;
    $wish = ['slug' => $product->slug, 'name' => $product->name, 'url' => $product->url(),
             'image' => $image?->urlFor(400), 'price' => $product->min_price ? (float) $product->min_price : null];
    $stores = $product->offers->count();
    $attrs = $product->getAttributes();
@endphp
<article {{ $attributes->merge(['class' => 'group relative flex flex-col rounded-2xl border border-line bg-white p-2.5 transition duration-300 hover:-translate-y-0.5 hover:shadow-card sm:p-3']) }}>
    <a href="{{ $product->url() }}" class="relative block overflow-hidden rounded-xl bg-sand-dark" tabindex="-1" aria-hidden="true">
        <x-picture :image="$image" :priority="$priority" :width="400"
                   sizes="(min-width:1280px) 22vw, (min-width:768px) 30vw, 48vw"
                   class="aspect-[4/5] w-full object-cover transition duration-700 ease-out group-hover:scale-[1.03]" />
        @if ($discount)
            <span class="absolute left-2.5 top-2.5 rounded-full bg-brand-800 px-2.5 py-1 text-[11px] font-semibold text-white">-{{ $discount }}%</span>
        @endif
        @unless ($product->in_stock)
            <span class="absolute inset-x-0 bottom-0 bg-ink/75 py-2 text-center text-[11px] font-medium uppercase tracking-[0.14em] text-white">Currently unavailable</span>
        @else
            @if ($stores > 1)
                <span class="peek absolute inset-x-2.5 bottom-2.5 rounded-full bg-white/95 py-2 text-center text-[12px] font-medium text-brand-800">
                    Compare {{ $stores }} prices
                </span>
            @endif
        @endunless
    </a>

    <button type="button" x-data="wishButton" data-item='@json($wish)' @click="toggle"
            class="absolute right-5 top-5 z-10 grid size-9 place-items-center rounded-full bg-white text-ink shadow-card transition duration-300 hover:scale-105 hover:text-brand-700 sm:right-6 sm:top-6"
            :aria-label="label" :aria-pressed="active" aria-label="Add to wishlist">
        <x-icon name="heart" class="size-[18px] transition" x-bind:class="iconClass" />
    </button>

    <div class="flex flex-1 flex-col px-1 pb-1 pt-3.5">
        <h3 class="line-clamp-2 text-[15px] font-medium leading-snug text-ink sm:line-clamp-1">
            <a href="{{ $product->url() }}" class="transition-colors after:absolute after:inset-0 after:rounded-2xl after:content-[''] hover:text-brand-700">{{ $product->name }}</a>
        </h3>

        @unless ($compact)
            @if ($product->colour || ($attrs['fabric'] ?? null))
                <p class="mt-1 truncate text-[13px] text-muted">{{ collect([$product->colour, $attrs['fabric'] ?? null])->filter()->implode(' · ') }}</p>
            @endif
        @endunless

        @if ($attrs['rating'] ?? null)
            <p class="mt-1.5 flex items-center gap-1 text-[12.5px]">
                <x-stars :rating="$attrs['rating']" :count="$attrs['rating_count'] ?? null" size="size-3.5"><span class="font-semibold text-ink">{{ number_format((float) $attrs['rating'], 1) }}</span>@if ($attrs['rating_count'] ?? 0)<span class="text-muted">({{ number_format((int) $attrs['rating_count']) }})</span>@endif</x-stars>
            </p>
        @endif

        @if ($product->min_price)
            <p class="mt-2 flex flex-wrap items-baseline gap-x-2">
                <x-price :amount="$product->min_price" class="text-[17px] font-semibold text-ink" />
                @if ($product->mrp && $product->mrp > $product->min_price)
                    <s class="text-[13px] text-muted">₹{{ number_format((float) $product->mrp) }}</s>
                    <span class="sr-only">{{ $discount }}% off</span>
                @endif
            </p>
        @else
            <p class="mt-2 text-sm text-muted">Price coming soon</p>
        @endif

        @unless ($compact)
            @if ($best && $product->min_price)
                <p class="mt-1 text-[12.5px] text-muted">Lowest on {{ $best->marketplace->label() }}@if ($stores > 1) · {{ $stores }} stores @endif</p>
            @endif
        @endunless

        @if ($attrs['has_smart_fit'] ?? false)
            <a href="{{ $product->url() }}#fit" class="relative z-10 mt-2.5 inline-flex w-fit items-center gap-1.5 rounded-full bg-brand-50 px-2.5 py-1 text-[12px] font-medium text-brand-700 transition hover:bg-brand-100">
                <x-icon name="ruler" class="size-3.5" /> Check your size
            </a>
        @endif
    </div>
</article>

<x-layouts.storefront :seo="$seo">
    @php
        /** @var \App\Models\Product $product */
        $best = $product->bestOffer();
        $images = $product->images;
        $sizes = $product->variants->pluck('size');
        $lastChecked = $offers->pluck('last_checked_at')->filter()->max();
        $sellsHere = $product->isSoldOnline() && $product->variants->isNotEmpty();
        $stockMap = $product->variants->mapWithKeys(fn ($v) => [$v->size => ['id' => $v->id, 'stock' => $v->stock]]);
        $hereLeft = $product->variants->sum('stock');
        // Sizes of this product already in the cart: "Buy now" then works without picking a size again.
        $cartItems = $sellsHere ? app(\App\Services\Shop\Cart::class)->items() : [];
        $cartSizes = $product->variants->filter(fn ($v) => isset($cartItems[$v->id]) && $v->stock > 0)->pluck('size');
        $saving = $product->mrp && $product->min_price && $product->mrp > $product->min_price ? (float) $product->mrp - (float) $product->min_price : 0;
    @endphp

    @push('preload')
        @if ($first = $images->first())
            <link rel="preload" as="image" imagesrcset="{{ $first->srcset() }}" imagesizes="(min-width:1024px) 40vw, 100vw" fetchpriority="high">
        @endif
    @endpush

    <div class="container-page py-4">
        <x-breadcrumbs :crumbs="$crumbs" class="mb-4" />

        <div class="grid gap-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,4fr)_minmax(280px,3fr)] lg:gap-8" x-data="buyBox" data-size-links='@json($sizeLinks)' data-channel-sizes='@json($channelSizes)' data-stock='@json($sellsHere ? $stockMap : new \stdClass)' data-low="{{ config('shop.low_stock') }}"  @fit-size.window="applyFit">

            {{-- Gallery: swipe on phones, arrows / thumbnails / arrow keys elsewhere --}}
            <section aria-label="Product images" aria-roledescription="carousel" class="min-w-0 lg:sticky lg:top-32 lg:self-start" x-data="gallery">
                <div class="relative overflow-hidden rounded-2xl border border-line bg-white">
                    @if ($images->isNotEmpty())
                        <div x-ref="track" @scroll.debounce.60ms="onScroll" @keydown.left.prevent="prev" @keydown.right.prevent="next" tabindex="0"
                             class="flex snap-x snap-mandatory overflow-x-auto overscroll-x-contain [scrollbar-width:none] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-500 [&::-webkit-scrollbar]:hidden"
                             aria-label="Product photos: swipe or use the arrow keys">
                            @foreach ($images as $i => $image)
                                <div class="w-full shrink-0 snap-center snap-always" role="group" aria-roledescription="slide" aria-label="Image {{ $i + 1 }} of {{ $images->count() }}">
                                    <x-picture :image="$image" :width="800" :priority="$i === 0" sizes="(min-width:1024px) 40vw, 100vw" class="aspect-[4/5] w-full object-cover" />
                                </div>
                            @endforeach
                        </div>
                    @else
                        <x-picture :image="null" class="aspect-[4/5] w-full" :alt="$product->name" />
                    @endif

                    @php $wish = ['slug' => $product->slug, 'name' => $product->name, 'url' => $product->url(), 'image' => $images->first()?->urlFor(400), 'price' => $product->min_price ? (float) $product->min_price : null]; @endphp
                    <button type="button" x-data="wishButton" data-item='@json($wish)' @click="toggle" :aria-pressed="active" :aria-label="label" aria-label="Add to wishlist"
                            class="absolute right-4 top-4 grid size-11 place-items-center rounded-full bg-white/95 text-ink shadow-card transition hover:text-brand-700">
                        <x-icon name="heart" class="size-6" x-bind:class="iconClass" />
                    </button>
                    @if ($discount = $product->discountPercent())
                        <span class="absolute left-4 top-4 rounded-full bg-brand-800 px-3 py-1.5 text-[12px] font-semibold tracking-wide text-white">{{ $discount }}% OFF</span>
                    @endif

                    @if ($images->count() > 1)
                        <button type="button" @click="prev" class="absolute left-3 top-1/2 hidden size-10 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-ink shadow-card transition hover:bg-white sm:grid" aria-label="Previous image"><x-icon name="chevron-left" class="size-5" /></button>
                        <button type="button" @click="next" class="absolute right-3 top-1/2 hidden size-10 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-ink shadow-card transition hover:bg-white sm:grid" aria-label="Next image"><x-icon name="chevron-right" class="size-5" /></button>
                        <div class="pointer-events-none absolute inset-x-0 bottom-3 flex justify-center gap-1.5" aria-hidden="true">
                            @foreach ($images as $i => $image)
                                <span class="h-1.5 rounded-full transition-all" :class="isCurrent({{ $i }}) ? 'w-5 bg-brand-800' : 'w-1.5 bg-white/90 ring-1 ring-ink/15'"></span>
                            @endforeach
                        </div>
                        <p class="sr-only" aria-live="polite" x-text="position"></p>
                    @endif
                </div>

                @if ($images->count() > 1)
                    <div class="mt-3 flex gap-2.5 overflow-x-auto p-1" aria-label="Choose image">
                        @foreach ($images as $i => $image)
                            <button type="button" data-index="{{ $i }}" @click="select" :aria-current="isCurrent({{ $i }})"
                                    class="w-16 shrink-0 overflow-hidden rounded-lg border border-line bg-white ring-2 ring-transparent ring-offset-1 transition hover:ring-brand-300 sm:w-20"
                                    :class="isCurrent({{ $i }}) ? '!ring-brand-800' : ''" aria-label="Show image {{ $i + 1 }}">
                                <x-picture :image="$image" :width="200" sizes="80px" class="aspect-[4/5] w-full object-cover" alt="" />
                            </button>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Product information --}}
            <section aria-labelledby="product-title" class="min-w-0">
                <a href="{{ $product->category->url() }}" class="eyebrow transition hover:text-brand-700">{{ $product->category->name }}</a>
                <h1 id="product-title" class="mt-2 font-display text-[2rem] font-semibold leading-[1.15] text-ink sm:text-[2.4rem]">{{ $product->name }}</h1>
                <p class="mt-1.5 text-sm text-muted">By <span class="font-medium text-ink">{{ \App\Models\Setting::get('site_name') }}</span> · SKU {{ $product->sku }}</p>
                @if ($product->rating)
                    <p class="mt-2"><a href="#reviews" class="inline-flex rounded transition hover:opacity-80" aria-label="Read the reviews"><x-stars :rating="$product->rating" :count="$product->rating_count" class="text-sm"><span class="font-semibold text-ink">{{ number_format((float) $product->rating, 1) }}</span>@if ($product->rating_count)<span class="text-muted">({{ number_format($product->rating_count) }} {{ \Illuminate\Support\Str::plural('rating', $product->rating_count) }})</span>@endif</x-stars></a></p>
                @endif

                @if ($product->min_price)
                    <div class="mt-5 border-y border-line py-5">
                        <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                            <x-price :amount="$product->min_price" class="text-[2.1rem] font-semibold leading-none text-ink" />
                            @if ($saving > 0)
                                <s class="text-lg text-muted">₹{{ number_format((float) $product->mrp) }}</s>
                                <span class="text-sm font-semibold text-[#15803d]">{{ $product->discountPercent() }}% off</span>
                            @endif
                        </div>
                        <p class="mt-1.5 text-sm text-muted">Inclusive of all taxes{{ $saving > 0 ? ' · You save ₹'.number_format($saving) : '' }}</p>
                        @if ($best && ! $sellsHere)
                            <p class="mt-2 inline-flex items-center gap-1.5 text-[13px] text-brand-800"><x-icon name="trend-down" class="size-4" /> Lowest price today on <strong>{{ $best->marketplace->label() }}</strong></p>
                        @endif
                    </div>
                @endif

                {{-- Colours: the same design in other colours (products sharing a colour group) --}}
                @if ($colours->count() > 1)
                    <div class="mt-6">
                        <p class="mb-2.5 text-sm font-semibold text-ink">Colour: <span class="font-normal text-muted">{{ $product->colour ?: 'Selected' }}</span></p>
                        <ul class="flex flex-wrap gap-2.5" aria-label="Available colours">
                            @foreach ($colours as $c)
                                @php $isThis = $c->id === $product->id; @endphp
                                <li>
                                    <a href="{{ $c->url() }}" @if ($isThis) aria-current="page" @endif title="{{ $c->colour ?: $c->name }}{{ $c->in_stock ? '' : ' (out of stock)' }}"
                                       class="group/sw block w-[4.25rem] text-center">
                                        <span class="relative block overflow-hidden rounded-lg border bg-white transition {{ $isThis ? 'border-brand-800 ring-2 ring-brand-800 ring-offset-1' : 'border-line group-hover/sw:border-brand-500' }}">
                                            @if ($c->primaryImage)
                                                <x-picture :image="$c->primaryImage" :width="200" sizes="68px" class="aspect-[4/5] w-full object-cover {{ $c->in_stock ? '' : 'opacity-50' }}" alt="" />
                                            @else
                                                <span class="block aspect-[4/5] w-full" style="background: {{ preg_match('/^#[0-9a-f]{6}$/i', (string) $c->colour_hex) ? $c->colour_hex : '#d9dfec' }}"></span>
                                            @endif
                                            @if (preg_match('/^#[0-9a-f]{6}$/i', (string) $c->colour_hex))
                                                <span class="absolute bottom-1 right-1 size-3.5 rounded-full ring-2 ring-white" style="background: {{ $c->colour_hex }}" aria-hidden="true"></span>
                                            @endif
                                        </span>
                                        <span class="mt-1 block truncate text-[11.5px] {{ $isThis ? 'font-semibold text-ink' : 'text-muted' }}">{{ $c->colour ?: 'Colour '.$loop->iteration }}</span>
                                        @unless ($c->in_stock)<span class="sr-only">(out of stock)</span>@endunless
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @php
                    $facts = collect([
                        ['Colour', $product->colour, 'gem'],
                        ['Fabric', $product->fabric, 'hanger'],
                        ['Category', $product->category->name, 'folder'],
                        ['Care', $product->care, 'shield'],
                    ])->filter(fn ($f) => filled($f[1]));
                @endphp
                <dl class="mt-6 grid grid-cols-2 gap-2">
                    @foreach ($facts as [$label, $value, $icon])
                        <div class="flex items-start gap-3 rounded-xl border border-line bg-white px-4 py-3">
                            <x-icon :name="$icon" class="mt-0.5 size-5 shrink-0 text-brand-700" />
                            <div class="min-w-0">
                                <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-muted">{{ $label }}</dt>
                                <dd class="flex items-center gap-2 text-sm font-medium text-ink">@if ($label === 'Colour' && $product->colour_hex)<span class="size-3.5 shrink-0 rounded-full ring-1 ring-ink/10" style="background: {{ $product->colour_hex }}"></span>@endif{{ $value }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>

                @if ($sizes->isNotEmpty())
                    {{-- Smart Fit: deliberately above size selection so it can't be missed --}}
                    @if ($fitChart)
                        <div id="smart-fit" class="mt-6 scroll-mt-32 rounded-xl border border-line bg-cream p-5">
                            <p class="text-[15px] font-semibold text-ink">Not sure about your size? <span class="font-display italic text-brand-700">We’ll help.</span></p>
                            <button type="button" @click="openFit" class="btn mt-3 min-h-12 w-full gap-2 rounded-full border border-brand-800 bg-white text-[15px] font-semibold text-brand-800 transition hover:bg-brand-50">
                                <x-icon name="ruler" class="size-5" /> Check My Size – Free
                            </button>
                            <p class="mt-2 text-center text-xs text-muted">No login required · Takes a few measurements · Stays on your device</p>
                            <p class="mt-2 rounded-lg bg-white px-3 py-2 text-sm" x-show="hasFitSize" x-cloak>
                                Smart Fit suggests <strong class="text-fit" x-text="fitSize"></strong>
                                <span x-show="!fitMatchesSelection" class="text-muted">· you've selected a different size</span>
                            </p>
                        </div>
                    @else
                        <p class="mt-6 flex items-start gap-2 rounded-lg bg-cream px-4 py-3 text-sm text-muted">
                            <x-icon name="ruler" class="mt-0.5 size-4 shrink-0" />
                            <span>Fit check unavailable for this product.@if ($sizeChartImage) Please see the size chart below.@endif</span>
                        </p>
                    @endif

                    <fieldset class="mt-6">
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <legend class="text-sm font-semibold">Select size <span class="font-normal text-muted" x-show="hasSize" x-cloak>— <span x-text="size"></span></span></legend>
                            @if ($sizeChartImage)
                                <button type="button" x-data="sizeChartTrigger" @click="open" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 underline decoration-gold underline-offset-4 hover:text-brand-900"><x-icon name="ruler" class="size-4" /> Size chart</button>
                            @elseif ($sizeGuide)
                                <a href="{{ route('page.show', $sizeGuide->slug) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 underline decoration-gold underline-offset-4"><x-icon name="ruler" class="size-4" /> Size guide</a>
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($sizes as $size)
                                <button type="button" data-size="{{ $size }}" @click="pick" :aria-pressed="isPicked('{{ $size }}')"
                                        class="chip min-w-12 justify-center font-semibold"
                                        :class="isPicked('{{ $size }}') ? 'chip-active' : ''">{{ $size }}</button>
                            @endforeach
                        </div>
                        <p class="mt-2 text-xs text-muted">{{ $sellsHere ? 'Pick a size, then add it to your cart or buy it now.' : 'Choosing a size takes you straight to that size where the marketplace supports it.' }}</p>
                    </fieldset>
                @elseif ($sizeChartImage)
                    <button type="button" x-data="sizeChartTrigger" @click="open" class="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 underline decoration-gold underline-offset-4 hover:text-brand-900"><x-icon name="ruler" class="size-4" /> Size chart</button>
                @endif

                @if ($product->short_description)
                    <p class="mt-6 text-[15px] leading-7">{{ $product->short_description }}</p>
                @endif

                @if ($product->description)
                    <section class="mt-6 rounded-xl border border-line bg-white p-5 sm:p-6" aria-labelledby="details-heading">
                        <h2 id="details-heading" class="mb-3 font-display text-[1.35rem] font-semibold">Product details</h2>
                        <div class="prose-boutique">{!! $product->description !!}</div>
                    </section>
                @endif

                @if ($sizeChartImage)
                    <section class="mt-6 rounded-xl border border-line bg-white p-5 sm:p-6" aria-labelledby="size-chart-heading">
                        <h2 id="size-chart-heading" class="mb-3 flex items-center gap-2 font-display text-[1.35rem] font-semibold"><x-icon name="ruler" class="size-5 text-brand-700" /> Size chart</h2>
                        <button type="button" x-data="sizeChartTrigger" @click="open" class="block w-full overflow-hidden rounded-lg border border-line bg-white" aria-label="Open the size chart larger">
                            <img src="{{ $sizeChartImage->urlFor(800) }}" srcset="{{ $sizeChartImage->srcset() }}" sizes="(min-width:1024px) 30vw, 100vw" width="{{ $sizeChartImage->width }}" height="{{ $sizeChartImage->height }}"
                                 alt="{{ $sizeChartImage->alt ?: 'Size chart for '.$product->name }}" loading="lazy" class="h-auto w-full">
                        </button>
                        <p class="mt-2 text-xs text-muted">Tap the chart to see it larger. Measurements are body measurements unless stated.</p>
                    </section>
                @endif
            </section>

            {{-- Buy box: our own checkout (when sold here) and the marketplace price comparison --}}
            <aside aria-labelledby="compare-heading" class="space-y-5 lg:sticky lg:top-32 lg:self-start">
                @if ($sellsHere)
                    <form id="buy-here" method="POST" action="{{ route('cart.store') }}" class="scroll-mt-32 overflow-hidden rounded-2xl border border-line bg-white shadow-card">
                        @csrf
                        <input type="hidden" name="variant_id" :value="variantId">
                        <div class="border-b border-line bg-brand-900 px-5 py-4 text-white">
                            <p class="flex items-center gap-2 text-[12px] font-semibold uppercase tracking-[0.16em] text-gold-light"><x-icon name="bag" class="size-4" /> Buy from {{ \App\Models\Setting::get('site_name') }}</p>
                            <div class="mt-1 flex flex-wrap items-baseline gap-x-2">
                                <x-price :amount="$product->price" class="text-[1.9rem] font-semibold leading-tight" />
                                @if ($product->mrp && $product->mrp > $product->price)
                                    <s class="text-sm text-white/70">₹{{ number_format((float) $product->mrp) }}</s>
                                    <span class="text-[12px] font-semibold text-gold-light">{{ (int) floor(($product->mrp - $product->price) / $product->mrp * 100) }}% off</span>
                                @endif
                            </div>
                            <p class="text-[12px] text-white/75">Inclusive of all taxes{{ config('shop.free_shipping_over') > 0 ? ' · Free delivery over ₹'.number_format(config('shop.free_shipping_over')) : '' }}</p>
                        </div>
                        <div class="space-y-3 p-5">
                            @if ($hereLeft < 1)
                                <p class="rounded-lg bg-[#fee2e2] px-3 py-2 text-sm font-semibold text-[#b91c1c]">Sold out here for now. You can still buy it on a marketplace below.</p>
                            @else
                                <p class="text-sm" aria-live="polite">
                                    <span x-show="!hasSize" class="text-muted">Select a size to see stock.</span>
                                    <span x-show="hasSize" x-cloak class="font-semibold" :class="stockClass" x-text="stockText"></span>
                                </p>
                                <div class="flex items-center gap-3">
                                    <label for="buy-qty" class="text-sm font-semibold text-ink">Quantity</label>
                                    <select id="buy-qty" name="quantity" class="h-11 w-20 rounded-full border border-line bg-white px-3 text-sm font-semibold focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                        @for ($q = 1; $q <= (int) config('shop.max_quantity'); $q++)
                                            <option value="{{ $q }}">{{ $q }}</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <button type="submit" :disabled="!canBuy" class="btn min-h-12 gap-1.5 whitespace-nowrap rounded-full px-3 text-[15px] lg:px-2 lg:text-sm 2xl:px-3 2xl:text-[15px] bg-brand-800 font-semibold text-white shadow-[0_0_0_1.5px_var(--color-gold-light)] transition hover:bg-brand-900 disabled:cursor-not-allowed disabled:opacity-50"><x-icon name="bag" class="size-5 shrink-0 lg:hidden 2xl:block" /> Add to cart</button>
                                    @if ($cartSizes->isNotEmpty())
                                        <a href="{{ route('checkout.show') }}" x-show="!hasSize" class="btn min-h-12 gap-1.5 whitespace-nowrap rounded-full px-3 text-[15px] lg:px-2 lg:text-sm 2xl:px-3 2xl:text-[15px] bg-gold-shine font-semibold text-brand-900 transition hover:brightness-105">Buy now <x-icon name="arrow-right" class="size-4 shrink-0" /></a>
                                    @endif
                                    <button type="submit" name="buy_now" value="1" :disabled="!canBuy" @if ($cartSizes->isNotEmpty()) x-show="hasSize" x-cloak @endif class="btn min-h-12 gap-1.5 whitespace-nowrap rounded-full px-3 text-[15px] lg:px-2 lg:text-sm 2xl:px-3 2xl:text-[15px] bg-gold-shine font-semibold text-brand-900 transition hover:brightness-105 disabled:cursor-not-allowed disabled:opacity-50">Buy now <x-icon name="arrow-right" class="size-4 shrink-0" /></button>
                                </div>
                                @guest('customer')
                                    <p class="text-center text-xs text-muted"><a href="{{ route('account.login') }}" class="font-semibold text-brand-800 underline decoration-[#e0a93b] underline-offset-2">Log in</a> or <a href="{{ route('account.register') }}" class="font-semibold text-brand-800 underline decoration-[#e0a93b] underline-offset-2">create an account</a> to add to cart and buy.</p>
                                @endguest
                                @if ($cartSizes->isNotEmpty())
                                    <p class="text-center text-xs text-muted" x-show="!hasSize">Size {{ $cartSizes->implode(', ') }} is in your cart. Tap Buy now to check out, or select another size to add.</p>
                                @else
                                    <p class="text-center text-xs text-muted" x-show="!hasSize">Select a size to add it to your cart.</p>
                                @endif
                                @error('variant_id')<p class="text-sm font-semibold text-deal" role="alert">{{ $message }}</p>@enderror
                            @endif
                            <ul class="grid grid-cols-3 gap-1.5 border-t border-line pt-3 text-center text-[11px] font-medium leading-tight text-muted">
                                <li><x-icon name="shield" class="mx-auto mb-1 size-4 text-brand-700" />Secure payment</li>
                                <li><x-icon name="card" class="mx-auto mb-1 size-4 text-brand-700" />UPI · Cards · Netbanking</li>
                                <li><x-icon name="truck" class="mx-auto mb-1 size-4 text-brand-700" />Shipped by us</li>
                            </ul>
                        </div>
                    </form>
                @endif

                <div class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
                    <div class="border-b border-line px-5 py-4">
                        <h2 id="compare-heading" class="font-display text-[1.3rem] font-semibold text-ink">{{ $sellsHere ? 'Or buy on a marketplace' : 'Compare & buy' }}</h2>
                        <p class="mt-0.5 text-[13px] text-muted">Choose where to complete your purchase</p>
                    </div>

                    @if ($offers->isEmpty())
                        <p class="p-5 text-sm text-muted">This product isn't listed on a marketplace yet. Please check back soon.</p>
                    @else
                        <ul class="divide-y divide-line" role="list">
                            @foreach ($offers as $offer)
                                @php
                                    $isBest = $best && $best->id === $offer->id && $offers->count() > 1;
                                    $m = $offer->marketplace;
                                @endphp
                                <li class="relative p-5 {{ $isBest ? 'bg-cream' : '' }}">
                                    @if ($isBest)
                                        <span class="absolute right-5 top-5 inline-flex items-center gap-1 rounded-full border border-gold/60 bg-white px-2.5 py-1 text-[11px] font-semibold text-gold"><x-icon name="sparkle" class="size-3" /> Best price</span>
                                    @endif
                                    <p class="flex h-8 items-center"><x-marketplace-logo :marketplace="$m" class="{{ ['amazon' => 'h-6', 'flipkart' => 'h-8', 'meesho' => 'h-7'][$m->value] }}" /></p>
                                    <div class="mt-1 flex flex-wrap items-baseline gap-x-2">
                                        <x-price :amount="$offer->price" class="text-2xl font-semibold text-ink" />
                                        @if ($offer->mrp && $offer->mrp > $offer->price)
                                            <s class="text-xs text-muted">₹{{ number_format((float) $offer->mrp) }}</s>
                                            <span class="text-[12px] font-semibold text-[#15803d]">{{ $offer->discountPercent() }}% off</span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-xs {{ $offer->in_stock ? 'text-brand-700' : 'text-deal' }}">{{ $offer->in_stock ? 'In stock' : 'Currently unavailable' }}</p>

                                    @if ($offer->in_stock)
                                        <a href="{{ $offer->trackedUrl('product') }}" :href="hrefFor('{{ $m->value }}', '{{ $offer->trackedUrl('product') }}')"
                                           target="_blank" rel="nofollow noopener"
                                           class="btn mt-3 w-full rounded-full {{ $m->buttonClasses() }}">
                                            Buy on {{ $m->label() }} <x-icon name="external" class="size-4" />
                                            <span class="sr-only">(opens in a new tab)</span>
                                        </a>
                                        @if ($sizes->isNotEmpty())
                                            <p class="mt-1.5 text-[11px] text-muted" x-show="hasSize" x-cloak>
                                                <span x-show="exact('{{ $m->value }}')">Opens size <strong x-text="size"></strong> directly.</span>
                                                <span x-show="!exact('{{ $m->value }}')">Select size <strong x-text="channelLabel('{{ $m->value }}')"></strong> on {{ $m->label() }}.</span>
                                            </p>
                                        @endif
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        <div class="space-y-1.5 border-t border-line bg-cream px-4 py-3 text-[11px] leading-4 text-muted">
                            <p class="flex gap-1.5"><x-icon name="info" class="mt-px size-3.5 shrink-0" />
                                Checkout, delivery and returns are handled by the marketplace. Prices may change — please confirm the price, colour and size before paying.</p>
                            @if ($lastChecked)
                                <p>Prices last checked {{ $lastChecked->diffForHumans() }}.</p>
                            @endif
                        </div>
                    @endif
                </div>
            </aside>
        </div>

        @if ($sizeChartImage)
            {{-- Size chart, full size --}}
            <div x-data="sizeChart" @open-size-chart.window="open">
                <dialog x-ref="dialog" @click="backdrop" aria-labelledby="size-chart-title"
                        class="m-auto w-[min(56rem,calc(100vw-1.5rem))] rounded-2xl border border-line bg-white p-0 text-ink shadow-lift backdrop:bg-brand-900/60">
                    <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                        <h2 id="size-chart-title" class="font-display text-lg font-semibold">Size chart</h2>
                        <button type="button" @click="close" class="grid size-10 place-items-center rounded-full hover:bg-cream" aria-label="Close size chart"><x-icon name="close" class="size-5" /></button>
                    </div>
                    <div class="max-h-[80vh] overflow-auto p-3 sm:p-5">
                        <img src="{{ $sizeChartImage->largestUrl() }}" width="{{ $sizeChartImage->width }}" height="{{ $sizeChartImage->height }}" alt="{{ $sizeChartImage->alt ?: 'Size chart for '.$product->name }}" loading="lazy" class="h-auto w-full">
                    </div>
                </dialog>
            </div>
        @endif

        @if ($fitChart)
            @include('partials.smart-fit')
        @endif

        {{-- Phones: buttons stay in reach at the bottom of the screen --}}
        @if ($sellsHere && $hereLeft > 0)
            <div class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white/95 p-3 shadow-lift backdrop-blur lg:hidden" style="padding-bottom: max(0.75rem, env(safe-area-inset-bottom))">
                <div class="grid grid-cols-2 gap-2">
                    <a href="#buy-here" class="btn min-h-11 gap-1.5 whitespace-nowrap rounded-full px-3 bg-brand-800 font-semibold text-white shadow-[0_0_0_1.5px_var(--color-gold-light)]"><x-icon name="bag" class="size-4" /> Add to cart</a>
                    <a href="#buy-here" class="btn min-h-11 gap-1.5 whitespace-nowrap rounded-full px-3 bg-gold-shine font-semibold text-brand-900">Buy now</a>
                </div>
                @if ($fitChart)
                    <button type="button" class="mt-2 w-full text-center text-sm font-semibold text-brand-700 underline underline-offset-4" x-data="fitTrigger" @click="open">Not sure of your size? Check My Size</button>
                @endif
            </div>
            <div class="{{ $fitChart ? 'h-28' : 'h-20' }} lg:hidden" aria-hidden="true"></div>
        @elseif ($fitChart)
            <div class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white/95 p-3 shadow-lift backdrop-blur lg:hidden" style="padding-bottom: max(0.75rem, env(safe-area-inset-bottom))">
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" class="btn min-h-11 gap-2 rounded-full border-2 border-brand-800 bg-white font-semibold text-brand-800" x-data="fitTrigger" @click="open"><x-icon name="ruler" class="size-4" /> Check My Size</button>
                    <a href="#compare-heading" class="btn min-h-11 rounded-full bg-gold-shine font-semibold text-brand-900">Compare prices</a>
                </div>
            </div>
            <div class="h-20 lg:hidden" aria-hidden="true"></div>
        @endif

        @include('storefront.partials.reviews')

        @if ($related->isNotEmpty())
            <div class="mt-14 border-t border-line pt-10">
                <x-product-row title="More {{ $product->category->name }} you may like" :products="$related" :href="$product->category->url()" link-label="Shop all {{ $product->category->name }}" />
            </div>
        @endif
    </div>
</x-layouts.storefront>

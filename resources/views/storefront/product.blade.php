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
        $saving = $product->mrp && $product->min_price && $product->mrp > $product->min_price ? (float) $product->mrp - (float) $product->min_price : 0;
    @endphp

    @push('preload')
        @if ($first = $images->first())
            <link rel="preload" as="image" imagesrcset="{{ $first->srcset() }}" imagesizes="(min-width:1024px) 40vw, 100vw" fetchpriority="high">
        @endif
    @endpush

    <div class="relative overflow-hidden">
    <div class="pointer-events-none absolute inset-x-0 top-0 h-[42rem]" aria-hidden="true">
        <span class="absolute -left-32 -top-24 size-[28rem] rounded-full bg-gold-light/35 blur-3xl"></span>
        <span class="absolute left-[40%] top-10 size-[24rem] rounded-full bg-apricot/40 blur-3xl"></span>
        <span class="absolute -right-24 top-0 size-[28rem] rounded-full bg-lilac/60 blur-3xl"></span>
    </div>
    <div class="container-page relative py-4">
        <x-breadcrumbs :crumbs="$crumbs" class="mb-4" />

        <div class="grid gap-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,4fr)_minmax(280px,3fr)] lg:gap-8" x-data="buyBox" data-size-links='@json($sizeLinks)' data-channel-sizes='@json($channelSizes)' data-stock='@json($sellsHere ? $stockMap : new \stdClass)' data-low="{{ config('shop.low_stock') }}"  @fit-size.window="applyFit">

            {{-- Gallery --}}
            <section aria-label="Product images" class="lg:sticky lg:top-32 lg:self-start" x-data="gallery">
                <div class="relative overflow-hidden rounded-[1.75rem] bg-[linear-gradient(135deg,#ff9dbb_0%,#ffc49a_50%,#c3a1ff_100%)] p-2.5 shadow-[0_30px_60px_-30px_rgb(77_15_39/0.5)] sm:p-3">
                    @forelse ($images as $i => $image)
                        <div x-show="isCurrent({{ $i }})" @if ($i > 0) x-cloak @endif>
                            <x-picture :image="$image" :width="800" :priority="$i === 0" sizes="(min-width:1024px) 40vw, 100vw" class="aspect-[4/5] w-full rounded-[1.3rem] object-cover" />
                        </div>
                    @empty
                        <x-picture :image="null" class="aspect-[4/5] w-full rounded-[1.3rem]" :alt="$product->name" />
                    @endforelse

                    @php $wish = ['slug' => $product->slug, 'name' => $product->name, 'url' => $product->url(), 'image' => $images->first()?->urlFor(400), 'price' => $product->min_price ? (float) $product->min_price : null]; @endphp
                    <button type="button" x-data="wishButton" data-item='@json($wish)' @click="toggle" :aria-pressed="active" :aria-label="label" aria-label="Add to wishlist"
                            class="absolute right-6 top-6 grid size-11 place-items-center rounded-full bg-white shadow-card transition hover:scale-110 hover:text-brand-700">
                        <x-icon name="heart" class="size-6" x-bind:class="iconClass" />
                    </button>
                    @if ($discount = $product->discountPercent())
                        <span class="absolute left-6 top-6 rounded-full bg-gradient-to-r from-brand-700 via-[#ff5c8a] to-coral px-3.5 py-1.5 text-[13px] font-bold text-white shadow-lift">{{ $discount }}% OFF</span>
                    @endif
                </div>

                @if ($images->count() > 1)
                    <div class="mt-3 flex gap-2.5 overflow-x-auto p-1" role="tablist" aria-label="Choose image">
                        @foreach ($images as $i => $image)
                            <button type="button" role="tab" data-index="{{ $i }}" @click="select" :aria-selected="isCurrent({{ $i }})"
                                    class="w-16 shrink-0 overflow-hidden rounded-xl bg-[linear-gradient(135deg,#ffd6e2,#eadcff)] p-1 ring-2 ring-transparent transition hover:ring-brand-500 sm:w-20"
                                    :class="isCurrent({{ $i }}) ? 'ring-brand-700' : ''" aria-label="Show image {{ $i + 1 }}">
                                <x-picture :image="$image" :width="200" sizes="80px" class="aspect-[4/5] w-full rounded-lg object-cover" alt="" />
                            </button>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Product information --}}
            <section aria-labelledby="product-title" class="min-w-0">
                <a href="{{ $product->category->url() }}" class="inline-flex items-center gap-1.5 rounded-full bg-white/80 py-1 pl-1 pr-3.5 text-xs font-semibold uppercase tracking-[0.14em] text-brand-700 shadow-card transition hover:bg-white"><span class="grid size-5 place-items-center rounded-full bg-gradient-to-br from-brand-700 to-coral text-white"><x-icon name="sparkle" class="size-3" /></span>{{ $product->category->name }}</a>
                <h1 id="product-title" class="mt-3 text-[2rem] font-bold leading-[1.15] tracking-[-0.01em] text-ink sm:text-[2.5rem]">{{ $product->name }}</h1>
                <p class="mt-1 text-sm text-muted">By <span class="font-semibold text-ink">{{ \App\Models\Setting::get('site_name') }}</span> · SKU {{ $product->sku }}</p>

                @if ($product->min_price)
                    <div class="relative mt-5 overflow-hidden rounded-2xl bg-white/90 p-5 shadow-card ring-1 ring-brand-100 backdrop-blur">
                        <span class="pointer-events-none absolute -right-8 -top-8 size-28 rounded-full bg-gradient-to-br from-gold-light/60 to-lilac/70" aria-hidden="true"></span>
                        <div class="relative flex flex-wrap items-baseline gap-x-3 gap-y-1">
                            <span class="text-sm text-muted">From</span>
                            <x-price :amount="$product->min_price" class="text-gradient text-[2.5rem] font-bold leading-none" />
                            @if ($saving > 0)
                                <s class="text-lg text-muted">₹{{ number_format((float) $product->mrp) }}</s>
                            @endif
                        </div>
                        @if ($saving > 0)
                            <p class="relative mt-1 text-sm text-muted">M.R.P. ₹{{ number_format((float) $product->mrp) }} <span class="text-xs">(inclusive of all taxes)</span></p>
                        @endif
                        <div class="relative mt-3 flex flex-wrap gap-2">
                            @if ($saving > 0)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#dcfce7] px-3 py-1.5 text-[13px] font-semibold text-[#15803d]"><x-icon name="tag" class="size-4" /> You save ₹{{ number_format($saving) }} ({{ $product->discountPercent() }}%)</span>
                            @endif
                            @if ($best)
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1.5 text-[13px] text-brand-800"><x-icon name="trend-down" class="size-4" /> Lowest price today on <strong>{{ $best->marketplace->label() }}</strong></span>
                            @endif
                        </div>
                    </div>
                @endif

                <ul class="mt-6 grid grid-cols-3 gap-2 sm:gap-3">
                    @foreach ([['scale', 'Compare '.max(1, $offers->count()).' '.\Illuminate\Support\Str::plural('store', max(1, $offers->count())), 'bg-[#ffe1ea]', 'bg-brand-700'], ['ruler', $fitChart ? 'Free size check' : 'Size guide', 'bg-[#ffe9d6]', 'bg-[#f08a3c]'], ['shield', $sellsHere ? 'Secure Razorpay payment' : 'Pay on the marketplace', 'bg-[#efe4ff]', 'bg-lilac-deep']] as [$icon, $text, $tile, $dot])
                        <li class="flex flex-col items-center gap-2 rounded-2xl {{ $tile }} px-2 py-3 text-center text-[12px] font-semibold leading-snug text-ink sm:flex-row sm:px-3 sm:text-left">
                            <span class="grid size-9 shrink-0 place-items-center rounded-full {{ $dot }} text-white shadow-card"><x-icon :name="$icon" class="size-[18px]" /></span>
                            {{ $text }}
                        </li>
                    @endforeach
                </ul>

                @php
                    $facts = collect([
                        ['Colour', $product->colour, 'gem', 'text-brand-700'],
                        ['Fabric', $product->fabric, 'hanger', 'text-[#c2410c]'],
                        ['Category', $product->category->name, 'folder', 'text-lilac-deep'],
                        ['Care', $product->care, 'shield', 'text-[#15803d]'],
                    ])->filter(fn ($f) => filled($f[1]));
                @endphp
                <dl class="mt-5 grid grid-cols-2 gap-2">
                    @foreach ($facts as [$label, $value, $icon, $tint])
                        <div class="flex items-start gap-3 rounded-2xl border border-line/70 bg-white/90 px-4 py-3">
                            <x-icon :name="$icon" class="mt-0.5 size-5 shrink-0 {{ $tint }}" />
                            <div class="min-w-0">
                                <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-muted">{{ $label }}</dt>
                                <dd class="flex items-center gap-2 text-sm font-semibold text-ink">@if ($label === 'Colour' && $product->colour_hex)<span class="size-3.5 shrink-0 rounded-full ring-1 ring-ink/10" style="background: {{ $product->colour_hex }}"></span>@endif{{ $value }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>

                @if ($sizes->isNotEmpty())
                    {{-- Smart Fit: deliberately above size selection so it can't be missed --}}
                    @if ($fitChart)
                        <div id="smart-fit" class="mt-6 scroll-mt-32 rounded-2xl bg-[linear-gradient(125deg,#fff0f5_0%,#ffeede_50%,#efe4ff_100%)] p-5 ring-1 ring-brand-100">
                            <p class="text-[15px] font-semibold text-ink">Not sure about your size? <span class="script text-gradient text-[1.4em] font-normal">We’ll help</span></p>
                            <button type="button" @click="openFit" class="btn mt-3 min-h-12 w-full gap-2 rounded-full bg-gradient-to-r from-brand-700 via-brand-500 to-coral text-[15px] font-semibold text-white shadow-[0_12px_26px_-10px_rgb(194_51_95/0.75)] hover:-translate-y-0.5 hover:brightness-110">
                                <x-icon name="ruler" class="size-5" /> Check My Size – Free
                            </button>
                            <p class="mt-2 text-center text-xs text-muted">No login required · Takes a few measurements · Stays on your device</p>
                            <p class="mt-2 rounded-xl bg-white px-3 py-2 text-sm" x-show="hasFitSize" x-cloak>
                                Smart Fit suggests <strong class="text-fit" x-text="fitSize"></strong>
                                <span x-show="!fitMatchesSelection" class="text-muted">· you've selected a different size</span>
                            </p>
                        </div>
                    @else
                        <p class="mt-6 flex items-start gap-2 rounded-xl bg-cream px-4 py-3 text-sm text-muted">
                            <x-icon name="ruler" class="mt-0.5 size-4 shrink-0" />
                            <span>Fit check unavailable for this product.@if ($sizeGuide) <a href="{{ route('page.show', $sizeGuide->slug) }}" class="font-semibold text-brand-700 underline">See the size guide</a>.@endif</span>
                        </p>
                    @endif

                    <fieldset class="mt-6">
                        <legend class="mb-2 text-sm font-semibold">Select size <span class="font-normal text-muted" x-show="hasSize" x-cloak>— <span x-text="size"></span></span></legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($sizes as $size)
                                <button type="button" data-size="{{ $size }}" @click="pick" :aria-pressed="isPicked('{{ $size }}')"
                                        class="chip min-w-12 justify-center font-semibold"
                                        :class="isPicked('{{ $size }}') ? 'chip-active' : ''">{{ $size }}</button>
                            @endforeach
                        </div>
                        <p class="mt-2 text-xs text-muted">{{ $sellsHere ? 'Pick a size to buy it here, or to go straight to that size on a marketplace.' : 'Choosing a size takes you straight to that size where the marketplace supports it.' }}</p>
                    </fieldset>
                @endif

                @if ($product->short_description)
                    <p class="mt-6 text-[15px] leading-7">{{ $product->short_description }}</p>
                @endif

                @if ($product->description)
                    <section class="mt-6 rounded-2xl border-l-4 border-l-coral bg-white/90 p-5 shadow-card sm:p-6" aria-labelledby="details-heading">
                        <h2 id="details-heading" class="mb-3 text-[1.35rem] font-semibold">Product details</h2>
                        <div class="prose-boutique">{!! $product->description !!}</div>
                    </section>
                @endif
            </section>

            {{-- Buy box: our own checkout (when sold here) and the marketplace price comparison --}}
            <aside aria-labelledby="compare-heading" class="space-y-5 lg:sticky lg:top-32 lg:self-start">
                @if ($sellsHere)
                    <form id="buy-here" method="POST" action="{{ route('cart.store') }}" class="scroll-mt-32 overflow-hidden rounded-2xl bg-white shadow-[0_24px_50px_-26px_rgb(77_15_39/0.55)] ring-2 ring-[#ffb36b]/70">
                        @csrf
                        <input type="hidden" name="variant_id" :value="variantId">
                        <div class="relative overflow-hidden bg-[linear-gradient(120deg,#ff5c8a_0%,#ff8a6b_55%,#ffb36b_100%)] px-5 py-4 text-white">
                            <span class="pointer-events-none absolute -right-8 -top-10 size-28 rounded-full bg-white/15" aria-hidden="true"></span>
                            <p class="relative flex items-center gap-2 text-[13px] font-semibold uppercase tracking-[0.14em] text-white/90"><x-icon name="bag" class="size-4" /> Buy from {{ \App\Models\Setting::get('site_name') }}</p>
                            <div class="relative mt-1 flex flex-wrap items-baseline gap-x-2">
                                <x-price :amount="$product->price" class="text-[2rem] font-bold leading-tight" />
                                @if ($product->mrp && $product->mrp > $product->price)
                                    <s class="text-sm text-white/75">₹{{ number_format((float) $product->mrp) }}</s>
                                    <span class="rounded-full bg-white px-2 py-0.5 text-[11px] font-bold text-brand-800">{{ (int) floor(($product->mrp - $product->price) / $product->mrp * 100) }}% off</span>
                                @endif
                            </div>
                            <p class="relative text-[12px] text-white/85">Inclusive of all taxes{{ config('shop.free_shipping_over') > 0 ? ' · Free delivery over ₹'.number_format(config('shop.free_shipping_over')) : '' }}</p>
                        </div>
                        <div class="space-y-3 p-5">
                            @if ($hereLeft < 1)
                                <p class="rounded-xl bg-[#fee2e2] px-3 py-2 text-sm font-semibold text-[#b91c1c]">Sold out here for now. You can still buy it on a marketplace below.</p>
                            @else
                                <p class="text-sm" aria-live="polite">
                                    <span x-show="!hasSize" class="text-muted">Select a size to see stock.</span>
                                    <span x-show="hasSize" x-cloak class="font-semibold" :class="stockClass" x-text="stockText"></span>
                                </p>
                                <div class="flex gap-2">
                                    <label for="buy-qty" class="sr-only">Quantity</label>
                                    <select id="buy-qty" name="quantity" class="h-12 w-20 shrink-0 rounded-full border border-line bg-white px-3 text-sm font-semibold focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                        @for ($q = 1; $q <= (int) config('shop.max_quantity'); $q++)
                                            <option value="{{ $q }}">{{ $q }}</option>
                                        @endfor
                                    </select>
                                    <button type="submit" :disabled="!canBuy" class="btn min-h-12 flex-1 gap-2 rounded-full border-2 border-brand-700 font-semibold text-brand-700 transition hover:bg-brand-50 disabled:cursor-not-allowed disabled:opacity-50"><x-icon name="bag" class="size-5" /> Add to bag</button>
                                </div>
                                <button type="submit" name="buy_now" value="1" :disabled="!canBuy" class="btn min-h-12 w-full gap-2 rounded-full bg-gradient-to-r from-brand-700 via-brand-500 to-coral text-[15px] font-semibold text-white shadow-[0_12px_26px_-10px_rgb(194_51_95/0.75)] transition hover:-translate-y-0.5 hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0">Buy now <x-icon name="arrow-right" class="size-5" /></button>
                                @error('variant_id')<p class="text-sm font-semibold text-deal" role="alert">{{ $message }}</p>@enderror
                            @endif
                            <ul class="grid grid-cols-3 gap-1.5 pt-1 text-center text-[11px] font-semibold leading-tight text-ink">
                                <li class="rounded-xl bg-[#dcfce7] px-1 py-2"><x-icon name="shield" class="mx-auto mb-1 size-4 text-[#15803d]" />Secure payment</li>
                                <li class="rounded-xl bg-[#dbeafe] px-1 py-2"><x-icon name="card" class="mx-auto mb-1 size-4 text-[#1d4ed8]" />UPI · Cards · Netbanking</li>
                                <li class="rounded-xl bg-[#ffe9d6] px-1 py-2"><x-icon name="truck" class="mx-auto mb-1 size-4 text-[#c2410c]" />Shipped by us</li>
                            </ul>
                        </div>
                    </form>
                @endif

                <div class="overflow-hidden rounded-2xl bg-white shadow-[0_24px_50px_-26px_rgb(77_15_39/0.55)] ring-1 ring-brand-100">
                    <div class="relative overflow-hidden bg-[linear-gradient(120deg,#2a0614_0%,#8f1747_55%,#ff5c8a_100%)] px-5 py-5 text-white">
                        <span class="pointer-events-none absolute -right-10 -top-12 size-32 rounded-full bg-white/10" aria-hidden="true"></span>
                        <h2 id="compare-heading" class="relative text-[1.35rem] font-bold">{{ $sellsHere ? 'Or buy on a marketplace' : 'Compare & buy' }}</h2>
                        <p class="relative mt-1 text-[13px] text-white/80">Choose where to complete your purchase</p>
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
                                <li class="relative p-5 {{ $isBest ? 'bg-[linear-gradient(120deg,#fff4e0,#fff0f5)]' : '' }}">
                                    @if ($isBest)
                                        <span class="absolute right-5 top-5 inline-flex items-center gap-1 rounded-full bg-gradient-to-r from-[#ffd36b] to-[#ffb36b] px-2.5 py-1 text-[11px] font-bold text-brand-900 shadow-card"><x-icon name="sparkle" class="size-3" /> Best price</span>
                                    @endif
                                    <p class="flex h-8 items-center"><x-marketplace-logo :marketplace="$m" class="{{ ['amazon' => 'h-6', 'flipkart' => 'h-8', 'meesho' => 'h-7'][$m->value] }}" /></p>
                                    <div class="mt-1 flex flex-wrap items-baseline gap-x-2">
                                        <x-price :amount="$offer->price" class="text-2xl font-bold {{ $isBest ? 'text-brand-700' : 'text-ink' }}" />
                                        @if ($offer->mrp && $offer->mrp > $offer->price)
                                            <s class="text-xs text-muted">₹{{ number_format((float) $offer->mrp) }}</s>
                                            <span class="rounded-full bg-[#dcfce7] px-2 py-0.5 text-[11px] font-semibold text-[#15803d]">{{ $offer->discountPercent() }}% off</span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-xs {{ $offer->in_stock ? 'text-brand-700' : 'text-deal' }}">{{ $offer->in_stock ? 'In stock' : 'Currently unavailable' }}</p>

                                    @if ($offer->in_stock)
                                        <a href="{{ $offer->trackedUrl('product') }}" :href="hrefFor('{{ $m->value }}', '{{ $offer->trackedUrl('product') }}')"
                                           target="_blank" rel="nofollow noopener"
                                           class="btn mt-3 w-full rounded-full shadow-card {{ $isBest ? 'bg-gradient-to-r from-brand-700 via-brand-500 to-coral text-white hover:brightness-110' : $m->buttonClasses() }}">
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

        @if ($fitChart)
            @include('partials.smart-fit')
            {{-- Mobile: sticky size-check CTA --}}
            <div class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white/95 p-3 shadow-lift backdrop-blur lg:hidden" style="padding-bottom: max(0.75rem, env(safe-area-inset-bottom))">
                <div class="flex gap-2">
                    <button type="button" class="btn flex-1 gap-2 rounded-full bg-gradient-to-r from-brand-700 via-brand-500 to-coral font-semibold text-white" x-data="fitTrigger" @click="open"><x-icon name="ruler" class="size-4" /> Check My Size</button>
                    <a href="{{ $sellsHere ? '#buy-here' : '#compare-heading' }}" class="btn flex-1 rounded-full border-2 border-brand-700 font-semibold text-brand-700">{{ $sellsHere ? 'Buy now' : 'Compare prices' }}</a>
                </div>
            </div>
            <div class="h-16 lg:hidden" aria-hidden="true"></div>
        @elseif ($sellsHere && $hereLeft > 0)
            <div class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white/95 p-3 shadow-lift backdrop-blur lg:hidden" style="padding-bottom: max(0.75rem, env(safe-area-inset-bottom))">
                <div class="flex items-center gap-3">
                    <x-price :amount="$product->price" class="text-xl font-bold text-brand-700" />
                    <a href="#buy-here" class="btn flex-1 gap-2 rounded-full bg-gradient-to-r from-brand-700 via-brand-500 to-coral font-semibold text-white"><x-icon name="bag" class="size-4" /> Buy now</a>
                </div>
            </div>
            <div class="h-16 lg:hidden" aria-hidden="true"></div>
        @endif

        @if ($related->isNotEmpty())
            <div class="mt-14 rounded-[2rem] bg-[linear-gradient(120deg,#fff0f5,#fff4ea_50%,#f6eeff)] px-4 py-8 sm:px-8">
                <x-product-row title="More {{ $product->category->name }} you may like" :products="$related" :href="$product->category->url()" link-label="Shop all {{ $product->category->name }}" />
            </div>
        @endif
    </div>
    </div>
</x-layouts.storefront>

@use('App\Support\HomeContent', 'H')
<x-layouts.storefront :seo="$seo">
    @php
        $lead = $banners->first();
        $edits = $banners->slice(1, 2)->values();
        $showcase = $featured->concat($newArrivals)->filter(fn ($p) => $p->primaryImage)->unique('id')->values();

        // A promo banner shows a garment from the category its link points to when it has no photo of its own.
        $allCats = $categories->concat($categories->flatMap->children);
        $pictureFor = function ($banner) use ($allCats, $tileImages) {
            $slug = basename((string) parse_url((string) $banner->cta_url, PHP_URL_PATH));
            $cat = $allCats->firstWhere('slug', $slug);
            if (! $cat) {
                return null;
            }

            return $tileImages[$cat->id] ?? collect($cat->children)->map(fn ($c) => $tileImages[$c->id] ?? null)->filter()->first();
        };

        $tiles = $categories->flatMap(fn ($c) => $c->children->isNotEmpty() ? $c->children : collect([$c]))->values();
        $maxDeal = $deals->map(fn ($p) => $p->discountPercent())->filter()->max();
        $fitPick = $featured->concat($newArrivals)->first(fn ($p) => $p->getAttributes()['has_smart_fit'] ?? false);

        // Hero photographs: uploaded photos first, otherwise product photos.
        $heroImage = H::image('hero_image_1') ?? $showcase->first()?->primaryImage;
        $heroAlt = H::get('hero_caption_1') ?: ($heroImage?->alt ?: $showcase->first()?->name);
        $heroCutout = $heroImage instanceof \App\Models\Media && $heroImage->is_cutout;
        $featureImage = H::image('featured_image');
        $fitImage = H::image('fit_image');

        $title = $lead?->title ?: $settings['site_name'];
        $words = preg_split('/\s+/', trim($title));
        $lastWord = count($words) > 1 ? array_pop($words) : null;

        // A live price comparison beside the hero photo: the store's whole idea at a glance.
        // Prefer the product the hero model is wearing (its name matches the photo description).
        $comparable = $showcase->filter(fn ($p) => $p->offers->where('price', '>', 0)->count() > 1);
        $compare = $comparable->first(fn ($p) => $heroAlt && mb_strtolower($p->name) === mb_strtolower($heroAlt)) ?? $comparable->first();
        $compareOffers = $compare ? $compare->offers->where('price', '>', 0)->sortBy('price')->values() : collect();
        $features = collect([['gem', 1], ['scale', 2], ['ruler', 3]])->map(fn ($f) => [$f[0], H::get("hero_feature_{$f[1]}")])->filter(fn ($f) => $f[1] !== '');
    @endphp

    {{-- ============ Hero ============ --}}
    @php
        $tints = ['text-[#ece2c8]', 'text-apricot', 'text-lilac'];
    @endphp
    <section class="relative overflow-hidden bg-[linear-gradient(120deg,#0a1330_0%,#0a1330_42%,#14244a_75%,#14244a_100%)] text-white" aria-label="Highlights" data-theme="dark">
        {{-- Bright colour glows on the deep wine ground --}}
        <div class="pointer-events-none absolute inset-0" aria-hidden="true">
            <span class="absolute -left-40 -top-40 size-[32rem] rounded-full bg-[#1d2f5a]/35 blur-3xl"></span>
            <span class="absolute bottom-[-14rem] left-[30%] size-[30rem] rounded-full bg-coral/35 blur-3xl"></span>
            <span class="absolute -right-32 -top-10 size-[34rem] rounded-full bg-[#c2a25a]/40 blur-3xl"></span>
            <span class="absolute inset-0 bg-[radial-gradient(rgb(255_255_255/0.07)_1px,transparent_1px)] [background-size:22px_22px]"></span>
            <x-icon name="sparkle" class="floaty absolute left-[45%] top-[12%] hidden size-6 text-[#c2a25a] lg:block" style="--d:0.4" />
            <x-icon name="sparkle" class="floaty absolute left-[43%] bottom-[14%] hidden size-5 text-lilac lg:block" style="--d:1.2" />
            <x-icon name="sparkle" class="floaty absolute left-[6%] bottom-[10%] hidden size-4 text-apricot/80 lg:block" style="--d:2" />
        </div>

        <div class="container-page relative grid items-center gap-8 py-10 sm:py-12 lg:min-h-[min(34rem,calc(100svh-7.5rem))] lg:grid-cols-2 lg:gap-6 lg:py-6">
            <div class="relative z-10 max-w-xl">
                <p class="enter inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 py-1.5 pl-1.5 pr-4 text-xs font-semibold uppercase tracking-[0.16em] text-[#ece2c8] backdrop-blur" style="--i:0">
                    <span class="grid size-6 place-items-center rounded-full bg-gradient-to-br from-[#c2a25a] to-coral text-brand-900"><x-icon name="sparkle" class="size-3.5" /></span>
                    {{ $lead?->eyebrow ?: 'Latest trends' }}
                </p>
                <h1 class="enter mt-5 text-[2.5rem] font-bold leading-[1.12] tracking-[-0.02em] text-white sm:text-[3rem] xl:text-[3.4rem]" style="--i:1">
                    {{ implode(' ', $words) }}@if ($lastWord) <span class="script text-gradient-warm inline-block pr-2 text-[1.3em] font-normal leading-[0.95]">{{ $lastWord }}</span>@endif
                </h1>
                <p class="enter mt-5 max-w-md text-[16px] leading-[1.75] text-white/75" style="--i:2">{{ $lead?->subtitle ?: $settings['site_tagline'] }}</p>
                <div class="enter mt-8 flex flex-wrap items-center gap-x-7 gap-y-4" style="--i:3">
                    <a href="{{ $lead?->cta_url ?: route('search', ['sort' => 'newest']) }}" class="btn min-h-14 gap-2.5 whitespace-nowrap rounded-full bg-gold-shine shine-sweep px-9 text-[17px] font-bold text-brand-900 ring-2 ring-[#f2e9d3]/80 shadow-[0_0_0_6px_rgb(201_169_94/0.25),0_18px_40px_-10px_rgb(201_169_94/0.9)] transition hover:-translate-y-0.5 hover:brightness-110 active:translate-y-0">
                        {{ $lead?->cta_label ?: 'Shop now' }} <x-icon name="arrow-right" class="size-5" />
                    </a>
                    @if (H::on('how_show'))<a href="#how-it-works" class="btn min-h-14 whitespace-nowrap rounded-full border-2 border-white/80 px-7 text-[15px] font-semibold text-white transition hover:bg-white hover:text-brand-900">How buying works</a>@endif
                </div>
                @if (H::on('hero_stats_show') && $features->isNotEmpty())
                    <ul class="enter mt-7 grid max-w-lg grid-cols-3 gap-3 sm:gap-5" style="--i:4">
                        @foreach ($features->values() as $k => [$icon, $text])
                            <li class="flex flex-col items-start gap-2.5 text-[13px] font-medium leading-snug text-white/90 sm:flex-row sm:items-center">
                                <span class="grid size-11 shrink-0 place-items-center rounded-2xl border border-white/15 bg-white/10 backdrop-blur {{ $tints[$k % 3] }}"><x-icon :name="$icon" class="size-5" /></span>
                                {{ $text }}
                            </li>
                        @endforeach
                    </ul>
                @endif
                <div class="enter mt-6 flex flex-wrap items-center gap-2 text-[13px] text-white/70" style="--i:5">
                    <span class="mr-1">Compare prices on</span>
                    @foreach (\App\Enums\Marketplace::cases() as $m)
                        <span class="grid h-9 place-items-center rounded-xl bg-white px-3 shadow-card"><x-marketplace-logo :marketplace="$m" class="{{ ['amazon' => 'h-[18px]', 'flipkart' => 'h-6', 'meesho' => 'h-6'][$m->value] }}" /></span>
                    @endforeach
                </div>
            </div>

            @if ($heroImage)
                <div class="enter relative mx-auto h-[24rem] w-full max-w-[34rem] sm:h-[29rem] lg:h-[31rem]" style="--i:2" data-hero="{{ $heroCutout ? 'cutout' : 'framed' }}">
                    {{-- Vivid gradient circle, a dashed ring, leaves and floating accents --}}
                    <span class="absolute bottom-[4%] left-1/2 size-[20rem] -translate-x-1/2 rounded-full bg-[conic-gradient(from_200deg,#c2a25a,#c2a25a,#c2a25a,#2f4573,#c2a25a)] shadow-[0_0_90px_-10px_rgb(194_162_90/0.7),inset_0_0_70px_rgb(255_255_255/0.35)] sm:size-[25rem] lg:size-[27rem]" aria-hidden="true"></span>
                    <span class="absolute bottom-[1%] left-1/2 size-[22.5rem] -translate-x-1/2 rounded-full border-2 border-dashed border-white/25 sm:size-[28rem] lg:size-[30rem]" aria-hidden="true"></span>
                    <x-leaf-sprig class="absolute left-[3%] top-[10%] h-36 w-24 -rotate-[30deg] text-[#c2a25a]/70 sm:left-[6%] sm:h-48 sm:w-32" />
                    <x-leaf-sprig class="absolute bottom-[6%] right-[4%] h-32 w-20 rotate-[28deg] scale-x-[-1] text-lilac/60 sm:h-40 sm:w-24" />
                    <x-leaf-sprig class="absolute right-[3%] top-[16%] h-32 w-20 rotate-[24deg] scale-x-[-1] text-apricot/70 sm:right-[6%] sm:h-44 sm:w-28" />
                    <span class="floaty absolute right-[20%] top-[7%] size-4 rounded-full bg-[#c2a25a] shadow-card" style="--d:0" aria-hidden="true"></span>
                    <span class="floaty absolute left-[15%] top-[24%] size-3 rounded-full bg-lilac" style="--d:0.8" aria-hidden="true"></span>
                    <span class="floaty absolute left-[24%] top-[4%] size-2.5 rounded-full bg-coral" style="--d:1.6" aria-hidden="true"></span>

                    @if ($heroCutout)
                        <div class="absolute inset-x-0 bottom-0 top-[1%] flex justify-center">
                            <x-picture :image="$heroImage" :width="800" sizes="(min-width:1024px) 24rem, 18rem" :priority="true" :alt="$heroAlt ?: ''"
                                       class="relative h-full w-auto max-w-none object-contain object-bottom drop-shadow-[0_24px_30px_rgb(5_10_30/0.45)]" />
                        </div>
                    @else
                        <div class="group absolute bottom-0 left-1/2 h-[92%] w-[16.5rem] -translate-x-1/2 overflow-hidden rounded-t-full border-[6px] border-white/90 bg-sand-dark shadow-lift sm:w-[21rem] lg:w-[23rem]">
                            <x-picture :image="$heroImage" :width="800" sizes="(min-width:1024px) 23rem, 21rem" :priority="true" :alt="$heroAlt ?: ''" class="size-full object-cover transition duration-[1.4s] ease-out group-hover:scale-[1.03]" />
                        </div>
                    @endif

                    @if ($maxDeal)
                        {{-- Turning discount sticker: the real best discount in the catalogue --}}
                        <a href="{{ H::on('deals_show') ? '#deals-heading' : route('search', ['sort' => 'price_asc']) }}" class="absolute right-0 top-[30%] grid size-24 place-items-center rounded-full bg-gradient-to-br from-[#c2a25a] via-[#c2a25a] to-coral text-brand-900 shadow-[0_16px_40px_-12px_rgb(194_162_90/0.8)] transition hover:scale-105 sm:right-2 sm:size-28" aria-label="Deals up to {{ $maxDeal }}% off">
                            <svg viewBox="0 0 100 100" class="spin-slow absolute inset-1.5 size-[calc(100%-0.75rem)]" aria-hidden="true">
                                <defs><path id="sticker-ring" d="M50 50m-38 0a38 38 0 1 1 76 0a38 38 0 1 1-76 0"/></defs>
                                <text font-size="9" font-weight="600" fill="currentColor"><textPath href="#sticker-ring" textLength="232" lengthAdjust="spacing">COMPARE • SAVE • COMPARE • SAVE •</textPath></text>
                            </svg>
                            <span class="relative text-center leading-none"><span class="block text-[10px] font-semibold uppercase tracking-wider">Up to</span><span class="block text-[1.7rem] font-bold">{{ $maxDeal }}%</span><span class="block text-[10px] font-semibold uppercase tracking-wider">off</span></span>
                        </a>
                    @endif

                    @if ($compare)
                        {{-- Price comparison card --}}
                        <a href="{{ $compare->url() }}" class="compare-card absolute bottom-3 left-0 block w-[14.5rem] rounded-2xl bg-white p-3.5 text-ink shadow-[0_24px_50px_-18px_rgb(0_0_0/0.6)] transition duration-500 hover:-translate-y-0.5 sm:bottom-10 sm:w-[16.5rem] lg:-left-6">
                            <span class="flex items-center justify-between gap-3">
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-[0.14em] text-gold"><span class="size-2 animate-pulse rounded-full bg-[#22c55e]"></span>Live price check</span>
                                <span class="text-[11px] text-muted">{{ $compareOffers->count() }} stores</span>
                            </span>
                            <span class="mt-1 block truncate text-[14px] font-semibold">{{ $compare->name }}</span>
                            <span class="mt-1.5 block divide-y divide-line">
                                @foreach ($compareOffers as $k => $offer)
                                    <span class="compare-row flex items-center justify-between py-1.5 text-[13px]" style="--i:{{ $k }}">
                                        <span class="{{ $k === 0 ? 'font-medium text-ink' : 'text-muted' }}">{{ $offer->marketplace->label() }}</span>
                                        <span class="flex items-center gap-2">
                                            @if ($k === 0)<span class="rounded-full bg-gradient-to-r from-brand-700 to-coral px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white">Lowest</span>@endif
                                            <span class="tabular-nums {{ $k === 0 ? 'font-bold text-brand-700' : 'text-muted line-through decoration-muted/40' }}">₹{{ number_format((float) $offer->price) }}</span>
                                        </span>
                                    </span>
                                @endforeach
                            </span>
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </section>

    {{-- ============ Shop by category ============ --}}
    @if ($tiles->isNotEmpty() && H::on('categories_show'))
        @php
            // Each tile gets its own colour, so the row reads like a box of sweets.
            $tileColours = [
                ['from-[#f5f0e6] to-[#c2a25a]', 'bg-[#c2a25a]'],
                ['from-[#f5f0e6] to-[#c2a25a]', 'bg-[#2f4573]'],
                ['from-[#e4e8f1] to-[#2f4573]', 'bg-[#2f4573]'],
                ['from-[#eef1f7] to-[#e4e8f1]', 'bg-[#14244a]'],
                ['from-[#eef1f7] to-[#e4e8f1]', 'bg-[#1d2f5a]'],
                ['from-[#f5f0e6] to-[#c2a25a]', 'bg-[#8c6d25]'],
            ];
        @endphp
        <section class="relative overflow-hidden py-16 md:py-24" aria-labelledby="shop-by-category">
            <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                <span class="absolute -left-24 top-10 size-72 rounded-full bg-gold-light/30 blur-3xl"></span>
                <span class="absolute -right-24 bottom-0 size-80 rounded-full bg-lilac/50 blur-3xl"></span>
            </div>
            <div class="container-page relative">
                <div class="text-center">
                    <p class="inline-flex items-center gap-2 rounded-full bg-brand-50 px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.16em] text-brand-700"><x-icon name="sparkle" class="size-3.5" /> Browse the edit</p>
                    <h2 id="shop-by-category" class="title-display mt-4">{{ H::get('categories_heading') }}</h2>
                    @if (H::get('categories_text'))<p class="mx-auto mt-3 max-w-lg text-[15px] text-muted">{{ H::get('categories_text') }}</p>@endif
                </div>
                <ul class="mt-12 grid grid-cols-2 gap-4 sm:grid-cols-3 sm:gap-6 lg:grid-cols-6">
                    @foreach ($tiles as $tile)
                        @php $img = $tileImages[$tile->id] ?? null; $count = $tileCounts[$tile->id] ?? 0; [$grad, $dot] = $tileColours[$loop->index % count($tileColours)]; @endphp
                        <li>
                            <a href="{{ $tile->url() }}" class="group block rounded-[1.75rem] bg-gradient-to-br {{ $grad }} p-2.5 shadow-[0_14px_30px_-18px_rgb(10_19_48/0.45)] transition duration-300 hover:-translate-y-1 hover:shadow-[0_22px_40px_-18px_rgb(10_19_48/0.55)]">
                                <span class="relative block overflow-hidden rounded-[1.3rem] ring-4 ring-white/70">
                                    @if ($img)
                                        <x-picture :image="$img" :width="400" sizes="(min-width:1024px) 14vw, 45vw" alt="" class="aspect-[4/5] w-full object-cover transition duration-700 ease-out group-hover:scale-[1.05]" />
                                    @else
                                        <span class="grid aspect-[4/5] place-items-center bg-white/60 text-4xl font-bold text-brand-700">{{ mb_substr($tile->name, 0, 1) }}</span>
                                    @endif
                                    <span class="absolute right-2 top-2 grid size-8 place-items-center rounded-full bg-white text-ink opacity-0 shadow-card transition duration-300 group-hover:opacity-100" aria-hidden="true"><x-icon name="arrow-right" class="size-4 -rotate-45" /></span>
                                </span>
                                <span class="flex items-center justify-between gap-2 px-1.5 pb-1 pt-3">
                                    <span class="min-w-0 truncate text-[14px] font-semibold text-ink sm:text-[15px]">{{ $tile->name }}</span>
                                    <span class="shrink-0 rounded-full {{ $dot }} px-2 py-0.5 text-[11px] font-semibold text-white">{{ $count }} {{ \Illuminate\Support\Str::plural('style', $count) }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- ============ Best sellers ============ --}}
    @if ($popular->isNotEmpty() && H::on('popular_show'))
        <section class="bg-cream py-16 md:py-24" aria-labelledby="popular-heading">
            <div class="container-page">
                <div class="flex flex-wrap items-end justify-between gap-5">
                    <div>
                        <h2 id="popular-heading" class="title-display">{{ H::get('popular_heading') }}</h2>
                        @if (H::get('popular_text'))<p class="mt-2 max-w-md text-[15px] text-muted">{{ H::get('popular_text') }}</p>@endif
                    </div>
                    <a href="{{ route('search', ['sort' => 'popular']) }}" class="btn-primary min-h-11 gap-2 px-6 text-sm">View all products <x-icon name="arrow-right" class="size-4" /></a>
                </div>
                <div class="mt-10 grid grid-cols-2 gap-3 sm:gap-6 lg:grid-cols-4">
                    @foreach ($popular->take(4) as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============ Promo banners: the 2nd and 3rd Home banners ============ --}}
    @php
        $promo = function ($banner, int $i, bool $dark) use ($pictureFor, $showcase) {
            return ['banner' => $banner, 'pic' => $banner->media ?? $pictureFor($banner) ?? $showcase->get($i + 3)?->primaryImage, 'dark' => $dark];
        };
    @endphp
    @if ($edits->isNotEmpty())
        @php $p = $promo($edits[0], 0, true); @endphp
        <section class="container-page py-14 md:py-20" aria-label="{{ $p['banner']->title }}">
            @include('storefront.partials.promo', $p)
        </section>
    @endif

    {{-- ============ Shop by budget: offer coupons ============ --}}
    @if (! empty($budgets))
        @php
            $coupons = [
                ['bg-[linear-gradient(135deg,#0a1330_0%,#14244a_55%,#c2a25a_100%)] text-white', 'bg-[#c2a25a] text-brand-900', 'text-[#ece2c8]', 'bg-white text-brand-800'],
                ['bg-[linear-gradient(135deg,#c2a25a_0%,#c2a25a_50%,#c2a25a_100%)] text-white', 'bg-white text-[#14244a]', 'text-white/85', 'bg-brand-900 text-white'],
                ['bg-[linear-gradient(135deg,#14244a_0%,#2f4573_50%,#1d2f5a_100%)] text-white', 'bg-[#c2a25a] text-[#0e1a3a]', 'text-[#e4e8f1]', 'bg-white text-[#14244a]'],
            ];
        @endphp
        <section class="container-page pb-16 md:pb-24 {{ $edits->isEmpty() ? 'pt-16 md:pt-24' : '' }}" aria-labelledby="budget-heading">
            <div class="text-center">
                <p class="inline-flex items-center gap-2 rounded-full bg-brand-50 px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.16em] text-brand-700"><x-icon name="tag" class="size-3.5" /> Shop by budget</p>
                <h2 id="budget-heading" class="title-display mt-4">Big style, <span class="script text-gradient inline-block pr-1 text-[1.25em] font-normal leading-[0.9]">small prices</span></h2>
                <p class="mx-auto mt-3 max-w-lg text-[15px] text-muted">Every price here is the lowest across Amazon, Flipkart and Meesho today.</p>
            </div>
            <div class="mt-10 grid grid-cols-1 gap-5 md:grid-cols-3 md:gap-6">
                @foreach ($budgets as $max => $b)
                    @php [$bg, $badge, $soft, $btn] = $coupons[$loop->index % 3]; @endphp
                    <a href="{{ route('search', ['max' => $max]) }}" class="group relative flex flex-col overflow-hidden rounded-[1.75rem] {{ $bg }} shadow-[0_22px_44px_-22px_rgb(10_19_48/0.6)] transition duration-300 hover:-translate-y-1 hover:shadow-[0_30px_50px_-22px_rgb(10_19_48/0.7)]">
                        <span class="pointer-events-none absolute -right-14 -top-14 size-48 rounded-full bg-white/10" aria-hidden="true"></span>
                        <span class="pointer-events-none absolute inset-0 bg-[radial-gradient(rgb(255_255_255/0.09)_1px,transparent_1px)] [background-size:18px_18px]" aria-hidden="true"></span>

                        <span class="relative flex items-start justify-between gap-4 p-6 pb-5 sm:p-7 sm:pb-5">
                            <span>
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] {{ $badge }}"><x-icon name="sparkle" class="size-3" /> Budget offer</span>
                                <span class="mt-4 block text-[13px] font-semibold uppercase tracking-[0.2em] {{ $soft }}">Everything under</span>
                                <span class="block text-[3.2rem] font-bold leading-none tracking-tight sm:text-[3.6rem]">₹{{ number_format($max) }}</span>
                            </span>
                            @if ($b['save'] > 0)
                                <span class="grid size-[5.5rem] shrink-0 rotate-12 place-items-center rounded-full border-2 border-dashed border-white/50 bg-white/15 text-center leading-none backdrop-blur transition duration-500 group-hover:rotate-0">
                                    <span><span class="block whitespace-nowrap text-[9px] font-semibold uppercase tracking-wide">Save up to</span><span class="block text-[1.5rem] font-bold">{{ $b['save'] }}%</span></span>
                                </span>
                            @endif
                        </span>

                        <span class="relative block" aria-hidden="true">
                            <span class="mx-6 block border-t-2 border-dashed border-white/35 sm:mx-7"></span>
                            <span class="absolute left-0 top-1/2 size-6 -translate-x-1/2 -translate-y-1/2 rounded-full bg-white"></span>
                            <span class="absolute right-0 top-1/2 size-6 -translate-y-1/2 translate-x-1/2 rounded-full bg-white"></span>
                        </span>

                        <span class="relative flex flex-1 items-center justify-between gap-4 p-6 pt-5 sm:p-7 sm:pt-5">
                            <span>
                                <span class="block text-[15px] font-semibold">{{ $b['count'] }} {{ \Illuminate\Support\Str::plural('style', $b['count']) }}</span>
                                @if ($b['from'])<span class="block text-[13px] {{ $soft }}">Starting at ₹{{ number_format((float) $b['from']) }}</span>@endif
                            </span>
                            @if ($b['picks']->isNotEmpty())
                                <span class="flex -space-x-3" aria-hidden="true">
                                    @foreach ($b['picks'] as $pick)
                                        @if ($pick->primaryImage)
                                            <x-picture :image="$pick->primaryImage" :width="400" sizes="3rem" alt="" class="size-12 rounded-full border-[3px] border-white object-cover shadow-card transition duration-300 group-hover:translate-x-0.5" />
                                        @endif
                                    @endforeach
                                </span>
                            @endif
                        </span>
                        <span class="relative mx-6 mb-6 flex items-center justify-between rounded-full py-2.5 pl-5 pr-2 text-sm font-semibold sm:mx-7 sm:mb-7 {{ $btn }}">
                            Shop under ₹{{ number_format($max) }}
                            <span class="grid size-8 place-items-center rounded-full bg-current/10 transition group-hover:translate-x-0.5"><x-icon name="arrow-right" class="size-4" /></span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ============ Featured ============ --}}
    @if ($featured->isNotEmpty() && H::on('featured_show'))
        @php $hero = $featured->first(); $rest = $featured->slice(1, 4); @endphp
        <section class="container-page pb-16 md:pb-24" aria-labelledby="featured-heading">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 id="featured-heading" class="title-display">{{ H::get('featured_heading') }}</h2>
                <a href="{{ route('search', ['sort' => 'newest']) }}" class="link-draw text-sm font-medium text-brand-700">View all</a>
            </div>
            @if (! $featureImage)
                <div class="mt-10 grid grid-cols-2 gap-3 sm:gap-6 lg:grid-cols-4">
                    @foreach ($featured->take(4) as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            @else
                <div class="mt-10 grid gap-6 lg:grid-cols-2">
                    <a href="{{ $hero->url() }}" class="group relative block overflow-hidden rounded-3xl bg-sand-dark">
                        <x-picture :image="$featureImage" :width="800" sizes="(min-width:1024px) 48vw, 96vw" :alt="$featureImage?->alt ?: $hero->name" class="aspect-[4/5] size-full object-cover transition duration-[1.4s] ease-out group-hover:scale-[1.03]" />
                        <span class="absolute inset-x-4 bottom-4 flex items-center justify-between gap-4 rounded-2xl bg-white/95 p-4 backdrop-blur">
                            <span class="min-w-0">
                                <span class="block truncate font-semibold text-ink group-hover:text-brand-700">{{ $hero->name }}</span>
                                <span class="block text-[13px] text-muted">{{ $hero->colour }}@if ($hero->offers->count() > 1) · compare {{ $hero->offers->count() }} marketplaces @endif</span>
                            </span>
                            @if ($hero->min_price)<span class="shrink-0 text-lg font-bold text-brand-700">₹{{ number_format((float) $hero->min_price) }}</span>@endif
                        </span>
                    </a>
                    <div class="grid grid-cols-2 gap-3 sm:gap-6">
                        @foreach ($rest as $product)
                            <x-product-card :product="$product" compact />
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    @endif

    {{-- ============ How it works: a three-stop journey ============ --}}
    @if (H::on('how_show'))
        @php
            $steps = [
                1 => ['search', 'from-brand-700 to-[#c2a25a]', 'text-brand-700', 'bg-[#f5f0e6]'],
                2 => ['scale', 'from-[#c2a25a] to-[#c2a25a]', 'text-[#14244a]', 'bg-[#f5f0e6]'],
                3 => ['store', 'from-[#14244a] to-[#2f4573]', 'text-lilac-deep', 'bg-[#e4e8f1]'],
            ];
        @endphp
        <section id="how-it-works" class="reveal relative overflow-hidden bg-[linear-gradient(120deg,#eef1f7_0%,#f5f0e6_50%,#eef1f7_100%)] py-16 md:py-24" aria-labelledby="how-heading">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(rgb(20_36_74/0.07)_1px,transparent_1px)] [background-size:22px_22px]" aria-hidden="true"></div>
            <div class="container-page relative">
                <div class="text-center">
                    <p class="inline-flex items-center gap-2 rounded-full bg-white/80 px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.16em] text-brand-700 shadow-card"><x-icon name="sparkle" class="size-3.5" /> {{ H::get('how_eyebrow') }}</p>
                    <h2 id="how-heading" class="title-display mt-4">{{ H::get('how_heading') }}</h2>
                </div>

                <ol class="relative mt-14 grid gap-10 md:grid-cols-3 md:gap-8">
                    {{-- The dashed road joining the three stops --}}
                    <span class="absolute left-[16.6%] right-[16.6%] top-10 hidden border-t-[3px] border-dashed border-brand-500/30 md:block" aria-hidden="true"></span>
                    @foreach ($steps as $n => [$icon, $grad, $tint, $chip])
                        <li class="step-pop relative flex flex-col items-center text-center" style="--i:{{ $n - 1 }}">
                            <span class="relative grid size-20 place-items-center rounded-full bg-gradient-to-br {{ $grad }} text-white shadow-[0_18px_34px_-14px_rgb(10_19_48/0.6)] ring-8 ring-white" aria-hidden="true">
                                <x-icon :name="$icon" class="size-8" />
                                <span class="absolute -right-1 -top-1 grid size-8 place-items-center rounded-full bg-white text-[13px] font-bold shadow-card {{ $tint }}">{{ $n }}</span>
                            </span>
                            <div class="relative mt-6 w-full flex-1 overflow-hidden rounded-3xl bg-white p-7 pt-6 shadow-card transition duration-300 hover:-translate-y-1 hover:shadow-lift">
                                <span class="pointer-events-none absolute -bottom-7 -right-1 text-[6.5rem] font-bold leading-none {{ $tint }} opacity-[0.08]" aria-hidden="true">0{{ $n }}</span>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] {{ $tint }}">Step {{ $n }}</p>
                                <h3 class="mt-1.5 text-lg font-bold text-ink">{{ H::get("how_{$n}_title") }}</h3>
                                <p class="mt-2 text-[15px] leading-[1.7] text-muted">{{ H::get("how_{$n}_text") }}</p>
                                @if ($n === 1)
                                    <div class="mt-5 flex flex-wrap justify-center gap-2">
                                        @foreach ($tiles->take(3) as $t)<a href="{{ $t->url() }}" class="rounded-full {{ $chip }} px-3 py-1 text-[12px] font-semibold {{ $tint }} transition hover:brightness-95">{{ $t->name }}</a>@endforeach
                                    </div>
                                @elseif ($n === 2)
                                    <div class="mt-5 flex justify-center gap-2 text-[12px] font-semibold">
                                        <span class="rounded-full {{ $chip }} px-3 py-1 {{ $tint }}">Size M ✓</span>
                                        <span class="rounded-full bg-[#dcfce7] px-3 py-1 text-[#15803d]">Lowest price</span>
                                    </div>
                                @else
                                    <div class="mt-5 flex flex-wrap justify-center gap-2.5">
                                        @foreach (\App\Enums\Marketplace::cases() as $m)
                                            <span class="grid h-11 place-items-center rounded-xl border border-line/70 bg-white px-3.5 shadow-card"><x-marketplace-logo :marketplace="$m" class="{{ ['amazon' => 'h-5', 'flipkart' => 'h-7', 'meesho' => 'h-7'][$m->value] }}" /></span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>

                <div class="mt-12 text-center">
                    <a href="{{ route('search', ['sort' => 'newest']) }}" class="btn min-h-12 gap-2 rounded-full bg-gold-shine shine-sweep px-8 font-semibold text-brand-900 shadow-card transition hover:-translate-y-0.5 hover:brightness-105">Start browsing <x-icon name="arrow-right" class="size-4" /></a>
                </div>
            </div>
        </section>
    @endif

    {{-- ============ Deals ============ --}}
    @if ($deals->isNotEmpty() && H::on('deals_show'))
        <section class="py-16 md:py-24" x-data="scroller" aria-labelledby="deals-heading">
            <div class="container-page">
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <div>
                        <p class="eyebrow">{{ H::get('deals_eyebrow') }}</p>
                        <h2 id="deals-heading" class="title-display mt-2">{{ H::get('deals_heading') }}@if ($maxDeal) <span class="text-brand-700">· up to {{ $maxDeal }}% off</span>@endif</h2>
                    </div>
                    <div class="hidden gap-2 md:flex">
                        <button type="button" class="grid size-11 place-items-center rounded-full bg-brand-50 text-brand-700 transition hover:bg-brand-700 hover:text-white" data-dir="-1" @click="scroll" aria-label="Scroll deals left"><x-icon name="chevron-left" class="size-5" /></button>
                        <button type="button" class="grid size-11 place-items-center rounded-full bg-brand-50 text-brand-700 transition hover:bg-brand-700 hover:text-white" data-dir="1" @click="scroll" aria-label="Scroll deals right"><x-icon name="chevron-right" class="size-5" /></button>
                    </div>
                </div>
                <div class="scroll-row mt-10 gap-3 px-1 pt-1 sm:gap-6" x-ref="row">
                    @foreach ($deals as $product)
                        <x-product-card :product="$product" class="w-[64%] shrink-0 snap-start sm:w-[calc((100%-1.5rem)/2)] md:w-[calc((100%-3rem)/3)] lg:w-[calc((100%-4.5rem)/4)]" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============ Smart Fit ============ --}}
    @if ($fitPick && H::on('fit_show'))
        @php
            $fitHeading = H::get('fit_heading');
            $fitWords = preg_split('/\s+/', trim($fitHeading));
            $fitLast = count($fitWords) > 1 ? array_pop($fitWords) : null;
            $fitSteps = [['ruler', 'Add your measurements', 'bg-[#f5f0e6] text-brand-700'], ['scale', 'We match the garment’s own chart', 'bg-apricot/70 text-[#14244a]'], ['check', 'Get your size, with a fit note', 'bg-lilac text-lilac-deep']];
        @endphp
        <section class="container-page pb-16 md:pb-24" aria-labelledby="fit-heading">
            <div class="relative grid items-center gap-10 overflow-hidden rounded-[2rem] bg-[linear-gradient(125deg,#eef1f7_0%,#f5f0e6_50%,#e4e8f1_100%)] p-6 sm:p-10 lg:grid-cols-[1fr_1.05fr] lg:gap-14 lg:p-14">
                <span class="pointer-events-none absolute -left-20 -top-24 size-72 rounded-full bg-gold-light/40 blur-3xl" aria-hidden="true"></span>
                <span class="pointer-events-none absolute -bottom-24 right-10 size-80 rounded-full bg-lilac/70 blur-3xl" aria-hidden="true"></span>

                <div class="relative">
                    <p class="inline-flex items-center gap-2 rounded-full bg-white/80 py-1.5 pl-1.5 pr-4 text-xs font-semibold uppercase tracking-[0.16em] text-brand-700 shadow-card">
                        <span class="grid size-6 place-items-center rounded-full bg-gradient-to-br from-brand-700 to-coral text-white"><x-icon name="ruler" class="size-3.5" /></span>
                        {{ H::get('fit_eyebrow') }}
                    </p>
                    <h2 id="fit-heading" class="title-display mt-4">{{ implode(' ', $fitWords) }}@if ($fitLast) <span class="script text-gradient inline-block pr-1 text-[1.25em] font-normal leading-[0.9]">{{ $fitLast }}</span>@endif</h2>
                    <p class="mt-4 max-w-md text-[15px] leading-[1.75] text-ink/70">{{ H::get('fit_text') }}</p>
                    <ol class="mt-7 space-y-3">
                        @foreach ($fitSteps as $i => [$icon, $text, $tint])
                            <li class="flex items-center gap-3 text-[14px] font-medium text-ink">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl shadow-card {{ $tint }}"><x-icon :name="$icon" class="size-5" /></span>
                                <span><span class="mr-1 text-muted">{{ $i + 1 }}.</span>{{ $text }}</span>
                            </li>
                        @endforeach
                    </ol>
                    <a href="{{ $fitPick->url() }}#fit" class="btn mt-8 min-h-12 gap-2 rounded-full bg-gold-shine shine-sweep px-7 font-semibold text-brand-900 shadow-card transition hover:-translate-y-0.5 hover:brightness-105">Try it on {{ $fitPick->name }} <x-icon name="arrow-right" class="size-4" /></a>
                </div>

                @if ($fitImage)
                    <div class="relative overflow-hidden rounded-3xl bg-sand-dark shadow-lift ring-8 ring-white/70">
                        <x-picture :image="$fitImage" :width="800" sizes="(min-width:1024px) 46vw, 92vw" :alt="$fitImage->alt ?? ''" class="aspect-[5/4] w-full object-cover" />
                    </div>
                @else
                    {{-- A size check result, the way the Smart Fit panel shows it --}}
                    <div class="relative" aria-hidden="true">
                        <div class="relative rounded-3xl bg-white p-5 shadow-[0_30px_60px_-30px_rgb(10_19_48/0.45)] sm:p-7">
                            <div class="flex items-center gap-4">
                                @if ($fitPick->primaryImage)
                                    <x-picture :image="$fitPick->primaryImage" :width="400" sizes="4rem" alt="" class="size-16 shrink-0 rounded-2xl object-cover" />
                                @endif
                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-gold">Your size check</p>
                                    <p class="truncate text-[15px] font-semibold text-ink">{{ $fitPick->name }}</p>
                                </div>
                                <span class="ml-auto grid size-16 shrink-0 place-items-center rounded-full bg-[conic-gradient(var(--color-brand-700)_0_94%,var(--color-brand-50)_94%_100%)]">
                                    <span class="grid size-[3.25rem] place-items-center rounded-full bg-white text-center leading-none"><span class="text-[15px] font-bold text-brand-700">94%<span class="block text-[9px] font-semibold uppercase tracking-wide text-muted">match</span></span></span>
                                </span>
                            </div>

                            <ol class="mt-6 grid grid-cols-6 gap-1.5 sm:gap-2.5">
                                @foreach (['XS', 'S', 'M', 'L', 'XL', 'XXL'] as $size)
                                    <li class="grid h-11 place-items-center rounded-xl text-[13px] font-semibold {{ $size === 'M' ? 'scale-110 bg-gradient-to-br from-brand-700 to-coral text-white shadow-lift' : 'bg-brand-50 text-muted' }}">{{ $size }}</li>
                                @endforeach
                            </ol>

                            <dl class="mt-6 space-y-3.5 text-[13px]">
                                @foreach ([['Chest', '38 in', 'w-[72%]', 'from-[#c2a25a] to-coral'], ['Waist', '32 in', 'w-[58%]', 'from-[#c2a25a] to-[#c2a25a]'], ['Hip', '40 in', 'w-[80%]', 'from-lilac-deep to-[#2f4573]']] as [$label, $value, $w, $g])
                                    <div>
                                        <div class="flex justify-between"><dt class="text-muted">{{ $label }}</dt><dd class="font-semibold text-ink">{{ $value }}</dd></div>
                                        <div class="mt-1.5 h-2 rounded-full bg-brand-50"><div class="h-2 rounded-full bg-gradient-to-r {{ $g }} {{ $w }}"></div></div>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                        <span class="absolute -right-2 -top-4 rotate-6 rounded-full bg-[#22c55e] px-4 py-2 text-[12px] font-semibold text-white shadow-lift sm:-right-4">Regular fit · M ✓</span>
                        <span class="absolute -bottom-4 left-6 -rotate-3 rounded-full bg-white px-4 py-2 text-[12px] font-semibold text-ink shadow-lift">No login · stays on your phone</span>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- ============ New arrivals ============ --}}
    @if ($newArrivals->isNotEmpty() && H::on('new_show'))
        <section class="bg-cream py-16 md:py-24" aria-labelledby="new-heading">
            <div class="container-page">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <h2 id="new-heading" class="title-display">{{ H::get('new_heading') }}</h2>
                    <a href="{{ route('search', ['sort' => 'newest']) }}" class="link-draw text-sm font-medium text-brand-700">See all new arrivals</a>
                </div>
                <div class="mt-10 grid grid-cols-2 gap-3 sm:gap-6 md:grid-cols-3 lg:grid-cols-4">
                    @foreach ($newArrivals->take(8) as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($edits->count() > 1)
        @php $p = $promo($edits[1], 1, false); @endphp
        <section class="container-page py-14 md:py-20" aria-label="{{ $p['banner']->title }}">
            @include('storefront.partials.promo', $p)
        </section>
    @endif
</x-layouts.storefront>

@php
    $socials = collect(['social_instagram' => ['instagram', 'Instagram'], 'social_facebook' => ['facebook', 'Facebook'], 'social_youtube' => ['youtube', 'YouTube']])
        ->filter(fn ($v, $key) => filled($settings[$key] ?? null));
    // Policy pages (title has "Policy" or "Terms") get their own column, in reading order; the rest stay under Customer care.
    $policyOrder = ['terms-of-use', 'privacy-policy', 'cookie-policy', 'payment-security-policy', 'shipping-delivery-policy', 'return-exchange-policy', 'refund-policy', 'cancellation-policy', 'grievance-redressal'];
    [$policyPages, $carePages] = $footerPages->partition(fn ($p) => in_array($p->slug, $policyOrder, true) || preg_match('/\b(polic(y|ies)|terms)\b/i', $p->title));
    $policyPages = $policyPages->sortBy(fn ($p) => array_search($p->slug, $policyOrder, true) === false ? 99 : array_search($p->slug, $policyOrder, true))->values();
@endphp

<footer class="bg-navy-velvet border-t gold-hairline text-white/75">
    <div class="container-page grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.4fr_0.9fr_1fr_1.25fr_1.2fr]">
        <div>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-white">
                <img src="{{ asset('images/logo-128.png') }}" alt="" width="64" height="64" class="size-16 gold-glow shrink-0 rounded-full">
                <span class="leading-none">
                    <span class="block text-[1.3rem] font-semibold font-display text-gold-shine">{{ \App\Support\HomeContent::get('footer_wordmark') ?: $settings['site_name'] }}</span>
                    <span class="script mt-0.5 block text-[15px] text-gold-light">Your Style, Our Journey</span>
                </span>
            </a>
            <p class="mt-5 max-w-xs text-sm leading-6">{{ $settings['site_tagline'] }} We list every style on Amazon, Flipkart and Meesho, so you can buy wherever the price is best.</p>
        </div>

        <nav aria-label="Quick links">
            <h2 class="mb-4 text-[15px] font-semibold text-white">Quick links</h2>
            <ul class="space-y-2.5 text-sm">
                <li><a href="{{ route('home') }}" class="transition hover:text-white">Home</a></li>
                @foreach ($navCategories as $cat)
                    <li><a href="{{ $cat->url() }}" class="transition hover:text-white">{{ $cat->name }}</a></li>
                @endforeach
                <li><a href="{{ route('search', ['sort' => 'newest']) }}" class="transition hover:text-white">New arrivals</a></li>
                <li><a href="{{ route('wishlist') }}" class="transition hover:text-white">Wishlist</a></li>
            </ul>
        </nav>

        <nav aria-label="Customer care">
            <h2 class="mb-4 text-[15px] font-semibold text-white">Customer care</h2>
            <ul class="space-y-2.5 text-sm">
                @foreach ($carePages as $page)
                    <li><a href="{{ $page->url() }}" class="transition hover:text-white">{{ $page->title }}</a></li>
                @endforeach
            </ul>
        </nav>

        <nav aria-label="Policies">
            <h2 class="mb-4 text-[15px] font-semibold text-white">Policies</h2>
            <ul class="space-y-2.5 text-sm">
                @foreach ($policyPages as $page)
                    <li><a href="{{ $page->url() }}" class="transition hover:text-white">{{ $page->title }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div>
            <h2 class="mb-4 text-[15px] font-semibold text-white">Stay connected</h2>
            <ul class="space-y-2.5 text-sm">
                @if ($settings['contact_email'])
                    <li><a href="mailto:{{ $settings['contact_email'] }}" class="transition hover:text-white">{{ $settings['contact_email'] }}</a></li>
                @endif
                @if ($settings['contact_phone'])
                    <li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $settings['contact_phone']) }}" class="transition hover:text-white">{{ $settings['contact_phone'] }}</a></li>
                @endif
            </ul>
            @if ($socials->isNotEmpty())
                <ul class="mt-5 flex gap-2.5" aria-label="Social media">
                    @foreach ($socials as $key => [$icon, $label])
                        <li><a href="{{ $settings[$key] }}" rel="noopener me" target="_blank" class="grid size-9 place-items-center rounded-full bg-white/10 text-white transition hover:bg-brand-700" aria-label="{{ $label }}"><x-icon :name="$icon" class="size-[18px]" /></a></li>
                    @endforeach
                </ul>
            @endif
            <a href="#main" class="mt-6 inline-flex items-center gap-2 text-sm transition hover:text-white"><x-icon name="arrow-up" class="size-4" /> Back to top</a>
        </div>
    </div>

    <div class="border-t border-white/10">
        <div class="container-page flex flex-col gap-3 py-5 text-xs leading-5 md:flex-row md:items-center md:justify-between">
            <p>&copy; {{ now()->year }} {{ $settings['site_name'] }}. All rights reserved.</p>
            <p class="max-w-2xl md:text-center">Buy here with secure Razorpay checkout, or on Amazon, Flipkart or Meesho. For marketplace purchases, prices, delivery and returns are set by that marketplace.</p>
            <p class="flex gap-2"><a href="{{ route('page.show', 'privacy-policy') }}" class="hover:text-white">Privacy Policy</a><span aria-hidden="true">|</span><a href="{{ route('page.show', 'terms-of-use') }}" class="hover:text-white">Terms &amp; Conditions</a></p>
        </div>
    </div>
</footer>

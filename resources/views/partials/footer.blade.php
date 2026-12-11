@php
    $socials = collect(['social_instagram' => ['instagram', 'Instagram'], 'social_facebook' => ['facebook', 'Facebook'], 'social_youtube' => ['youtube', 'YouTube']])
        ->filter(fn ($v, $key) => filled($settings[$key] ?? null));
    // Error pages render without the session middleware, so the error bag may be missing.
    $newsletterError = isset($errors) ? $errors->getBag('newsletter')->first('email') : null;
@endphp

{{-- Newsletter --}}
<section id="newsletter" class="bg-blushbg" aria-labelledby="newsletter-heading">
    <div class="container-page grid items-center gap-6 py-8 lg:grid-cols-[1fr_auto_auto] lg:gap-10">
        <div class="flex items-center gap-4">
            <span class="grid size-12 shrink-0 place-items-center rounded-full bg-white text-brand-700 shadow-card"><x-icon name="mail" class="size-6" /></span>
            <div>
                <h2 id="newsletter-heading" class="text-lg font-semibold text-ink">Subscribe to our newsletter</h2>
                <p class="text-sm text-muted">New arrivals and price drops, about twice a month. Unsubscribe any time.</p>
            </div>
        </div>

        <form method="post" action="{{ route('newsletter.subscribe') }}" class="w-full lg:w-[28rem]" novalidate>
            @csrf
            <input type="hidden" name="source" value="footer">
            {{-- Honeypot: hidden from people, filled by bots --}}
            <div class="absolute -left-[9999px]" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <label for="newsletter-email" class="sr-only">Email address</label>
            <div class="flex h-12 items-center rounded-full border border-white bg-white pl-5 pr-1 shadow-card focus-within:border-brand-500">
                <input id="newsletter-email" name="email" type="email" required maxlength="190" autocomplete="email" value="{{ $newsletterError ? old('email') : '' }}"
                       placeholder="Enter your email address"
                       class="min-w-0 flex-1 border-0 bg-transparent text-sm text-ink placeholder:text-muted focus:outline-none"
                       @if ($newsletterError) aria-invalid="true" aria-describedby="newsletter-msg" @endif>
                <button type="submit" class="h-10 rounded-full bg-brand-700 px-6 text-sm font-medium text-white transition hover:bg-brand-800 active:scale-[0.98]">Subscribe</button>
            </div>
            <p id="newsletter-msg" class="mt-2 min-h-5 pl-5 text-sm" role="status">
                @if (session('newsletter'))<span class="text-brand-800">{{ session('newsletter') }}</span>@endif
                @if ($newsletterError)<span class="text-deal">{{ $newsletterError }}</span>@endif
            </p>
        </form>

        @if ($socials->isNotEmpty())
            <ul class="flex items-center gap-2.5" aria-label="Follow us">
                @foreach ($socials as $key => [$icon, $label])
                    <li><a href="{{ $settings[$key] }}" rel="noopener me" target="_blank" class="grid size-10 place-items-center rounded-full bg-white text-ink shadow-card transition hover:-translate-y-0.5 hover:text-brand-700" aria-label="{{ $label }}"><x-icon :name="$icon" class="size-5" /></a></li>
                @endforeach
            </ul>
        @endif
    </div>
</section>

<footer class="bg-charcoal text-white/75">
    <div class="container-page grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.3fr_1fr_1fr_1.2fr]">
        <div>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 text-white">
                <x-icon name="hanger" class="size-9" />
                <span class="leading-none">
                    <span class="block text-[1.3rem] font-bold">{{ \App\Support\HomeContent::get('footer_wordmark') ?: $settings['site_name'] }}</span>
                    <span class="script mt-0.5 block text-[15px] text-gold-light">Compare · Choose · Wear</span>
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
                @foreach ($footerPages as $page)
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
                <li><a href="#newsletter" class="transition hover:text-white">Join the newsletter</a></li>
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

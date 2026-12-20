{{-- About Us. The story text is the page body, so it stays editable in Admin › Pages; the first paragraph is set large. --}}
<x-layouts.storefront :seo="$seo">
    {{-- Opening: brand line and emblem on navy --}}
    <section class="relative overflow-hidden bg-navy-velvet text-white" data-theme="dark" aria-labelledby="about-title">
        <div class="container-page grid items-center gap-10 py-14 sm:py-20 lg:grid-cols-[1.25fr_1fr] lg:gap-16 lg:py-24">
            <div class="text-center lg:text-left">
                <p class="enter text-xs font-bold uppercase tracking-[0.28em] text-gold-light" style="--i:0">{{ $page->title }}</p>
                <h1 id="about-title" class="enter mt-5 text-[2.6rem] font-medium leading-[1.1] tracking-[-0.02em] sm:text-[3.6rem] xl:text-[4.25rem]" style="--i:1">
                    Your Style,<br><em class="text-gold-light">Our Journey</em>
                </h1>
                <span class="enter mx-auto mt-8 block h-px w-24 bg-gold-light lg:mx-0" style="--i:2" aria-hidden="true"></span>
            </div>
            <div class="enter order-first mx-auto lg:order-none" style="--i:2">
                <div class="rounded-full border border-gold-light/40 p-3 sm:p-4">
                    <img src="{{ asset('images/logo-512.png') }}" alt="{{ $settings['site_name'] }} logo" width="512" height="512" fetchpriority="high"
                         class="size-36 rounded-full sm:size-56 lg:size-72">
                </div>
            </div>
        </div>
    </section>

    {{-- The story --}}
    <section class="container-page pb-16 pt-6 sm:pb-24" aria-labelledby="about-story">
        <x-breadcrumbs :crumbs="$crumbs" />
        <div class="mt-10 grid gap-8 sm:mt-16 lg:grid-cols-[16rem_minmax(0,44rem)] lg:gap-20">
            <div>
                <h2 id="about-story" class="title-italic">Our story</h2>
                <span class="mt-4 block h-px w-16 bg-gold-light" aria-hidden="true"></span>
            </div>
            <div class="prose-boutique prose-story">{!! $page->body !!}</div>
        </div>
    </section>

    {{-- What the collection is chosen for --}}
    <section class="border-y border-line bg-white" aria-labelledby="about-values">
        <div class="container-page py-16 sm:py-20">
            <h2 id="about-values" class="title-display text-center">What we look for in every piece</h2>
            <ul class="mt-12 grid gap-y-10 sm:grid-cols-2 lg:grid-cols-4 lg:divide-x lg:divide-line">
                @foreach ([
                    ['gem', 'Quality', 'Fabric and finish come first.'],
                    ['hanger', 'Comfort', 'Easy to wear from morning to evening.'],
                    ['sparkle', 'Modern design', 'Fresh styles you can make your own.'],
                    ['tag', 'Affordable elegance', 'Good style without the high price.'],
                ] as [$icon, $name, $line])
                    <li class="px-6 text-center">
                        <x-icon :name="$icon" class="mx-auto size-7 text-gold" />
                        <h3 class="mt-4 text-xl font-semibold">{{ $name }}</h3>
                        <p class="mx-auto mt-2 max-w-[15rem] text-balance text-[15px] leading-relaxed text-muted">{{ $line }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Where to buy --}}
    <section class="container-page py-16 text-center sm:py-24" aria-labelledby="about-shop">
        <h2 id="about-shop" class="title-display">Begin your journey</h2>
        <p class="mx-auto mt-3 max-w-md text-muted">Shop with us here, or on the marketplace you already use.</p>
        <div class="mt-8 flex flex-wrap justify-center gap-4">
            <a href="{{ route('search', ['sort' => 'newest']) }}" class="btn-primary">Shop the collection <x-icon name="arrow-right" class="size-4" /></a>
            <a href="{{ url('/page/contact-us') }}" class="btn-ghost">Contact us</a>
        </div>
        <div class="mt-10 flex flex-wrap items-center justify-center gap-x-5 gap-y-5 sm:gap-x-9">
            @foreach (\App\Enums\Marketplace::cases() as $m)
                <x-marketplace-logo :marketplace="$m" class="{{ ['amazon' => 'h-6', 'flipkart' => 'h-8', 'meesho' => 'h-8'][$m->value] }}" />
            @endforeach
        </div>
    </section>
</x-layouts.storefront>

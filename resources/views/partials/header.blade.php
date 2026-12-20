@php
    $notes = collect(\App\Support\HomeContent::announcements())->take(3)->values();
    $noteIcons = ['scale', 'ruler', 'shield'];
    $navLink = fn (bool $on) => $on
        ? 'rounded-full bg-brand-700 px-5 py-2 text-white shadow-[0_8px_18px_-10px_rgb(20_36_74/0.8)]'
        : 'rounded-full px-4 py-2 text-ink hover:text-brand-700';
@endphp
@if ($notes->isNotEmpty())
    <div class="bg-navy-velvet border-b gold-hairline text-white" role="region" aria-label="Store highlights">
        <ul class="container-page flex items-center justify-center gap-10 py-2.5 text-[12.5px]">
            @foreach ($notes as $i => $note)
                <li class="items-center gap-2 {{ $i === 0 ? 'flex' : 'hidden md:flex' }}"><x-icon :name="$noteIcons[$i]" class="size-4 text-gold-light" /> {{ $note }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- No backdrop blur below lg: backdrop-filter makes the header the containing block for its fixed children,
     which trapped the mobile menu and search panel inside the 76px header. --}}
<header class="z-40 border-b border-line bg-white/95 md:sticky md:top-0 lg:backdrop-blur-md" x-data="toggle" data-lock="true">
    <div class="container-page flex h-[68px] items-center gap-2 sm:h-[76px] sm:gap-6">
        <a href="{{ route('home') }}" class="group flex min-w-0 shrink items-center gap-2 sm:shrink-0 sm:gap-2.5" aria-label="{{ $settings['site_name'] }} home">
            <img src="{{ asset('images/logo-128.png') }}" alt="" width="56" height="56" class="size-10 gold-glow transition group-hover:scale-105 shrink-0 rounded-full sm:size-14">
            <span class="min-w-0 leading-none">
                {{-- On phones both lines scale with the screen width so they never reach the icons --}}
                <span class="text-gold-shine block whitespace-nowrap text-[clamp(14px,calc((100vw-225px)/6.6),19.5px)] font-bold leading-[1.25] tracking-tight sm:text-[1.35rem]">Style Journey</span>
                <span class="hidden whitespace-nowrap font-script text-[clamp(9.5px,calc((100vw-225px)/13.8),13px)] font-medium italic leading-tight text-gold min-[360px]:block sm:text-[15.6px]">Your Style, Our Journey</span>
            </span>
        </a>

        {{-- Main navigation (desktop) --}}
        <nav class="mx-auto hidden items-center gap-1 self-stretch text-[14.5px] font-medium lg:flex" aria-label="Main">
            <a href="{{ route('home') }}" class="transition {{ $navLink(request()->routeIs('home')) }}" @if (request()->routeIs('home')) aria-current="page" @endif>Home</a>
            <div class="group/shop flex items-center self-stretch">
                <a href="{{ $navCategories->first()?->url() ?? route('search') }}" class="inline-flex items-center gap-1 transition {{ $navLink(request()->routeIs('category.*')) }}">Shop <x-icon name="chevron-down" class="size-4 transition group-hover/shop:rotate-180" /></a>
                {{-- Mega menu: full width under the header, a photo tile for every category and an offer card --}}
                <div class="invisible absolute inset-x-0 top-full z-50 translate-y-2 opacity-0 transition duration-200 group-hover/shop:visible group-hover/shop:translate-y-0 group-hover/shop:opacity-100 group-focus-within/shop:visible group-focus-within/shop:translate-y-0 group-focus-within/shop:opacity-100">
                    <div class="border-y border-line bg-white shadow-[0_30px_50px_-30px_rgb(6_16_58/0.35)]">
                        <div class="container-page grid gap-8 py-8 xl:grid-cols-[1fr_19rem]">
                            <div class="grid gap-8 {{ $navCategories->count() > 1 ? 'md:grid-cols-2' : '' }}">
                                @foreach ($navCategories as $cat)
                                    <div>
                                        <div class="flex items-center justify-between gap-3 border-b border-line pb-3">
                                            <a href="{{ $cat->url() }}" class="text-[15px] font-bold text-ink hover:text-brand-700">{{ $cat->name }}</a>
                                            <a href="{{ $cat->url() }}" class="inline-flex items-center gap-1 text-[12.5px] font-semibold text-brand-700 hover:underline">Shop all <x-icon name="arrow-right" class="size-3.5" /></a>
                                        </div>
                                        <ul class="mt-4 grid grid-cols-4 gap-3">
                                            @foreach ($cat->children as $child)
                                                @php $thumb = $navExtras['thumbs'][$child->id] ?? null; @endphp
                                                <li>
                                                    <a href="{{ $child->url() }}" class="group/tile block text-center">
                                                        <span class="block overflow-hidden rounded-2xl bg-gradient-to-br from-brand-50 to-lilac/60 p-1 transition duration-300 group-hover/tile:-translate-y-0.5 group-hover/tile:from-gold-light group-hover/tile:to-coral">
                                                            @if ($thumb)
                                                                <x-picture :image="$thumb" :width="400" sizes="7rem" alt="" class="aspect-square w-full rounded-xl object-cover transition duration-500 group-hover/tile:scale-[1.04]" />
                                                            @else
                                                                <span class="grid aspect-square place-items-center rounded-xl bg-white/70 text-xl font-bold text-brand-700">{{ mb_substr($child->name, 0, 1) }}</span>
                                                            @endif
                                                        </span>
                                                        <span class="mt-2 block truncate text-[13px] font-medium text-ink group-hover/tile:text-brand-700">{{ $child->name }}</span>
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                            </div>
                            <div class="relative hidden overflow-hidden rounded-3xl bg-[linear-gradient(135deg,#06103a_0%,#132569_55%,#e0a93b_100%)] p-6 text-white xl:block">
                                <span class="pointer-events-none absolute -right-10 -top-10 size-36 rounded-full bg-white/10" aria-hidden="true"></span>
                                <p class="inline-flex items-center gap-1.5 rounded-full bg-[#e0a93b] px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-brand-900"><x-icon name="sparkle" class="size-3" /> Today’s offers</p>
                                @if ($navExtras['deal'] > 0)
                                    <p class="mt-4 text-[13px] text-white/80">Save up to</p>
                                    <p class="text-[2.6rem] font-bold leading-none">{{ $navExtras['deal'] }}% <span class="text-lg font-semibold">off MRP</span></p>
                                @else
                                    <p class="mt-4 text-2xl font-bold leading-tight">Lowest prices, side by side</p>
                                @endif
                                <p class="mt-4 text-[12px] font-semibold uppercase tracking-[0.14em] text-white/70">Shop by budget</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ([599, 999, 1499] as $max)
                                        <a href="{{ route('search', ['max' => $max]) }}" class="rounded-full bg-white/15 px-3 py-1.5 text-[13px] font-semibold backdrop-blur transition hover:bg-white hover:text-brand-800">Under ₹{{ number_format($max) }}</a>
                                    @endforeach
                                </div>
                                <a href="{{ route('search', ['sort' => 'newest']) }}" class="mt-5 inline-flex items-center gap-2 rounded-full bg-white px-5 py-2.5 text-[13px] font-semibold text-brand-800 transition hover:-translate-y-0.5">See new arrivals <x-icon name="arrow-right" class="size-4" /></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <a href="{{ route('search', ['sort' => 'newest']) }}" class="transition {{ $navLink(request()->routeIs('search') && request('sort') === 'newest') }}">New Arrivals</a>
            <a href="{{ route('page.show', 'about-us') }}" class="transition {{ $navLink(request()->is('page/about-us')) }}">About</a>
            <a href="{{ route('page.show', 'contact-us') }}" class="transition {{ $navLink(request()->is('page/contact-us')) }}">Contact</a>
        </nav>

        <div class="ml-auto flex shrink-0 items-center gap-0.5 sm:gap-1 lg:ml-0">
            {{-- Search: a panel drops below the header --}}
            <div class="relative" x-data="toggle">
                <button type="button" class="grid size-10 place-items-center rounded-full text-ink transition hover:bg-brand-50 hover:text-brand-700 sm:size-11" @click="toggle" :aria-expanded="open" aria-controls="search-panel" aria-label="Search">
                    <x-icon name="search" class="size-[22px]" />
                </button>
                <div id="search-panel" x-show="open" x-cloak x-transition.opacity @click.outside="close" @keydown.escape="close"
                     class="fixed inset-x-4 top-24 z-50 sm:absolute sm:inset-x-auto sm:right-0 sm:top-14 sm:w-[30rem]">
                    <form action="{{ route('search') }}" method="get" role="search"
                          class="relative rounded-2xl border border-line bg-white p-3 shadow-lift"
                          x-data="searchBox" data-endpoint="{{ route('search.suggest') }}" data-initial="{{ request()->routeIs('search') ? request('q') : '' }}"
                          @click.outside="close" @keydown.escape="close">
                        <label for="site-search" class="sr-only">Search Style Journey</label>
                        <div class="flex h-12 items-center rounded-full border border-line bg-white pl-5 pr-1 focus-within:border-brand-500">
                            <input id="site-search" name="q" type="search" autocomplete="off" maxlength="100"
                                   placeholder="Search kurtas, dresses, shirts…"
                                   class="min-w-0 flex-1 border-0 bg-transparent text-[15px] text-ink placeholder:text-muted focus:outline-none"
                                   x-model="q" @input="onInput" @keydown.down.prevent="down" @keydown.up.prevent="up" @keydown.enter="choose"
                                   role="combobox" aria-controls="search-suggestions" aria-autocomplete="list" :aria-expanded="hasResults">
                            <button type="submit" class="grid size-10 place-items-center rounded-full bg-brand-700 text-white transition hover:bg-brand-800" aria-label="Search">
                                <x-icon name="search" class="size-5" />
                            </button>
                        </div>
                        <ul id="search-suggestions" role="listbox" x-show="hasResults" x-cloak
                            class="mt-2 overflow-hidden py-1 text-ink">
                            <template x-for="(item, i) in results" :key="item.url">
                                <li role="option" :aria-selected="isActive(i)">
                                    <a :href="item.url" class="flex items-center justify-between gap-3 rounded-xl px-4 py-2.5 text-sm hover:bg-brand-50" :class="itemClass(i)">
                                        <span x-text="item.name"></span>
                                        <span class="shrink-0 font-semibold text-brand-700" x-text="item.price"></span>
                                    </a>
                                </li>
                            </template>
                        </ul>
                    </form>
                </div>
            </div>

            @php $shopper = auth('customer')->user(); @endphp
            {{-- Phones: account links are in the menu, which leaves room for the logo --}}
            <div class="group relative hidden sm:block">
                <a href="{{ $shopper ? route('account.show') : route('account.login') }}" aria-label="{{ $shopper ? 'My account, '.$shopper->name : 'Log in or sign up' }}"
                   class="relative grid size-10 place-items-center rounded-full text-ink transition hover:bg-brand-50 hover:text-brand-700 sm:size-11 {{ $shopper ? 'ring-2 ring-[#e0a93b]' : '' }}">
                    @if ($shopper)
                        <span class="bg-gold-shine grid size-8 place-items-center rounded-full font-display text-[15px] font-bold text-brand-900" aria-hidden="true">{{ mb_strtoupper(mb_substr($shopper->name, 0, 1)) }}</span>
                    @else
                        <x-icon name="user" class="size-[22px]" />
                    @endif
                </a>
                <div class="invisible absolute right-0 top-full z-40 w-64 pt-2 opacity-0 transition group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100">
                    <div class="overflow-hidden rounded-2xl bg-white text-ink shadow-[0_24px_50px_-18px_rgb(6_16_58/0.45)] ring-1 ring-line">
                        @if ($shopper)
                            <p class="border-b border-line bg-sand px-4 py-3 text-sm">Hello, <strong>{{ $shopper->name }}</strong></p>
                        @else
                            <div class="flex items-center justify-between gap-2 border-b border-line bg-sand px-4 py-3 text-sm">
                                <span>New customer?</span><a href="{{ route('account.register') }}" class="font-bold text-brand-800 hover:underline">Sign up</a>
                            </div>
                        @endif
                        <ul role="list" class="py-1 text-[15px]">
                            @unless ($shopper)<li><a href="{{ route('account.login') }}" class="flex items-center gap-3 px-4 py-2.5 font-semibold hover:bg-sand-dark"><x-icon name="user" class="size-5 text-brand-700" /> Log in</a></li>@endunless
                            <li><a href="{{ route('account.show') }}" class="flex items-center gap-3 px-4 py-2.5 font-semibold hover:bg-sand-dark"><x-icon name="user" class="size-5 text-brand-700" /> My profile</a></li>
                            <li><a href="{{ route('account.orders') }}" class="flex items-center gap-3 px-4 py-2.5 font-semibold hover:bg-sand-dark"><x-icon name="box" class="size-5 text-brand-700" /> My orders</a></li>
                            <li><a href="{{ route('wishlist') }}" class="flex items-center gap-3 px-4 py-2.5 font-semibold hover:bg-sand-dark"><x-icon name="heart" class="size-5 text-brand-700" /> Wishlist</a></li>
                            @if ($shopper)
                                <li class="border-t border-line">
                                    <form method="POST" action="{{ route('account.logout') }}">@csrf<button type="submit" class="flex w-full items-center gap-3 px-4 py-2.5 text-left font-semibold text-[#b91c1c] hover:bg-[#fef2f2]"><x-icon name="logout" class="size-5" /> Log out</button></form>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>

            <a href="{{ route('wishlist') }}" x-data="wishlistCount" aria-label="Wishlist"
               class="relative hidden size-11 place-items-center rounded-full text-ink transition hover:bg-brand-50 hover:text-brand-700 sm:grid">
                <x-icon name="heart" class="size-[22px]" />
                <span x-show="show" x-cloak x-text="count"
                      class="absolute right-1 top-1 grid min-w-[18px] place-items-center rounded-full bg-brand-700 px-1 text-[10px] font-semibold text-white ring-2 ring-white"></span>
            </a>

            <a href="{{ route('cart.index') }}" aria-label="Shopping cart{{ ($bagCount ?? 0) > 0 ? ', '.$bagCount.' '.\Illuminate\Support\Str::plural('item', $bagCount) : '' }}"
               class="relative grid size-10 place-items-center rounded-full text-ink transition hover:bg-brand-50 hover:text-brand-700 sm:size-11">
                <x-icon name="bag" class="size-[22px]" />
                @if (($bagCount ?? 0) > 0)
                    <span class="absolute right-0.5 top-0.5 grid min-w-[18px] place-items-center rounded-full bg-gradient-to-r from-brand-700 to-coral px-1 text-[10px] font-semibold text-white ring-2 ring-white">{{ $bagCount > 99 ? '99+' : $bagCount }}</span>
                @endif
            </a>

            <button type="button" class="grid size-10 place-items-center rounded-full text-ink transition hover:bg-brand-50 sm:size-11 lg:hidden" @click="toggle" :aria-expanded="open" aria-controls="all-menu" aria-label="Menu">
                <x-icon name="menu" class="size-6" />
            </button>
        </div>
    </div>

        {{-- Off-canvas "All" menu --}}
        <div x-show="open" x-cloak class="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-label="Menu" @keydown.escape.window="close">
            <div class="absolute inset-0 bg-brand-900/50 backdrop-blur-sm" x-show="open" x-transition.opacity @click="close"></div>
            <div id="all-menu" class="absolute inset-y-0 left-0 flex w-[min(360px,88vw)] flex-col bg-white text-ink shadow-2xl"
                 x-show="open" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
                 x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full">
                <div class="flex items-center justify-between bg-brand-900 px-5 py-5 text-cream">
                    <span class="font-display text-xl uppercase tracking-[0.12em]">Menu</span>
                    <button type="button" class="grid size-10 place-items-center rounded-full hover:bg-white/10" @click="close" aria-label="Close menu"><x-icon name="close" /></button>
                </div>
                <nav class="flex-1 overflow-y-auto overscroll-contain py-2" aria-label="Mobile">
                    @php $mLink = fn (bool $on) => 'flex items-center justify-between px-5 py-3 font-semibold '.($on ? 'bg-brand-50 text-brand-700' : 'hover:bg-sand-dark'); @endphp
                    <a href="{{ route('home') }}" class="{{ $mLink(request()->routeIs('home')) }}" @if (request()->routeIs('home')) aria-current="page" @endif>Home</a>
                    <a href="{{ route('search', ['sort' => 'newest']) }}" class="{{ $mLink(request()->routeIs('search') && request('sort') === 'newest') }}">New Arrivals</a>
                    <a href="{{ route('page.show', 'about-us') }}" class="{{ $mLink(request()->is('page/about-us')) }}">About</a>
                    <a href="{{ route('page.show', 'contact-us') }}" class="{{ $mLink(request()->is('page/contact-us')) }}">Contact</a>
                    <hr class="my-2 border-line">
                    <p class="px-5 pb-1 pt-2 text-[12px] font-semibold uppercase tracking-[0.14em] text-muted">Shop by category</p>
                    @foreach ($navCategories as $cat)
                        <a href="{{ $cat->url() }}" class="flex items-center justify-between px-5 py-3 font-semibold hover:bg-sand-dark">{{ $cat->name }} <x-icon name="chevron-right" class="size-4 text-muted" /></a>
                        @foreach ($cat->children as $child)
                            <a href="{{ $child->url() }}" class="block py-2.5 pl-9 pr-5 text-[15px] text-muted hover:bg-sand-dark hover:text-ink">{{ $child->name }}</a>
                        @endforeach
                        <hr class="my-2 border-line">
                    @endforeach
                    <a href="{{ route('wishlist') }}" class="block px-5 py-3 font-semibold hover:bg-sand-dark">Your wishlist</a>
                    @if (auth('customer')->check())
                        <a href="{{ route('account.orders') }}" class="block px-5 py-3 font-semibold hover:bg-sand-dark">My orders</a>
                        <a href="{{ route('account.show') }}" class="block px-5 py-3 font-semibold hover:bg-sand-dark">My account</a>
                    @else
                        <a href="{{ route('account.login') }}" class="block px-5 py-3 font-semibold hover:bg-sand-dark">Log in</a>
                        <a href="{{ route('account.register') }}" class="block px-5 py-3 font-semibold hover:bg-sand-dark">Create account</a>
                    @endif
                </nav>
            </div>
        </div>
</header>

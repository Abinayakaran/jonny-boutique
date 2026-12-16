@props(['seo', 'customer', 'active'])
@php
    $links = [
        'orders' => ['My orders', 'box', route('account.orders')],
        'profile' => ['Profile information', 'user', route('account.show')],
        'wishlist' => ['My wishlist', 'heart', route('wishlist')],
        'cart' => ['My cart', 'bag', route('cart.index')],
    ];
@endphp
<x-layouts.storefront :seo="$seo">
    <div class="bg-sand-dark/60">
        <div class="container-page grid gap-5 py-8 lg:grid-cols-[260px_minmax(0,1fr)] lg:py-10">
            <aside class="space-y-4">
                <div class="flex items-center gap-3 rounded-2xl bg-white p-4 shadow-card ring-1 ring-line">
                    <span class="bg-gold-shine grid size-12 shrink-0 place-items-center rounded-full font-display text-xl font-bold text-brand-900" aria-hidden="true">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <p class="text-xs text-muted">Hello,</p>
                        <p class="truncate font-bold text-ink">{{ $customer->name }}</p>
                    </div>
                </div>
                <nav class="overflow-hidden rounded-2xl bg-white shadow-card ring-1 ring-line" aria-label="My account">
                    <ul role="list" class="divide-y divide-line">
                        @foreach ($links as $key => [$label, $icon, $url])
                            <li>
                                <a href="{{ $url }}" @if ($active === $key) aria-current="page" @endif
                                    class="flex items-center gap-3 px-4 py-3.5 text-[15px] font-semibold transition {{ $active === $key ? 'bg-[#eef1f7] text-brand-900 shadow-[inset_4px_0_0_#c9a95e]' : 'text-ink hover:bg-sand' }}">
                                    <x-icon :name="$icon" class="size-5 text-brand-700" /> {{ $label }}
                                    <x-icon name="arrow-right" class="ml-auto size-4 text-muted" />
                                </a>
                            </li>
                        @endforeach
                        <li>
                            <form method="POST" action="{{ route('account.logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-3 px-4 py-3.5 text-left text-[15px] font-semibold text-[#b91c1c] hover:bg-[#fef2f2]"><x-icon name="logout" class="size-5" /> Log out</button>
                            </form>
                        </li>
                    </ul>
                </nav>
            </aside>
            <div class="min-w-0 space-y-5">
                @if (session('status'))
                    <p class="rounded-xl bg-[#dcfce7] px-4 py-3 text-sm font-semibold text-[#15803d]" role="status">{{ session('status') }}</p>
                @endif
                {{ $slot }}
            </div>
        </div>
    </div>
</x-layouts.storefront>

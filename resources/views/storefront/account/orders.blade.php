<x-account.shell :seo="$seo" :customer="$customer" active="orders">
    <h1 class="text-xl font-bold">My orders</h1>
    @forelse ($orders as $order)
        <a href="{{ $order->customerUrl() }}" class="block rounded-2xl bg-white p-4 shadow-card ring-1 ring-line transition hover:-translate-y-0.5 hover:ring-[#c9a95e] sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-3 text-sm">
                <span class="font-bold tracking-wide text-ink">{{ $order->number }}</span>
                <span class="text-muted">{{ $order->created_at->timezone('Asia/Kolkata')->format('j M Y') }}</span>
                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $order->statusClasses() }}">{{ $order->statusLabel() }}</span>
            </div>
            <ul role="list" class="divide-y divide-line">
                @foreach ($order->items as $item)
                    <li class="flex items-center gap-4 py-3">
                        @if ($url = $item->imageUrl())<img src="{{ $url }}" alt="" width="56" height="70" loading="lazy" class="h-[70px] w-14 shrink-0 rounded-lg object-cover">@endif
                        <div class="min-w-0 flex-1">
                            <p class="line-clamp-1 font-semibold text-ink">{{ $item->name }}</p>
                            <p class="text-sm text-muted">Size {{ $item->size }} · Qty {{ $item->quantity }}</p>
                        </div>
                        <span class="shrink-0 font-semibold tabular-nums text-ink">₹{{ number_format((float) $item->line_total, 2) }}</span>
                    </li>
                @endforeach
            </ul>
            <p class="flex items-center justify-between border-t border-line pt-3 text-sm"><span class="text-muted">Total</span><span class="text-base font-bold text-ink">₹{{ number_format((float) $order->total, 2) }}</span></p>
        </a>
    @empty
        <div class="rounded-2xl bg-white p-10 text-center shadow-card ring-1 ring-line">
            <x-icon name="box" class="mx-auto size-12 text-brand-300" />
            <p class="mt-3 text-lg font-bold text-ink">No orders yet</p>
            <p class="mt-1 text-muted">When you buy something, it shows up here.</p>
            <a href="{{ route('search', ['sort' => 'newest']) }}" class="btn mt-5 min-h-12 gap-2 rounded-full bg-gold-shine shine-sweep px-8 font-semibold text-brand-900 shadow-card">Start shopping <x-icon name="arrow-right" class="size-4" /></a>
        </div>
    @endforelse
    {{ $orders->links() }}
</x-account.shell>

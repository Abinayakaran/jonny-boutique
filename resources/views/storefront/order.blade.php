<x-layouts.storefront :seo="$seo">
    @php
        /** @var \App\Models\Order $order */
        $track = [
            ['Order placed', 'receipt', $order->created_at],
            ['Payment received', 'card', $order->paid_at],
            ['Packed', 'box', $order->packed_at],
            ['Shipped', 'truck', $order->shipped_at],
            ['Delivered', 'check', $order->delivered_at],
        ];
        $closed = in_array($order->status, [\App\Models\Order::CANCELLED, \App\Models\Order::EXPIRED], true);
    @endphp
    <div class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[30rem]" aria-hidden="true">
            <span class="absolute -left-24 -top-24 size-[24rem] rounded-full bg-gold-light/35 blur-3xl"></span>
            <span class="absolute -right-24 top-0 size-[26rem] rounded-full bg-lilac/60 blur-3xl"></span>
        </div>

        <div class="container-page relative py-8 lg:py-12">
            @if ($order->isPaid())
                @include('storefront.partials.checkout-steps', ['step' => 4])
            @endif

            <div class="mx-auto mt-8 max-w-3xl">
                <div class="relative overflow-hidden rounded-[1.75rem] bg-[linear-gradient(120deg,#0a1330_0%,#0a1330_42%,#14244a_75%,#14244a_100%)] px-6 py-8 text-white sm:px-10">
                    <span class="pointer-events-none absolute -right-12 -top-16 size-56 rounded-full bg-[conic-gradient(from_90deg,#c2a25a,#c2a25a,#c2a25a,#2f4573,#c2a25a)] opacity-40 blur-2xl" aria-hidden="true"></span>
                    @if ($order->isPaid() && ! $closed)
                        <span class="relative grid size-14 place-items-center rounded-full bg-[#22c55e] shadow-lift"><x-icon name="check" class="size-7" /></span>
                        <h1 class="relative mt-4 text-[2rem] font-bold leading-tight">{{ session('just_paid') ? 'Thank you, '.$order->customer_name.'!' : 'Your order' }}</h1>
                        <p class="relative mt-1 text-white/85">{{ session('just_paid') ? 'Your payment went through and your order is confirmed. A confirmation is on its way to '.$order->email.'.' : 'Here is the latest on your order.' }}</p>
                    @elseif ($closed)
                        <h1 class="relative text-[2rem] font-bold leading-tight">{{ $order->statusLabel() }}</h1>
                        <p class="relative mt-1 text-white/85">{{ $order->status === \App\Models\Order::CANCELLED ? 'This order was cancelled. If you paid, the refund goes back to your payment method.' : 'This order was not paid, so nothing was charged.' }}</p>
                    @elseif ($order->awaitingUpiCheck())
                        <span class="relative grid size-14 place-items-center rounded-full bg-[#c9a95e] text-brand-900 shadow-lift"><x-icon name="check" class="size-7" /></span>
                        <h1 class="relative mt-4 text-[2rem] font-bold leading-tight">{{ session('upi_submitted') ? 'Thank you, '.$order->customer_name.'!' : 'Checking your payment' }}</h1>
                        <p class="relative mt-1 text-white/85">We have your order and UPI transaction ID <strong class="font-mono">{{ $order->upi_reference }}</strong>. Once we see the payment, we confirm the order and email {{ $order->email }}. Keep this page's link to check back.</p>
                    @else
                        <h1 class="relative text-[2rem] font-bold leading-tight">Waiting for payment</h1>
                        <p class="relative mt-1 text-white/85">If you have paid, this page updates within a few minutes.</p>
                    @endif
                    <dl class="relative mt-6 grid grid-cols-2 gap-3 text-sm sm:grid-cols-3">
                        <div class="rounded-2xl bg-white/10 px-4 py-3"><dt class="text-white/70">Order number</dt><dd class="mt-0.5 font-bold tracking-wide">{{ $order->number }}</dd></div>
                        <div class="rounded-2xl bg-white/10 px-4 py-3"><dt class="text-white/70">Total</dt><dd class="mt-0.5 font-bold">₹{{ number_format((float) $order->total, 2) }}</dd></div>
                        <div class="col-span-2 rounded-2xl bg-white/10 px-4 py-3 sm:col-span-1"><dt class="text-white/70">Placed</dt><dd class="mt-0.5 font-bold">{{ $order->created_at->timezone('Asia/Kolkata')->format('j M Y, g:i a') }}</dd></div>
                    </dl>
                </div>

                @if ($order->isPaid() && ! $closed)
                    <section class="mt-6 rounded-2xl bg-white p-5 shadow-card ring-1 ring-brand-100 sm:p-6" aria-labelledby="h-track">
                        <h2 id="h-track" class="text-lg font-semibold">Order progress</h2>
                        <ol class="mt-5 grid gap-4 sm:grid-cols-5">
                            @foreach ($track as [$label, $icon, $at])
                                <li class="flex items-center gap-3 sm:flex-col sm:text-center">
                                    <span class="grid size-11 shrink-0 place-items-center rounded-full {{ $at ? 'bg-gradient-to-br from-brand-700 to-coral text-white shadow-card' : 'bg-cream text-muted' }}"><x-icon :name="$icon" class="size-5" /></span>
                                    <span class="text-sm"><span class="block font-semibold {{ $at ? 'text-ink' : 'text-muted' }}">{{ $label }}</span>@if ($at)<span class="text-xs text-muted">{{ $at->timezone('Asia/Kolkata')->format('j M') }}</span>@endif</span>
                                </li>
                            @endforeach
                        </ol>
                        @if ($order->tracking_number)
                            <p class="mt-5 rounded-xl bg-[#e4e8f1] px-4 py-3 text-sm"><strong>{{ $order->courier ?: 'Courier' }}</strong> tracking number: <span class="font-mono font-semibold">{{ $order->tracking_number }}</span></p>
                        @endif
                    </section>
                @endif

                <div class="mt-6 grid gap-6 sm:grid-cols-[minmax(0,1fr)_260px]">
                    <section class="rounded-2xl bg-white p-5 shadow-card ring-1 ring-brand-100" aria-labelledby="h-items">
                        <h2 id="h-items" class="text-lg font-semibold">Items</h2>
                        <ul class="mt-3 divide-y divide-line" role="list">
                            @foreach ($order->items as $item)
                                <li class="flex items-center gap-3 py-3">
                                    @if ($url = $item->imageUrl())
                                        <img src="{{ $url }}" alt="" width="48" height="60" loading="lazy" class="h-15 w-12 shrink-0 rounded-lg object-cover">
                                    @endif
                                    <span class="min-w-0 flex-1 text-sm"><span class="line-clamp-1 font-semibold text-ink">{{ $item->name }}</span><span class="text-muted">Size {{ $item->size }} · Qty {{ $item->quantity }}</span></span>
                                    <span class="shrink-0 text-sm font-semibold tabular-nums">₹{{ number_format((float) $item->line_total, 2) }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <dl class="mt-2 space-y-1.5 border-t border-line pt-3 text-sm">
                            <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd class="tabular-nums">₹{{ number_format((float) $order->subtotal, 2) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-muted">Delivery</dt><dd class="tabular-nums">{{ (float) $order->shipping > 0 ? '₹'.number_format((float) $order->shipping, 2) : 'Free' }}</dd></div>
                            <div class="flex justify-between font-bold"><dt>Total</dt><dd class="tabular-nums">₹{{ number_format((float) $order->total, 2) }}</dd></div>
                        </dl>
                    </section>
                    <section class="rounded-2xl bg-[linear-gradient(140deg,#eef1f7,#f5f0e6_55%,#eef1f7)] p-5" aria-labelledby="h-ship">
                        <h2 id="h-ship" class="flex items-center gap-2 text-lg font-semibold"><x-icon name="truck" class="size-5 text-brand-700" /> Delivering to</h2>
                        <p class="mt-2 text-sm leading-6">{{ $order->customer_name }}<br>{{ $order->fullAddress() }}<br>+91 {{ $order->phone }}</p>
                        <p class="mt-4 text-xs text-muted">Keep this page's link to check your order later.</p>
                    </section>
                </div>

                <p class="mt-8 text-center"><a href="{{ route('home') }}" class="btn rounded-full bg-gold-shine shine-sweep px-7 font-semibold text-brand-900 shadow-card hover:brightness-105">Continue shopping <x-icon name="arrow-right" class="size-4" /></a></p>
            </div>
        </div>
    </div>
</x-layouts.storefront>

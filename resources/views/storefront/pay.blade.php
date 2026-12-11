<x-layouts.storefront :seo="$seo">
    @push('scripts')
        <script src="https://checkout.razorpay.com/v1/checkout.js" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}" defer></script>
    @endpush

    <div class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[30rem]" aria-hidden="true">
            <span class="absolute -left-24 -top-24 size-[24rem] rounded-full bg-apricot/40 blur-3xl"></span>
            <span class="absolute -right-24 top-0 size-[26rem] rounded-full bg-lilac/60 blur-3xl"></span>
        </div>

        <div class="container-page relative py-8 lg:py-12">
            @include('storefront.partials.checkout-steps', ['step' => 3])

            <div class="mx-auto mt-8 max-w-xl" x-data="razorpayPay" data-options='@json($checkout)'>
                <div class="overflow-hidden rounded-[1.75rem] bg-white shadow-[0_30px_60px_-30px_rgb(77_15_39/0.55)] ring-1 ring-brand-100">
                    <div class="relative overflow-hidden bg-[linear-gradient(120deg,#2a0614_0%,#5a0e30_42%,#8f1747_75%,#b3245a_100%)] px-6 py-7 text-center text-white">
                        <span class="pointer-events-none absolute -left-10 -top-12 size-40 rounded-full bg-[#b57bff]/30 blur-2xl" aria-hidden="true"></span>
                        <span class="pointer-events-none absolute -right-10 -bottom-16 size-40 rounded-full bg-coral/40 blur-2xl" aria-hidden="true"></span>
                        <p class="relative text-[13px] font-semibold uppercase tracking-[0.16em] text-white/75">Order {{ $order->number }}</p>
                        <h1 class="relative mt-2 text-[1.9rem] font-bold leading-tight">Pay <span class="text-gradient-warm">₹{{ number_format((float) $order->total, 2) }}</span></h1>
                        <p class="relative mt-1 text-sm text-white/80">UPI · Cards · Netbanking · Wallets</p>
                        @if ($testMode)
                            <span class="relative mt-3 inline-flex rounded-full bg-[#ffd36b] px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-brand-900">Test mode · no real money</span>
                        @endif
                    </div>

                    <div class="space-y-4 p-6">
                        @error('payment')<p class="rounded-xl bg-[#fee2e2] px-4 py-3 text-sm font-semibold text-[#b91c1c]" role="alert">{{ $message }}</p>@enderror
                        <p class="rounded-xl bg-[#fee2e2] px-4 py-3 text-sm font-semibold text-[#b91c1c]" role="alert" x-show="failed" x-cloak x-text="failure"></p>
                        <p class="rounded-xl bg-[#ffedd5] px-4 py-3 text-sm font-semibold text-[#c2410c]" role="status" x-show="dismissed" x-cloak>Payment window closed. Your items are held for {{ $holdMinutes }} minutes, so you can try again.</p>
                        <p class="rounded-xl bg-[#ffedd5] px-4 py-3 text-sm font-semibold text-[#c2410c]" role="alert" x-show="unavailable" x-cloak>The payment window could not load. Check your connection, turn off any blocker for this page, and press Pay again.</p>

                        <button type="button" @click="open" :disabled="busy" class="btn min-h-14 w-full gap-2 rounded-full bg-gradient-to-r from-brand-700 via-brand-500 to-coral text-base font-semibold text-white shadow-[0_14px_30px_-12px_rgb(194_51_95/0.8)] transition hover:-translate-y-0.5 hover:brightness-110 disabled:cursor-wait disabled:opacity-60">
                            <x-icon name="lock" class="size-5" /> <span x-text="busy ? 'Confirming your payment…' : 'Pay securely now'">Pay securely now</span>
                        </button>

                        <form method="POST" action="{{ route('checkout.verify') }}" x-ref="verify">
                            @csrf
                            <input type="hidden" name="razorpay_order_id" x-ref="orderId">
                            <input type="hidden" name="razorpay_payment_id" x-ref="paymentId">
                            <input type="hidden" name="razorpay_signature" x-ref="signature">
                        </form>

                        <ul class="divide-y divide-line rounded-2xl bg-cream px-4" role="list">
                            @foreach ($order->items as $item)
                                <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                                    <span class="min-w-0"><span class="line-clamp-1 font-semibold text-ink">{{ $item->name }}</span><span class="text-muted">Size {{ $item->size }} · Qty {{ $item->quantity }}</span></span>
                                    <span class="shrink-0 font-semibold tabular-nums">₹{{ number_format((float) $item->line_total, 2) }}</span>
                                </li>
                            @endforeach
                            <li class="flex justify-between py-2.5 text-sm"><span class="text-muted">Delivery</span><span class="font-semibold">{{ (float) $order->shipping > 0 ? '₹'.number_format((float) $order->shipping, 2) : 'Free' }}</span></li>
                        </ul>

                        <p class="text-sm text-muted"><span class="font-semibold text-ink">Delivering to</span> {{ $order->customer_name }}, {{ $order->fullAddress() }}</p>
                        <p class="flex items-center justify-center gap-2 text-[11px] font-semibold text-muted"><x-icon name="shield" class="size-3.5" /> Card and UPI details go straight to Razorpay. We never see or store them.</p>
                    </div>
                </div>
                <p class="mt-4 text-center text-sm"><a href="{{ route('cart.index') }}" class="font-semibold text-brand-700 hover:underline">Back to bag</a></p>
            </div>
        </div>
    </div>
</x-layouts.storefront>

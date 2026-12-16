<x-layouts.storefront :seo="$seo">
    <div class="container-page py-8 lg:py-12">
        @include('storefront.partials.checkout-steps', ['step' => 3])

        <div class="mx-auto mt-8 max-w-xl">
            <div class="overflow-hidden rounded-[1.75rem] bg-white shadow-[0_30px_60px_-30px_rgb(10_19_48/0.55)] ring-1 ring-brand-100">
                <div class="bg-navy-velvet border-b gold-hairline px-6 py-7 text-center text-white">
                    <p class="text-[13px] font-semibold uppercase tracking-[0.16em] text-white/75">Order {{ $order->number }}</p>
                    <h1 class="mt-2 text-[1.9rem] font-bold leading-tight">Pay <span class="text-gold-shine">₹{{ number_format((float) $order->total, 2) }}</span> by UPI</h1>
                    <p class="mt-1 text-sm text-white/80">Google Pay · PhonePe · Paytm · BHIM · any UPI app</p>
                </div>

                <div class="space-y-5 p-6">
                    <ol class="space-y-1.5 text-[15px] text-ink">
                        <li><strong>1.</strong> Scan the QR with any UPI app. The amount is filled in for you.</li>
                        <li><strong>2.</strong> Pay <strong>₹{{ number_format((float) $order->total, 2) }}</strong> to <strong>{{ $upi['name'] }}</strong>.</li>
                        <li><strong>3.</strong> Type the UPI transaction ID below and press Confirm.</li>
                    </ol>

                    <div class="flex flex-col items-center rounded-2xl bg-cream p-5" x-data="upiQr" data-link="{{ $upiLink }}">
                        <canvas x-ref="canvas" width="240" height="240" class="rounded-xl bg-white p-2 ring-1 ring-line" role="img" aria-label="UPI QR code to pay ₹{{ number_format((float) $order->total, 2) }} to {{ $upi['name'] }}"></canvas>
                        <p class="mt-3 text-sm text-muted">UPI ID</p>
                        <p class="flex items-center gap-2 font-mono text-[15px] font-semibold text-ink">
                            <span x-ref="id">{{ $upi['id'] }}</span>
                            <button type="button" @click="copy" class="rounded-full border-2 border-brand-800 px-3 py-0.5 font-sans text-xs font-semibold text-brand-900 hover:bg-brand-800 hover:text-white"><span x-text="copyLabel">Copy</span></button>
                        </p>
                        <a href="{{ $upiLink }}" class="btn mt-4 min-h-12 gap-2 whitespace-nowrap rounded-full bg-gold-shine shine-sweep px-6 text-base font-semibold text-brand-900 shadow-card lg:hidden">Pay in UPI app <x-icon name="arrow-right" class="size-4" /></a>
                        <p class="mt-2 text-center text-xs text-muted lg:hidden">On this phone? Tap the button, or pay the UPI ID above from your app.</p>
                    </div>

                    <form method="POST" action="{{ route('checkout.upi', $order->number) }}" class="space-y-3" novalidate>
                        @csrf
                        <label for="upi_reference" class="block text-[15px] font-semibold text-ink">UPI transaction ID (UTR)</label>
                        <input id="upi_reference" name="upi_reference" value="{{ old('upi_reference') }}" inputmode="text" autocomplete="off" maxlength="40" required placeholder="e.g. 412345678901"
                            class="h-12 w-full rounded-xl border-2 border-brand-200 bg-white px-4 font-mono text-base tracking-wider text-ink focus:border-brand-800 focus:outline-none @error('upi_reference') border-[#dc2626] @enderror"
                            aria-describedby="upi-help @error('upi_reference') upi-error @enderror">
                        <p id="upi-help" class="text-xs text-muted">After paying, open the payment in your UPI app. The 12-digit "UPI transaction ID" or "UTR" is shown there.</p>
                        @error('upi_reference')<p id="upi-error" class="text-sm font-semibold text-[#b91c1c]" role="alert">{{ $message }}</p>@enderror
                        <button type="submit" class="btn min-h-14 w-full gap-2 whitespace-nowrap rounded-full bg-brand-800 text-base font-semibold text-white shadow-[0_0_0_1.5px_var(--color-gold-light)] hover:bg-brand-900">
                            <x-icon name="check" class="size-5" /> I have paid, confirm my order
                        </button>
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
                    <p class="text-xs text-muted">Your items are held for {{ $holdMinutes }} minutes. We confirm your order as soon as we see the payment, usually within a few hours, and email you.</p>
                </div>
            </div>
            <p class="mt-4 text-center text-sm"><a href="{{ route('cart.index') }}" class="font-semibold text-brand-700 hover:underline">Back to cart</a></p>
        </div>
    </div>
</x-layouts.storefront>

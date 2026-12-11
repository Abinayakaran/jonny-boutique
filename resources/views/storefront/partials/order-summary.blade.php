{{-- $totals from Cart::totals(); $cta: show "Checkout" button; $lines (optional): list items compactly --}}
<aside aria-labelledby="summary-heading" class="lg:sticky lg:top-32 lg:self-start">
    <div class="overflow-hidden rounded-2xl bg-white shadow-[0_24px_50px_-26px_rgb(77_15_39/0.55)] ring-1 ring-brand-100">
        <div class="relative overflow-hidden bg-[linear-gradient(120deg,#2a0614_0%,#8f1747_55%,#ff5c8a_100%)] px-5 py-4 text-white">
            <span class="pointer-events-none absolute -right-10 -top-12 size-32 rounded-full bg-white/10" aria-hidden="true"></span>
            <h2 id="summary-heading" class="relative text-lg font-bold">Order summary</h2>
            <p class="relative text-[13px] text-white/80">{{ $totals['count'] }} {{ \Illuminate\Support\Str::plural('item', $totals['count']) }}</p>
        </div>

        @isset($lines)
            <ul class="divide-y divide-line px-5" role="list">
                @foreach ($lines->filter(fn ($l) => $l->quantity > 0) as $line)
                    <li class="flex items-center gap-3 py-3">
                        <span class="relative w-12 shrink-0 overflow-hidden rounded-lg bg-[linear-gradient(135deg,#ffd6e2,#eadcff)]">
                            <x-picture :image="$line->product->primaryImage" :width="200" sizes="48px" class="aspect-[4/5] w-full object-cover" alt="" />
                            <span class="absolute -right-0.5 -top-0.5 grid size-5 place-items-center rounded-full bg-brand-700 text-[10px] font-bold text-white">{{ $line->quantity }}</span>
                        </span>
                        <span class="min-w-0 flex-1 text-sm"><span class="line-clamp-1 font-semibold text-ink">{{ $line->product->name }}</span><span class="text-muted">Size {{ $line->variant->size }}</span></span>
                        <x-price :amount="$line->lineTotal()" class="text-sm font-semibold" />
                    </li>
                @endforeach
            </ul>
        @endisset

        <dl class="space-y-2 border-t border-line px-5 py-4 text-sm">
            <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd class="font-semibold tabular-nums">₹{{ number_format($totals['subtotal'], 2) }}</dd></div>
            <div class="flex justify-between"><dt class="text-muted">Delivery</dt><dd class="font-semibold tabular-nums {{ $totals['shipping'] > 0 ? '' : 'text-[#15803d]' }}">{{ $totals['shipping'] > 0 ? '₹'.number_format($totals['shipping'], 2) : 'Free' }}</dd></div>
            <div class="flex items-baseline justify-between border-t border-dashed border-line pt-3"><dt class="font-semibold text-ink">Total</dt><dd class="text-gradient text-2xl font-bold tabular-nums">₹{{ number_format($totals['total'], 2) }}</dd></div>
            <p class="text-[11px] text-muted">Inclusive of all taxes</p>
        </dl>

        @if ($totals['to_free'] > 0)
            @php $pct = $totals['free_over'] > 0 ? min(100, round($totals['subtotal'] / $totals['free_over'] * 100)) : 0; @endphp
            <div class="mx-5 mb-4 rounded-xl bg-[linear-gradient(110deg,#fff4e0,#fff0f5)] px-4 py-3 text-[13px]">
                <p>Add <strong class="text-brand-700">₹{{ number_format($totals['to_free']) }}</strong> more for <strong>free delivery</strong></p>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-white" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pct }}" aria-label="Progress to free delivery"><span class="block h-full rounded-full bg-gradient-to-r from-[#ffb36b] to-coral" style="width: {{ $pct }}%"></span></div>
            </div>
        @elseif ($totals['free_over'] > 0 && $totals['count'] > 0)
            <p class="mx-5 mb-4 flex items-center gap-2 rounded-xl bg-[#dcfce7] px-4 py-2.5 text-[13px] font-semibold text-[#15803d]"><x-icon name="truck" class="size-4" /> You get free delivery</p>
        @endif

        @if ($cta ?? false)
            <div class="px-5 pb-5">
                @if ($totals['count'] > 0)
                    <a href="{{ route('checkout.show') }}" class="btn min-h-12 w-full gap-2 rounded-full bg-gradient-to-r from-brand-700 via-brand-500 to-coral text-[15px] font-semibold text-white shadow-[0_12px_26px_-10px_rgb(194_51_95/0.75)] hover:-translate-y-0.5 hover:brightness-110">Checkout <x-icon name="arrow-right" class="size-5" /></a>
                @endif
                <a href="{{ route('home') }}" class="mt-2 block text-center text-sm font-semibold text-brand-700 hover:underline">Continue shopping</a>
            </div>
        @endif

        <div class="flex items-center justify-center gap-2 border-t border-line bg-cream px-4 py-3 text-[11px] font-semibold text-muted">
            <x-icon name="lock" class="size-3.5" /> Payments secured by Razorpay · UPI, cards, netbanking, wallets
        </div>
    </div>
</aside>

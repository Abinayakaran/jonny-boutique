@php
    use App\Models\Order;
    /** @var Order $order */
    $timeline = [
        ['Order placed', 'receipt', $order->created_at, 'from-[#64748b] to-[#a3b1c2]'],
        ['Paid', 'card', $order->paid_at, 'from-[#16a34a] to-[#4ade80]'],
        ['Packed', 'box', $order->packed_at, 'from-[#2563eb] to-[#60a5fa]'],
        ['Shipped', 'truck', $order->shipped_at, 'from-[#102070] to-[#3050b0]'],
        ['Delivered', 'check', $order->delivered_at, 'from-[#0f766e] to-[#2dd4bf]'],
    ];
    if ($order->cancelled_at) {
        $timeline[] = [$order->status === Order::EXPIRED ? 'Payment not completed' : 'Cancelled', 'close', $order->cancelled_at, 'from-[#dc2626] to-[#f87171]'];
    }
    $actions = [
        Order::PACKED => ['Mark packed', 'box', 'bg-[#2563eb] hover:bg-[#1d4ed8] text-white'],
        Order::SHIPPED => ['Mark shipped', 'truck', 'bg-lilac-deep hover:brightness-110 text-white'],
        Order::DELIVERED => ['Mark delivered', 'check', 'bg-[#0f766e] hover:bg-[#115e59] text-white'],
        Order::CANCELLED => ['Cancel order', 'close', 'bg-white text-[#b91c1c] ring-1 ring-[#fca5a5] hover:bg-[#fef2f2]'],
    ];
    $next = $order->nextStatuses();
    $ist = fn ($d) => $d?->timezone('Asia/Kolkata')->format('j M Y, g:i a');
@endphp
<x-layouts.admin :title="'Order '.$order->number" :heading="'Order '.$order->number" :subheading="'Placed '.$ist($order->created_at).' · '.$order->customer_name">
    <x-slot:breadcrumb><a href="{{ route('admin.orders.index') }}" class="hover:text-brand-700">Orders</a> / {{ $order->number }}</x-slot:breadcrumb>
    <x-slot:actions>
        <span class="inline-flex rounded-full px-3.5 py-1.5 text-sm font-semibold {{ $order->statusClasses() }}">{{ $order->statusLabel() }}</span>
    </x-slot:actions>

    @if ($order->attention)
        <div class="mb-5 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-deal" role="alert">
            <x-icon name="alert" class="mt-0.5 size-4 shrink-0" />
            <span class="flex-1"><strong>Needs your attention:</strong> {{ $order->attention }}</span>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-6">
            {{-- Direct UPI: the owner checks the money arrived before the order counts as paid --}}
            @if ($order->awaitingUpiCheck())
                <section class="admin-card overflow-hidden border-2 border-[#16a34a]" aria-labelledby="h-upi">
                    <div class="p-5">
                        <h2 id="h-upi" class="flex items-center gap-2.5 font-semibold"><x-icon name="card" class="size-5 text-[#16a34a]" /> Check the UPI payment</h2>
                        <p class="mt-2 text-sm text-muted">The customer says they paid <strong class="text-ink">₹{{ number_format((float) $order->total, 2) }}</strong> by UPI. Open your UPI app or bank statement and look for this transaction ID:</p>
                        <p class="mt-3 inline-block rounded-xl bg-[#f1f5f9] px-4 py-2 font-mono text-lg font-bold tracking-wider text-ink">{{ $order->upi_reference }}</p>
                        <form method="POST" action="{{ route('admin.orders.confirm-upi', $order) }}" class="mt-4">
                            @csrf
                            <button type="submit" class="btn h-11 gap-2 rounded-full bg-[#16a34a] px-5 text-sm font-semibold text-white shadow-card hover:bg-[#15803d]"><x-icon name="check" class="size-4" /> Payment received: mark paid</button>
                        </form>
                        <p class="mt-3 text-xs text-muted">If the money never arrived, cancel the order below. Its stock goes back on sale.</p>
                    </div>
                </section>
            @endif

            {{-- Next step --}}
            @if ($next)
                <section class="admin-card overflow-hidden" aria-labelledby="h-next">
                    <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#e9fbef,transparent)]">
                        <h2 id="h-next" class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 place-items-center rounded-lg bg-gradient-to-br from-[#16a34a] to-[#4ade80] text-white shadow-card"><x-icon name="arrow-right" class="size-4" /></span>Next step</h2>
                    </div>
                    <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="space-y-4 p-5">
                        @csrf @method('PATCH')
                        @if (in_array(Order::SHIPPED, $next, true))
                            <div class="grid gap-4 sm:grid-cols-2">
                                <x-admin.field name="courier" label="Courier" :value="$order->courier" placeholder="e.g. Delhivery, India Post" help="Needed only when marking shipped." />
                                <x-admin.field name="tracking_number" label="Tracking number" :value="$order->tracking_number" help="Shown to the customer on their order page." />
                            </div>
                        @endif
                        <div class="flex flex-wrap gap-2">
                            @foreach ($next as $status)
                                @php [$label, $icon, $classes] = $actions[$status]; @endphp
                                <button type="submit" name="status" value="{{ $status }}" class="btn h-11 gap-2 rounded-full px-5 text-sm font-semibold shadow-card {{ $classes }}"
                                    @if ($status === Order::CANCELLED) x-data="confirmAction" data-message="Cancel this order? Its stock goes back on sale. You then refund the customer from the Razorpay dashboard." @click="confirm" @endif>
                                    <x-icon :name="$icon" class="size-4" /> {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </form>
                </section>
            @endif

            <section class="admin-card overflow-hidden" aria-labelledby="h-items">
                <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#fff1e6,transparent)]">
                    <h2 id="h-items" class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 place-items-center rounded-lg bg-gradient-to-br from-[#e0a020] to-[#f0c040] text-white shadow-card"><x-icon name="bag" class="size-4" /></span>What to pack</h2>
                    <span class="text-xs text-muted">{{ $order->items->sum('quantity') }} {{ \Illuminate\Support\Str::plural('piece', $order->items->sum('quantity')) }}</span>
                </div>
                <ul class="divide-y divide-line" role="list">
                    @foreach ($order->items as $item)
                        <li class="flex items-center gap-4 px-5 py-3">
                            @if ($url = $item->imageUrl())<img src="{{ $url }}" alt="" width="48" height="60" loading="lazy" class="h-15 w-12 shrink-0 rounded-lg object-cover">@endif
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-ink">@if ($item->product && ! $item->product->trashed())<a href="{{ route('admin.products.edit', $item->product_id) }}" class="hover:text-brand-700">{{ $item->name }}</a>@else{{ $item->name }}@endif</p>
                                <p class="text-xs text-muted">SKU {{ $item->sku }} · ₹{{ number_format((float) $item->unit_price, 2) }} each</p>
                            </div>
                            <span class="rounded-lg bg-[#e3e8f5] px-2.5 py-1 text-sm font-bold text-lilac-deep">Size {{ $item->size }}</span>
                            <span class="rounded-lg bg-brand-50 px-2.5 py-1 text-sm font-bold text-brand-800">× {{ $item->quantity }}</span>
                            <span class="w-24 text-right font-semibold tabular-nums">₹{{ number_format((float) $item->line_total, 2) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="space-y-1.5 border-t border-line bg-cream px-5 py-4 text-sm">
                    <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd class="tabular-nums">₹{{ number_format((float) $order->subtotal, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Delivery</dt><dd class="tabular-nums">{{ (float) $order->shipping > 0 ? '₹'.number_format((float) $order->shipping, 2) : 'Free' }}</dd></div>
                    <div class="flex justify-between text-base font-bold"><dt>Total</dt><dd class="tabular-nums">₹{{ number_format((float) $order->total, 2) }}</dd></div>
                </dl>
            </section>

            <section class="admin-card overflow-hidden" aria-labelledby="h-note">
                <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#eef1fa,transparent)]">
                    <h2 id="h-note" class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 place-items-center rounded-lg bg-gradient-to-br from-[#102070] to-[#3050b0] text-white shadow-card"><x-icon name="edit" class="size-4" /></span>Private note</h2>
                    <span class="text-xs text-muted">Only your team sees this</span>
                </div>
                <form method="POST" action="{{ route('admin.orders.note', $order) }}" class="space-y-3 p-5">
                    @csrf @method('PUT')
                    <label for="o-note" class="sr-only">Note</label>
                    <textarea id="o-note" name="admin_note" rows="3" maxlength="2000" class="admin-input" placeholder="e.g. Customer asked for gift wrap.">{{ old('admin_note', $order->admin_note) }}</textarea>
                    <div class="flex flex-wrap items-center gap-3">
                        @if ($order->attention)
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="clear_attention" value="1" class="size-4 accent-brand-700"> Mark the warning as handled</label>
                        @endif
                        <button class="btn-primary btn-sm ml-auto">Save note</button>
                    </div>
                </form>
            </section>
        </div>

        <div class="space-y-6">
            <section class="admin-card overflow-hidden" aria-labelledby="h-cust">
                <div class="relative overflow-hidden rounded-t-2xl bg-[linear-gradient(120deg,#01072a,#102070_60%,#e0a020)] px-5 py-4 text-white">
                    <h2 id="h-cust" class="text-sm font-semibold uppercase tracking-[0.14em] text-white/80">Ship to</h2>
                    <p class="mt-1 text-lg font-bold">{{ $order->customer_name }}</p>
                </div>
                <div class="space-y-3 p-5 text-sm">
                    <p class="leading-6">{{ $order->address_line1 }}@if ($order->address_line2)<br>{{ $order->address_line2 }}@endif<br>{{ $order->city }}, {{ $order->state }} – <strong>{{ $order->pincode }}</strong></p>
                    <p class="flex items-center gap-2"><x-icon name="info" class="size-4 text-brand-700" /> <a href="tel:+91{{ $order->phone }}" class="font-semibold hover:text-brand-700">+91 {{ $order->phone }}</a></p>
                    <p class="flex items-center gap-2"><x-icon name="mail" class="size-4 text-brand-700" /> <a href="mailto:{{ $order->email }}" class="break-all font-semibold hover:text-brand-700">{{ $order->email }}</a></p>
                    @if ($order->tracking_number)
                        <p class="rounded-xl bg-[#e3e8f5] px-3 py-2"><strong>{{ $order->courier ?: 'Courier' }}</strong> · <span class="font-mono">{{ $order->tracking_number }}</span></p>
                    @endif
                </div>
            </section>

            <section class="admin-card overflow-hidden" aria-labelledby="h-pay">
                <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#eef4ff,transparent)]">
                    <h2 id="h-pay" class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 place-items-center rounded-lg bg-gradient-to-br from-[#2563eb] to-[#60a5fa] text-white shadow-card"><x-icon name="card" class="size-4" /></span>Payment</h2>
                </div>
                <dl class="space-y-2 p-5 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Status</dt><dd class="font-semibold">{{ $order->isPaid() ? 'Paid '.$ist($order->paid_at) : 'Not paid' }}</dd></div>
                    @if ($order->payment_method)<div class="flex justify-between gap-3"><dt class="text-muted">Method</dt><dd class="font-semibold uppercase">{{ $order->payment_method }}</dd></div>@endif
                    @if ($order->razorpay_payment_id)
                        <div class="flex justify-between gap-3"><dt class="text-muted">Payment id</dt><dd><a href="https://dashboard.razorpay.com/app/payments/{{ $order->razorpay_payment_id }}" target="_blank" rel="noopener noreferrer" class="font-mono text-xs font-semibold text-brand-700 hover:underline">{{ $order->razorpay_payment_id }}</a></dd></div>
                    @endif
                    @if ($order->upi_reference)<div class="flex justify-between gap-3"><dt class="text-muted">UPI transaction ID</dt><dd class="font-mono text-xs font-semibold">{{ $order->upi_reference }}</dd></div>@endif
                    @if ($order->razorpay_order_id)<div class="flex justify-between gap-3"><dt class="text-muted">Razorpay order</dt><dd class="font-mono text-xs">{{ $order->razorpay_order_id }}</dd></div>@endif
                </dl>
                @if ($order->status === Order::CANCELLED && $order->isPaid() && ! $order->isDirectUpi())
                    <p class="mx-5 mb-5 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-900">Refund this payment from the Razorpay dashboard (open the payment id above → Issue refund).</p>
                @endif
            </section>

            <section class="admin-card overflow-hidden" aria-labelledby="h-time">
                <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#f3f5fb,transparent)]">
                    <h2 id="h-time" class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 place-items-center rounded-lg bg-gradient-to-br from-brand-700 to-[#e0a020] text-white shadow-card"><x-icon name="clock" class="size-4" /></span>Timeline</h2>
                </div>
                <ol class="space-y-3 p-5">
                    @foreach ($timeline as [$label, $icon, $at, $grad])
                        <li class="flex items-center gap-3 {{ $at ? '' : 'opacity-45' }}">
                            <span class="grid size-9 shrink-0 place-items-center rounded-full {{ $at ? 'bg-gradient-to-br '.$grad.' text-white shadow-card' : 'bg-cream text-muted' }}"><x-icon :name="$icon" class="size-4" /></span>
                            <span class="text-sm"><span class="block font-semibold text-ink">{{ $label }}</span><span class="text-xs text-muted">{{ $at ? $ist($at) : 'Not yet' }}</span></span>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>
</x-layouts.admin>

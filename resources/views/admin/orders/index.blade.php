@php
    use App\Models\Order;
    $tabs = [
        '' => ['All orders', $counts->except([Order::EXPIRED])->sum(), 'receipt', 'from-brand-700 to-[#ff5c8a]', 'ring-brand-700'],
        'todo' => ['To pack & ship', (int) ($counts[Order::PAID] ?? 0) + (int) ($counts[Order::PACKED] ?? 0), 'box', 'from-[#16a34a] to-[#4ade80]', 'ring-[#16a34a]'],
        Order::SHIPPED => ['Shipped', (int) ($counts[Order::SHIPPED] ?? 0), 'truck', 'from-[#5b2a9e] to-[#c3a1ff]', 'ring-lilac-deep'],
        Order::DELIVERED => ['Delivered', (int) ($counts[Order::DELIVERED] ?? 0), 'check', 'from-[#0f766e] to-[#2dd4bf]', 'ring-[#0f766e]'],
        Order::CANCELLED => ['Cancelled', (int) ($counts[Order::CANCELLED] ?? 0), 'close', 'from-[#dc2626] to-[#f87171]', 'ring-[#dc2626]'],
    ];
@endphp
<x-layouts.admin title="Orders" heading="Orders" subheading="Orders paid on your website through Razorpay. Pack them, add the courier tracking number, and mark them shipped.">
    @unless (app(\App\Services\Shop\Razorpay::class)->isConfigured())
        <div class="mb-5 flex items-start gap-3 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <x-icon name="alert" class="mt-0.5 size-4 shrink-0" />
            <span><strong>Razorpay is not connected yet</strong>, so shoppers can't pay. Add <code>RAZORPAY_KEY_ID</code>, <code>RAZORPAY_KEY_SECRET</code> and <code>RAZORPAY_WEBHOOK_SECRET</code> to the server's <code>.env</code> file (see README → Payments).</span>
        </div>
    @endunless

    <div class="mb-5 grid gap-3 sm:grid-cols-2">
        <div class="flex items-center gap-4 rounded-2xl bg-[linear-gradient(120deg,#2a0614,#8f1747_60%,#ff5c8a)] p-5 text-white shadow-card">
            <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-white/15"><x-icon name="trend-up" class="size-6" /></span>
            <div><p class="text-[13px] text-white/80">Paid today · {{ $today['orders'] }} {{ \Illuminate\Support\Str::plural('order', $today['orders']) }}</p><p class="text-[1.7rem] font-bold leading-tight tabular-nums">₹{{ number_format($today['revenue'], 2) }}</p></div>
        </div>
        <div class="flex items-center gap-4 rounded-2xl bg-[linear-gradient(120deg,#f08a3c,#ffb36b_60%,#ffd36b)] p-5 text-brand-900 shadow-card">
            <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-white/40"><x-icon name="chart" class="size-6" /></span>
            <div><p class="text-[13px] font-medium">Sales this month</p><p class="text-[1.7rem] font-bold leading-tight tabular-nums">₹{{ number_format($month, 2) }}</p></div>
        </div>
    </div>

    <nav class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5" aria-label="Order status">
        @foreach ($tabs as $key => [$label, $count, $icon, $grad, $ring])
            @php $on = (string) $status === (string) $key; @endphp
            <a href="{{ route('admin.orders.index', array_filter(['status' => $key ?: null, 'q' => $search ?: null])) }}" @if ($on) aria-current="page" @endif
               class="flex items-center gap-3 rounded-2xl bg-white p-4 shadow-card transition hover:-translate-y-0.5 {{ $on ? 'ring-2 '.$ring : 'ring-1 ring-line/70' }}">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-gradient-to-br {{ $grad }} text-white shadow-card"><x-icon :name="$icon" class="size-5" /></span>
                <span class="min-w-0"><span class="block text-[1.45rem] font-bold leading-none tabular-nums text-ink">{{ (int) $count }}</span><span class="mt-1 block truncate text-[13px] font-medium {{ $on ? 'text-ink' : 'text-muted' }}">{{ $label }}</span></span>
            </a>
        @endforeach
    </nav>

    <form method="GET" class="mb-5 flex flex-wrap items-center gap-2 rounded-2xl bg-[linear-gradient(120deg,#fff0f5,#fff4ea_50%,#f6eeff)] p-3 ring-1 ring-brand-100" role="search">
        @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        <label class="sr-only" for="o-q">Search orders</label>
        <div class="relative max-w-sm flex-1">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-brand-700" />
            <input id="o-q" type="search" name="q" value="{{ $search }}" placeholder="Order no., name, phone or email…" class="admin-input bg-white pl-10">
        </div>
        <button class="btn-primary h-10 min-h-10 px-5 text-sm">Search</button>
        <a href="{{ route('admin.orders.index', ['status' => Order::EXPIRED]) }}" class="ml-auto text-xs font-semibold text-muted hover:text-brand-700">Unfinished payments ({{ (int) ($counts[Order::EXPIRED] ?? 0) }})</a>
    </form>

    @if ($orders->isEmpty())
        <section class="admin-card"><x-admin.empty icon="receipt" title="No orders here yet" text="When a shopper pays on your website, the order appears here and you get an email." /></section>
    @else
        <section class="admin-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead><tr><th>Order</th><th>Customer</th><th>Items</th><th class="text-right">Total</th><th>Status</th><th>Placed</th><th><span class="sr-only">Open</span></th></tr></thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr class="transition hover:bg-brand-50/40">
                                <td class="whitespace-nowrap">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-bold text-ink hover:text-brand-700">{{ $order->number }}</a>
                                    @if ($order->attention)<span class="ml-1 inline-flex size-2 rounded-full bg-deal" title="Needs your attention"></span><span class="sr-only">(needs attention)</span>@endif
                                </td>
                                <td><span class="block font-medium text-ink">{{ $order->customer_name }}</span><span class="text-xs text-muted">{{ $order->city }} · {{ $order->phone }}</span></td>
                                <td class="tabular-nums text-muted">{{ (int) $order->pieces }} {{ \Illuminate\Support\Str::plural('pc', (int) $order->pieces) }}</td>
                                <td class="text-right font-semibold tabular-nums">₹{{ number_format((float) $order->total, 2) }}</td>
                                <td><span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $order->statusClasses() }}">{{ $order->statusLabel() }}</span></td>
                                <td class="whitespace-nowrap text-sm text-muted" title="{{ $order->created_at->timezone('Asia/Kolkata')->format('j M Y, g:i a') }}">{{ $order->created_at->diffForHumans() }}</td>
                                <td class="text-right"><a href="{{ route('admin.orders.show', $order) }}" class="inline-grid size-9 place-items-center rounded-full bg-brand-50 text-brand-700 transition hover:bg-brand-700 hover:text-white" aria-label="Open order {{ $order->number }}"><x-icon name="chevron-right" class="size-4" /></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        <div class="mt-4">{{ $orders->links('admin.partials.pagination') }}</div>
    @endif
</x-layouts.admin>

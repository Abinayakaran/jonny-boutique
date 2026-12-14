<x-layouts.admin title="Analytics" heading="Analytics" subheading="Product views and marketplace redirections. Redirections are clicks to Amazon, Flipkart or Meesho, not purchases.">
    <x-slot:actions>
        <a href="{{ route('admin.analytics.export', request()->only('preset', 'from', 'to', 'granularity')) }}" class="btn btn-sm rounded-full bg-gradient-to-r from-[#16a34a] to-[#4ade80] font-semibold text-white shadow-card hover:brightness-105"><x-icon name="download" class="size-4" /> Export CSV</a>
    </x-slot:actions>

    @include('admin.partials.analytics-range', ['action' => route('admin.analytics')])
    @include('admin.partials.analytics-overview', ['prefix' => 'an'])

    <section id="top-products" class="admin-card mt-6 scroll-mt-6" x-data="tabs" data-default="redirections">
        <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#fff4ea,transparent)] flex-wrap">
            <h2 class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#ea580c] to-[#ffc35a] text-white shadow-card"><x-icon name="trend-up" class="size-4" /></span>Top products</h2>
            <div class="inline-flex rounded-full border border-line bg-white p-0.5 text-sm" role="tablist">
                <button type="button" role="tab" class="rounded-full px-4 py-1.5" :class="is('redirections') ? 'bg-gradient-to-r from-[#ea580c] to-[#f0c040] font-semibold text-white' : 'text-muted'" :aria-selected="is('redirections')" @click="show('redirections')">Most redirected</button>
                <button type="button" role="tab" class="rounded-full px-4 py-1.5" :class="is('views') ? 'bg-gradient-to-r from-[#2563eb] to-[#60a5fa] font-semibold text-white' : 'text-muted'" :aria-selected="is('views')" @click="show('views')">Most viewed</button>
            </div>
        </div>
        @foreach (['redirections' => $topClicked, 'views' => $topViewed] as $key => $rows)
            <div x-show="is('{{ $key }}')" @if ($key !== 'redirections') x-cloak @endif role="tabpanel">
                @if ($rows->isEmpty())
                    <x-admin.empty icon="chart" title="No activity in this period" />
                @else
                    <div class="overflow-x-auto">
                        <table class="admin-table">
                            <thead><tr><th>#</th><th>Product</th><th class="text-right">Views</th><th class="text-right">Redirections</th>@foreach (\App\Enums\Marketplace::cases() as $m)<th class="text-right"><span class="inline-flex justify-end"><x-marketplace-logo :marketplace="$m" class="{{ ['amazon' => 'h-3.5', 'flipkart' => 'h-5', 'meesho' => 'h-5'][$m->value] }}" /></span></th>@endforeach<th class="text-right">CTR</th></tr></thead>
                            <tbody>
                                @foreach ($rows as $i => $p)
                                    <tr>
                                        <td><span class="grid size-8 place-items-center rounded-full text-xs font-bold {{ [0 => 'bg-gradient-to-br from-[#ffd36b] to-[#f5a623] text-brand-900 shadow-card', 1 => 'bg-gradient-to-br from-[#e5e7eb] to-[#9ca3af] text-white', 2 => 'bg-gradient-to-br from-[#f3b58a] to-[#c2703d] text-white'][$i] ?? 'bg-brand-50 text-brand-700' }}">{{ $i + 1 }}</span></td>
                                        <td class="max-w-xs"><a href="{{ route('admin.analytics.product', ['product' => $p->id] + request()->only('preset', 'from', 'to', 'granularity')) }}" class="block truncate font-semibold hover:text-brand-700">{{ $p->name }}</a><span class="text-xs text-muted">{{ $p->sku }}</span></td>
                                        <td class="text-right"><span class="inline-flex items-center gap-1 rounded-full bg-[#e0f2fe] px-2.5 py-1 text-xs font-semibold tabular-nums text-[#0369a1]"><x-icon name="eye" class="size-3.5" />{{ number_format($p->views) }}</span></td>
                                        <td class="text-right"><span class="inline-flex items-center gap-1 rounded-full bg-[#fff1e0] px-2.5 py-1 text-xs font-semibold tabular-nums text-[#c2410c]"><x-icon name="click" class="size-3.5" />{{ number_format($p->redirections) }}</span></td>
                                        <td class="text-right font-semibold tabular-nums text-[#b7791f]">{{ number_format($p->amazon) }}</td>
                                        <td class="text-right font-semibold tabular-nums text-flipkart">{{ number_format($p->flipkart) }}</td>
                                        <td class="text-right font-semibold tabular-nums text-meesho">{{ number_format($p->meesho) }}</td>
                                        <td class="text-right">@if ($p->ctr === null)<span class="text-muted">—</span>@else<span class="inline-flex rounded-full bg-[#e3e8f5] px-2.5 py-1 text-xs font-bold tabular-nums text-lilac-deep">{{ $p->ctr }}%</span>@endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endforeach
    </section>

    <section class="admin-card mt-6">
        <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#effdf4,transparent)]"><h2 class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#16a34a] to-[#4ade80] text-white shadow-card"><x-icon name="link" class="size-4" /></span>Most-clicked marketplace links</h2><span class="text-xs text-muted">Product × marketplace</span></div>
        @if ($topLinks->isEmpty())
            <x-admin.empty icon="link" title="No redirections in this period" />
        @else
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead><tr><th>#</th><th>Product</th><th>Marketplace</th><th class="text-right">Redirections</th><th class="text-right">Avg. price at click</th></tr></thead>
                    <tbody>
                        @foreach ($topLinks as $i => $l)
                            <tr>
                                <td><span class="grid size-8 place-items-center rounded-full text-xs font-bold {{ [0 => 'bg-gradient-to-br from-[#ffd36b] to-[#f5a623] text-brand-900 shadow-card', 1 => 'bg-gradient-to-br from-[#e5e7eb] to-[#9ca3af] text-white', 2 => 'bg-gradient-to-br from-[#f3b58a] to-[#c2703d] text-white'][$i] ?? 'bg-brand-50 text-brand-700' }}">{{ $i + 1 }}</span></td>
                                <td><a href="{{ route('admin.analytics.product', $l->id) }}" class="font-semibold hover:text-brand-700">{{ $l->name }}</a></td>
                                <td><span class="inline-flex h-8 items-center rounded-lg border border-line bg-white px-2.5"><x-marketplace-logo :marketplace="$l->marketplace" class="{{ ['amazon' => 'h-3.5', 'flipkart' => 'h-5', 'meesho' => 'h-5'][$l->marketplace->value] }}" /></span></td>
                                <td class="text-right"><span class="inline-flex items-center gap-1 rounded-full bg-[#fff1e0] px-2.5 py-1 text-xs font-semibold tabular-nums text-[#c2410c]"><x-icon name="click" class="size-3.5" />{{ number_format($l->redirections) }}</span></td>
                                <td class="text-right font-bold tabular-nums text-brand-700">{{ $l->avg_price ? '₹'.number_format($l->avg_price) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.admin>

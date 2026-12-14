@php
    use App\Enums\Marketplace;
    // Store colours for the summary cards: header gradient, soft tint, accent text, active ring.
    $look = [
        'amazon' => ['from-[#ff9900] via-[#ffb547] to-[#ffd36b]', 'bg-[#fff7e6]', 'text-[#b45309]', 'ring-[#ff9900]'],
        'flipkart' => ['from-[#1d4ed8] via-[#2874f0] to-[#60a5fa]', 'bg-[#eef4ff]', 'text-[#1d4ed8]', 'ring-[#2874f0]'],
        'meesho' => ['from-[#9b1f7f] via-[#e0457b] to-[#ff8fb1]', 'bg-[#fdf0f7]', 'text-meesho', 'ring-meesho'],
    ];
    $logoSize = ['amazon' => 'h-4', 'flipkart' => 'h-6', 'meesho' => 'h-6'];
    $chips = [
        '' => ['All links', 'link', 'from-brand-700 to-[#e0a020]'],
        'unverified' => ['Not verified', 'alert', 'from-[#f59e0b] to-[#fcd34d]'],
        'stale' => ["Price older than {$staleDays} days", 'clock', 'from-[#ea580c] to-[#ffc35a]'],
        'out_of_stock' => ['Out of stock', 'box', 'from-[#dc2626] to-[#fb7185]'],
        'inactive' => ['Hidden', 'eye', 'from-[#64748b] to-[#a3b1c2]'],
    ];
@endphp
<x-layouts.admin title="Marketplace links" heading="Marketplace links" subheading="Every product link to Amazon, Flipkart and Meesho. Keep prices fresh and links verified so the price comparison stays trustworthy.">
    {{-- One colourful card per marketplace --}}
    <section class="grid gap-5 md:grid-cols-3">
        @foreach (Marketplace::cases() as $m)
            @php
                $s = $summary->get($m->value);
                [$grad, $soft, $accent, $ring] = $look[$m->value];
                $total = (int) ($s->total ?? 0);
                $verified = (int) ($s->verified ?? 0);
                $pct = $total ? round($verified / $total * 100) : 0;
                $on = ($filters['marketplace'] ?? null) === $m->value;
            @endphp
            <a href="{{ route('admin.marketplaces', ['marketplace' => $m->value]) }}" @if ($on) aria-current="true" @endif
               class="group block overflow-hidden rounded-[1.75rem] bg-white shadow-card transition hover:-translate-y-0.5 hover:shadow-lift {{ $on ? 'ring-4 '.$ring : 'ring-1 ring-line/70' }}">
                <div class="relative flex items-center justify-between gap-3 bg-gradient-to-r {{ $grad }} p-5">
                    <span class="pointer-events-none absolute -right-8 -top-10 size-32 rounded-full bg-white/20" aria-hidden="true"></span>
                    <span class="relative inline-flex h-11 items-center rounded-xl bg-white px-3.5 shadow-card"><x-marketplace-logo :marketplace="$m" class="{{ $logoSize[$m->value] }}" /></span>
                    <span class="relative text-right text-white"><span class="block text-[2rem] font-bold leading-none tabular-nums drop-shadow-sm">{{ $total }}</span><span class="text-xs font-semibold uppercase tracking-wider text-white/90">links</span></span>
                </div>
                <div class="p-5">
                    <div class="flex items-center justify-between text-[13px]"><span class="font-semibold text-ink">Verified</span><span class="font-semibold tabular-nums {{ $accent }}">{{ $verified }}/{{ $total }} · {{ $pct }}%</span></div>
                    <div class="mt-1.5 h-2.5 rounded-full bg-sand"><div class="h-2.5 rounded-full bg-gradient-to-r {{ $grad }}" style="width: {{ $pct }}%"></div></div>
                    <dl class="mt-4 grid grid-cols-2 gap-2 text-sm">
                        <div class="rounded-xl bg-[#effdf4] p-2.5"><dt class="text-[11px] font-medium text-[#15803d]">In stock</dt><dd class="text-lg font-bold tabular-nums text-[#15803d]">{{ (int) ($s->in_stock ?? 0) }}</dd></div>
                        <div class="rounded-xl {{ ($s->stale ?? 0) > 0 ? 'bg-amber-50' : 'bg-sand' }} p-2.5"><dt class="text-[11px] font-medium {{ ($s->stale ?? 0) > 0 ? 'text-amber-800' : 'text-muted' }}">Stale prices</dt><dd class="text-lg font-bold tabular-nums {{ ($s->stale ?? 0) > 0 ? 'text-amber-800' : 'text-ink' }}">{{ (int) ($s->stale ?? 0) }}</dd></div>
                        <div class="rounded-xl {{ $soft }} p-2.5"><dt class="text-[11px] font-medium {{ $accent }}">Avg. price</dt><dd class="text-lg font-bold tabular-nums {{ $accent }}">{{ $s?->avg_price ? '₹'.number_format($s->avg_price) : '—' }}</dd></div>
                        <div class="rounded-xl bg-[#fff1e0] p-2.5"><dt class="text-[11px] font-medium text-[#c2410c]">Redirections</dt><dd class="text-lg font-bold tabular-nums text-[#c2410c]">{{ number_format((int) ($s->clicks ?? 0)) }}</dd></div>
                    </dl>
                </div>
            </a>
        @endforeach
    </section>

    {{-- Quick filters --}}
    <nav class="my-6 flex flex-wrap items-center gap-2 rounded-2xl bg-[linear-gradient(120deg,#f3f5fb,#fff4ea_50%,#eef1fa)] p-3 ring-1 ring-brand-100" aria-label="Filter links">
        @foreach ($chips as $k => [$l, $icon, $grad])
            @php $on = ($filters['filter'] ?? '') === $k; @endphp
            <a href="{{ route('admin.marketplaces', array_filter(['marketplace' => $filters['marketplace'] ?? null, 'filter' => $k ?: null])) }}" @if ($on) aria-current="true" @endif
               class="inline-flex items-center gap-2 rounded-full py-1.5 pl-1.5 pr-4 text-sm font-semibold transition {{ $on ? 'bg-gradient-to-r '.$grad.' text-white shadow-card' : 'bg-white text-ink hover:shadow-card' }}">
                <span class="grid size-7 place-items-center rounded-full {{ $on ? 'bg-white/25' : 'bg-gradient-to-br '.$grad.' text-white' }}"><x-icon :name="$icon" class="size-3.5" /></span>{{ $l }}
            </a>
        @endforeach
        @if (! empty($filters['marketplace']))
            <a href="{{ route('admin.marketplaces', array_filter(['filter' => $filters['filter'] ?? null])) }}" class="ml-auto inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-2 text-sm font-semibold text-brand-700 shadow-card">All marketplaces <x-icon name="close" class="size-3.5" /></a>
        @endif
    </nav>

    <div class="admin-card overflow-x-auto">
        @if ($listings->isEmpty())
            <x-admin.empty icon="link" title="No links match" text="Nothing to fix here." />
        @else
            <table class="admin-table">
                <thead><tr><th>Product</th><th>Marketplace</th><th class="text-right">Price</th><th>Stock</th><th>Verified</th><th>Price checked</th><th class="text-right">Redirections</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($listings as $l)
                        @php $stale = ! $l->last_checked_at || $l->last_checked_at->lt(now()->subDays($staleDays)); @endphp
                        <tr>
                            <td class="max-w-xs">
                                <div class="flex items-center gap-3">
                                    <span class="block h-14 w-11 shrink-0 overflow-hidden rounded-xl bg-[linear-gradient(135deg,#ffd6e2,#eadcff)] p-0.5">
                                        @if ($l->product->primaryImage)<img src="{{ $l->product->primaryImage->urlFor(200) }}" alt="" class="size-full rounded-[10px] object-cover" loading="lazy" width="44" height="56">@else<span class="grid size-full place-items-center text-brand-700"><x-icon name="image" class="size-4" /></span>@endif
                                    </span>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.products.edit', $l->product_id) }}" class="block truncate font-semibold hover:text-brand-700">{{ $l->product->name }}</a>
                                        @if ($l->product->status !== 'active')<span class="mt-0.5 inline-flex rounded-full bg-[#fff1e0] px-2 py-0.5 text-[11px] font-semibold capitalize text-[#c2410c]">{{ $l->product->status }}</span>@endif
                                    </div>
                                </div>
                            </td>
                            <td><span class="inline-flex h-8 items-center rounded-lg border border-line bg-white px-2.5"><x-marketplace-logo :marketplace="$l->marketplace" class="{{ ['amazon' => 'h-3.5', 'flipkart' => 'h-5', 'meesho' => 'h-5'][$l->marketplace->value] }}" /></span></td>
                            <td class="text-right text-[15px] font-bold tabular-nums text-brand-700">₹{{ number_format($l->price) }}</td>
                            <td class="whitespace-nowrap">
                                @if ($l->in_stock)<span class="inline-flex items-center gap-1.5 rounded-full bg-[#dcfce7] px-2.5 py-1 text-xs font-semibold text-[#15803d]"><span class="size-1.5 rounded-full bg-[#22c55e]"></span>In stock</span>
                                @else<span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-deal"><span class="size-1.5 rounded-full bg-deal"></span>Out</span>@endif
                                @unless ($l->is_active)<span class="ml-1 rounded-full bg-sand px-2.5 py-1 text-xs font-semibold text-muted">Hidden</span>@endunless
                            </td>
                            <td>@if ($l->is_verified)<span class="inline-flex items-center gap-1 rounded-full bg-[#dcfce7] px-2.5 py-1 text-xs font-semibold text-[#15803d]"><x-icon name="check" class="size-3.5" /> Yes</span>@else<span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800"><x-icon name="alert" class="size-3.5" /> No</span>@endif</td>
                            <td class="whitespace-nowrap"><span @class(['inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-medium', 'bg-amber-50 font-semibold text-amber-800' => $stale, 'bg-[#e0f2fe] text-[#0369a1]' => ! $stale])><x-icon name="clock" class="size-3.5" />{{ $l->last_checked_at?->diffForHumans() ?? 'Never' }}</span></td>
                            <td class="text-right"><span class="inline-flex items-center gap-1 rounded-full bg-[#fff1e0] px-2.5 py-1 text-xs font-semibold tabular-nums text-[#c2410c]"><x-icon name="click" class="size-3.5" />{{ number_format($l->clicks_count) }}</span></td>
                            <td class="whitespace-nowrap">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ $l->url }}" target="_blank" rel="noopener noreferrer" class="grid size-8 place-items-center rounded-full bg-[#e0f2fe] text-[#0369a1] transition hover:scale-110" aria-label="Open on {{ $l->marketplace->label() }}"><x-icon name="external" class="size-4" /></a>
                                    <a href="{{ route('admin.products.edit', $l->product_id) }}" class="grid size-8 place-items-center rounded-full bg-brand-50 text-brand-700 transition hover:scale-110" aria-label="Edit {{ $l->product->name }}"><x-icon name="edit" class="size-4" /></a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    <div class="mt-4">{{ $listings->links('admin.partials.pagination') }}</div>
    <p class="mt-4 flex items-start gap-2 rounded-xl bg-[#eef4ff] px-4 py-3 text-xs text-[#1d4ed8]"><x-icon name="info" class="mt-px size-4 shrink-0" /> Connect seller accounts under Marketplace connections to refresh prices &amp; stock automatically. Otherwise update prices on each product and tick “Price re-checked today”.</p>
</x-layouts.admin>

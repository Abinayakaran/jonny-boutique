@php
    $cards = [
        'all' => ['Pieces in stock', number_format($summary['units']), 'layers', 'from-brand-700 to-[#e0a020]', 'ring-brand-700'],
        'low' => ['Sizes running low', $summary['low'], 'alert', 'from-[#f08a3c] to-[#ffc35a]', 'ring-[#f08a3c]'],
        'out' => ['Sizes sold out', $summary['out'], 'close', 'from-[#dc2626] to-[#f87171]', 'ring-[#dc2626]'],
        'online' => ['Selling on website', $summary['online'], 'bag', 'from-[#16a34a] to-[#4ade80]', 'ring-[#16a34a]'],
    ];
    $reasons = ['set' => 'Stock count corrected', 'restock' => 'New stock arrived', 'return' => 'Customer return', 'damaged' => 'Damaged or lost'];
@endphp
<x-layouts.admin title="Stock" heading="Stock" subheading="How many pieces you have of every size. Website orders take stock automatically when paid and give it back if cancelled.">
    <x-slot:actions>
        <a href="{{ route('admin.stock.history') }}" class="btn-ghost btn-sm"><x-icon name="clock" class="size-4" /> Stock history</a>
    </x-slot:actions>

    <nav class="mb-5 grid grid-cols-2 gap-3 xl:grid-cols-5" aria-label="Stock filter">
        @foreach ($cards as $key => [$label, $count, $icon, $grad, $ring])
            @php $on = $filter === $key; @endphp
            <a href="{{ route('admin.stock.index', array_filter(['show' => $key === 'all' ? null : $key, 'q' => $search ?: null])) }}" @if ($on) aria-current="page" @endif
               class="flex items-center gap-3 rounded-2xl bg-white p-4 shadow-card transition hover:-translate-y-0.5 {{ $on ? 'ring-2 '.$ring : 'ring-1 ring-line/70' }}">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-gradient-to-br {{ $grad }} text-white shadow-card"><x-icon :name="$icon" class="size-5" /></span>
                <span class="min-w-0"><span class="block text-[1.45rem] font-bold leading-none tabular-nums text-ink">{{ $count }}</span><span class="mt-1 block truncate text-[13px] font-medium {{ $on ? 'text-ink' : 'text-muted' }}">{{ $label }}</span></span>
            </a>
        @endforeach
        <div class="col-span-2 flex items-center gap-3 rounded-2xl bg-[linear-gradient(120deg,#01072a,#102070_60%,#e0a020)] p-4 text-white shadow-card xl:col-span-1">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-white/15"><x-icon name="tag" class="size-5" /></span>
            <span class="min-w-0"><span class="block text-[1.45rem] font-bold leading-none tabular-nums">₹{{ number_format($summary['value']) }}</span><span class="mt-1 block text-[13px] leading-tight text-white/80">Website stock value</span></span>
        </div>
    </nav>

    <form method="GET" class="mb-5 flex flex-wrap items-center gap-2 rounded-2xl bg-[linear-gradient(120deg,#f3f5fb,#fff4ea_50%,#eef1fa)] p-3 ring-1 ring-brand-100" role="search">
        @if ($filter !== 'all')<input type="hidden" name="show" value="{{ $filter }}">@endif
        <label class="sr-only" for="s-q">Search products</label>
        <div class="relative max-w-sm flex-1">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-brand-700" />
            <input id="s-q" type="search" name="q" value="{{ $search }}" placeholder="Search name or SKU…" class="admin-input bg-white pl-10">
        </div>
        <button class="btn-primary h-10 min-h-10 px-5 text-sm">Search</button>
        <span class="ml-auto hidden text-xs text-muted md:inline">Low stock means {{ $low }} or fewer pieces.</span>
    </form>

    @if ($products->isEmpty())
        <x-admin.empty icon="layers" title="Nothing to show" :text="$filter === 'all' && $search === '' ? 'Tick sizes on a product to start tracking its stock.' : 'No products match this filter.'" />
    @else
        <form method="POST" action="{{ route('admin.stock.update') }}" x-data="stockSheet" class="pb-24">
            @csrf @method('PUT')
            <div class="grid gap-4 lg:grid-cols-2">
                @foreach ($products as $product)
                    <section class="admin-card overflow-hidden" aria-labelledby="sp-{{ $product->id }}">
                        <div class="flex items-center gap-3 border-b border-line bg-[linear-gradient(90deg,#fff4ec,transparent)] px-4 py-3">
                            <span class="w-11 shrink-0 overflow-hidden rounded-lg bg-[linear-gradient(135deg,#ffd6e2,#eadcff)]">
                                @if ($product->primaryImage)<img src="{{ $product->primaryImage->urlFor(200) }}" alt="" width="44" height="55" loading="lazy" class="aspect-[4/5] w-full object-cover">@else<span class="block aspect-[4/5]"></span>@endif
                            </span>
                            <div class="min-w-0 flex-1">
                                <h2 id="sp-{{ $product->id }}" class="truncate font-semibold text-ink"><a href="{{ route('admin.products.edit', $product) }}#sizes" class="hover:text-brand-700">{{ $product->name }}</a></h2>
                                <p class="truncate text-xs text-muted">{{ $product->sku }} · {{ $product->category->name }}</p>
                            </div>
                            <div class="text-right">
                                @if ($product->isSoldOnline())
                                    <span class="inline-flex items-center gap-1 rounded-full bg-[#dcfce7] px-2.5 py-1 text-[11px] font-bold text-[#15803d]"><x-icon name="bag" class="size-3" /> ₹{{ number_format((float) $product->price) }}</span>
                                @else
                                    <a href="{{ route('admin.products.edit', $product) }}#links" class="inline-flex rounded-full bg-[#f1f5f9] px-2.5 py-1 text-[11px] font-semibold text-[#475569] hover:bg-[#e2e8f0]">Not sold here</a>
                                @endif
                                <p class="mt-1 text-xs font-semibold tabular-nums text-muted">{{ $product->variants->sum('stock') }} pcs</p>
                            </div>
                        </div>
                        <ul class="grid grid-cols-2 gap-2 p-3 sm:grid-cols-3" role="list">
                            @foreach ($product->variants as $variant)
                                @php $tone = $variant->stock < 1 ? 'border-[#fca5a5] bg-[#fef2f2]' : ($variant->stock <= $low ? 'border-[#fdba74] bg-[#fff7ed]' : 'border-line bg-white'); @endphp
                                <li class="rounded-xl border p-2 {{ $tone }}">
                                    <div class="flex items-center justify-between">
                                        <label for="st-{{ $variant->id }}" class="text-sm font-bold text-ink">{{ $variant->size === 'FREE' ? 'Free size' : $variant->size }}</label>
                                        <span class="text-[10px] font-bold uppercase {{ $variant->stock < 1 ? 'text-[#b91c1c]' : ($variant->stock <= $low ? 'text-[#c2410c]' : 'text-[#15803d]') }}">{{ $variant->stock < 1 ? 'Sold out' : ($variant->stock <= $low ? 'Low' : 'In stock') }}</span>
                                    </div>
                                    <div class="mt-1.5 flex items-center gap-1">
                                        <button type="button" class="grid size-8 shrink-0 place-items-center rounded-lg bg-white text-ink ring-1 ring-line hover:bg-brand-50 hover:text-brand-700" data-target="st-{{ $variant->id }}" data-step="-1" @click="step" aria-label="One less of size {{ $variant->size }}"><x-icon name="minus" class="size-4" /></button>
                                        <input id="st-{{ $variant->id }}" type="number" name="stock[{{ $variant->id }}]" value="{{ old('stock.'.$variant->id, $variant->stock) }}" data-was="{{ $variant->stock }}" min="0" max="100000" inputmode="numeric" @input="mark" class="admin-input h-8 min-w-0 px-1 text-center text-sm font-bold tabular-nums">
                                        <input type="hidden" name="stock_was[{{ $variant->id }}]" value="{{ $variant->stock }}">
                                        <button type="button" class="grid size-8 shrink-0 place-items-center rounded-lg bg-white text-ink ring-1 ring-line hover:bg-brand-50 hover:text-brand-700" data-target="st-{{ $variant->id }}" data-step="1" @click="step" aria-label="One more of size {{ $variant->size }}"><x-icon name="plus" class="size-4" /></button>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>

            <div class="mt-4">{{ $products->links('admin.partials.pagination') }}</div>

            {{-- Save bar --}}
            <div class="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-white/95 px-4 py-3 shadow-lift backdrop-blur lg:left-64">
                <div class="mx-auto flex max-w-[1400px] flex-wrap items-center gap-3 sm:px-2 lg:px-4">
                    <p class="text-sm font-semibold text-ink" aria-live="polite"><span x-text="changedText">No changes yet</span></p>
                    <label class="sr-only" for="st-reason">Reason</label>
                    <select id="st-reason" name="reason" class="admin-input ml-auto h-10 w-auto">
                        @foreach ($reasons as $k => $l)<option value="{{ $k }}" @selected(old('reason') === $k)>{{ $l }}</option>@endforeach
                    </select>
                    <label class="sr-only" for="st-note">Note</label>
                    <input id="st-note" name="note" value="{{ old('note') }}" maxlength="200" placeholder="Note (optional), e.g. bill no." class="admin-input h-10 w-full sm:w-56">
                    <button type="submit" class="btn h-10 min-h-10 gap-2 rounded-full bg-gradient-to-r from-brand-700 via-brand-500 to-coral px-6 text-sm font-semibold text-white shadow-card hover:brightness-110"><x-icon name="check" class="size-4" /> Save stock</button>
                </div>
            </div>
        </form>
    @endif

    @if ($recent->isNotEmpty())
        <section class="admin-card mt-2 overflow-hidden" aria-labelledby="h-recent">
            <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#eef1fa,transparent)]">
                <h2 id="h-recent" class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 place-items-center rounded-lg bg-gradient-to-br from-[#102070] to-[#3050b0] text-white shadow-card"><x-icon name="clock" class="size-4" /></span>Latest stock changes</h2>
                <a href="{{ route('admin.stock.history') }}" class="text-sm font-semibold text-brand-700 hover:underline">See all</a>
            </div>
            @include('admin.stock.partials.movements', ['movements' => $recent])
        </section>
    @endif
</x-layouts.admin>

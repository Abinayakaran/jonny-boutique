{{-- Results area shared by category and search pages: toolbar, mobile filter drawer, grid, pagination. --}}
@php
    $f = $query->filters;
    // Applied filters as removable chips: each link drops one value and keeps the rest.
    $without = function (string $key, ?string $value = null) use ($action) {
        $q = request()->query();
        unset($q['page']);
        if ($value === null) {
            unset($q[$key]);
        } else {
            $q[$key] = array_values(array_diff((array) ($q[$key] ?? []), [$value]));
            if (! $q[$key]) {
                unset($q[$key]);
            }
        }

        return $action.($q ? '?'.http_build_query($q) : '');
    };
    $applied = collect();
    if ($f['min'] || $f['max']) {
        $label = $f['min'] && $f['max'] ? '₹'.number_format((float) $f['min']).' – ₹'.number_format((float) $f['max']) : ($f['max'] ? 'Under ₹'.number_format((float) $f['max']) : '₹'.number_format((float) $f['min']).' & above');
        $q = request()->query();
        unset($q['min'], $q['max'], $q['page']);
        $applied->push([$label, $action.($q ? '?'.http_build_query($q) : '')]);
    }
    foreach ($f['size'] as $v) { $applied->push(['Size '.$v, $without('size', $v)]); }
    foreach ($f['colour'] as $v) { $applied->push([$v, $without('colour', $v)]); }
    if ($f['rating']) { $applied->push([\App\Services\Catalog\ProductQuery::RATINGS[$f['rating']], $without('rating')]); }
    foreach ($f['marketplace'] as $v) { $applied->push([\App\Enums\Marketplace::tryFrom($v)?->label() ?? $v, $without('marketplace', $v)]); }
    if ($f['in_stock']) { $applied->push(['In stock', $without('in_stock')]); }
    $clearUrl = $action.($f['q'] ? '?q='.urlencode($f['q']) : '');
@endphp
<div class="grid gap-6 lg:grid-cols-[260px_1fr] lg:gap-8">
    <aside class="hidden lg:block" aria-label="Filters">
        <div class="sticky top-28 max-h-[calc(100vh-8rem)] overflow-y-auto rounded-2xl border border-line/70 bg-white shadow-card">
            <div class="flex items-center justify-between gap-2 border-b border-line/70 bg-[linear-gradient(120deg,#eef1f7,#eef1f7)] px-5 py-4">
                <p class="flex items-center gap-2 text-[15px] font-bold uppercase tracking-[0.08em] text-ink"><x-icon name="filter" class="size-5 text-brand-700" /> Filters</p>
                @if ($applied->isNotEmpty())<a href="{{ $clearUrl }}" class="text-[12.5px] font-semibold text-brand-700 hover:underline">Clear all ({{ $applied->count() }})</a>@endif
            </div>
            <div class="p-5">
            @include('partials.filters', ['action' => $action, 'suffix' => 'd'])
            </div>
        </div>
    </aside>

    <div>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line/70 bg-white p-3 shadow-card sm:py-2.5 sm:pl-5 sm:pr-2.5">
            <p class="text-sm text-muted" aria-live="polite">
                @if ($products->total())
                    Showing <strong class="text-ink">{{ number_format($products->firstItem()) }}–{{ number_format($products->lastItem()) }}</strong> of <strong class="text-ink">{{ number_format($products->total()) }}</strong> styles
                @else
                    No results
                @endif
            </p>

            <div class="flex items-center gap-2">
                {{-- Mobile filters drawer --}}
                <div x-data="toggle" data-lock="true" class="lg:hidden">
                    <button type="button" class="chip gap-1.5" @click="toggle" :aria-expanded="open"><x-icon name="filter" class="size-4" /> Filters
                        @if ($query->hasFilters()) <span class="size-2 rounded-full bg-accent"></span> @endif
                    </button>
                    <div x-show="open" x-cloak class="fixed inset-0 z-50" role="dialog" aria-modal="true" aria-label="Filters" @keydown.escape.window="close">
                        <div class="absolute inset-0 bg-black/50" @click="close" x-transition.opacity x-show="open"></div>
                        <div class="absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-[1.75rem] bg-white p-5 pb-8"
                             x-show="open" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0">
                            <div class="mb-4 flex items-center justify-between">
                                <p class="text-lg font-bold">Filters</p>
                                <button type="button" class="grid size-10 place-items-center rounded-full hover:bg-brand-50" @click="close" aria-label="Close filters"><x-icon name="close" /></button>
                            </div>
                            @include('partials.filters', ['action' => $action, 'suffix' => 'm'])
                        </div>
                    </div>
                </div>

                <form method="get" action="{{ $action }}" x-data="autoSubmit" class="flex items-center gap-2">
                    @foreach (['q' => $f['q'], 'min' => $f['min'], 'max' => $f['max']] as $name => $value)
                        @if ($value !== null && $value !== '')
                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    @foreach (['size', 'colour', 'marketplace'] as $name)
                        @foreach ($f[$name] as $value)
                            <input type="hidden" name="{{ $name }}[]" value="{{ $value }}">
                        @endforeach
                    @endforeach
                    @if ($f['in_stock']) <input type="hidden" name="in_stock" value="1"> @endif

                    <label for="sort-{{ $sortId = uniqid() }}" class="hidden text-sm text-muted sm:inline">Sort by</label>
                    <select id="sort-{{ $sortId }}" name="sort" @change="submit"
                            class="h-10 rounded-xl border border-line bg-cream pl-4 pr-8 text-sm font-semibold text-ink focus:border-brand-500 focus:outline-none">
                        @foreach (\App\Services\Catalog\ProductQuery::SORTS as $value => $label)
                            <option value="{{ $value }}" @selected($f['sort'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <noscript><button class="btn-ghost min-h-10">Sort</button></noscript>
                </form>
            </div>
        </div>

        @if ($applied->isNotEmpty())
            <ul class="mb-6 flex flex-wrap items-center gap-2" aria-label="Applied filters">
                @foreach ($applied as [$label, $url])
                    <li><a href="{{ $url }}" class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 py-1.5 pl-3.5 pr-2 text-[13px] font-medium text-brand-800 ring-1 ring-brand-100 transition hover:bg-brand-100" aria-label="Remove filter {{ $label }}">{{ $label }} <x-icon name="close" class="size-3.5" /></a></li>
                @endforeach
                <li><a href="{{ $clearUrl }}" class="px-2 text-[13px] font-semibold text-brand-700 hover:underline">Clear all</a></li>
            </ul>
        @else
            <div class="mb-6"></div>
        @endif

        @if ($products->isEmpty())
            <div class="rounded-2xl bg-blushbg p-10 text-center">
                <p class="text-lg font-semibold">No products match these filters.</p>
                <p class="mt-1 text-muted">Try removing a filter or searching for something else.</p>
                <a href="{{ $action }}" class="btn-primary mt-5">Clear filters</a>
            </div>
        @else
            <ul class="grid grid-cols-2 gap-3 sm:gap-5 md:grid-cols-3 xl:grid-cols-4" role="list">
                @foreach ($products as $product)
                    <li><x-product-card :product="$product" :priority="$loop->index < 2" class="h-full" /></li>
                @endforeach
            </ul>
            {{ $products->onEachSide(1)->links() }}
        @endif
    </div>
</div>

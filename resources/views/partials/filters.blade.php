{{-- Filter form shared by category and search pages. Plain GET form: works without JavaScript.
     Each group folds open and shut with <details>, like the big marketplace apps. --}}
@php
    $f = $query->filters;
    $marketplaces = \App\Enums\Marketplace::cases();
    $sfx = $suffix ?? 'd';
    $dots = ['amazon' => 'bg-amazon-dark', 'flipkart' => 'bg-flipkart', 'meesho' => 'bg-meesho'];
    $group = 'group/f border-b border-line/70 py-4 first:pt-0 last:border-b-0';
    $summary = 'flex cursor-pointer list-none items-center justify-between gap-2 text-[14px] font-semibold text-ink [&::-webkit-details-marker]:hidden';
    $pick = 'whitespace-nowrap rounded-xl border px-2 py-2 text-center text-[12.5px] font-semibold transition';
    $pickOn = 'border-brand-700 bg-brand-700 text-white';
    $pickOff = 'border-line bg-white text-ink hover:border-brand-500 hover:text-brand-700';
@endphp
<form method="get" action="{{ $action }}" id="filters-{{ $sfx }}" x-data="autoSubmit">
    @if ($f['q'])
        <input type="hidden" name="q" value="{{ $f['q'] }}">
    @endif
    @if ($f['sort'] !== 'relevance')
        <input type="hidden" name="sort" value="{{ $f['sort'] }}">
    @endif

    {{-- Price: quick budget picks plus a custom range --}}
    <details class="{{ $group }}" open>
        <summary class="{{ $summary }}">Price <x-icon name="chevron-down" class="size-4 text-muted transition group-open/f:rotate-180" /></summary>
        <div class="mt-3 grid grid-cols-2 gap-2">
            @foreach ([599, 999, 1499] as $max)
                @php $on = (string) $f['max'] === (string) $max && ! $f['min']; @endphp
                <a href="{{ request()->fullUrlWithQuery(['min' => null, 'max' => $on ? null : $max, 'page' => null]) }}" class="{{ $pick }} {{ $on ? $pickOn : $pickOff }}" @if ($on) aria-current="true" @endif>Under ₹{{ number_format($max) }}</a>
            @endforeach
            @php $on = (string) $f['min'] === '1500' && ! $f['max']; @endphp
            <a href="{{ request()->fullUrlWithQuery(['min' => $on ? null : 1500, 'max' => null, 'page' => null]) }}" class="{{ $pick }} {{ $on ? $pickOn : $pickOff }}" @if ($on) aria-current="true" @endif>₹1,500+</a>
        </div>
        <p class="mt-4 text-[12px] font-medium text-muted">Or set your own range</p>
        <div class="mt-2 flex items-center gap-2">
            <label class="sr-only" for="f-min-{{ $sfx }}">Minimum price</label>
            <input id="f-min-{{ $sfx }}" type="number" name="min" min="0" step="50" inputmode="numeric" placeholder="₹{{ $facets['price']['min'] }}" value="{{ $f['min'] }}"
                   class="h-10 w-full min-w-0 rounded-xl border border-line bg-white px-3 text-sm [appearance:textfield] focus:border-brand-500 focus:outline-none [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
            <span class="text-sm text-muted">to</span>
            <label class="sr-only" for="f-max-{{ $sfx }}">Maximum price</label>
            <input id="f-max-{{ $sfx }}" type="number" name="max" min="0" step="50" inputmode="numeric" placeholder="₹{{ $facets['price']['max'] }}" value="{{ $f['max'] }}"
                   class="h-10 w-full min-w-0 rounded-xl border border-line bg-white px-3 text-sm [appearance:textfield] focus:border-brand-500 focus:outline-none [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
            <button type="submit" class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-700 text-white transition hover:bg-brand-800" aria-label="Apply price filter"><x-icon name="arrow-right" class="size-4" /></button>
        </div>
    </details>

    @if ($facets['sizes']->isNotEmpty())
        <details class="{{ $group }}" open>
            <summary class="{{ $summary }}">
                <span>Size @if ($f['size'])<span class="ml-1 rounded-full bg-brand-700 px-1.5 text-[11px] text-white">{{ count($f['size']) }}</span>@endif</span>
                <x-icon name="chevron-down" class="size-4 text-muted transition group-open/f:rotate-180" />
            </summary>
            <div class="mt-3 grid grid-cols-4 gap-2">
                @foreach ($facets['sizes'] as $size)
                    <label class="cursor-pointer">
                        <input type="checkbox" name="size[]" value="{{ $size }}" class="peer sr-only" @change="submit" @checked(in_array($size, $f['size'], true))>
                        <span class="flex h-10 items-center justify-center rounded-xl border border-line bg-white text-[13px] font-semibold text-ink transition hover:border-brand-500 peer-checked:border-brand-700 peer-checked:bg-brand-700 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">{{ $size === 'FREE' ? 'Free' : $size }}</span>
                    </label>
                @endforeach
            </div>
        </details>
    @endif

    {{-- Customer rating --}}
    <details class="{{ $group }}" open>
        <summary class="{{ $summary }}">
            <span>Customer rating @if ($f['rating'])<span class="ml-1 rounded-full bg-brand-700 px-1.5 text-[11px] text-white">1</span>@endif</span>
            <x-icon name="chevron-down" class="size-4 text-muted transition group-open/f:rotate-180" />
        </summary>
        <div class="mt-3 space-y-2">
            @foreach (\App\Services\Catalog\ProductQuery::RATINGS as $stars => $label)
                @php $count = $facets['ratings'][$stars] ?? 0; @endphp
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-line bg-white px-3 py-2.5 text-sm transition hover:border-brand-500 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50 {{ $count || $f['rating'] === $stars ? '' : 'opacity-60' }}">
                    <input type="radio" name="rating" value="{{ $stars }}" @change="submit" @checked($f['rating'] === $stars) class="size-4 border-line accent-brand-700">
                    <x-stars :rating="$stars" size="size-3.5" />
                    <span class="font-medium text-ink">{{ $label }}</span>
                    <span class="ml-auto text-xs text-muted">{{ $count }}</span>
                </label>
            @endforeach
            @if ($f['rating'])
                <a href="{{ request()->fullUrlWithQuery(['rating' => null, 'page' => null]) }}" class="inline-block text-[12.5px] font-semibold text-brand-700 hover:underline">Any rating</a>
            @endif
        </div>
    </details>

    <details class="{{ $group }}" open>
        <summary class="{{ $summary }}">Available on <x-icon name="chevron-down" class="size-4 text-muted transition group-open/f:rotate-180" /></summary>
        <div class="mt-3 space-y-2">
            @foreach ($marketplaces as $m)
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-line bg-white px-3 py-2.5 text-sm transition hover:border-brand-500 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50">
                    <input type="checkbox" name="marketplace[]" value="{{ $m->value }}" @change="submit" @checked(in_array($m->value, $f['marketplace'], true)) class="size-4 rounded border-line accent-brand-700">
                    <span class="size-2.5 rounded-full {{ $dots[$m->value] ?? 'bg-muted' }}"></span>
                    <span class="font-medium text-ink">{{ $m->label() }}</span>
                </label>
            @endforeach
        </div>
    </details>

    <div class="{{ $group }}">
        <label class="flex cursor-pointer items-center justify-between gap-3 text-[14px] font-semibold text-ink">
            In stock only
            <input type="checkbox" name="in_stock" value="1" @change="submit" @checked($f['in_stock']) class="peer sr-only">
            <span class="relative h-6 w-11 shrink-0 rounded-full bg-line transition after:absolute after:left-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-brand-700 peer-checked:after:translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500" aria-hidden="true"></span>
        </label>
    </div>

    <noscript><button type="submit" class="btn-primary mt-4 w-full">Apply filters</button></noscript>

    @if ($query->hasFilters())
        <a href="{{ $action }}{{ $f['q'] ? '?q='.urlencode($f['q']) : '' }}" class="btn-ghost mt-4 min-h-10 w-full text-sm">Clear all filters</a>
    @endif
</form>

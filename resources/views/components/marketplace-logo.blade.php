{{-- A marketplace's own logo (files in public/images/marketplaces). Trademarks of their owners, shown only to name the store. --}}
@props(['marketplace'])
@php
    $m = $marketplace instanceof \App\Enums\Marketplace ? $marketplace : \App\Enums\Marketplace::from($marketplace);
    [$file, $w, $h] = [
        'amazon' => ['amazon.svg', 603, 182],
        'flipkart' => ['flipkart.svg', 197, 70],
        'meesho' => ['meesho.webp', 281, 96],
    ][$m->value];
@endphp
<img src="{{ asset('images/marketplaces/'.$file) }}" alt="{{ $m->label() }}" width="{{ $w }}" height="{{ $h }}" loading="lazy" decoding="async"
     {{ $attributes->merge(['class' => 'w-auto'.($m->value === 'meesho' ? ' rounded-md' : '')]) }}>

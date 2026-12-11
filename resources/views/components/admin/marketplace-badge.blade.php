@props(['marketplace'])
@php $m = $marketplace instanceof \App\Enums\Marketplace ? $marketplace : \App\Enums\Marketplace::from($marketplace); @endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 text-sm font-semibold']) }}>
    <span @class(['size-2.5 rounded-full', 'bg-amazon-dark' => $m->value === 'amazon', 'bg-flipkart' => $m->value === 'flipkart', 'bg-meesho' => $m->value === 'meesho'])></span>{{ $m->label() }}
</span>

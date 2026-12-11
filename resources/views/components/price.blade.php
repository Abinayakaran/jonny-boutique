@props(['amount', 'class' => ''])
@php
    $value = (float) $amount;
    $whole = number_format(floor($value));
    $paise = sprintf('%02d', round(($value - floor($value)) * 100));
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-start leading-none '.$class]) }}><span class="mt-[0.15em] text-[0.55em]">₹</span><span>{{ $whole }}</span>@if ($paise !== '00')<span class="mt-[0.15em] text-[0.55em]">{{ $paise }}</span>@endif</span>

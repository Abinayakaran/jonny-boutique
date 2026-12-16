@props(['rating' => null, 'count' => null, 'size' => 'size-4'])
{{-- Read-only star rating: five stars filled to the rating (e.g. 4.3 → four and a third). --}}
@php
    $value = max(0, min(5, (float) $rating));
    $label = number_format($value, 1).' out of 5 stars'.($count ? ', '.number_format((int) $count).' '.\Illuminate\Support\Str::plural('rating', (int) $count) : '');
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5']) }} role="img" aria-label="{{ $label }}">
    <span class="relative inline-flex" aria-hidden="true">
        <span class="flex text-line">
            @for ($i = 0; $i < 5; $i++)<svg viewBox="0 0 20 20" class="{{ $size }} shrink-0" fill="currentColor"><path d="M10 1.8l2.5 5.2 5.7.8-4.1 4 1 5.6L10 14.7l-5.1 2.7 1-5.6-4.1-4 5.7-.8z"/></svg>@endfor
        </span>
        <span class="absolute inset-y-0 left-0 flex overflow-hidden text-gold" style="width: {{ round($value / 5 * 100, 1) }}%">
            @for ($i = 0; $i < 5; $i++)<svg viewBox="0 0 20 20" class="{{ $size }} shrink-0" fill="currentColor"><path d="M10 1.8l2.5 5.2 5.7.8-4.1 4 1 5.6L10 14.7l-5.1 2.7 1-5.6-4.1-4 5.7-.8z"/></svg>@endfor
        </span>
    </span>
    {{ $slot }}
</span>

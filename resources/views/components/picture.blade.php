{{-- Responsive WebP image with explicit dimensions (prevents layout shift / CLS). --}}
@props(['image', 'sizes' => '100vw', 'width' => 600, 'priority' => false, 'alt' => null])
@if ($image)
    <img src="{{ $image->urlFor($width) }}"
         srcset="{{ $image->srcset() }}"
         sizes="{{ $sizes }}"
         width="{{ $width }}" height="{{ $image->heightFor($width) }}"
         alt="{{ $alt ?? $image->alt }}"
         @if ($priority) fetchpriority="high" loading="eager" @else loading="lazy" @endif
         decoding="async"
         {{ $attributes }}>
@else
    <div {{ $attributes->merge(['class' => 'grid place-items-center bg-sand-dark text-muted']) }} role="img" aria-label="{{ $alt ?? 'Image coming soon' }}">
        <x-icon name="tag" class="size-8 opacity-40" />
    </div>
@endif

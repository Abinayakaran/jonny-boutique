@props(['crumbs'])
<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'text-sm text-muted']) }}>
    <ol class="flex flex-wrap items-center gap-1">
        @foreach ($crumbs as $crumb)
            <li class="flex items-center gap-1">
                @if (! $loop->last)
                    <a href="{{ $crumb['url'] }}" class="hover:text-brand-700 hover:underline">{{ $crumb['name'] }}</a>
                    <x-icon name="chevron-right" class="size-3.5" />
                @else
                    <span aria-current="page" class="font-medium text-ink">{{ $crumb['name'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>

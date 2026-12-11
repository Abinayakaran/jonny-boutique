@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="mt-8 flex flex-wrap items-center justify-center gap-1.5">
        @if ($paginator->onFirstPage())
            <span class="chip cursor-not-allowed opacity-50" aria-disabled="true"><x-icon name="chevron-left" class="size-4" /> Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="chip"><x-icon name="chevron-left" class="size-4" /> Previous</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-2 text-muted">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page" class="chip chip-active min-w-9 justify-center">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="chip min-w-9 justify-center" aria-label="Page {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="chip">Next <x-icon name="chevron-right" class="size-4" /></a>
        @else
            <span class="chip cursor-not-allowed opacity-50" aria-disabled="true">Next <x-icon name="chevron-right" class="size-4" /></span>
        @endif
    </nav>
@endif

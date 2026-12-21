@php
    $tabs = [
        '' => ['All reviews', $counts['all'], 'sparkle', 'from-brand-700 to-[#e0a020]', 'ring-brand-700'],
        'low' => ['1–2 stars', $counts['low'], 'alert', 'from-[#f08a3c] to-[#f0c040]', 'ring-[#f08a3c]'],
        'hidden' => ['Hidden', $counts['hidden'], 'eye', 'from-[#475569] to-[#94a3b8]', 'ring-[#475569]'],
    ];
@endphp
<x-layouts.admin title="Reviews" heading="Reviews" subheading="Reviews from shoppers who bought on your website. They go live straight away; hide any that break your rules, or delete them. Product ratings update automatically.">
    <nav class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-3" aria-label="Review filter">
        @foreach ($tabs as $key => [$label, $count, $icon, $grad, $ring])
            @php $on = (string) $filter === (string) $key; @endphp
            <a href="{{ route('admin.reviews.index', array_filter(['show' => $key ?: null, 'product' => $product?->id, 'q' => $search ?: null])) }}" @if ($on) aria-current="page" @endif
               class="flex items-center gap-3 rounded-2xl bg-white p-4 shadow-card transition hover:-translate-y-0.5 {{ $on ? 'ring-2 '.$ring : 'ring-1 ring-line/70' }}">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-gradient-to-br {{ $grad }} text-white shadow-card"><x-icon :name="$icon" class="size-5" /></span>
                <span class="min-w-0"><span class="block text-[1.45rem] font-bold leading-none tabular-nums text-ink">{{ (int) $count }}</span><span class="mt-1 block truncate text-[13px] font-medium {{ $on ? 'text-ink' : 'text-muted' }}">{{ $label }}</span></span>
            </a>
        @endforeach
    </nav>

    <form method="GET" class="mb-5 flex flex-wrap items-center gap-2 rounded-2xl bg-[linear-gradient(120deg,#f3f5fb,#fff4ea_50%,#eef1fa)] p-3 ring-1 ring-brand-100" role="search">
        @if ($filter)<input type="hidden" name="show" value="{{ $filter }}">@endif
        @if ($product)<input type="hidden" name="product" value="{{ $product->id }}">@endif
        <label class="sr-only" for="r-q">Search reviews</label>
        <div class="relative max-w-sm flex-1">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-brand-700" />
            <input id="r-q" type="search" name="q" value="{{ $search }}" placeholder="Words in the review, or the shopper's name…" class="admin-input bg-white pl-10">
        </div>
        <button class="btn-primary h-10 min-h-10 px-5 text-sm">Search</button>
        @if ($product)
            <span class="ml-auto inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-ink ring-1 ring-line">
                Product: {{ $product->name }}
                <a href="{{ route('admin.reviews.index', array_filter(['show' => $filter, 'q' => $search ?: null])) }}" class="text-muted hover:text-deal" aria-label="Show reviews of all products"><x-icon name="close" class="size-3.5" /></a>
            </span>
        @endif
    </form>

    @if ($reviews->isEmpty())
        <section class="admin-card"><x-admin.empty icon="sparkle" title="No reviews here yet" text="When a shopper who bought a product reviews it on the product page, the review appears here." /></section>
    @else
        <section class="admin-card overflow-hidden">
            <ul class="divide-y divide-line" role="list">
                @foreach ($reviews as $review)
                    <li class="flex flex-col gap-4 p-5 sm:flex-row sm:items-start {{ $review->is_hidden ? 'bg-sand' : '' }}">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <x-stars :rating="$review->rating" size="size-4" />
                                @if ($review->title)<span class="font-semibold text-ink">{{ $review->title }}</span>@endif
                                @if ($review->is_sample)<span class="rounded-full bg-[#fef3c7] px-2 py-0.5 text-[11px] font-semibold text-[#92400e]">Sample</span>@endif
                                @if ($review->is_hidden)<span class="rounded-full bg-[#e2e8f0] px-2 py-0.5 text-[11px] font-semibold text-[#475569]">Hidden</span>@endif
                            </div>
                            <p class="mt-1.5 whitespace-pre-line text-sm leading-6 text-ink">{{ $review->body }}</p>
                            <p class="mt-2 text-xs text-muted">
                                <strong class="text-ink">{{ $review->author_name }}</strong>
                                @if ($review->size) · size {{ $review->size }}@endif
                                · on
                                @if ($review->product && ! $review->product->trashed())
                                    <a href="{{ $review->product->url() }}#reviews" target="_blank" rel="noopener" class="font-semibold text-brand-700 hover:underline">{{ $review->product->name }}</a>
                                @else
                                    {{ $review->product?->name ?? 'a deleted product' }}
                                @endif
                                @if ($review->order) · order <a href="{{ route('admin.orders.show', $review->order) }}" class="font-semibold text-brand-700 hover:underline">{{ $review->order->number }}</a>@endif
                                · <span title="{{ $review->created_at->timezone('Asia/Kolkata')->format('j M Y, g:i a') }}">{{ $review->created_at->diffForHumans() }}</span>
                            </p>
                        </div>
                        <div class="flex shrink-0 gap-2">
                            <form method="POST" action="{{ route('admin.reviews.update', $review) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="hidden" value="{{ $review->is_hidden ? 0 : 1 }}">
                                <button class="btn-sm inline-flex py-1.5 items-center gap-1.5 rounded-full border border-line bg-white font-semibold text-ink transition hover:border-brand-500"><x-icon name="eye" class="size-3.5" /> {{ $review->is_hidden ? 'Show' : 'Hide' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" x-data="confirmSubmit" data-message="Delete this review by {{ $review->author_name }}? This can't be undone." @submit="check">
                                @csrf @method('DELETE')
                                <button class="btn-sm inline-flex py-1.5 items-center gap-1.5 rounded-full border border-red-200 bg-white font-semibold text-deal transition hover:bg-red-50"><x-icon name="trash" class="size-3.5" /> Delete</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
        <div class="mt-4">{{ $reviews->links('admin.partials.pagination') }}</div>
    @endif
</x-layouts.admin>

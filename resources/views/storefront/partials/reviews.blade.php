{{-- Customer reviews: summary, the reviews themselves, and the form for shoppers who bought the product. --}}
@php
    /** @var array $reviews */
    $input = 'mt-1.5 w-full rounded-xl border border-line bg-white px-4 text-[15px] text-ink placeholder:text-muted/70 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/30 aria-[invalid=true]:border-deal';
    $errs = $errors->getBag('review');
    $mine = $reviews['mine'];
    $openForm = $errs->any() || ($reviews['canWrite'] && ! $mine);
    $star = '<svg viewBox="0 0 20 20" class="size-8" fill="currentColor" aria-hidden="true"><path d="M10 1.8l2.5 5.2 5.7.8-4.1 4 1 5.6L10 14.7l-5.1 2.7 1-5.6-4.1-4 5.7-.8z"/></svg>';
@endphp
<section id="reviews" class="mt-14 scroll-mt-32 border-t border-line pt-10" aria-labelledby="reviews-heading">
    <h2 id="reviews-heading" class="font-display text-[1.75rem] font-semibold text-ink">Customer reviews</h2>

    @if (session('review_status'))
        <p class="mt-4 rounded-xl bg-[#eef1fa] px-4 py-3 text-sm font-semibold text-brand-900" role="status">{{ session('review_status') }}</p>
    @endif

    <div class="mt-6 grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] lg:gap-12">
        {{-- Summary and "write a review" --}}
        <div class="lg:sticky lg:top-32 lg:self-start">
            @if ($reviews['total'])
                <div class="flex items-center gap-4">
                    <p class="font-display text-[3rem] font-semibold leading-none text-ink">{{ number_format($reviews['average'], 1) }}</p>
                    <div>
                        <x-stars :rating="$reviews['average']" :count="$reviews['total']" size="size-5" />
                        <p class="mt-1 text-sm text-muted">Based on {{ number_format($reviews['total']) }} {{ \Illuminate\Support\Str::plural('review', $reviews['total']) }}</p>
                    </div>
                </div>
                <ul class="mt-5 space-y-2" aria-label="Rating breakdown">
                    @foreach ($reviews['breakdown'] as $stars => $n)
                        @php $pct = $reviews['total'] ? round($n / $reviews['total'] * 100) : 0; @endphp
                        <li class="flex items-center gap-3 text-sm">
                            <span class="w-12 shrink-0 font-medium text-ink">{{ $stars }} star</span>
                            <span class="h-2.5 flex-1 overflow-hidden rounded-full bg-sand-dark" aria-hidden="true"><span class="block h-full rounded-full bg-gold" style="width: {{ $pct }}%"></span></span>
                            <span class="w-10 shrink-0 text-right tabular-nums text-muted">{{ $pct }}%</span>
                            <span class="sr-only">{{ $n }} {{ \Illuminate\Support\Str::plural('review', $n) }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-[15px] text-muted">No reviews yet.@if ($reviews['canWrite']) Be the first to share what you think.@endif</p>
            @endif

            <div class="mt-6 rounded-xl border border-line bg-cream p-5">
                @guest('customer')
                    <p class="text-sm text-ink"><strong>Bought this from us?</strong> <a href="{{ route('account.login') }}" class="font-semibold text-brand-800 underline decoration-[#e0a93b] underline-offset-2">Log in</a> to write a review.</p>
                @else
                    @if ($mine)
                        <p class="text-sm text-ink">Thanks for reviewing this product. You can edit or delete your review any time.</p>
                    @elseif ($reviews['canWrite'])
                        <p class="text-sm text-ink"><strong>You bought this.</strong> Tell other shoppers how it fits and feels.</p>
                    @else
                        <p class="text-sm text-muted">Only shoppers who bought this product on our website can review it.</p>
                    @endif
                @endguest
            </div>
        </div>

        <div class="min-w-0">
            {{-- Write or edit a review --}}
            @if ($reviews['canWrite'])
                <details class="group mb-8 rounded-2xl border border-line bg-white shadow-card" @if ($openForm) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 font-semibold text-ink [&::-webkit-details-marker]:hidden">
                        <span class="flex items-center gap-2"><x-icon name="edit" class="size-5 text-brand-700" /> {{ $mine ? 'Edit your review' : 'Write a review' }}</span>
                        <x-icon name="chevron-down" class="size-5 text-muted transition group-open:rotate-180" />
                    </summary>
                    <form method="POST" action="{{ route('reviews.store', $product->slug) }}" class="space-y-5 border-t border-line px-5 pb-5 pt-4" novalidate>
                        @csrf
                        @php $current = (int) old('rating', $mine?->rating); @endphp
                        <fieldset>
                            <legend class="text-sm font-semibold">Your rating</legend>
                            {{-- Reversed so CSS alone can light up every star up to the chosen one. --}}
                            <div class="mt-1 flex flex-row-reverse justify-end gap-0.5">
                                @for ($s = 5; $s >= 1; $s--)
                                    <input type="radio" id="rv-star-{{ $s }}" name="rating" value="{{ $s }}" class="peer sr-only" @checked($current === $s) required>
                                    <label for="rv-star-{{ $s }}" class="cursor-pointer rounded-md p-0.5 text-line transition hover:text-gold peer-checked:text-gold peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 [&:hover~label]:text-gold" title="{{ $s }} {{ \Illuminate\Support\Str::plural('star', $s) }}">
                                        {!! $star !!}<span class="sr-only">{{ $s }} {{ \Illuminate\Support\Str::plural('star', $s) }}</span>
                                    </label>
                                @endfor
                            </div>
                            @if ($errs->has('rating'))<p class="mt-1 text-sm font-semibold text-deal" role="alert">{{ $errs->first('rating') }}</p>@endif
                        </fieldset>
                        <div>
                            <label for="rv-title" class="text-sm font-semibold">Headline <span class="font-normal text-muted">(optional)</span></label>
                            <input id="rv-title" name="title" value="{{ old('title', $mine?->title) }}" maxlength="120" placeholder="e.g. Lovely fabric, true to size" class="{{ $input }} h-12" @if ($errs->has('title')) aria-invalid="true" @endif>
                            @if ($errs->has('title'))<p class="mt-1 text-sm font-semibold text-deal" role="alert">{{ $errs->first('title') }}</p>@endif
                        </div>
                        <div>
                            <label for="rv-body" class="text-sm font-semibold">Your review</label>
                            <textarea id="rv-body" name="body" rows="5" required minlength="10" maxlength="2000" placeholder="How was the fit, fabric and colour?" class="{{ $input }} py-3" @if ($errs->has('body')) aria-invalid="true" @endif>{{ old('body', $mine?->body) }}</textarea>
                            @if ($errs->has('body'))<p class="mt-1 text-sm font-semibold text-deal" role="alert">{{ $errs->first('body') }}</p>@endif
                            @if ($errs->has('review'))<p class="mt-1 text-sm font-semibold text-deal" role="alert">{{ $errs->first('review') }}</p>@endif
                        </div>
                        <p class="text-xs text-muted">Your review is shown with your first name and last initial ({{ \App\Models\ProductReview::displayName(auth('customer')->user()->name) }}).</p>
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="submit" class="btn-primary min-h-12">{{ $mine ? 'Update review' : 'Post review' }}</button>
                        </div>
                    </form>
                    @if ($mine)
                        <form method="POST" action="{{ route('reviews.destroy', $product->slug) }}" class="px-5 pb-5">
                            @csrf @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-1.5 text-sm font-semibold text-deal hover:underline"><x-icon name="trash" class="size-4" /> Delete my review</button>
                        </form>
                    @endif
                </details>
            @elseif ($errs->has('review'))
                <p class="mb-6 rounded-xl bg-[#fee2e2] px-4 py-3 text-sm font-semibold text-[#b91c1c]" role="alert">{{ $errs->first('review') }}</p>
            @endif

            {{-- The reviews --}}
            @if ($reviews['list']->isEmpty())
                <div class="rounded-2xl border border-dashed border-line px-6 py-10 text-center">
                    <x-icon name="sparkle" class="mx-auto size-7 text-gold" />
                    <p class="mt-2 text-[15px] text-muted">Reviews from shoppers who bought this will appear here.</p>
                </div>
            @else
                <ul class="divide-y divide-line" role="list">
                    @foreach ($reviews['list'] as $review)
                        <li class="py-6 first:pt-0">
                            <article aria-label="Review by {{ $review->author_name }}">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <x-stars :rating="$review->rating" size="size-4" />
                                    @if ($review->title)<h3 class="font-semibold text-ink">{{ $review->title }}</h3>@endif
                                </div>
                                <p class="mt-2 whitespace-pre-line text-[15px] leading-7 text-ink">{{ $review->body }}</p>
                                <p class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-[13px] text-muted">
                                    <span class="font-semibold text-ink">{{ $review->author_name }}</span>
                                    @if ($review->is_sample)
                                        <span class="inline-flex items-center rounded-full bg-[#f1f5f9] px-2 py-0.5 text-[11.5px] font-semibold text-[#475569]">Sample review</span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-[#dcfce7] px-2 py-0.5 text-[11.5px] font-semibold text-[#15803d]"><x-icon name="check" class="size-3" /> Verified buyer</span>
                                    @endif
                                    @if ($review->size)<span>· Size {{ $review->size }}</span>@endif
                                    <span>· <time datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->timezone('Asia/Kolkata')->format('j M Y') }}</time></span>
                                </p>
                            </article>
                        </li>
                    @endforeach
                </ul>
                {{ $reviews['list']->onEachSide(1)->links() }}
            @endif
        </div>
    </div>
</section>

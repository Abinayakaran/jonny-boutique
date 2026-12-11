<x-layouts.storefront :seo="$seo">
    @php /** @var \Illuminate\Support\Collection<int,\App\Services\Shop\CartLine> $lines */ @endphp
    <div class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[30rem]" aria-hidden="true">
            <span class="absolute -left-24 -top-24 size-[24rem] rounded-full bg-apricot/40 blur-3xl"></span>
            <span class="absolute -right-24 top-0 size-[26rem] rounded-full bg-lilac/60 blur-3xl"></span>
        </div>

        <div class="container-page relative py-8 lg:py-12">
            @include('storefront.partials.checkout-steps', ['step' => 1])

            <h1 class="mt-6 text-[2rem] font-bold leading-tight text-ink sm:text-[2.4rem]">Your <span class="script text-gradient text-[1.25em] font-normal">bag</span></h1>

            @error('bag')<p class="mt-4 rounded-2xl bg-[#fee2e2] px-4 py-3 text-sm font-semibold text-[#b91c1c]" role="alert">{{ $message }}</p>@enderror

            @if ($lines->isEmpty())
                <div class="mt-8 rounded-[2rem] bg-[linear-gradient(120deg,#fff0f5,#fff4ea_50%,#f6eeff)] px-6 py-14 text-center">
                    <span class="mx-auto grid size-16 place-items-center rounded-full bg-gradient-to-br from-brand-700 to-coral text-white shadow-lift"><x-icon name="bag" class="size-8" /></span>
                    <p class="mt-5 text-xl font-semibold text-ink">Your bag is empty</p>
                    <p class="mt-1 text-muted">Look for the “Buy from {{ \App\Models\Setting::get('site_name') }}” box on a product to add it here.</p>
                    <a href="{{ route('home') }}" class="btn mt-6 rounded-full bg-gradient-to-r from-brand-700 via-brand-500 to-coral px-7 font-semibold text-white shadow-card hover:brightness-110">Start shopping <x-icon name="arrow-right" class="size-4" /></a>
                </div>
            @else
                <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_380px] lg:gap-8">
                    <ul class="space-y-3" role="list" aria-label="Items in your bag">
                        @foreach ($lines as $line)
                            <li class="flex gap-4 rounded-2xl bg-white p-3 shadow-card ring-1 ring-brand-100 sm:p-4 {{ $line->soldOut() ? 'opacity-80' : '' }}">
                                <a href="{{ $line->product->url() }}" class="block w-24 shrink-0 overflow-hidden rounded-xl bg-[linear-gradient(135deg,#ffd6e2,#eadcff)] sm:w-28">
                                    <x-picture :image="$line->product->primaryImage" :width="200" sizes="112px" class="aspect-[4/5] w-full object-cover" :alt="$line->product->name" />
                                </a>
                                <div class="flex min-w-0 flex-1 flex-col">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <a href="{{ $line->product->url() }}" class="line-clamp-2 font-semibold text-ink hover:text-brand-700">{{ $line->product->name }}</a>
                                            <p class="mt-0.5 text-sm text-muted">Size <strong class="text-ink">{{ $line->variant->size }}</strong>@if ($line->product->colour) · {{ $line->product->colour }}@endif</p>
                                        </div>
                                        <x-price :amount="$line->lineTotal()" class="shrink-0 text-lg font-bold text-ink" />
                                    </div>

                                    @if ($line->soldOut())
                                        <p class="mt-2 inline-flex w-fit rounded-full bg-[#fee2e2] px-3 py-1 text-xs font-semibold text-[#b91c1c]">Sold out. Remove it to continue.</p>
                                    @elseif ($line->reduced())
                                        <p class="mt-2 inline-flex w-fit rounded-full bg-[#ffedd5] px-3 py-1 text-xs font-semibold text-[#c2410c]">Only {{ $line->quantity }} left, so we changed the quantity.</p>
                                    @elseif ($line->variant->isLowStock())
                                        <p class="mt-2 inline-flex w-fit rounded-full bg-[#ffedd5] px-3 py-1 text-xs font-semibold text-[#c2410c]">Only {{ $line->variant->stock }} left</p>
                                    @endif

                                    <div class="mt-auto flex items-center justify-between gap-3 pt-3">
                                        @unless ($line->soldOut())
                                            <form method="POST" action="{{ route('cart.update', $line->variant->id) }}" class="flex items-center gap-2" x-data="autoSubmit">
                                                @csrf @method('PATCH')
                                                <label for="qty-{{ $line->variant->id }}" class="text-sm text-muted">Qty</label>
                                                <select id="qty-{{ $line->variant->id }}" name="quantity" @change="submit" class="h-10 rounded-full border border-line bg-white px-3 text-sm font-semibold focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                                    @for ($q = 1; $q <= $line->maxQuantity(); $q++)
                                                        <option value="{{ $q }}" @selected($q === $line->quantity)>{{ $q }}</option>
                                                    @endfor
                                                </select>
                                                <noscript><button class="text-sm font-semibold text-brand-700 underline">Update</button></noscript>
                                                <span class="hidden text-xs text-muted sm:inline">× ₹{{ number_format($line->unitPrice()) }}</span>
                                            </form>
                                        @else
                                            <span></span>
                                        @endunless
                                        <form method="POST" action="{{ route('cart.destroy', $line->variant->id) }}">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-full px-3 py-2 text-sm font-semibold text-muted transition hover:bg-[#fee2e2] hover:text-[#b91c1c]"><x-icon name="trash" class="size-4" /> Remove</button>
                                        </form>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    @include('storefront.partials.order-summary', ['totals' => $totals, 'cta' => true])
                </div>
            @endif
        </div>
    </div>
</x-layouts.storefront>

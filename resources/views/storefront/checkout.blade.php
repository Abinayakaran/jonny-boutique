<x-layouts.storefront :seo="$seo">
    @php
        $saved = session('checkout_details', []);
        $val = fn (string $key) => old($key, $saved[$key] ?? '');
        $input = 'mt-1.5 h-12 w-full rounded-xl border border-line bg-white px-4 text-[15px] text-ink placeholder:text-muted/70 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/30 aria-[invalid=true]:border-deal';
    @endphp
    <div class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-x-0 top-0 h-[30rem]" aria-hidden="true">
            <span class="absolute -left-24 -top-24 size-[24rem] rounded-full bg-gold-light/35 blur-3xl"></span>
            <span class="absolute -right-24 top-0 size-[26rem] rounded-full bg-lilac/60 blur-3xl"></span>
        </div>

        <div class="container-page relative py-8 lg:py-12">
            @include('storefront.partials.checkout-steps', ['step' => 2])

            <h1 class="mt-6 text-[2rem] font-bold leading-tight text-ink sm:text-[2.4rem]">Where should we <span class="script text-gradient text-[1.25em] font-normal">deliver?</span></h1>
            <p class="mt-1 text-muted">No account needed. We only use these details to deliver your order and send updates.</p>

            <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_380px] lg:gap-8">
                <form method="POST" action="{{ route('checkout.store') }}" class="space-y-5" novalidate>
                    @csrf

                    @if (! $paymentsReady)
                        <p class="rounded-2xl bg-[#ffedd5] px-4 py-3 text-sm font-semibold text-[#c2410c]" role="alert">Online payment is being set up. Please check back soon, or buy on a marketplace from the product page.</p>
                    @endif
                    @error('payment')<p class="rounded-2xl bg-[#fee2e2] px-4 py-3 text-sm font-semibold text-[#b91c1c]" role="alert">{{ $message }}</p>@enderror

                    <section class="rounded-2xl bg-white p-5 shadow-card ring-1 ring-brand-100 sm:p-6" aria-labelledby="h-contact">
                        <h2 id="h-contact" class="flex items-center gap-2.5 text-lg font-semibold"><span class="grid size-8 place-items-center rounded-full bg-gradient-to-br from-brand-700 to-coral text-white"><x-icon name="mail" class="size-4" /></span> Contact</h2>
                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="c-name" class="text-sm font-semibold">Full name</label>
                                <input id="c-name" name="customer_name" value="{{ $val('customer_name') }}" required maxlength="120" autocomplete="name" class="{{ $input }}" @error('customer_name') aria-invalid="true" aria-describedby="e-name" @enderror>
                                @error('customer_name')<p id="e-name" class="mt-1 text-sm text-deal">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="c-phone" class="text-sm font-semibold">Mobile number</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute left-4 top-1/2 mt-[3px] -translate-y-1/2 text-[15px] text-muted">+91</span>
                                    <input id="c-phone" name="phone" value="{{ $val('phone') }}" required inputmode="numeric" pattern="[6-9][0-9]{9}" maxlength="10" autocomplete="tel-national" class="{{ $input }} pl-12" @error('phone') aria-invalid="true" aria-describedby="e-phone" @enderror>
                                </div>
                                @error('phone')<p id="e-phone" class="mt-1 text-sm text-deal">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="c-email" class="text-sm font-semibold">Email</label>
                                <input id="c-email" type="email" name="email" value="{{ $val('email') }}" required maxlength="160" autocomplete="email" class="{{ $input }}" @error('email') aria-invalid="true" aria-describedby="e-email" @enderror>
                                @error('email')<p id="e-email" class="mt-1 text-sm text-deal">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>

                    <section class="rounded-2xl bg-white p-5 shadow-card ring-1 ring-brand-100 sm:p-6" aria-labelledby="h-address">
                        <h2 id="h-address" class="flex items-center gap-2.5 text-lg font-semibold"><span class="grid size-8 place-items-center rounded-full bg-gradient-to-br from-[#f08a3c] to-[#ffb36b] text-white"><x-icon name="truck" class="size-4" /></span> Delivery address</h2>
                        <div class="mt-4 grid gap-4 sm:grid-cols-6">
                            <div class="sm:col-span-6">
                                <label for="c-a1" class="text-sm font-semibold">House no., building, street</label>
                                <input id="c-a1" name="address_line1" value="{{ $val('address_line1') }}" required maxlength="200" autocomplete="address-line1" class="{{ $input }}" @error('address_line1') aria-invalid="true" aria-describedby="e-a1" @enderror>
                                @error('address_line1')<p id="e-a1" class="mt-1 text-sm text-deal">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-6">
                                <label for="c-a2" class="text-sm font-semibold">Area, landmark <span class="font-normal text-muted">(optional)</span></label>
                                <input id="c-a2" name="address_line2" value="{{ $val('address_line2') }}" maxlength="200" autocomplete="address-line2" class="{{ $input }}">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="c-pin" class="text-sm font-semibold">PIN code</label>
                                <input id="c-pin" name="pincode" value="{{ $val('pincode') }}" required inputmode="numeric" pattern="[1-9][0-9]{5}" maxlength="6" autocomplete="postal-code" class="{{ $input }}" @error('pincode') aria-invalid="true" aria-describedby="e-pin" @enderror>
                                @error('pincode')<p id="e-pin" class="mt-1 text-sm text-deal">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="c-city" class="text-sm font-semibold">City / town</label>
                                <input id="c-city" name="city" value="{{ $val('city') }}" required maxlength="80" autocomplete="address-level2" class="{{ $input }}" @error('city') aria-invalid="true" aria-describedby="e-city" @enderror>
                                @error('city')<p id="e-city" class="mt-1 text-sm text-deal">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="c-state" class="text-sm font-semibold">State</label>
                                <select id="c-state" name="state" required autocomplete="address-level1" class="{{ $input }}" @error('state') aria-invalid="true" aria-describedby="e-state" @enderror>
                                    <option value="">Choose…</option>
                                    @foreach ($states as $state)
                                        <option value="{{ $state }}" @selected($val('state') === $state)>{{ $state }}</option>
                                    @endforeach
                                </select>
                                @error('state')<p id="e-state" class="mt-1 text-sm text-deal">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>

                    <div class="rounded-2xl bg-[linear-gradient(120deg,#fff0f5,#fff4ea_50%,#f6eeff)] p-5 sm:p-6">
                        <button type="submit" @disabled(! $paymentsReady) class="btn min-h-14 w-full gap-2 rounded-full bg-gradient-to-r from-brand-700 via-brand-500 to-coral text-base font-semibold text-white shadow-[0_14px_30px_-12px_rgb(194_51_95/0.8)] transition hover:-translate-y-0.5 hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-50">
                            <x-icon name="lock" class="size-5" /> Continue to payment · ₹{{ number_format($totals['total'], 2) }}
                        </button>
                        <p class="mt-3 text-center text-xs text-muted">You'll pay securely with Razorpay on the next step. By placing the order you agree to our terms.</p>
                    </div>
                </form>

                @include('storefront.partials.order-summary', ['totals' => $totals, 'lines' => $lines])
            </div>
        </div>
    </div>
</x-layouts.storefront>

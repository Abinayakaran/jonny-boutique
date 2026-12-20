{{-- Contact Us: message form on the left, contact details (from Admin › Settings) on the right. --}}
@php
    $digits = preg_replace('/\D/', '', $settings['contact_phone'] ?? '');
    // The page text stays editable in Admin › Pages; its email / phone lines are left out because the panel shows them.
    $note = preg_replace('~<p>(?:(?!</p>).)*(?:mailto:|tel:)(?:(?!</p>).)*</p>~s', '', $page->body);
    $details = array_filter([
        'Email' => filled($settings['contact_email'] ?? null) ? ['mailto:'.$settings['contact_email'], $settings['contact_email']] : null,
        'Phone' => $digits ? ['tel:+'.$digits, $settings['contact_phone']] : null,
        'Instagram' => filled($settings['social_instagram'] ?? null) ? [$settings['social_instagram'], '@stylejourney.in'] : null,
    ]);
@endphp
<x-layouts.storefront :seo="$seo">
    @include('storefront.partials.page-banner', ['eyebrow' => $page->title, 'line1' => 'We’re happy', 'line2' => 'to help'])

    <div class="container-page pb-16 pt-6 sm:pb-20">
        <x-breadcrumbs :crumbs="$crumbs" />
        <div class="mt-6 grid grid-cols-1 items-start gap-6 md:grid-cols-[minmax(0,1.45fr)_minmax(0,1fr)] lg:gap-8">
            @include('storefront.partials.contact-form')

            <aside class="rounded-2xl bg-navy-velvet p-6 text-white lg:p-10" data-theme="dark" aria-labelledby="h-contact-details">
                <h2 id="h-contact-details" class="text-2xl font-semibold">Contact details</h2>
                <div class="mt-3 space-y-3 text-[15px] leading-relaxed text-white/80 [&_a]:underline">{!! $note !!}</div>

                <dl class="mt-7 divide-y divide-white/15 border-y border-white/15">
                    @foreach ($details as $label => [$href, $text])
                        <div class="py-4">
                            <dt class="text-[13px] font-semibold text-gold-light">{{ $label }}</dt>
                            <dd class="mt-1"><a href="{{ $href }}" @if (str_starts_with($href, 'http')) target="_blank" rel="noopener me" @endif class="wrap-anywhere text-[16px] font-medium underline-offset-4 hover:underline">{{ $text }}</a></dd>
                        </div>
                    @endforeach
                    @if (filled($settings['business_address'] ?? null))
                        <div class="py-4">
                            <dt class="text-[13px] font-semibold text-gold-light">Address</dt>
                            <dd class="mt-1 whitespace-pre-line text-[17px] font-medium">{{ $settings['business_address'] }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($digits)
                    <a href="https://wa.me/{{ $digits }}" target="_blank" rel="noopener" class="btn mt-7 min-h-12 w-full bg-gold-shine text-[15px] hover:brightness-110">Chat on WhatsApp <x-icon name="arrow-right" class="size-4" /></a>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.storefront>

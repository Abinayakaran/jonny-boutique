{{-- Compact navy banner for About Us and Contact Us: small title, a two-line headline and the emblem. --}}
<section class="relative overflow-hidden bg-navy-velvet text-white" data-theme="dark" aria-labelledby="page-banner-title">
    <div class="container-page flex items-center justify-between gap-5 py-7 sm:py-9 lg:py-10">
        <div>
            <p class="enter text-xs font-bold uppercase tracking-[0.28em] text-gold-light" style="--i:0">{{ $eyebrow }}</p>
            <h1 id="page-banner-title" class="enter mt-3 text-[1.75rem] font-medium leading-[1.15] tracking-[-0.02em] sm:text-[2.4rem] lg:text-[2.75rem]" style="--i:1">
                {{ $line1 }}<br><em class="text-gold-light">{{ $line2 }}</em>
            </h1>
            <span class="enter mt-5 block h-px w-16 bg-gold-light" style="--i:2" aria-hidden="true"></span>
        </div>
        <div class="enter shrink-0 rounded-full border border-gold-light/40 p-1.5 sm:p-2 lg:mr-10" style="--i:2">
            <img src="{{ asset('images/logo-512.png') }}" alt="" width="512" height="512" fetchpriority="high" class="size-24 rounded-full sm:size-32 lg:size-40">
        </div>
    </div>
</section>

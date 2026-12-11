{{-- Promo banner. $banner (Banner), $pic (?Media), $dark (bool: deep wine-to-coral gradient, else a blush-peach-lilac gradient). --}}
@php $script = \App\Support\HomeContent::get('promo_script'); @endphp
<div class="relative grid items-center overflow-hidden rounded-[2rem] md:grid-cols-[1.1fr_1fr] {{ $dark ? 'bg-[linear-gradient(115deg,#2a0614_0%,#6b1238_38%,#c2335f_72%,#ff7f7a_100%)] text-white' : 'bg-[linear-gradient(115deg,#ffe1ec_0%,#fff0e3_50%,#eadcff_100%)] text-ink' }}">
    {{-- Colour glows, dots and sparkles --}}
    <div class="pointer-events-none absolute inset-0" aria-hidden="true">
        <span class="absolute -left-20 -top-24 size-80 rounded-full blur-3xl {{ $dark ? 'bg-[#7c3aed]/35' : 'bg-gold-light/50' }}"></span>
        <span class="absolute -bottom-28 left-[40%] size-80 rounded-full blur-3xl {{ $dark ? 'bg-[#ffb36b]/30' : 'bg-apricot/70' }}"></span>
        <span class="absolute inset-0 [background-size:22px_22px] {{ $dark ? 'bg-[radial-gradient(rgb(255_255_255/0.08)_1px,transparent_1px)]' : 'bg-[radial-gradient(rgb(147_28_69/0.07)_1px,transparent_1px)]' }}"></span>
        <x-icon name="sparkle" class="floaty absolute left-[46%] top-[14%] hidden size-5 md:block {{ $dark ? 'text-[#ffd36b]' : 'text-brand-500' }}" style="--d:0.6" />
        <span class="floaty absolute bottom-[16%] left-[52%] hidden size-3 rounded-full md:block {{ $dark ? 'bg-lilac' : 'bg-coral' }}" style="--d:1.4"></span>
    </div>

    <div class="relative z-10 p-8 sm:p-12 lg:p-16">
        @if ($banner->eyebrow)
            <p class="inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.18em] {{ $dark ? 'border border-white/20 bg-white/10 text-[#ffd0de]' : 'bg-white/80 text-brand-700 shadow-card' }}"><x-icon name="sparkle" class="size-3.5" /> {{ $banner->eyebrow }}</p>
        @endif
        <h2 class="mt-4 max-w-md text-[1.9rem] font-bold leading-[1.2] sm:text-[2.5rem]">{{ $banner->title }}</h2>
        @if ($banner->subtitle)<p class="mt-3 max-w-md text-[15px] leading-relaxed {{ $dark ? 'text-white/80' : 'text-ink/70' }}">{{ $banner->subtitle }}</p>@endif
        @if ($banner->cta_url)
            <a href="{{ $banner->cta_url }}" class="btn mt-7 min-h-12 gap-2 rounded-full px-7 text-sm font-semibold transition hover:-translate-y-0.5 {{ $dark ? 'bg-gradient-to-r from-[#ffe27a] via-[#ffb36b] to-coral text-brand-900 shadow-[0_14px_32px_-12px_rgb(255_179_107/0.8)] hover:brightness-105' : 'bg-gradient-to-r from-brand-700 via-brand-500 to-coral text-white shadow-[0_14px_30px_-12px_rgb(194_51_95/0.8)] hover:brightness-110' }}">
                {{ $banner->cta_label ?: 'Shop the collection' }} <x-icon name="arrow-right" class="size-4" />
            </a>
        @endif
    </div>
    @if ($pic && $pic instanceof \App\Models\Media && $pic->is_cutout)
        {{-- A cut-out model stands free on a colour circle, with the handwritten line --}}
        <div class="relative h-96 md:h-full md:min-h-[26rem]">
            <span class="pointer-events-none absolute bottom-[-20%] left-1/2 size-[20rem] -translate-x-1/2 rounded-full sm:size-[24rem] md:left-auto md:right-[2%] md:translate-x-0 {{ $dark ? 'bg-[conic-gradient(from_180deg,#ff5c8a,#ffb36b,#ffd36b,#b57bff,#ff5c8a)] opacity-90' : 'bg-[conic-gradient(from_180deg,#ff9dbb,#ffc49a,#c3a1ff,#ff9dbb)]' }}" aria-hidden="true"></span>
            <x-leaf-sprig class="absolute bottom-4 left-[12%] h-36 w-24 -rotate-[24deg] {{ $dark ? 'text-[#ffd0de]/50' : 'text-brand-500/50' }}" />
            <div class="absolute inset-x-0 bottom-0 top-16 flex justify-center md:top-5 md:justify-end md:pr-[14%]">
                <x-picture :image="$pic" :width="800" sizes="(min-width:768px) 22rem, 60vw" alt="" class="h-full w-auto max-w-none object-contain object-bottom drop-shadow-[0_20px_24px_rgb(0_0_0/0.3)]" />
            </div>
            @if ($script !== '')
                <p class="script absolute left-4 top-6 flex -rotate-6 items-center gap-2 text-[2.1rem] leading-none sm:left-2 sm:text-[2.6rem] md:top-[30%] {{ $dark ? 'text-gradient-warm' : 'text-gradient' }}">
                    {{ $script }} <x-icon name="heart" class="size-6 fill-current {{ $dark ? 'text-[#ffd36b]' : 'text-coral' }}" />
                </p>
            @endif
        </div>
    @elseif ($pic)
        <div class="relative h-72 md:h-full md:min-h-[22rem]">
            <x-picture :image="$pic" :width="800" sizes="(min-width:768px) 45vw, 92vw" alt="" class="absolute inset-0 size-full object-cover object-[center_15%] md:[mask-image:linear-gradient(to_right,transparent,black_28%)]" />
            @if ($script !== '')
                <p class="script absolute bottom-5 right-6 flex items-center gap-2 text-[2rem] leading-none text-white drop-shadow-[0_2px_8px_rgb(0_0_0/0.35)] sm:text-[2.4rem]">
                    {{ $script }} <x-icon name="heart" class="size-6 fill-current" />
                </p>
            @endif
        </div>
    @endif
</div>

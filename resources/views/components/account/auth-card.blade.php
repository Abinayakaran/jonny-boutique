@props(['seo', 'title', 'subtitle' => null])
<x-layouts.storefront :seo="$seo">
    <div class="container-page py-10 lg:py-14">
        <div class="mx-auto grid max-w-4xl overflow-hidden rounded-[1.75rem] bg-white shadow-[0_30px_60px_-30px_rgb(10_19_48/0.5)] ring-1 ring-brand-100 md:grid-cols-[0.85fr_1fr]">
            <div class="bg-navy-velvet relative hidden flex-col justify-between p-8 text-white md:flex">
                <div>
                    <h1 class="text-[1.9rem] font-bold leading-tight">{{ $title }}</h1>
                    @if ($subtitle)<p class="mt-3 text-[15px] leading-relaxed text-white/80">{{ $subtitle }}</p>@endif
                </div>
                <ul class="space-y-3 text-sm text-white/85">
                    <li class="flex items-center gap-2.5"><x-icon name="bag" class="size-5 text-[#c9a95e]" /> Save your cart and check out faster</li>
                    <li class="flex items-center gap-2.5"><x-icon name="truck" class="size-5 text-[#c9a95e]" /> Track every order in one place</li>
                    <li class="flex items-center gap-2.5"><x-icon name="shield" class="size-5 text-[#c9a95e]" /> Email verified with a one-time code</li>
                </ul>
                <p class="text-gold-shine font-display text-xl">Your Style, Our Journey</p>
            </div>
            <div class="p-6 sm:p-9">
                <h1 class="text-2xl font-bold md:hidden">{{ $title }}</h1>
                @if (session('status'))
                    <p class="mb-4 rounded-xl bg-[#eef1f7] px-4 py-3 text-sm font-semibold text-brand-900" role="status">{{ session('status') }}</p>
                @endif
                @if (session('dev_otp'))
                    <p class="mb-4 rounded-xl border-2 border-dashed border-[#c9a95e] px-4 py-3 text-sm text-ink" role="status"><strong>Local testing only:</strong> your code is <span class="font-mono text-base font-bold tracking-widest">{{ session('dev_otp') }}</span>. On the live site it arrives by email.</p>
                @endif
                {{ $slot }}
            </div>
        </div>
    </div>
</x-layouts.storefront>

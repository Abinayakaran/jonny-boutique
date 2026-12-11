@props(['label', 'value', 'change' => null, 'icon' => 'chart', 'suffix' => '', 'hint' => null, 'tone' => null])
@php
    // Each metric gets its own colour; the tone follows the icon unless one is given.
    $tone ??= ['eye' => 'pink', 'users' => 'blue', 'click' => 'orange', 'trend-up' => 'purple'][$icon] ?? 'pink';
    $bg = [
        'pink' => 'bg-[linear-gradient(135deg,#931c45_0%,#e0457b_60%,#ff7f7a_100%)]',
        'blue' => 'bg-[linear-gradient(135deg,#1d4ed8_0%,#3b82f6_60%,#60c3ff_100%)]',
        'orange' => 'bg-[linear-gradient(135deg,#ea580c_0%,#ff8a3d_55%,#ffc35a_100%)]',
        'purple' => 'bg-[linear-gradient(135deg,#5b2a9e_0%,#8e5bd0_60%,#e0457b_100%)]',
        'green' => 'bg-[linear-gradient(135deg,#15803d_0%,#22c55e_60%,#86efac_100%)]',
    ][$tone];
@endphp
<div {{ $attributes->merge(['class' => "relative overflow-hidden rounded-2xl p-4 text-white shadow-[0_18px_36px_-20px_rgb(77_15_39/0.6)] transition hover:-translate-y-0.5 sm:p-5 {$bg}"]) }}>
    <span class="pointer-events-none absolute -right-8 -top-10 size-32 rounded-full bg-white/15" aria-hidden="true"></span>
    <span class="pointer-events-none absolute -bottom-12 right-10 size-24 rounded-full bg-white/10" aria-hidden="true"></span>
    <div class="relative flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-white/85">{{ $label }}</p>
        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white/20 backdrop-blur sm:size-11"><x-icon :name="$icon" class="size-5" /></span>
    </div>
    <p class="relative mt-2 text-2xl font-bold tracking-tight tabular-nums sm:text-[2rem]">{{ is_numeric($value) && ! $suffix ? number_format($value) : $value.$suffix }}</p>
    <p class="relative mt-1.5 flex flex-wrap items-center gap-1.5 text-xs">
        @if ($change === null)
            <span class="text-white/75">{{ $hint ?? 'No data for previous period' }}</span>
        @else
            <span class="inline-flex items-center gap-0.5 rounded-full bg-white px-2 py-0.5 font-bold {{ $change >= 0 ? 'text-[#15803d]' : 'text-deal' }}">
                <x-icon :name="$change >= 0 ? 'trend-up' : 'trend-down'" class="size-3.5" />{{ $change > 0 ? '+' : '' }}{{ $change }}%
            </span>
            <span class="text-white/75">vs previous period</span>
        @endif
    </p>
</div>

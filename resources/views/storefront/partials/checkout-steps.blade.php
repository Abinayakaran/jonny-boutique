@php $steps = [1 => ['Cart', 'bag'], 2 => ['Address', 'truck'], 3 => ['Payment', 'card'], 4 => ['Done', 'check']]; @endphp
<nav aria-label="Checkout steps">
    <ol class="flex items-center gap-1.5 sm:gap-3">
        @foreach ($steps as $n => [$label, $icon])
            <li class="flex items-center gap-1.5 sm:gap-3" @if ($n === $step) aria-current="step" @endif>
                <span class="flex items-center gap-2 rounded-full py-1 pl-1 pr-3 text-[13px] font-semibold {{ $n < $step ? 'bg-[#dcfce7] text-[#15803d]' : ($n === $step ? 'bg-gradient-to-r from-brand-700 to-coral text-white shadow-card' : 'bg-white/80 text-muted ring-1 ring-line') }}">
                    <span class="grid size-7 place-items-center rounded-full {{ $n === $step ? 'bg-white/20' : ($n < $step ? 'bg-white' : 'bg-cream') }}"><x-icon :name="$n < $step ? 'check' : $icon" class="size-3.5" /></span>
                    <span class="{{ $n === $step ? '' : 'hidden sm:inline' }}">{{ $label }}</span>
                </span>
                @if ($n < count($steps))<span class="h-px w-4 bg-line sm:w-8" aria-hidden="true"></span>@endif
            </li>
        @endforeach
    </ol>
</nav>

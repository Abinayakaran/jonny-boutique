@props(['name', 'label', 'checked' => false, 'help' => null])
@php $dot = trim(str_replace(['[', ']'], ['.', ''], $name), '.'); $on = old($dot, session()->hasOldInput() ? false : $checked); @endphp
<label {{ $attributes->merge(['class' => 'flex cursor-pointer items-start gap-3']) }}>
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" @checked($on) class="mt-0.5 size-4 rounded border-line accent-brand-700">
    <span class="text-sm"><span class="font-semibold text-ink">{{ $label }}</span>@if ($help)<span class="block text-xs text-muted">{{ $help }}</span>@endif</span>
</label>

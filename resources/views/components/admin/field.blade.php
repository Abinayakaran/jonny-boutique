@props(['name', 'label' => null, 'help' => null, 'type' => 'text', 'value' => null, 'required' => false])
@php
    $id = $attributes->get('id', 'f-'.str_replace(['[', ']', '.'], ['-', '', '-'], $name));
    $dot = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $current = old($dot, $value);
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $id }}" class="admin-label">{{ $label }} @if ($required)<span class="text-deal" aria-hidden="true">*</span>@endif</label>@endif
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $attributes->get('rows', 4) }}" @class(['admin-textarea', 'border-deal' => $errors->has($dot)]) @required($required)
            {{ $attributes->except(['class', 'id', 'rows']) }} @if ($help) aria-describedby="{{ $id }}-help" @endif>{{ $current }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $current }}" @class(['admin-input', 'border-deal' => $errors->has($dot)]) @required($required)
            {{ $attributes->except(['class', 'id']) }} @if ($help) aria-describedby="{{ $id }}-help" @endif>
    @endif
    @if ($help)<p id="{{ $id }}-help" class="admin-help">{{ $help }}</p>@endif
    @error($dot)<p class="admin-error">{{ $message }}</p>@enderror
</div>

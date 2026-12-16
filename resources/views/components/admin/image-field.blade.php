@props(['name', 'label', 'media' => null, 'help' => null, 'ratio' => 'aspect-[4/3]', 'empty' => 'No photo yet — a product photo is used.'])
{{-- Photo upload with preview, alt text and remove. Inputs: {name}, {name}_alt, {name}_remove. --}}
<div {{ $attributes->merge(['class' => 'rounded-xl border border-line bg-sand/40 p-4']) }}>
    <p class="admin-label">{{ $label }}</p>
    <div class="flex flex-col gap-4 sm:flex-row">
        <div class="w-full shrink-0 overflow-hidden rounded-lg border border-line bg-white sm:w-40">
            @if ($media)
                <img src="{{ $media->urlFor(400) }}" alt="" width="400" height="{{ $media->heightFor(400) }}" class="{{ $ratio }} w-full object-cover" loading="lazy">
            @else
                <div class="grid {{ $ratio }} w-full place-items-center px-3 text-center text-xs text-muted">
                    <span><x-icon name="image" class="mx-auto mb-1 size-6 opacity-50" />{{ $empty }}</span>
                </div>
            @endif
        </div>
        <div class="min-w-0 flex-1 space-y-3">
            <div>
                <label for="{{ $name }}" class="sr-only">{{ $label }} file</label>
                <input id="{{ $name }}" name="{{ $name }}" type="file" accept="image/jpeg,image/png,image/webp"
                       class="block w-full text-sm text-muted file:mr-3 file:rounded-lg file:border-0 file:bg-brand-700 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-brand-800">
                <p class="admin-help">{{ $help ?? 'JPG, PNG or WebP, at least 500 × 500 px, up to 10 MB. Your original photo is converted to fast WebP sizes automatically.' }}</p>
                @error($name)<p class="admin-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="{{ $name }}_alt" class="admin-label text-xs">Describe the photo (for Google and screen readers)</label>
                <input id="{{ $name }}_alt" name="{{ $name }}_alt" type="text" maxlength="160" value="{{ old($name.'_alt', $media?->alt) }}" class="admin-input" placeholder="e.g. Model wearing a maroon cotton kurta">
                @error($name.'_alt')<p class="admin-error">{{ $message }}</p>@enderror
            </div>
            @if ($media)
                <label class="flex items-center gap-2 text-sm text-deal">
                    <input type="checkbox" name="{{ $name }}_remove" value="1" class="size-4 rounded border-line">
                    Remove this photo
                </label>
            @endif
        </div>
    </div>
</div>

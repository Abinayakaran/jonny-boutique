@props(['icon' => 'box', 'title', 'text' => null])
<div class="flex flex-col items-center px-6 py-14 text-center">
    <span class="grid size-12 place-items-center rounded-full bg-sand text-muted"><x-icon :name="$icon" class="size-6" /></span>
    <p class="mt-3 font-semibold text-ink">{{ $title }}</p>
    @if ($text)<p class="mt-1 max-w-sm text-sm text-muted">{{ $text }}</p>@endif
    @if ($slot->isNotEmpty())<div class="mt-4">{{ $slot }}</div>@endif
</div>

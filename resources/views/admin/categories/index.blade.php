@php
    // One card per top-level category with its sub-categories inside; a category whose parent is missing gets its own card.
    $ids = $categories->pluck('id');
    $roots = $categories->filter(fn ($c) => ! $c->parent_id || ! $ids->contains($c->parent_id))->values();
    $themes = [
        ['from-brand-700 via-[#e0457b] to-coral', 'bg-[#f3f5fb]', 'text-brand-700'],
        ['from-[#2563eb] via-[#3b82f6] to-[#60c3ff]', 'bg-[#eef4ff]', 'text-[#1d4ed8]'],
        ['from-[#102070] via-[#8e5bd0] to-[#e0457b]', 'bg-[#eef1fa]', 'text-lilac-deep'],
        ['from-[#ea580c] via-[#ff8a3d] to-[#ffc35a]', 'bg-[#fff4ea]', 'text-[#c2410c]'],
        ['from-[#15803d] via-[#22c55e] to-[#86efac]', 'bg-[#effdf4]', 'text-[#15803d]'],
    ];
    $flags = function ($c) {
        $out = [];
        $out[] = $c->is_active ? ['Active', 'bg-[#dcfce7] text-[#15803d]'] : ['Hidden', 'bg-sand text-muted'];
        if ($c->show_in_menu && $c->is_active) $out[] = ['In menu', 'bg-[#e0f2fe] text-[#0369a1]'];
        if ($c->noindex) $out[] = ['Noindex', 'bg-amber-50 text-amber-800'];
        return $out;
    };
@endphp
<x-layouts.admin title="Categories" heading="Categories" subheading="Shown in the store menu, category pages and breadcrumbs. Drafts and hidden categories are not indexed by Google.">
    <x-slot:actions><a href="{{ route('admin.categories.create') }}" class="btn btn-sm rounded-full bg-gradient-to-r from-brand-700 via-brand-500 to-coral font-semibold text-white shadow-card hover:brightness-110"><x-icon name="plus" class="size-4" /> Add category</a></x-slot:actions>

    @error('category')<div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-deal">{{ $message }}</div>@enderror

    @if ($categories->isEmpty())
        <div class="admin-card"><x-admin.empty icon="folder" title="No categories yet"><a href="{{ route('admin.categories.create') }}" class="btn-primary btn-sm">Add the first category</a></x-admin.empty></div>
    @else
        {{-- Summary --}}
        <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ([
                ['Top-level', $roots->count(), 'folder', 'from-brand-700 to-[#e0a020]'],
                ['Sub-categories', $categories->count() - $roots->count(), 'hanger', 'from-[#102070] to-[#3050b0]'],
                ['In the menu', $categories->where('show_in_menu', true)->where('is_active', true)->count(), 'menu', 'from-[#2563eb] to-[#60a5fa]'],
                ['Products filed', $categories->sum('products_count'), 'box', 'from-[#ea580c] to-[#ffc35a]'],
            ] as [$label, $n, $icon, $grad])
                <div class="flex items-center gap-3 rounded-2xl bg-white p-4 shadow-card ring-1 ring-line/70">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-gradient-to-br {{ $grad }} text-white shadow-card"><x-icon :name="$icon" class="size-5" /></span>
                    <span><span class="block text-[1.45rem] font-bold leading-none tabular-nums">{{ $n }}</span><span class="mt-1 block text-[13px] text-muted">{{ $label }}</span></span>
                </div>
            @endforeach
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ($roots as $root)
                @php
                    [$grad, $soft, $tint] = $themes[$loop->index % count($themes)];
                    $children = $categories->where('parent_id', $root->id)->values();
                    $total = $root->products_count + $children->sum('products_count');
                @endphp
                <section class="overflow-hidden rounded-[1.75rem] bg-white shadow-card ring-1 ring-line/70" aria-labelledby="cat-{{ $root->id }}">
                    {{-- Coloured header --}}
                    <div class="relative flex items-center gap-4 bg-gradient-to-r {{ $grad }} p-5 text-white">
                        <span class="pointer-events-none absolute -right-10 -top-12 size-40 rounded-full bg-white/15" aria-hidden="true"></span>
                        <span class="relative grid size-16 shrink-0 place-items-center overflow-hidden rounded-2xl bg-white/20 ring-4 ring-white/30">
                            @if ($root->media)<img src="{{ $root->media->urlFor(400) }}" alt="" class="size-full object-cover" loading="lazy">@else<x-icon name="folder" class="size-7" />@endif
                        </span>
                        <div class="relative min-w-0 flex-1">
                            <h2 id="cat-{{ $root->id }}" class="truncate text-xl font-bold"><a href="{{ route('admin.categories.edit', $root) }}" class="hover:underline">{{ $root->name }}</a></h2>
                            <p class="mt-0.5 text-[13px] text-white/85">/category/{{ $root->slug }} · {{ $total }} {{ Str::plural('product', $total) }}</p>
                        </div>
                        <a href="{{ route('admin.categories.edit', $root) }}" class="relative grid size-10 shrink-0 place-items-center rounded-full bg-white text-ink shadow-card transition hover:scale-110" aria-label="Edit {{ $root->name }}"><x-icon name="edit" class="size-4" /></a>
                    </div>
                    <div class="flex flex-wrap gap-1.5 border-b border-line/70 px-5 py-3">
                        @foreach ($flags($root) as [$label, $cls])<span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $cls }}">{{ $label }}</span>@endforeach
                        <span class="ml-auto rounded-full bg-sand px-2.5 py-1 text-xs text-muted">Menu order {{ $root->sort_order }}</span>
                    </div>

                    {{-- Sub-categories --}}
                    @if ($children->isEmpty())
                        <p class="px-5 py-6 text-center text-sm text-muted">No sub-categories. <a href="{{ route('admin.categories.create') }}" class="font-semibold {{ $tint }} hover:underline">Add one</a></p>
                    @else
                        <ul class="space-y-2 p-4">
                            @foreach ($children as $c)
                                <li>
                                    <a href="{{ route('admin.categories.edit', $c) }}" class="group flex items-center gap-3 rounded-2xl {{ $soft }} p-2.5 pr-4 transition hover:-translate-y-0.5 hover:shadow-card">
                                        <span class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-xl bg-white {{ $tint }}">
                                            @if ($c->media)<img src="{{ $c->media->urlFor(400) }}" alt="" class="size-full object-cover" loading="lazy">@else<span class="text-lg font-bold">{{ mb_substr($c->name, 0, 1) }}</span>@endif
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate font-semibold text-ink group-hover:text-brand-700">{{ $c->name }}</span>
                                            <span class="block truncate text-xs text-muted">/category/{{ $c->slug }}</span>
                                        </span>
                                        <span class="hidden gap-1 sm:flex">
                                            @foreach ($flags($c) as [$label, $cls])<span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $cls }}">{{ $label }}</span>@endforeach
                                        </span>
                                        <span class="shrink-0 rounded-full bg-white px-2.5 py-1 text-xs font-bold tabular-nums {{ $tint }} shadow-card">{{ $c->products_count }}</span>
                                        <x-icon name="chevron-right" class="size-4 shrink-0 text-muted" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>
    @endif
</x-layouts.admin>

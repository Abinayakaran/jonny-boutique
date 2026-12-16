@php $editing = $category->exists; @endphp
<x-layouts.admin :title="$editing ? 'Edit · '.$category->name : 'New category'" :heading="$editing ? $category->name : 'Add a category'">
    <x-slot:breadcrumb><a href="{{ route('admin.categories.index') }}" class="hover:text-brand-700">Categories</a> / {{ $editing ? 'Edit' : 'New' }}</x-slot:breadcrumb>

    <form method="POST" action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="grid gap-6 xl:grid-cols-[1fr_320px]" enctype="multipart/form-data" novalidate>
        @csrf @if ($editing) @method('PUT') @endif
        <div class="space-y-6">
            <section class="admin-card">
                <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#f3f5fb,transparent)]"><h2 class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-brand-700 to-[#e0a020] text-white shadow-card"><x-icon name="folder" class="size-4" /></span>Category details</h2></div>
                <div class="grid gap-4 p-5 sm:grid-cols-2">
                <x-admin.field name="name" label="Name" :value="$category->name" required maxlength="120" />
                <div>
                    <label for="f-parent_id" class="admin-label">Parent category</label>
                    <select id="f-parent_id" name="parent_id" class="admin-input">
                        <option value="">— Top level —</option>
                        @foreach ($parents as $p)<option value="{{ $p->id }}" @selected(old('parent_id', $category->parent_id) == $p->id)>{{ $p->name }}</option>@endforeach
                    </select>
                    @error('parent_id')<p class="admin-error">{{ $message }}</p>@enderror
                </div>
                <x-admin.field name="description" type="textarea" rows="4" label="Intro text" :value="$category->description" maxlength="5000" class="sm:col-span-2"
                    help="Shown at the top of the category page. A short, helpful paragraph improves SEO for this collection." />
                </div>
            </section>
            <section class="admin-card" aria-labelledby="h-seo">
                <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#effdf4,transparent)]"><h2 id="h-seo" class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#16a34a] to-[#4ade80] text-white shadow-card"><x-icon name="search" class="size-4" /></span>Search engine listing</h2></div>
                <div class="grid gap-5 p-5 lg:grid-cols-2">
                    <div class="space-y-4">
                        <div x-data="counter" data-max="60" data-ideal="50">
                            <div class="flex justify-between"><label for="f-meta_title" class="admin-label">Meta title</label><span class="text-xs" :class="state" x-text="text"></span></div>
                            <input id="f-meta_title" name="meta_title" value="{{ old('meta_title', $category->meta_title) }}" maxlength="70" class="admin-input">
                        </div>
                        <div x-data="counter" data-max="160" data-ideal="140">
                            <div class="flex justify-between"><label for="f-meta_description" class="admin-label">Meta description</label><span class="text-xs" :class="state" x-text="text"></span></div>
                            <textarea id="f-meta_description" name="meta_description" rows="3" maxlength="170" class="admin-textarea">{{ old('meta_description', $category->meta_description) }}</textarea>
                        </div>
                        <x-admin.field name="slug" label="URL slug" :value="$category->slug" maxlength="140" help="Blank = generated from the name. Old URLs redirect automatically." />
                    </div>
                    <div>
                        <p class="admin-label">Google preview</p>
                        <div class="rounded-xl border border-line p-4" x-data="seoPreview" data-base="{{ url('/category') }}">
                            <p class="truncate text-xs" x-text="url"></p>
                            <p class="mt-1 text-lg text-[#1a0dab]" x-text="shownTitle"></p>
                            <p class="mt-1 text-sm text-[#4d5156]" x-text="shownDescription"></p>
                        </div>
                    </div>
                </div>
            </section>
            <section class="admin-card">
                <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#fff4ea,transparent)]"><h2 class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#ea580c] to-[#ffc35a] text-white shadow-card"><x-icon name="image" class="size-4" /></span>Photo</h2></div>
                <div class="p-5"><x-admin.image-field name="photo" label="Category photo (shown in the arch on the home page)" :media="$category->media" ratio="aspect-[3/4]" /></div>
                <div class="border-t border-line p-5"><x-admin.image-field name="size_chart" label="Size chart picture (shown on every product page in this category)" :media="$category->sizeChartMedia" ratio="aspect-[4/3]"
                    empty="No size chart yet." help="JPG, PNG or WebP, at least 400 px wide. A product's own size chart, if it has one, is shown instead. Sub-categories without a chart use this one." /></div>
            </section>
        </div>
        <aside class="space-y-6">
            <section class="admin-card xl:sticky xl:top-20">
                <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#eef4ff,transparent)]"><h2 class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#2563eb] to-[#60a5fa] text-white shadow-card"><x-icon name="eye" class="size-4" /></span>Visibility</h2></div>
                <div class="space-y-3 p-5">
                <x-admin.checkbox name="is_active" label="Active" help="Visible on the store" :checked="$category->is_active" class="rounded-xl bg-[#effdf4] p-3" />
                <x-admin.checkbox name="show_in_menu" label="Show in menu" help="Listed in the Shop mega menu" :checked="$category->show_in_menu" class="rounded-xl bg-[#eef4ff] p-3" />
                <x-admin.checkbox name="noindex" label="Hide from search engines" help="Only for duplicate or test pages" :checked="$category->noindex" class="rounded-xl bg-amber-50 p-3" />
                <x-admin.field name="sort_order" type="number" label="Menu order" :value="$category->sort_order ?? 0" min="0" max="9999" />
                <button type="submit" class="btn w-full rounded-full bg-gradient-to-r from-brand-700 via-brand-500 to-coral font-semibold text-white shadow-card hover:brightness-110">{{ $editing ? 'Save category' : 'Create category' }}</button>
                </div>
            </section>
        </aside>
    </form>

    @if ($editing)
        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-red-200 bg-white p-5" x-data="confirmSubmit" data-message="Delete the “{{ $category->name }}” category?" @submit="check">
            @csrf @method('DELETE')
            <p class="text-sm text-muted">Categories can be deleted only when they have no products or sub-categories.</p>
            <button class="btn-danger btn-sm"><x-icon name="trash" class="size-4" /> Delete category</button>
        </form>
    @endif
</x-layouts.admin>

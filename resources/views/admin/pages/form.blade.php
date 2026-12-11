@php $editing = $page->exists; @endphp
<x-layouts.admin :title="$editing ? 'Edit · '.$page->title : 'New page'" :heading="$editing ? $page->title : 'Add a page'">
    <x-slot:breadcrumb><a href="{{ route('admin.pages.index') }}" class="hover:text-brand-700">Pages</a> / {{ $editing ? 'Edit' : 'New' }}</x-slot:breadcrumb>
    <form method="POST" action="{{ $editing ? route('admin.pages.update', $page) : route('admin.pages.store') }}" class="grid gap-6 xl:grid-cols-[1fr_320px]" novalidate>
        @csrf @if ($editing) @method('PUT') @endif
        <div class="space-y-6">
            <section class="admin-card space-y-4 p-5">
                <x-admin.field name="title" label="Title" :value="$page->title" required maxlength="160" />
                <x-admin.field name="body" type="textarea" rows="18" label="Content" :value="$page->body" required class="[&_textarea]:font-mono [&_textarea]:text-[13px]"
                    help="HTML allowed: <h2>, <h3>, <p>, <ul>, <ol>, <li>, <strong>, <em>, <a>, <table>. Scripts, styles and unsafe attributes are stripped automatically." />
            </section>
            <section class="admin-card" aria-labelledby="h-seo">
                <div class="admin-card-head"><h2 id="h-seo" class="font-semibold">Search engine listing</h2></div>
                <div class="grid gap-5 p-5 lg:grid-cols-2">
                    <div class="space-y-4">
                        <div x-data="counter" data-max="60" data-ideal="50">
                            <div class="flex justify-between"><label for="f-meta_title" class="admin-label">Meta title</label><span class="text-xs" :class="state" x-text="text"></span></div>
                            <input id="f-meta_title" name="meta_title" value="{{ old('meta_title', $page->meta_title) }}" maxlength="70" class="admin-input">
                        </div>
                        <div x-data="counter" data-max="160" data-ideal="140">
                            <div class="flex justify-between"><label for="f-meta_description" class="admin-label">Meta description</label><span class="text-xs" :class="state" x-text="text"></span></div>
                            <textarea id="f-meta_description" name="meta_description" rows="3" maxlength="170" class="admin-textarea">{{ old('meta_description', $page->meta_description) }}</textarea>
                        </div>
                        <x-admin.field name="slug" label="URL slug" :value="$page->slug" maxlength="180" />
                    </div>
                    <div>
                        <p class="admin-label">Google preview</p>
                        <div class="rounded-xl border border-line p-4" x-data="seoPreview" data-base="{{ url('/page') }}">
                            <p class="truncate text-xs" x-text="url"></p>
                            <p class="mt-1 text-lg text-[#1a0dab]" x-text="shownTitle"></p>
                            <p class="mt-1 text-sm text-[#4d5156]" x-text="shownDescription"></p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
        <aside>
            <section class="admin-card space-y-4 p-5">
                <x-admin.checkbox name="is_published" label="Published" :checked="$page->is_published" />
                <x-admin.checkbox name="show_in_footer" label="Link in footer" :checked="$page->show_in_footer" />
                <x-admin.checkbox name="noindex" label="Hide from search engines" :checked="$page->noindex" />
                <button type="submit" class="btn-primary w-full">{{ $editing ? 'Save page' : 'Create page' }}</button>
            </section>
        </aside>
    </form>
    @if ($editing)
        <form method="POST" action="{{ route('admin.pages.destroy', $page) }}" class="mt-6 flex justify-end" x-data="confirmSubmit" data-message="Delete the “{{ $page->title }}” page?" @submit="check">
            @csrf @method('DELETE')
            <button class="btn-danger btn-sm"><x-icon name="trash" class="size-4" /> Delete page</button>
        </form>
    @endif
</x-layouts.admin>

@php $editing = $banner->exists; @endphp
<x-layouts.admin :title="$editing ? 'Edit banner' : 'New banner'" :heading="$editing ? 'Edit banner' : 'Add a banner'">
    <x-slot:breadcrumb><a href="{{ route('admin.banners.index') }}" class="hover:text-brand-700">Home banners</a> / {{ $editing ? 'Edit' : 'New' }}</x-slot:breadcrumb>
    <form method="POST" action="{{ $editing ? route('admin.banners.update', $banner) : route('admin.banners.store') }}" class="grid gap-6 xl:grid-cols-[1fr_320px]" enctype="multipart/form-data" novalidate>
        @csrf @if ($editing) @method('PUT') @endif
        <section class="admin-card grid gap-4 p-5 sm:grid-cols-2">
            <x-admin.field name="eyebrow" label="Small heading" :value="$banner->eyebrow" maxlength="60" placeholder="e.g. Festive edit" />
            <x-admin.field name="title" label="Headline" :value="$banner->title" required maxlength="120" />
            <x-admin.field name="subtitle" type="textarea" rows="2" label="Supporting text" :value="$banner->subtitle" maxlength="200" class="sm:col-span-2" />
            <x-admin.field name="cta_label" label="Button text" :value="$banner->cta_label" maxlength="40" placeholder="e.g. Shop now" help="Leave empty to show no button on this banner." />
            <x-admin.field name="cta_url" label="Button link" :value="$banner->cta_url" maxlength="255" placeholder="/category/kurtas" help="A path on this site (starting with /) or a full https:// link." />
            <x-admin.field name="starts_at" type="datetime-local" label="Show from" :value="$banner->starts_at?->format('Y-m-d\TH:i')" help="Optional" />
            <x-admin.field name="ends_at" type="datetime-local" label="Show until" :value="$banner->ends_at?->format('Y-m-d\TH:i')" help="Optional" />
            <x-admin.image-field name="photo" label="Photo (used when this banner is one of the two side panels)" :media="$banner->media" class="sm:col-span-2" />
        </section>
        <aside class="admin-card space-y-4 self-start p-5">
            <fieldset>
                <legend class="admin-label">Colour theme</legend>
                <div class="flex gap-2">
                    @foreach (['sand' => 'from-sand to-sand-dark', 'sage' => 'from-sage to-brand-100', 'plum' => 'from-[#f3e8f0] to-[#e4cbdc]'] as $k => $g)
                        <label class="cursor-pointer">
                            <input type="radio" name="theme" value="{{ $k }}" class="peer sr-only" @checked(old('theme', $banner->theme) === $k)>
                            <span class="flex h-12 w-16 items-end rounded-lg border-2 border-transparent bg-gradient-to-br {{ $g }} p-1 text-[10px] font-semibold capitalize peer-checked:border-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">{{ $k }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <x-admin.field name="sort_order" type="number" label="Order" :value="$banner->sort_order ?? 0" min="0" max="999" />
            <x-admin.checkbox name="is_active" label="Active" :checked="$banner->is_active" />
            <button type="submit" class="btn-primary w-full">{{ $editing ? 'Save banner' : 'Create banner' }}</button>
        </aside>
    </form>
    @if ($editing)
        <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" class="mt-6 flex justify-end" x-data="confirmSubmit" data-message="Delete this banner?" @submit="check">
            @csrf @method('DELETE')
            <button class="btn-danger btn-sm"><x-icon name="trash" class="size-4" /> Delete banner</button>
        </form>
    @endif
</x-layouts.admin>

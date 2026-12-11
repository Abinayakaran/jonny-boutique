<x-layouts.admin title="Home banners" heading="Home banners" subheading="The rotating hero at the top of the home page. Scheduled banners appear automatically between their dates.">
    <x-slot:actions><a href="{{ route('admin.banners.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4" /> Add banner</a></x-slot:actions>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($banners as $b)
            @php $live = $b->is_active && (! $b->starts_at || $b->starts_at->isPast()) && (! $b->ends_at || $b->ends_at->isFuture()); @endphp
            <article class="admin-card overflow-hidden">
                <div @class(['p-5', 'bg-gradient-to-br from-sand to-sand-dark' => $b->theme === 'sand', 'bg-gradient-to-br from-sage to-brand-100' => $b->theme === 'sage', 'bg-gradient-to-br from-[#f3e8f0] to-[#e4cbdc]' => $b->theme === 'plum'])>
                    @if ($b->eyebrow)<p class="text-xs font-bold uppercase tracking-widest text-accent">{{ $b->eyebrow }}</p>@endif
                    <h2 class="mt-1 text-lg font-bold leading-snug">{{ $b->title }}</h2>
                    @if ($b->subtitle)<p class="mt-1 line-clamp-2 text-sm text-muted">{{ $b->subtitle }}</p>@endif
                    @if ($b->cta_label)<span class="mt-3 inline-block rounded-full bg-brand-700 px-3 py-1 text-xs font-semibold text-white">{{ $b->cta_label }}</span>@endif
                </div>
                <div class="flex items-center justify-between gap-2 px-5 py-3 text-xs">
                    <span class="space-x-1"><span @class(['badge-green' => $live, 'badge-grey' => ! $live])>{{ $live ? 'Live' : ($b->is_active ? 'Scheduled / ended' : 'Off') }}</span><span class="text-muted">Order {{ $b->sort_order }}</span></span>
                    <a href="{{ route('admin.banners.edit', $b) }}" class="font-semibold text-brand-700 hover:underline">Edit</a>
                </div>
            </article>
        @empty
            <div class="admin-card md:col-span-2 xl:col-span-3"><x-admin.empty icon="image" title="No banners" text="Without banners the home page shows a default welcome hero." /></div>
        @endforelse
    </div>
</x-layouts.admin>

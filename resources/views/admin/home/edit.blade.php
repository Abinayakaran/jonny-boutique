<x-layouts.admin title="Home page" heading="Home page" subheading="Change the wording, photos and visibility of every home page section. Changes go live as soon as you save.">
    <x-slot:actions>
        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn-ghost btn-sm"><x-icon name="eye" class="size-4" /> View home page</a>
    </x-slot:actions>

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-deal/30 bg-red-50 px-4 py-3 text-sm text-deal" role="alert">
            Some fields need attention — they are marked below. Photos you chose were not saved; please pick them again.
        </div>
    @endif

    @php
        $keys = array_merge(['banners'], array_keys($sections));
        $firstError = collect($sections)->filter(fn ($sec) => collect(array_keys($sec[2]))->contains(fn ($k) => $errors->has($k)))->keys()->first();
        $sectionIcons = ['announce' => 'menu', 'hero' => 'sparkle', 'categories' => 'folder', 'popular' => 'trend-up', 'featured' => 'gem', 'how' => 'info', 'deals' => 'tag', 'fit' => 'ruler', 'new' => 'clock', 'footer' => 'file'];
    @endphp
    <form method="POST" action="{{ route('admin.home.update') }}" enctype="multipart/form-data" x-data="formTabs" data-default="{{ $firstError ?? 'banners' }}" data-tabs="{{ implode(',', $keys) }}" class="grid gap-6 pb-24 xl:grid-cols-[260px_1fr]" novalidate>
        @csrf @method('PUT')

        {{-- Section picker --}}
        <nav class="admin-card self-start overflow-x-auto p-2 xl:sticky xl:top-20" aria-label="Home page sections">
            <p class="hidden px-3 pb-2 pt-1 text-[11px] font-semibold uppercase tracking-[0.14em] text-gold xl:block">Sections, top to bottom</p>
            <ol class="flex gap-1 xl:flex-col" role="tablist">
                <li>
                    <button type="button" role="tab" data-tab="banners" @click="pick" :aria-selected="is('banners')" class="flex w-full items-center gap-3 whitespace-nowrap rounded-xl px-3 py-2.5 text-left text-sm font-semibold transition" :class="is('banners') ? 'bg-brand-700 text-white' : 'text-ink/75 hover:bg-brand-50'">
                        <x-icon name="image" class="size-4 shrink-0" /> Banners
                    </button>
                </li>
                @foreach ($sections as $id => [$label, $help, $fields])
                    @php
                        $toggle = collect($fields)->filter(fn ($f) => $f[0] === 'toggle')->keys()->first();
                        $hasError = collect(array_keys($fields))->contains(fn ($k) => $errors->has($k));
                    @endphp
                    <li>
                        <button type="button" role="tab" data-tab="{{ $id }}" @click="pick" :aria-selected="is('{{ $id }}')" class="flex w-full items-center gap-3 whitespace-nowrap rounded-xl px-3 py-2.5 text-left text-sm font-semibold transition" :class="is('{{ $id }}') ? 'bg-brand-700 text-white' : 'text-ink/75 hover:bg-brand-50'">
                            <x-icon :name="$sectionIcons[$id] ?? 'edit'" class="size-4 shrink-0" />
                            <span class="flex-1">{{ $label }}</span>
                            @if ($hasError)<span class="size-2 rounded-full bg-deal" title="Needs attention"></span>@endif
                            @if ($toggle)
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase {{ $values[$toggle] === '1' ? 'bg-green-100 text-green-700' : 'bg-sand text-muted' }}">{{ $values[$toggle] === '1' ? 'On' : 'Off' }}</span>
                            @endif
                        </button>
                    </li>
                @endforeach
            </ol>
        </nav>

        <div class="min-w-0">
            {{-- Banners summary (edited on their own pages) --}}
            <section x-show="is('banners')" class="admin-card" role="tabpanel">
                <div class="admin-card-head">
                    <div>
                        <h2 class="font-semibold">Hero &amp; promo banners</h2>
                        <p class="text-xs text-muted">The first active banner is the big hero headline; the next two are the colourful promo banners. Click one to change its text and photo.</p>
                    </div>
                    <a href="{{ route('admin.banners.index') }}" class="btn-ghost btn-sm">Manage banners</a>
                </div>
                <ul class="grid gap-4 p-5 sm:grid-cols-3">
                    @forelse ($banners->take(3) as $i => $banner)
                        <li>
                            <a href="{{ route('admin.banners.edit', $banner) }}" class="group block overflow-hidden rounded-2xl border border-line transition hover:-translate-y-0.5 hover:border-brand-500 hover:shadow-card">
                                @if ($banner->media)
                                    <img src="{{ $banner->media->urlFor(400) }}" alt="" class="aspect-[4/3] w-full bg-[linear-gradient(120deg,#ffe1ec,#eadcff)] object-contain" loading="lazy">
                                @else
                                    <div class="grid aspect-[4/3] place-items-center bg-[linear-gradient(120deg,#ffe1ec,#eadcff)] px-4 text-center text-xs text-muted">{{ $i === 0 ? 'Hero (uses the hero photo below)' : 'No photo: a product photo is used' }}</div>
                                @endif
                                <div class="flex items-center justify-between gap-2 p-3">
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-semibold uppercase tracking-wide text-gold">{{ $i === 0 ? 'Hero' : 'Promo '.$i }}{{ $banner->is_active ? '' : ' · inactive' }}</p>
                                        <p class="truncate text-sm font-semibold group-hover:text-brand-700">{{ $banner->title }}</p>
                                    </div>
                                    <x-icon name="edit" class="size-4 shrink-0 text-muted group-hover:text-brand-700" />
                                </div>
                            </a>
                        </li>
                    @empty
                        <li class="text-sm text-muted sm:col-span-3">No banners yet. <a href="{{ route('admin.banners.create') }}" class="font-semibold text-brand-700 hover:underline">Add the first one</a>.</li>
                    @endforelse
                </ul>
            </section>

            @foreach ($sections as $id => [$label, $help, $fields])
                <section x-show="is('{{ $id }}')" x-cloak class="admin-card" role="tabpanel">
                    <div class="admin-card-head">
                        <div>
                            <h2 class="font-semibold">{{ $label }}</h2>
                            <p class="text-xs text-muted">{{ $help }}</p>
                        </div>
                    </div>
                    <div class="grid gap-4 p-5 md:grid-cols-2">
                        @foreach ($fields as $key => $f)
                            @switch($f[0])
                                @case('toggle')
                                    <x-admin.checkbox :name="$key" :label="$f[1]" :checked="$values[$key] === '1'" class="rounded-xl bg-brand-50 p-3 md:col-span-2" />
                                    @break
                                @case('image')
                                    <x-admin.image-field :name="$key" :label="$f[1]" :media="$images[$key]" class="md:col-span-2" />
                                    @break
                                @case('textarea')
                                    <x-admin.field :name="$key" type="textarea" rows="3" :label="$f[1]" :value="$values[$key]" :maxlength="$f[3]" class="md:col-span-2" />
                                    @break
                                @default
                                    <x-admin.field :name="$key" :label="$f[1]" :value="$values[$key]" :maxlength="$f[3]" />
                            @endswitch
                        @endforeach
                    </div>
                </section>
            @endforeach
            <p class="mt-3 text-xs text-muted">Saving keeps the changes in every section, not only the one on screen.</p>
        </div>

        {{-- Sticky save bar --}}
        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-line/70 bg-white/95 backdrop-blur lg:left-64">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
                <p class="hidden text-sm text-muted sm:block">Changes go live as soon as you save.</p>
                <button type="submit" class="btn-primary w-full px-8 sm:w-auto">Save home page</button>
            </div>
        </div>
    </form>
</x-layouts.admin>

@php
    $status = $filters['status'] ?? null;
    // Status cards: label, count, icon, card colours, active ring.
    $tabs = [
        '' => ['All products', $counts->all_count, 'box', 'from-brand-700 to-[#ff5c8a]', 'ring-brand-700'],
        'active' => ['Live', $counts->active, 'eye', 'from-[#16a34a] to-[#4ade80]', 'ring-[#16a34a]'],
        'draft' => ['Drafts', $counts->draft, 'edit', 'from-[#f08a3c] to-[#ffc35a]', 'ring-[#f08a3c]'],
        'archived' => ['Archived', $counts->archived, 'folder', 'from-[#5b2a9e] to-[#c3a1ff]', 'ring-lilac-deep'],
        'trashed' => ['Trash', $counts->trashed, 'trash', 'from-[#64748b] to-[#a3b1c2]', 'ring-[#64748b]'],
    ];
    $statusPill = ['active' => ['Live', 'bg-[#dcfce7] text-[#15803d]', 'bg-[#22c55e]'], 'draft' => ['Draft', 'bg-[#fff1e0] text-[#c2410c]', 'bg-[#f08a3c]'], 'archived' => ['Archived', 'bg-[#efe4ff] text-lilac-deep', 'bg-lilac-deep']];
    $issues = ['no_offers' => 'Active products with no marketplace link', 'no_images' => 'Active products without photos', 'out_of_stock' => 'Active products out of stock everywhere', 'thin' => 'Products with thin descriptions'];
@endphp
<x-layouts.admin title="Products" heading="Products" subheading="Everything shoppers can browse. Prices and stock come from each product's marketplace links.">
    <x-slot:actions>
        <a href="{{ route('admin.products.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="size-4" /> Add product</a>
    </x-slot:actions>

    <nav class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5" aria-label="Product status">
        @foreach ($tabs as $key => [$label, $count, $icon, $grad, $ring])
            @php $on = (string) $status === (string) $key && empty($filters['issue']); @endphp
            <a href="{{ route('admin.products.index', array_filter(['status' => $key ?: null, 'q' => $filters['q'] ?? null])) }}" @if ($on) aria-current="page" @endif
               class="group flex items-center gap-3 rounded-2xl bg-white p-4 shadow-card transition hover:-translate-y-0.5 {{ $on ? 'ring-2 '.$ring : 'ring-1 ring-line/70' }}">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-gradient-to-br {{ $grad }} text-white shadow-card"><x-icon :name="$icon" class="size-5" /></span>
                <span class="min-w-0">
                    <span class="block text-[1.45rem] font-bold leading-none tabular-nums text-ink">{{ (int) $count }}</span>
                    <span class="mt-1 block truncate text-[13px] font-medium {{ $on ? 'text-ink' : 'text-muted' }}">{{ $label }}</span>
                </span>
            </a>
        @endforeach
    </nav>

    @if (! empty($filters['issue']))
        <div class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-sm text-amber-900">
            <span><x-icon name="alert" class="mr-1 inline size-4" /> Showing: {{ $issues[$filters['issue']] }}</span>
            <a href="{{ route('admin.products.index') }}" class="font-semibold underline">Clear</a>
        </div>
    @endif

    <form method="GET" class="mb-5 flex flex-wrap items-center gap-2 rounded-2xl bg-[linear-gradient(120deg,#fff0f5,#fff4ea_50%,#f6eeff)] p-3 ring-1 ring-brand-100" x-data="autoSubmit" role="search">
        @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        @if (! empty($filters['issue']))<input type="hidden" name="issue" value="{{ $filters['issue'] }}">@endif
        <label class="sr-only" for="p-q">Search products</label>
        <div class="relative max-w-sm flex-1">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-brand-700" />
            <input id="p-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search name or SKU…" class="admin-input bg-white pl-10">
        </div>
        <label class="sr-only" for="p-cat">Category</label>
        <select id="p-cat" name="category" class="admin-input w-auto bg-white" @change="submit">
            <option value="">All categories</option>
            @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(($filters['category'] ?? null) == $c->id)>{{ $c->name }}</option>@endforeach
        </select>
        <label class="sr-only" for="p-sort">Sort</label>
        <select id="p-sort" name="sort" class="admin-input w-auto bg-white" @change="submit">
            @foreach (['updated' => 'Recently updated', 'name' => 'Name A–Z', 'price' => 'Lowest price', 'views' => 'Most viewed', 'clicks' => 'Most redirected'] as $k => $l)
                <option value="{{ $k }}" @selected(($filters['sort'] ?? 'updated') === $k)>{{ $l }}</option>
            @endforeach
        </select>
        <button class="btn-primary h-10 min-h-10 px-5 text-sm">Search</button>
    </form>

    <form method="POST" action="{{ route('admin.products.bulk') }}" class="admin-card" x-data="bulk">
        @csrf
        <div class="flex flex-wrap items-center gap-2 border-b border-line bg-[linear-gradient(120deg,#4d0f27,#931c45_60%,#ff5c8a)] px-4 py-2.5 text-white" x-show="any" x-cloak>
            <span class="text-sm font-semibold"><span x-text="count"></span> selected</span>
            <label class="sr-only" for="bulk-action">Bulk action</label>
            <select id="bulk-action" name="action" class="admin-input h-9 w-auto text-ink" required>
                @if ($status === 'trashed')
                    <option value="restore">Restore</option>
                @else
                    <option value="active">Publish (make live)</option>
                    <option value="draft">Move to drafts</option>
                    <option value="archived">Archive</option>
                    <option value="feature">Feature on home page</option>
                    <option value="unfeature">Remove from featured</option>
                    <option value="trash">Move to trash</option>
                @endif
            </select>
            <button type="submit" class="btn btn-sm rounded-full bg-white font-semibold text-brand-800 hover:bg-cream">Apply</button>
        </div>

        @if ($products->isEmpty())
            <x-admin.empty icon="box" title="No products found" text="Try a different search or filter.">
                <a href="{{ route('admin.products.create') }}" class="btn-primary btn-sm">Add a product</a>
            </x-admin.empty>
        @else
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th class="w-10"><input type="checkbox" class="size-4 accent-brand-700" aria-label="Select all on this page" @change="toggleAll"></th>
                            <th>Product</th>
                            <th>Status</th>
                            <th>Marketplaces <span class="ml-1 inline-flex items-center gap-1 font-normal normal-case tracking-normal"><span class="size-2 rounded-full bg-amber-400"></span>not verified</span></th>
                            <th class="text-right">Lowest price</th>
                            <th class="text-right">Views</th>
                            <th class="text-right">Redirections</th>
                            <th class="w-10"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $p)
                            <tr>
                                <td><input type="checkbox" name="ids[]" value="{{ $p->id }}" data-bulk-item class="size-4 accent-brand-700" aria-label="Select {{ $p->name }}" @change="sync"></td>
                                <td class="min-w-64">
                                    <div class="flex items-center gap-3">
                                        <span class="block h-16 w-13 shrink-0 overflow-hidden rounded-xl bg-[linear-gradient(135deg,#ffd6e2,#eadcff)] p-0.5">
                                            @if ($p->primaryImage)<img src="{{ $p->primaryImage->urlFor(200) }}" alt="" class="size-full rounded-[10px] object-cover" loading="lazy" width="52" height="64">@else<span class="grid size-full place-items-center text-brand-700"><x-icon name="image" class="size-5" /></span>@endif
                                        </span>
                                        <div class="min-w-0">
                                            @if ($p->trashed())
                                                <span class="font-semibold text-muted">{{ $p->name }}</span>
                                            @else
                                                <a href="{{ route('admin.products.edit', $p) }}" class="font-semibold hover:text-brand-700">{{ $p->name }}</a>
                                            @endif
                                            <p class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-muted">
                                                <span class="font-mono">{{ $p->sku }}</span>
                                                <span class="rounded-full bg-brand-50 px-2 py-0.5 font-medium text-brand-700">{{ $p->category?->name ?? 'No category' }}</span>
                                                <span>{{ $p->variants_count }} {{ Str::plural('size', $p->variants_count) }}</span>
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if ($p->trashed())<span class="badge-red">Trash</span>
                                    @else
                                        @php [$sl, $sc, $sd] = $statusPill[$p->status]; @endphp
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $sc }}"><span class="size-1.5 rounded-full {{ $sd }}"></span>{{ $sl }}</span>
                                        @if ($p->is_featured)<span class="ml-1 inline-flex items-center gap-1 rounded-full bg-gradient-to-r from-[#ffd36b] to-[#ffb36b] px-2.5 py-1 text-xs font-semibold text-brand-900"><x-icon name="sparkle" class="size-3" />Featured</span>@endif
                                    @endif
                                </td>
                                <td class="min-w-[15.5rem]">
                                    <div class="flex flex-nowrap gap-1.5">
                                        @forelse ($p->offers as $o)
                                            <span title="{{ $o->marketplace->label() }}{{ $o->is_verified ? '' : ' (not verified)' }}{{ $o->in_stock ? '' : ' · out of stock' }}"
                                                  @class(['relative inline-flex h-8 items-center rounded-lg border bg-white px-2', 'border-line' => $o->in_stock, 'border-dashed border-line opacity-40 grayscale' => ! $o->in_stock])>
                                                <x-marketplace-logo :marketplace="$o->marketplace" class="{{ ['amazon' => 'h-3.5', 'flipkart' => 'h-5', 'meesho' => 'h-5'][$o->marketplace->value] }}" />
                                                @if (! $o->is_verified)<span class="absolute -right-1 -top-1 size-2.5 rounded-full bg-amber-400 ring-2 ring-white"></span>@endif
                                                <span class="sr-only">{{ $o->in_stock ? '' : '(out of stock)' }}</span>
                                            </span>
                                        @empty
                                            <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-deal"><x-icon name="alert" class="size-3" /> No links</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="text-right text-[15px] font-bold tabular-nums text-brand-700">{{ $p->min_price ? '₹'.number_format($p->min_price) : '—' }}</td>
                                <td class="text-right tabular-nums"><span class="inline-flex items-center gap-1.5 rounded-full bg-[#e0f2fe] px-2.5 py-1 text-xs font-semibold text-[#0369a1]"><x-icon name="eye" class="size-3.5" />{{ number_format($p->views_count) }}</span></td>
                                <td class="text-right tabular-nums"><span class="inline-flex items-center gap-1.5 rounded-full bg-[#fce7f3] px-2.5 py-1 text-xs font-semibold text-brand-700"><x-icon name="click" class="size-3.5" />{{ number_format($p->clicks_count) }}</span></td>
                                <td>
                                    @unless ($p->trashed())
                                        <div class="flex justify-end gap-1">
                                            @if ($p->isVisible())<a href="{{ $p->url() }}" target="_blank" rel="noopener" class="grid size-8 place-items-center rounded-full bg-[#e0f2fe] text-[#0369a1] transition hover:scale-110" title="View on store" aria-label="View {{ $p->name }} on store"><x-icon name="external" class="size-4" /></a>@endif
                                            @can('analytics.view')<a href="{{ route('admin.analytics.product', $p) }}" class="grid size-8 place-items-center rounded-full bg-[#efe4ff] text-lilac-deep transition hover:scale-110" title="Analytics" aria-label="Analytics for {{ $p->name }}"><x-icon name="chart" class="size-4" /></a>@endcan
                                            <a href="{{ route('admin.products.edit', $p) }}" class="grid size-8 place-items-center rounded-full bg-brand-50 text-brand-700 transition hover:scale-110" title="Edit" aria-label="Edit {{ $p->name }}"><x-icon name="edit" class="size-4" /></a>
                                        </div>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </form>

    <div class="mt-4">{{ $products->links('admin.partials.pagination') }}</div>
</x-layouts.admin>

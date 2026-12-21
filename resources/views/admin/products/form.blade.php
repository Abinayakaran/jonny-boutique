@php
    use App\Enums\Marketplace;
    use App\Models\ProductVariant;

    $editing = $product->exists;
    $listings = $editing ? $product->listings : collect();
    $offers = $listings->whereNull('product_variant_id')->keyBy(fn ($l) => $l->marketplace->value);
    $sizeLinks = $listings->whereNotNull('product_variant_id')->mapWithKeys(fn ($l) => [$l->variant?->size.'|'.$l->marketplace->value => $l->url]);
    $currentSizes = old('sizes', $editing ? $product->variants->pluck('size')->all() : []);
    $stockBySize = $editing ? $product->variants->pluck('stock', 'size') : collect();
    $lowStock = (int) config('shop.low_stock');
    $staleDays = (int) config('admin.stale_price_days');

    // Tabs: each error opens the tab that holds its field.
    $tabFields = [
        'details' => ['name', 'sku', 'category_id', 'gender', 'mrp', 'short_description', 'description', 'fabric', 'care', 'colour', 'colour_hex', 'colour_group', 'size_chart', 'size_chart_alt'],
        'links' => ['offers', 'status', 'price', 'sell_online'],
        'sizes' => ['sizes', 'size_links', 'stock'],
        'photos' => ['images', 'alt'],
        'seo' => ['meta_title', 'meta_description', 'slug', 'focus_keyword'],
    ];
    $tabErrors = collect($tabFields)->map(fn ($fields) => collect($errors->keys())->contains(fn ($k) => in_array(strtok($k, '.'), $fields, true)));
    $firstTab = $tabErrors->filter()->keys()->first() ?? 'details';
    $pricedLinks = $offers->filter(fn ($o) => $o->url && $o->price > 0)->count();
    $tabs = [
        'details' => ['Details', 'edit', null],
        'links' => ['Prices & links', 'link', $editing ? $pricedLinks.'/'.count(Marketplace::cases()) : null],
        'sizes' => ['Sizes & stock', 'ruler', $editing ? $product->variants->sum('stock').' pcs' : null],
        'photos' => ['Photos', 'image', $editing ? (string) $product->images->count() : null],
        'seo' => ['Google listing', 'search', null],
    ];

    // “Ready to go live” checklist, from what is saved.
    $checks = [
        ['details', 'Name, category and colour', $editing && $product->colour],
        ['details', 'Description of 150+ characters', $editing && mb_strlen(strip_tags((string) $product->description)) >= 150],
        ['links', 'A marketplace link or a website price', $pricedLinks > 0 || ($editing && $product->isSoldOnline())],
        ['photos', 'At least one photo', $editing && $product->images->isNotEmpty()],
        ['sizes', 'Sizes ticked', $editing && $product->variants->isNotEmpty()],
        ['seo', 'Google description', $editing && ($product->meta_description || $product->short_description)],
    ];
    $done = collect($checks)->filter(fn ($c) => $c[2])->count();
@endphp
<x-layouts.admin :title="$editing ? 'Edit · '.$product->name : 'New product'" :heading="$editing ? $product->name : 'Add a product'"
    :subheading="$editing ? 'SKU '.$product->sku.' · last updated '.$product->updated_at->diffForHumans() : 'Shoppers compare prices and buy on the marketplaces you link below.'">
    <x-slot:breadcrumb><a href="{{ route('admin.products.index') }}" class="hover:text-brand-700">Products</a> / {{ $editing ? 'Edit' : 'New' }}</x-slot:breadcrumb>
    @if ($editing)
        <x-slot:actions>
            @if ($product->isVisible())<a href="{{ $product->url() }}" target="_blank" rel="noopener" class="btn-ghost btn-sm"><x-icon name="external" class="size-4" /> View on store</a>@endif
            <a href="{{ route('admin.products.smart-fit', $product) }}" class="btn-sm btn bg-fit text-white hover:brightness-110"><x-icon name="ruler" class="size-4" /> Smart Fit</a>
            @can('analytics.view')<a href="{{ route('admin.analytics.product', $product) }}" class="btn-ghost btn-sm"><x-icon name="chart" class="size-4" /> Analytics</a>@endcan
        </x-slot:actions>
    @endif

    <div x-data="formTabs" data-default="{{ $firstTab }}" data-tabs="{{ implode(',', array_keys($tabs)) }}" class="grid gap-6 pb-24 xl:grid-cols-[1fr_320px]">
        <div class="min-w-0 space-y-6">
            {{-- Step tabs --}}
            <nav class="admin-card sticky top-2 z-20 overflow-x-auto p-1.5 lg:top-20" aria-label="Product sections">
                <ol class="flex min-w-max gap-1" role="tablist">
                    @foreach ($tabs as $key => [$label, $icon, $count])
                        <li>
                            <button type="button" role="tab" data-tab="{{ $key }}" @click="pick" :aria-selected="is('{{ $key }}')"
                                    class="relative flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition"
                                    :class="is('{{ $key }}') ? 'bg-gradient-to-r from-brand-700 via-brand-500 to-coral text-white shadow-[0_8px_18px_-8px_rgb(16_32_112/0.7)]' : 'text-ink/70 hover:bg-brand-50 hover:text-brand-700'">
                                <span class="grid size-6 place-items-center rounded-lg text-[11px]" :class="is('{{ $key }}') ? 'bg-white/20' : 'bg-brand-50 text-brand-700'">{{ $loop->iteration }}</span>
                                {{ $label }}
                                @if ($count !== null)<span class="rounded-full px-1.5 text-[11px] font-semibold" :class="is('{{ $key }}') ? 'bg-white/20' : 'bg-sand text-muted'">{{ $count }}</span>@endif
                                @if ($tabErrors[$key])<span class="absolute right-1.5 top-1.5 size-2 rounded-full bg-deal" title="Needs attention"></span><span class="sr-only">(needs attention)</span>@endif
                            </button>
                        </li>
                    @endforeach
                </ol>
            </nav>

            @if ($errors->any())
                <div class="rounded-xl border border-deal/30 bg-red-50 px-4 py-3 text-sm text-deal" role="alert">Some fields need attention. Tabs with a red dot have them.</div>
            @endif

    <form method="POST" action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}" id="product-form" class="space-y-6" enctype="multipart/form-data" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div x-show="is('details')" class="space-y-6" role="tabpanel">
            {{-- Basics --}}
            <section class="admin-card" aria-labelledby="h-basics">
                <div class="bg-[linear-gradient(90deg,#f3f5fb,transparent)] rounded-t-2xl admin-card-head"><h2 id="h-basics" class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-brand-700 to-[#e0a020] text-white shadow-card"><x-icon name="edit" class="size-4" /></span>Product details</h2></div>
                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <x-admin.field name="name" label="Product name" :value="$product->name" required maxlength="160" class="sm:col-span-2" help="Write it the way shoppers search, e.g. “Floral Print Cotton Anarkali Kurta”." />
                    <x-admin.field name="sku" label="SKU" :value="$product->sku" required maxlength="40" help="Your internal code. Letters, numbers, - and _." />
                    <div>
                        <label for="f-category_id" class="admin-label">Category <span class="text-deal" aria-hidden="true">*</span></label>
                        <select id="f-category_id" name="category_id" class="admin-input" required>
                            <option value="">Choose…</option>
                            @foreach ($categories->sortBy(fn ($c) => ($c->parent?->name ? $c->parent->name.' › ' : '').$c->name) as $c)
                                <option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->parent ? $c->parent->name.' › ' : '' }}{{ $c->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="f-gender" class="admin-label">For</label>
                        <select id="f-gender" name="gender" class="admin-input">
                            @foreach (['women' => 'Women', 'men' => 'Men', 'unisex' => 'Unisex'] as $k => $l)<option value="{{ $k }}" @selected(old('gender', $product->gender) === $k)>{{ $l }}</option>@endforeach
                        </select>
                    </div>
                    <x-admin.field name="mrp" type="number" label="MRP (₹)" :value="$product->mrp" min="0" step="1" inputmode="numeric" help="Optional. Shown struck-through when marketplaces sell below it." />
                    <x-admin.field name="short_description" type="textarea" rows="2" label="Short description" :value="$product->short_description" maxlength="300" class="sm:col-span-2" help="One or two sentences shown near the price and used as the default Google snippet." />
                    <x-admin.field name="description" type="textarea" rows="8" label="Full description" :value="$product->description" class="sm:col-span-2"
                        help="Basic formatting allowed: <p>, <strong>, <em>, <ul>/<li>, <h2>/<h3>, links. Anything else is removed automatically. Aim for 150+ characters — it helps SEO." />
                </div>
            </section>

            {{-- Attributes --}}
            <section class="admin-card" aria-labelledby="h-attr">
                <div class="bg-[linear-gradient(90deg,#fff4ea,transparent)] rounded-t-2xl admin-card-head"><h2 id="h-attr" class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#f08a3c] to-[#ffc35a] text-white shadow-card"><x-icon name="gem" class="size-4" /></span>Fabric, colour &amp; care</h2></div>
                <div class="grid gap-4 p-5 sm:grid-cols-2">
                    <x-admin.field name="fabric" label="Fabric" :value="$product->fabric" maxlength="80" placeholder="e.g. Cotton, Rayon, Georgette" />
                    <x-admin.field name="care" label="Care" :value="$product->care" maxlength="255" placeholder="e.g. Gentle machine wash cold" />
                    <x-admin.field name="colour" label="Colour name" :value="$product->colour" maxlength="40" placeholder="e.g. Mustard Yellow" />
                    <div x-data="swatch" data-value="{{ old('colour_hex', $product->colour_hex) }}">
                        <label for="f-colour_hex" class="admin-label">Colour swatch</label>
                        <div class="flex gap-2">
                            <span class="size-10 shrink-0 rounded-lg border border-line" :style="{ background: value }"></span>
                            <input id="f-colour_hex" name="colour_hex" type="text" x-model="value" maxlength="7" placeholder="#c9a227" class="admin-input font-mono" pattern="#[0-9a-fA-F]{6}">
                        </div>
                        @error('colour_hex')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>
                    <x-admin.field name="colour_group" label="Colour group code" :value="$product->colour_group" maxlength="60" placeholder="e.g. ANARKALI-ZARI" class="sm:col-span-2"
                        help="Give every colour of the same design the same code. Shoppers then see all colours as swatches on the product page and can switch between them." />
                    <div class="sm:col-span-2 rounded-xl border border-line bg-sand px-4 py-3 text-sm">
                        <p class="admin-label mb-1">Customer rating</p>
                        @if ($product->exists && $product->rating)
                            <p class="flex flex-wrap items-center gap-2"><x-stars :rating="$product->rating" size="size-4" /> <strong>{{ number_format((float) $product->rating, 1) }}</strong> <span class="text-muted">from {{ number_format((int) $product->rating_count) }} {{ \Illuminate\Support\Str::plural('rating', (int) $product->rating_count) }}</span></p>
                        @else
                            <p class="text-muted">No rating yet.</p>
                        @endif
                        <p class="mt-1 text-xs text-muted">Calculated automatically from customer reviews on this website. Hide or delete reviews on the <a href="{{ route('admin.reviews.index', $product->exists ? ['product' => $product->id] : []) }}" class="font-semibold text-brand-700 underline">Reviews</a> page.</p>
                    </div>
                    <x-admin.image-field name="size_chart" label="Size chart picture" :media="$product->sizeChartMedia" ratio="aspect-[4/3]" class="sm:col-span-2" empty="No size chart yet — the category's chart is used, if it has one."
                        help="JPG, PNG or WebP, at least 400 px wide. Shown on the product page under “Size chart”. Leave empty to use the category's size chart." />
                </div>
            </section>

        </div>

        <div x-show="is('links')" x-cloak class="space-y-6" role="tabpanel">
            {{-- Selling on this website --}}
            <section class="admin-card overflow-hidden" aria-labelledby="h-sell">
                <div class="bg-[linear-gradient(90deg,#fff1e6,transparent)] rounded-t-2xl admin-card-head">
                    <h2 id="h-sell" class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#e0a020] to-[#f0c040] text-white shadow-card"><x-icon name="bag" class="size-4" /></span>Sell on this website</h2>
                    <span class="text-xs text-muted">Customers pay you directly with Razorpay</span>
                </div>
                <div class="grid gap-5 p-5 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line p-4 transition has-[:checked]:border-[#ff8a6b] has-[:checked]:bg-[#fff4ec] sm:col-span-2">
                        <input type="hidden" name="sell_online" value="0">
                        <input type="checkbox" name="sell_online" value="1" @checked(old('sell_online', session()->hasOldInput() ? false : $product->sell_online)) class="mt-0.5 size-5 rounded border-line accent-brand-700">
                        <span class="text-sm"><span class="font-semibold text-ink">Show “Buy now” on the product page</span>
                            <span class="block text-xs text-muted">Needs a website price below and stock on the Sizes &amp; stock tab. Sizes with 0 stock can't be bought here (marketplace links still work).</span></span>
                    </label>
                    <x-admin.field name="price" type="number" label="Website price (₹)" :value="$product->price ? (float) $product->price : null" min="1" step="0.01" inputmode="decimal" help="Inclusive of tax. Must not be above the MRP." />
                    <div class="rounded-xl bg-[linear-gradient(120deg,#f3f5fb,#eef1fa)] p-4 text-sm">
                        <p class="font-semibold text-ink">Delivery charge</p>
                        <p class="mt-1 text-muted">₹{{ config('shop.shipping_fee') }} per order{{ config('shop.free_shipping_over') > 0 ? ', free over ₹'.number_format(config('shop.free_shipping_over')) : '' }}. Set in the .env file (SHOP_SHIPPING_FEE, SHOP_FREE_SHIPPING_OVER).</p>
                    </div>
                </div>
            </section>

            {{-- Marketplaces --}}
            <section class="admin-card overflow-hidden" aria-labelledby="h-offers">
                <div class="bg-[linear-gradient(90deg,#eef4ff,transparent)] rounded-t-2xl admin-card-head">
                    <h2 id="h-offers" class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#2563eb] to-[#60a5fa] text-white shadow-card"><x-icon name="link" class="size-4" /></span>Marketplace links &amp; prices</h2>
                    <span class="text-xs text-muted">Leave a link empty to hide that marketplace</span>
                </div>
                @error('status')<p class="mx-5 mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm font-semibold text-deal">{{ $message }}</p>@enderror
                <div class="divide-y divide-line">
                    @foreach (Marketplace::cases() as $m)
                        @php
                            $o = $offers->get($m->value);
                            $k = "offers.{$m->value}";
                            $n = "offers[{$m->value}]";
                            $stale = $o && (! $o->last_checked_at || $o->last_checked_at->lt(now()->subDays($staleDays)));
                        @endphp
                        <fieldset class="border-l-4 p-5 {{ ['amazon' => 'border-l-amazon-dark', 'flipkart' => 'border-l-flipkart', 'meesho' => 'border-l-meesho'][$m->value] ?? 'border-l-line' }}">
                            <legend class="sr-only">{{ $m->label() }}</legend>
                            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex h-9 items-center rounded-lg border border-line bg-white px-3 shadow-card"><x-marketplace-logo :marketplace="$m" class="{{ ['amazon' => 'h-4', 'flipkart' => 'h-6', 'meesho' => 'h-6'][$m->value] }}" /></span>
                                @if ($o)
                                    <span class="flex flex-wrap items-center gap-2 text-xs text-muted">
                                        <span>{{ number_format($o->clicks_count) }} redirections</span>
                                        <span aria-hidden="true">·</span>
                                        <span @class(['font-semibold text-amber-700' => $stale])>Price checked {{ $o->last_checked_at ? $o->last_checked_at->diffForHumans() : 'never' }}</span>
                                        <a href="{{ $o->url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-semibold text-brand-700 hover:underline">Open <x-icon name="external" class="size-3" /></a>
                                    </span>
                                @endif
                            </div>
                            <div class="grid gap-3 sm:grid-cols-6">
                                <x-admin.field :name="$n.'[url]'" :id="'o-'.$m->value.'-url'" label="Product page link" type="url" :value="$o?->url" maxlength="1024" class="sm:col-span-6"
                                    :placeholder="'https://'.$m->allowedHosts()[0].'/…'" :help="'Must be an https link on '.implode(' or ', $m->allowedHosts()).'.'" />
                                <x-admin.field :name="$n.'[price]'" :id="'o-'.$m->value.'-price'" label="Selling price (₹)" type="number" :value="$o?->price ? (float) $o->price : null" min="1" step="0.01" inputmode="decimal" class="sm:col-span-1" />
                                <x-admin.field :name="$n.'[mrp]'" :id="'o-'.$m->value.'-mrp'" label="MRP (₹)" type="number" :value="$o?->mrp ? (float) $o->mrp : null" min="0" step="0.01" inputmode="decimal" class="sm:col-span-1" />
                                <x-admin.field :name="$n.'[external_id]'" :id="'o-'.$m->value.'-ext'" :label="$m->idLabel()" :value="$o?->external_id" maxlength="64" class="sm:col-span-2" />
                                <x-admin.field :name="$n.'[seller_sku]'" :id="'o-'.$m->value.'-sku'" label="Your seller SKU" :value="$o?->seller_sku" maxlength="64" class="sm:col-span-2" help="Used by automatic price & stock sync." />
                            </div>
                            <div class="mt-3 flex flex-wrap gap-x-6 gap-y-2">
                                <x-admin.checkbox :name="$n.'[in_stock]'" label="In stock" :checked="$o ? $o->in_stock : true" />
                                <x-admin.checkbox :name="$n.'[is_active]'" label="Show on store" :checked="$o ? $o->is_active : true" />
                                <x-admin.checkbox :name="$n.'[is_verified]'" label="Link verified" help="I opened it and it's the exact product" :checked="$o?->is_verified ?? false" />
                                @if ($o)<x-admin.checkbox :name="$n.'[mark_checked]'" label="Price re-checked today" :checked="false" />@endif
                            </div>
                        </fieldset>
                    @endforeach
                </div>
            </section>

        </div>

        <div x-show="is('sizes')" x-cloak class="space-y-6" role="tabpanel">
            {{-- Sizes --}}
            <section class="admin-card" aria-labelledby="h-sizes" x-data="toggle" data-open="{{ $errors->has('size_links.*') || $sizeLinks->isNotEmpty() ? '1' : '0' }}">
                <div class="bg-[linear-gradient(90deg,#eef1fa,transparent)] rounded-t-2xl admin-card-head"><h2 id="h-sizes" class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#102070] to-[#3050b0] text-white shadow-card"><x-icon name="ruler" class="size-4" /></span>Sizes &amp; stock</h2></div>
                <div class="p-5">
                    <fieldset>
                        <legend class="admin-help mt-0 mb-3">Tick every size you sell, and type how many pieces you have of each. Stock is only used for sales on this website; it goes down by itself when someone pays.</legend>
                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-5">
                            @foreach (ProductVariant::SIZE_ORDER as $size)
                                @php $have = $stockBySize->get($size); $shown = old("stock.{$size}", $have ?? 0); @endphp
                                <div class="rounded-xl border border-line p-2.5 transition has-[:checked]:border-[#a77be0] has-[:checked]:bg-[#f8f2ff]">
                                    <label class="flex cursor-pointer items-center gap-2">
                                        <input type="checkbox" name="sizes[]" value="{{ $size }}" class="size-4 rounded border-line accent-brand-700" @checked(in_array($size, $currentSizes, true))>
                                        <span class="text-sm font-bold text-ink">{{ $size === 'FREE' ? 'Free size' : $size }}</span>
                                        @if ($have !== null)
                                            <span class="ml-auto rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $have < 1 ? 'bg-[#fee2e2] text-[#b91c1c]' : ($have <= $lowStock ? 'bg-[#ffedd5] text-[#c2410c]' : 'bg-[#dcfce7] text-[#15803d]') }}">{{ $have < 1 ? 'Out' : ($have <= $lowStock ? 'Low' : 'OK') }}</span>
                                        @endif
                                    </label>
                                    <label for="stock-{{ $size }}" class="sr-only">Stock for size {{ $size }}</label>
                                    <input id="stock-{{ $size }}" type="number" name="stock[{{ $size }}]" value="{{ $shown }}" min="0" max="100000" step="1" inputmode="numeric" class="admin-input mt-2 h-9 text-sm tabular-nums" aria-describedby="stock-help">
                                    @if ($have !== null)<input type="hidden" name="stock_was[{{ $size }}]" value="{{ $have }}">@endif
                                    @error("stock.{$size}")<p class="admin-error">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                        </div>
                        <p id="stock-help" class="admin-help">Pieces in stock. For restocks with a note and full history, use <a href="{{ route('admin.stock.index') }}" class="font-semibold text-brand-700 underline">Stock</a>.</p>
                        @error('sizes')<p class="admin-error">{{ $message }}</p>@enderror
                    </fieldset>

                    <button type="button" class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700" @click="toggle" :aria-expanded="open">
                        <x-icon name="chevron-down" class="size-4 transition" x-bind:class="open ? 'rotate-180' : ''" /> Size-specific marketplace links (optional)
                    </button>
                    <div x-show="open" x-collapse x-cloak>
                        <p class="admin-help mb-3">If a marketplace has a separate page per size, paste it here. When a shopper picks that size, the button goes straight to it. Price and stock follow the main link above.</p>
                        <div class="overflow-x-auto">
                            <table class="admin-table">
                                <thead><tr><th>Size</th>@foreach (Marketplace::cases() as $m)<th>{{ $m->label() }}</th>@endforeach</tr></thead>
                                <tbody>
                                    @foreach (ProductVariant::SIZE_ORDER as $size)
                                        <tr>
                                            <td class="font-semibold">{{ $size }}</td>
                                            @foreach (Marketplace::cases() as $m)
                                                <td class="min-w-56">
                                                    <label class="sr-only" for="sl-{{ $size }}-{{ $m->value }}">{{ $m->label() }} link for size {{ $size }}</label>
                                                    <input id="sl-{{ $size }}-{{ $m->value }}" type="url" name="size_links[{{ $size }}][{{ $m->value }}]" value="{{ old("size_links.{$size}.{$m->value}", $sizeLinks->get($size.'|'.$m->value)) }}" placeholder="https://…" class="admin-input h-9 text-xs">
                                                    @error("size_links.{$size}.{$m->value}")<p class="admin-error">{{ $message }}</p>@enderror
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

        </div>

        <div x-show="is('seo')" x-cloak class="space-y-6" role="tabpanel">
            {{-- SEO --}}
            <section class="admin-card" aria-labelledby="h-seo">
                <div class="bg-[linear-gradient(90deg,#effdf4,transparent)] rounded-t-2xl admin-card-head"><h2 id="h-seo" class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#16a34a] to-[#4ade80] text-white shadow-card"><x-icon name="search" class="size-4" /></span>Search engine listing</h2><span class="badge-green">SEO</span></div>
                <div class="grid gap-5 p-5 lg:grid-cols-2">
                    <div class="space-y-4">
                        <div x-data="counter" data-max="60" data-ideal="50">
                            <div class="flex items-baseline justify-between"><label for="f-meta_title" class="admin-label">Meta title</label><span class="text-xs tabular-nums" :class="state" x-text="text"></span></div>
                            <input id="f-meta_title" name="meta_title" value="{{ old('meta_title', $product->meta_title) }}" maxlength="70" class="admin-input" placeholder="Defaults to the product name + store name">
                            @error('meta_title')<p class="admin-error">{{ $message }}</p>@enderror
                        </div>
                        <div x-data="counter" data-max="160" data-ideal="140">
                            <div class="flex items-baseline justify-between"><label for="f-meta_description" class="admin-label">Meta description</label><span class="text-xs tabular-nums" :class="state" x-text="text"></span></div>
                            <textarea id="f-meta_description" name="meta_description" rows="3" maxlength="170" class="admin-textarea" placeholder="Defaults to the short description">{{ old('meta_description', $product->meta_description) }}</textarea>
                            @error('meta_description')<p class="admin-error">{{ $message }}</p>@enderror
                        </div>
                        <x-admin.field name="slug" label="URL slug" :value="$product->slug" maxlength="180" help="Leave blank to generate from the name. Changing it later keeps the old URL working with a 301 redirect." />
                        <x-admin.field name="focus_keyword" label="Focus keyword" :value="$product->focus_keyword" maxlength="80" placeholder="e.g. cotton anarkali kurta" help="For your reference: use it in the name, short description and first paragraph." />
                        <x-admin.checkbox name="noindex" label="Hide from search engines (noindex)" help="Only for duplicates or test products." :checked="$product->noindex" />
                    </div>
                    <div>
                        <p class="admin-label">Google preview</p>
                        <div class="rounded-xl border border-line bg-white p-4 shadow-sm" x-data="seoPreview" data-base="{{ url('/product') }}">
                            <p class="truncate text-xs text-[#202124]" x-text="url"></p>
                            <p class="mt-1 text-lg leading-snug text-[#1a0dab]" x-text="shownTitle"></p>
                            <p class="mt-1 text-sm leading-snug text-[#4d5156]" x-text="shownDescription"></p>
                        </div>
                        <p class="admin-help">Approximate. Google may rewrite titles and snippets.</p>
                    </div>
                </div>
            </section>
        </div>
    </form>

            @if ($editing)
                <div x-show="is('photos')" x-cloak role="tabpanel">
        {{-- Photos (separate forms: upload, update details, delete) --}}
            <section id="photos-card" class="admin-card" aria-labelledby="h-photos">
                <div class="bg-[linear-gradient(90deg,#f3f5fb,transparent)] rounded-t-2xl admin-card-head">
                    <h2 id="h-photos" class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#e0457b] to-coral text-white shadow-card"><x-icon name="image" class="size-4" /></span>Photos <span class="font-normal text-muted">({{ $product->images->count() }}/{{ config('admin.max_images_per_product') }})</span></h2>
                    <span class="text-xs text-muted">Converted to WebP in 4 sizes automatically. Portrait 4:5 works best.</span>
                </div>
    
                @if ($product->images->isNotEmpty())
                    <form method="POST" action="{{ route('admin.products.images.update', $product) }}" class="p-5">
                        @csrf @method('PATCH')
                        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                            @foreach ($product->images as $img)
                                <li class="overflow-hidden rounded-xl border border-line">
                                    <div class="relative aspect-[4/5] bg-sand">
                                        <img src="{{ $img->urlFor(400) }}" alt="{{ $img->alt }}" class="size-full object-cover" loading="lazy" width="400" height="500">
                                        @if ($loop->first)<span class="badge-green absolute left-2 top-2 bg-white">Main photo</span>@endif
                                    </div>
                                    <div class="space-y-2 p-3">
                                        <label for="alt-{{ $img->id }}" class="admin-label text-xs">Alt text</label>
                                        <input id="alt-{{ $img->id }}" name="alt[{{ $img->id }}]" value="{{ old('alt.'.$img->id, $img->alt) }}" maxlength="160" required class="admin-input h-9 text-xs">
                                        @error('alt.'.$img->id)<p class="admin-error">{{ $message }}</p>@enderror
                                        <div class="flex items-center justify-between gap-2">
                                            <label class="flex items-center gap-1.5 text-xs"><span class="text-muted">Order</span>
                                                <input type="number" name="order[{{ $img->id }}]" value="{{ $img->sort_order }}" min="0" max="999" class="admin-input h-8 w-16 text-xs"></label>
                                            @unless ($loop->first)
                                                <label class="flex items-center gap-1.5 text-xs"><input type="radio" name="primary" value="{{ $img->id }}" class="accent-brand-700"> Make main</label>
                                            @endunless
                                            <button type="submit" form="del-img-{{ $img->id }}" class="rounded-md p-1.5 text-muted hover:bg-red-50 hover:text-deal" aria-label="Delete photo {{ $loop->iteration }}"><x-icon name="trash" class="size-4" /></button>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        <button type="submit" class="btn-primary btn-sm mt-4">Save photo details</button>
                    </form>
                    @foreach ($product->images as $img)
                        <form id="del-img-{{ $img->id }}" method="POST" action="{{ route('admin.products.images.destroy', [$product, $img]) }}" x-data="confirmSubmit" data-message="Delete this photo? This cannot be undone." @submit="check" class="hidden">
                            @csrf @method('DELETE')
                        </form>
                    @endforeach
                @endif
    
                @if ($product->images->count() < config('admin.max_images_per_product'))
                    <form method="POST" action="{{ route('admin.products.images.store', $product) }}" enctype="multipart/form-data" class="border-t border-line p-5">
                        @csrf
                        <label for="images" class="admin-label">Upload photos</label>
                        <div class="flex flex-wrap items-center gap-3">
                            <input id="images" type="file" name="images[]" multiple required accept="image/jpeg,image/png,image/webp"
                                   class="block text-sm file:mr-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
                            <button type="submit" class="btn-primary btn-sm">Upload</button>
                        </div>
                        <p class="admin-help">JPG, PNG or WebP · at least 400×400 px · up to {{ round(config('admin.max_image_kb') / 1024) }} MB each. Alt text is pre-filled from the product name — refine it after uploading.</p>
                        @error('images')<p class="admin-error">{{ $message }}</p>@enderror
                        @error('images.*')<p class="admin-error">{{ $message }}</p>@enderror
                    </form>
                @endif
            </section>
                </div>
            @else
                {{-- New product: pick photos now; they upload with “Create product” (the input belongs to #product-form). --}}
                <div x-show="is('photos')" x-cloak role="tabpanel">
                <section class="admin-card" x-data="photoPicker" data-max="{{ config('admin.max_images_per_product') }}" aria-labelledby="h-newphotos">
                    <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#f3f5fb,transparent)]">
                        <h2 id="h-newphotos" class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#e0457b] to-coral text-white shadow-card"><x-icon name="image" class="size-4" /></span>Photos</h2>
                        <span class="text-xs text-muted">Up to {{ config('admin.max_images_per_product') }} · the first one is the main photo</span>
                    </div>
                    <div class="p-5">
                        <label for="new-images" class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-brand-500/40 bg-[linear-gradient(120deg,#f3f5fb,#fff4ea_50%,#eef1fa)] px-6 py-10 text-center transition hover:border-brand-500">
                            <span class="grid size-14 place-items-center rounded-2xl bg-gradient-to-br from-brand-700 to-coral text-white shadow-card"><x-icon name="image" class="size-7" /></span>
                            <span class="mt-4 text-[15px] font-semibold text-ink">Click to choose photos</span>
                            <span class="mt-1 text-sm text-muted">JPG, PNG or WebP · at least 400×400 px · up to {{ round(config('admin.max_image_kb') / 1024) }} MB each. Portrait 4:5 looks best.</span>
                            <span class="mt-4 inline-flex rounded-full bg-white px-5 py-2 text-sm font-semibold text-brand-700 shadow-card">Browse files</span>
                        </label>
                        <input id="new-images" x-ref="input" type="file" name="images[]" form="product-form" multiple accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pick">

                        <div x-show="has" x-cloak class="mt-5">
                            <p class="text-sm font-semibold text-ink"><span x-text="count"></span> chosen. They upload when you press <strong>Create product</strong>.</p>
                            <ul class="mt-3 grid grid-cols-3 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                                <template x-for="p in previews" :key="p.url">
                                    <li class="overflow-hidden rounded-xl bg-[linear-gradient(135deg,#ffd6e2,#eadcff)] p-1">
                                        <img :src="p.url" :alt="p.name" class="aspect-[4/5] w-full rounded-lg object-cover">
                                    </li>
                                </template>
                            </ul>
                            <p x-show="tooMany" x-cloak class="admin-error">Only the first {{ config('admin.max_images_per_product') }} photos are allowed. Remove some and choose again.</p>
                        </div>
                        @error('images')<p class="admin-error">{{ $message }}</p>@enderror
                        @error('images.*')<p class="admin-error">{{ $message }}</p>@enderror
                        @if ($errors->any())<p class="admin-help">Browsers forget chosen files when a form comes back with errors, so please choose the photos again.</p>@endif
                        <p class="admin-help">Alt text is filled in from the product name. You can refine it and change the order after creating the product.</p>
                    </div>
                </section>
                </div>
            @endif
        </div>

        {{-- Sidebar: status, checklist, numbers --}}
        <aside class="space-y-6 xl:sticky xl:top-20 xl:self-start">
            <section class="admin-card" aria-labelledby="h-publish">
                <div class="bg-[linear-gradient(90deg,#f3f5fb,transparent)] rounded-t-2xl admin-card-head"><h2 id="h-publish" class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-brand-700 to-coral text-white shadow-card"><x-icon name="eye" class="size-4" /></span>Who can see it</h2></div>
                <div class="space-y-4 p-5">
                    <fieldset class="space-y-2">
                        <legend class="sr-only">Status</legend>
                        @foreach (['draft' => ['Draft', 'Hidden while you work on it', 'edit', 'peer-checked:border-amber-400 peer-checked:bg-amber-50'], 'active' => ['Live on store', 'Shoppers can find and buy it', 'eye', 'peer-checked:border-[#22c55e] peer-checked:bg-green-50'], 'archived' => ['Archived', 'Hidden, kept for records', 'box', 'peer-checked:border-muted peer-checked:bg-sand']] as $k => [$l, $hint, $icon, $on])
                            <label class="block cursor-pointer">
                                <input type="radio" name="status" value="{{ $k }}" form="product-form" class="peer sr-only" @checked(old('status', $product->status ?: 'draft') === $k)>
                                <span class="flex items-center gap-3 rounded-xl border-2 border-line px-3 py-2.5 transition hover:border-brand-100 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 {{ $on }}">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-white shadow-card"><x-icon :name="$icon" class="size-4" /></span>
                                    <span><span class="block text-sm font-semibold text-ink">{{ $l }}</span><span class="block text-xs text-muted">{{ $hint }}</span></span>
                                </span>
                            </label>
                        @endforeach
                    </fieldset>
                    <x-admin.field name="published_at" type="datetime-local" form="product-form" label="Publish date (optional)" :value="$product->published_at?->format('Y-m-d\TH:i')" help="Live products with a future date stay hidden until then." />
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl bg-brand-50 p-3">
                        <input type="hidden" name="is_featured" value="0" form="product-form">
                        <input type="checkbox" name="is_featured" value="1" form="product-form" @checked(old('is_featured', session()->hasOldInput() ? false : $product->is_featured)) class="mt-0.5 size-4 rounded border-line accent-brand-700">
                        <span class="text-sm"><span class="font-semibold text-ink">Feature on home page</span><span class="block text-xs text-muted">Shows it in “The featured edit”.</span></span>
                    </label>
                </div>
            </section>

            <section class="admin-card" aria-labelledby="h-ready">
                <div class="bg-[linear-gradient(90deg,#effdf4,transparent)] rounded-t-2xl admin-card-head">
                    <h2 id="h-ready" class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#16a34a] to-[#4ade80] text-white shadow-card"><x-icon name="check" class="size-4" /></span>Ready to go live?</h2>
                    <span class="text-xs font-semibold text-brand-700">{{ $done }}/{{ count($checks) }}</span>
                </div>
                <div class="p-5">
                    <div class="h-2 rounded-full bg-brand-50"><div class="h-2 rounded-full bg-gradient-to-r from-brand-700 to-coral" style="width: {{ round($done / count($checks) * 100) }}%"></div></div>
                    <ul class="mt-4 space-y-1">
                        @foreach ($checks as [$tab, $label, $ok])
                            <li>
                                <button type="button" data-tab="{{ $tab }}" @click="pick" class="flex w-full items-center gap-2.5 rounded-lg px-2 py-1.5 text-left text-sm transition hover:bg-brand-50">
                                    @if ($ok)
                                        <span class="grid size-5 shrink-0 place-items-center rounded-full bg-[#22c55e] text-white"><x-icon name="check" class="size-3" /></span><span class="text-ink">{{ $label }}</span>
                                    @else
                                        <span class="size-5 shrink-0 rounded-full border-2 border-dashed border-gold-light"></span><span class="text-muted">{{ $label }}</span>
                                    @endif
                                </button>
                            </li>
                        @endforeach
                    </ul>
                    @unless ($editing)<p class="admin-help">Ticks appear as you save.</p>@endunless
                </div>
            </section>

            @if ($editing)
                <section class="admin-card grid grid-cols-2 gap-px overflow-hidden bg-line/70 text-sm">
                    @foreach ([['Lowest price', $product->min_price ? '₹'.number_format($product->min_price) : '—'], ['Views', number_format($product->views_count)], ['Redirections', number_format($product->clicks_count)], ['Created', $product->created_at->format('j M Y')]] as [$dt, $dd])
                        <div class="bg-white p-4"><p class="text-xs text-muted">{{ $dt }}</p><p class="mt-0.5 font-semibold tabular-nums text-ink">{{ $dd }}</p></div>
                    @endforeach
                </section>
            @endif
        </aside>
    </div>

    {{-- Sticky save bar --}}
    <div class="fixed inset-x-0 bottom-0 z-30 border-t border-line/70 bg-white/95 backdrop-blur lg:left-64">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <p class="hidden text-sm text-muted sm:block">{{ $editing ? 'Changes go live as soon as you save.' : 'Photos you choose on the Photos tab upload with the product.' }}</p>
            <div class="flex w-full gap-2 sm:w-auto">
                <a href="{{ route('admin.products.index') }}" class="btn-ghost flex-1 sm:flex-none">Cancel</a>
                <button type="submit" form="product-form" class="btn-primary flex-1 px-8 sm:flex-none">{{ $editing ? 'Save changes' : 'Create product' }}</button>
            </div>
        </div>
    </div>

    @if ($editing)
        <section class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-red-200 bg-white p-5">
            <div>
                <h2 class="font-semibold text-deal">Move to trash</h2>
                <p class="text-sm text-muted">Hides the product from the store. Analytics history is kept and you can restore it from the Trash tab.</p>
            </div>
            <form method="POST" action="{{ route('admin.products.destroy', $product) }}" x-data="confirmSubmit" data-message="Move “{{ $product->name }}” to trash?" @submit="check">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger btn-sm"><x-icon name="trash" class="size-4" /> Move to trash</button>
            </form>
        </section>
    @endif
</x-layouts.admin>

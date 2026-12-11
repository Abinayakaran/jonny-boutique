@php
    use App\Enums\Marketplace;
    use App\Models\SizeChart;
    $required = collect(SizeChart::FIT_CATEGORIES)->map(fn ($c) => $c['required'])->all();
    $type = old('chart_type', $chart->chart_type);
    $live = $chart->exists && $chart->isLive();
@endphp
<x-layouts.admin :title="'Smart Fit · '.$product->name" :heading="'Smart Fit · '.$product->name" subheading="Product-specific size chart and marketplace size mapping. Shoppers see Smart Fit only when the chart is switched on and verified.">
    <x-slot:breadcrumb><a href="{{ route('admin.products.index') }}" class="hover:text-brand-700">Products</a> / <a href="{{ route('admin.products.edit', $product) }}" class="hover:text-brand-700">{{ $product->name }}</a> / Smart Fit</x-slot:breadcrumb>
    <x-slot:actions>
        @if ($preview)<button type="button" class="btn-ghost btn-sm" x-data="fitTrigger" @click="open"><x-icon name="ruler" class="size-4" /> Preview fit check</button>@endif
        <a href="{{ route('admin.products.edit', $product) }}" class="btn-ghost btn-sm"><x-icon name="edit" class="size-4" /> Product details</a>
    </x-slot:actions>

    {{-- Status strip --}}
    <section class="admin-card mb-6 flex flex-wrap items-center gap-x-8 gap-y-3 p-5 text-sm">
        <div><p class="text-xs text-muted">Shown to shoppers</p>
            <p class="mt-0.5 font-semibold">@if ($live)<span class="badge-green">Live</span>@elseif ($chart->is_enabled)<span class="badge-amber">On, awaiting verification</span>@else<span class="badge-grey">Off</span>@endif</p></div>
        <div><p class="text-xs text-muted">Chart status</p>
            <p class="mt-0.5 font-semibold">{{ $chart->exists ? ($chart->isVerified() ? 'Verified' : 'Draft') : 'Not created' }}@if ($chart->exists) <span class="font-normal text-muted">· v{{ $chart->version }}</span>@endif</p></div>
        @if ($chart->approved_at)
            <div><p class="text-xs text-muted">Approved</p><p class="mt-0.5">{{ $chart->approver?->name ?? 'Former user' }}, {{ $chart->approved_at->format('j M Y, g:i a') }}</p></div>
        @endif
        @if ($chart->exists)<div><p class="text-xs text-muted">Source</p><p class="mt-0.5">{{ ['manual' => 'Entered by hand', 'csv' => 'CSV import', 'template' => 'Copied template'][$chart->source] ?? $chart->source }}</p></div>@endif
    </section>

    @if ($chart->exists && $issues && ! $chart->isVerified())
        <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <p class="font-semibold">Complete these before verifying:</p>
            <ul class="mt-1 list-disc pl-5">@foreach (array_slice($issues, 0, 8) as $issue)<li>{{ $issue }}</li>@endforeach</ul>
        </div>
    @endif
    @error('chart')
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-deal">
            <p class="font-semibold">The chart can't be verified yet:</p>
            <ul class="mt-1 list-disc pl-5">@foreach ($errors->get('chart') as $msg)<li>{{ $msg }}</li>@endforeach</ul>
        </div>
    @enderror

    <form method="POST" action="{{ route('admin.products.smart-fit.update', $product) }}" x-data="chartForm" data-type="{{ $type }}" data-category="{{ old('fit_category', $chart->fit_category) }}" data-required='@json($required)' novalidate>
        @csrf @method('PUT')

        <section class="admin-card" aria-labelledby="h-chart-settings">
            <div class="admin-card-head"><h2 id="h-chart-settings" class="font-semibold">Chart settings</h2></div>
            <div class="grid gap-4 p-5 md:grid-cols-3 xl:grid-cols-6">
                <div class="xl:col-span-2">
                    <x-admin.checkbox name="is_enabled" label="Enable Smart Fit on this product" help="Appears only after the chart is verified." :checked="$chart->is_enabled" />
                </div>
                <div>
                    <label for="f-chart_type" class="admin-label">Chart type</label>
                    <select id="f-chart_type" name="chart_type" class="admin-input" @change="setType">
                        <option value="garment" @selected($type === 'garment')>Garment dimensions</option>
                        <option value="body" @selected($type === 'body')>Body size ranges</option>
                    </select>
                </div>
                <div>
                    <label for="f-fit_category" class="admin-label">Style</label>
                    <select id="f-fit_category" name="fit_category" class="admin-input" @change="setCategory">
                        @foreach (SizeChart::FIT_CATEGORIES as $k => $c)<option value="{{ $k }}" @selected(old('fit_category', $chart->fit_category) === $k)>{{ $c['label'] }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="f-unit" class="admin-label">Unit</label>
                    <select id="f-unit" name="unit" class="admin-input">
                        <option value="in" @selected(old('unit', $chart->unit) === 'in')>Inches</option>
                        <option value="cm" @selected(old('unit', $chart->unit) === 'cm')>Centimetres</option>
                    </select>
                </div>
                <div>
                    <label for="f-stretch" class="admin-label">Fabric stretch</label>
                    <select id="f-stretch" name="stretch" class="admin-input">
                        @foreach (SizeChart::STRETCH as $k => $l)<option value="{{ $k }}" @selected(old('stretch', $chart->stretch) === $k)>{{ $l }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="f-cut" class="admin-label">Cut</label>
                    <select id="f-cut" name="cut" class="admin-input">
                        @foreach (SizeChart::CUTS as $k => $l)<option value="{{ $k }}" @selected(old('cut', $chart->cut) === $k)>{{ $l }}</option>@endforeach
                    </select>
                </div>
                <x-admin.field name="tolerance" type="number" label="Range tolerance (in)" :value="$chart->tolerance ?? 0.5" min="0" max="2" step="0.25" help="Body charts: allowed overshoot at size edges." />
                <x-admin.field name="notes" label="Internal notes" :value="$chart->notes" maxlength="1000" class="md:col-span-2 xl:col-span-3" placeholder="How and when the sample was measured" />
            </div>
        </section>

        <section class="admin-card mt-6" aria-labelledby="h-dims">
            <div class="admin-card-head flex-wrap">
                <h2 id="h-dims" class="font-semibold">Measurements per size</h2>
                <p class="text-xs text-muted" x-show="isType('garment')">Finished garment, laid flat × 2 for bust/waist/hip. Shoulder and length as measured.</p>
                <p class="text-xs text-muted" x-show="isType('body')" x-cloak>The body measurement range each size is made for (from – to).</p>
            </div>
            @if (empty($sizes))
                <x-admin.empty icon="ruler" title="This product has no sizes yet" text="Add sizes on the product page first.">
                    <a href="{{ route('admin.products.edit', $product) }}" class="btn-primary btn-sm">Edit product</a>
                </x-admin.empty>
            @else
                <div class="overflow-x-auto">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Size</th>
                                @foreach (SizeChart::MEASURES as $key => $label)
                                    <th>{{ $label }} <span class="text-deal" x-show="isRequired('{{ $key }}')">*</span></th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sizes as $size)
                                @php $saved = $rows->get($size)?->measurements ?? []; @endphp
                                <tr>
                                    <td class="font-bold">{{ $size }}@unless ($product->variants->contains('size', $size))<span class="badge-amber ml-1">Not a product size</span>@endunless</td>
                                    @foreach (array_keys(SizeChart::MEASURES) as $m)
                                        @php
                                            $garmentVal = old("rows.{$size}.{$m}", is_array($saved[$m] ?? null) ? '' : ($saved[$m] ?? ''));
                                            $range = is_array($saved[$m] ?? null) ? $saved[$m] : ['', ''];
                                        @endphp
                                        <td class="min-w-28">
                                            <input type="text" inputmode="decimal" name="rows[{{ $size }}][{{ $m }}]" value="{{ is_array($garmentVal) ? '' : $garmentVal }}" aria-label="{{ $size }} {{ $m }}"
                                                   class="admin-input h-9 w-24 text-sm" x-show="isType('garment')" :disabled="!isType('garment')" @if ($type !== 'garment') disabled @endif>
                                            <div class="flex items-center gap-1" x-show="isType('body')" @if ($type !== 'body') x-cloak @endif>
                                                <input type="text" inputmode="decimal" name="rows[{{ $size }}][{{ $m }}][0]" value="{{ old("rows.{$size}.{$m}.0", $range[0]) }}" aria-label="{{ $size }} {{ $m }} from"
                                                       class="admin-input h-9 w-16 text-sm" :disabled="!isType('body')" @if ($type !== 'body') disabled @endif>
                                                <span class="text-muted">–</span>
                                                <input type="text" inputmode="decimal" name="rows[{{ $size }}][{{ $m }}][1]" value="{{ old("rows.{$size}.{$m}.1", $range[1]) }}" aria-label="{{ $size }} {{ $m }} to"
                                                       class="admin-input h-9 w-16 text-sm" :disabled="!isType('body')" @if ($type !== 'body') disabled @endif>
                                            </div>
                                            @error("rows.{$size}.{$m}")<p class="admin-error">{{ $message }}</p>@enderror
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Marketplace size mapping --}}
        <section class="admin-card mt-6" aria-labelledby="h-map">
            <div class="admin-card-head flex-wrap">
                <h2 id="h-map" class="font-semibold">Marketplace size mapping</h2>
                <p class="text-xs text-muted">Size-specific links are added on the product page. Seller SKUs are used for automatic price &amp; stock sync.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead><tr><th>Size</th>@foreach (Marketplace::cases() as $m)<th>{{ $m->label() }}</th>@endforeach</tr></thead>
                    <tbody>
                        <tr class="bg-sand/30">
                            <td class="font-semibold">Main link <span class="block text-xs font-normal text-muted">all sizes</span></td>
                            @foreach (Marketplace::cases() as $m)
                                @php $o = $offers->get($m->value); @endphp
                                <td class="min-w-48">
                                    @if ($o)
                                        <label class="sr-only" for="map-{{ $o->id }}-sku">{{ $m->label() }} seller SKU</label>
                                        <input id="map-{{ $o->id }}-sku" name="mapping[{{ $o->id }}][seller_sku]" value="{{ old("mapping.{$o->id}.seller_sku", $o->seller_sku) }}" placeholder="Seller SKU" class="admin-input h-9 text-xs">
                                        <input type="hidden" name="mapping[{{ $o->id }}][channel_size]" value="">
                                    @else
                                        <span class="text-xs text-muted">No listing</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                        @foreach ($product->variants as $variant)
                            <tr>
                                <td class="font-bold">{{ $variant->size }}</td>
                                @foreach (Marketplace::cases() as $m)
                                    @php $l = ($mapping->get($variant->size) ?? collect())->first(fn ($x) => $x->marketplace === $m); @endphp
                                    <td class="min-w-48">
                                        @if ($l)
                                            <div class="mb-1 flex items-center gap-1 text-xs">
                                                @if ($l->is_verified)<span class="badge-green">Mapped</span>@else<span class="badge-amber">Unverified</span>@endif
                                            </div>
                                            <div class="flex gap-1">
                                                <input name="mapping[{{ $l->id }}][channel_size]" value="{{ old("mapping.{$l->id}.channel_size", $l->channel_size) }}" placeholder="Label there, e.g. {{ $variant->size === 'M' ? 'Medium' : $variant->size }}" aria-label="{{ $m->label() }} size label for {{ $variant->size }}" class="admin-input h-9 text-xs">
                                                <input name="mapping[{{ $l->id }}][seller_sku]" value="{{ old("mapping.{$l->id}.seller_sku", $l->seller_sku) }}" placeholder="Seller SKU" aria-label="{{ $m->label() }} seller SKU for {{ $variant->size }}" class="admin-input h-9 text-xs">
                                            </div>
                                        @elseif ($offers->has($m->value))
                                            <span class="text-xs text-muted">Not mapped — shoppers are told to pick {{ $variant->size }} on {{ $m->label() }}</span>
                                        @else
                                            <span class="text-xs text-muted">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="mt-6 flex flex-wrap items-center justify-end gap-2">
            @if ($chart->isVerified())
                <button type="submit" name="action" value="unverify" class="btn-ghost btn-sm">Move back to draft</button>
            @endif
            <button type="submit" name="action" value="save" class="btn-ghost">Save draft</button>
            <button type="submit" name="action" value="verify" class="btn-primary"><x-icon name="check" class="size-4" /> {{ $chart->isVerified() ? 'Save & keep verified' : 'Verify & publish' }}</button>
        </div>
        <p class="mt-2 text-right text-xs text-muted">Verifying confirms you measured this product. Changing any value later returns the chart to draft.</p>
    </form>

    <section class="mt-8 grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('admin.products.smart-fit.import', $product) }}" enctype="multipart/form-data" class="admin-card p-5">
            @csrf
            <h2 class="font-semibold">Import size chart (CSV)</h2>
            <p class="mt-1 text-sm text-muted">Header row: <code class="rounded bg-sand px-1 text-xs">size,bust,waist,hip,shoulder,length</code> for garment charts, or <code class="rounded bg-sand px-1 text-xs">size,bust_min,bust_max,…</code> for body ranges. Imports replace the current rows as a draft; empty cells stay empty.</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <input type="file" name="file" accept=".csv,text/csv" required class="text-sm file:mr-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:font-semibold file:text-brand-700">
                <select name="unit" class="admin-input h-9 w-auto text-sm" aria-label="Unit of the file"><option value="in">inches</option><option value="cm">cm</option></select>
                <button class="btn-primary btn-sm">Import as draft</button>
            </div>
            @error('file')<p class="admin-error">{{ $message }}</p>@enderror
        </form>

        <form method="POST" action="{{ route('admin.products.smart-fit.copy', $product) }}" class="admin-card p-5" x-data="confirmSubmit" data-message="Replace this chart with a copy of the selected template (as a draft)?" @submit="check">
            @csrf
            <h2 class="font-semibold">Reuse a verified chart</h2>
            <p class="mt-1 text-sm text-muted">Only when this garment is cut from the same pattern. The copy is a draft until you verify it.</p>
            @if ($templates->isEmpty())
                <p class="mt-3 text-sm text-muted">No verified charts on other products yet.</p>
            @else
                <div class="mt-3 flex flex-wrap gap-2">
                    <select name="template" class="admin-input w-auto max-w-full flex-1" aria-label="Template" required>
                        @foreach ($templates as $t)<option value="{{ $t->id }}">{{ $t->product?->name }} · {{ SizeChart::FIT_CATEGORIES[$t->fit_category]['label'] ?? $t->fit_category }} · v{{ $t->version }}</option>@endforeach
                    </select>
                    <button class="btn-ghost btn-sm">Copy as draft</button>
                </div>
            @endif
            @error('template')<p class="admin-error">{{ $message }}</p>@enderror
        </form>
    </section>

    @if ($preview)
        @include('partials.smart-fit', ['fitChart' => $preview, 'sizeGuide' => null])
    @endif
</x-layouts.admin>

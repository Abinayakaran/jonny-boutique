@php
    $labels = ['new' => ['New product', 'badge-green'], 'existing' => ['Existing SKU', 'badge-grey'], 'invalid' => ['Needs fixing', 'badge-red'], 'duplicate' => ['Duplicate', 'badge-amber']];
    $pending = fn ($s) => (int) ($counts[$s]->pending ?? 0);
    $appliedTotal = $counts->sum('applied');
@endphp
<x-layouts.admin :title="'Import #'.$import->id" :heading="'Review import #'.$import->id" :subheading="$import->sourceLabel().($import->filename ? ' · '.$import->filename : '').' · '.$import->total_rows.' rows · '.$import->created_at->format('j M Y, g:i a')">
    <x-slot:breadcrumb><a href="{{ route('admin.imports.index') }}" class="hover:text-brand-700">Import &amp; export</a> / #{{ $import->id }}</x-slot:breadcrumb>
    <x-slot:actions>
        <form method="POST" action="{{ route('admin.imports.destroy', $import) }}" x-data="confirmSubmit" data-message="Discard this import? Products already imported stay as they are." @submit="check">
            @csrf @method('DELETE')<button class="btn-ghost btn-sm">Discard import</button>
        </form>
    </x-slot:actions>

    <nav class="mb-4 flex flex-wrap gap-2" aria-label="Filter rows">
        <a href="{{ route('admin.imports.show', $import) }}" @class(['chip', 'chip-active' => ! $filter])>All</a>
        @foreach ($labels as $key => [$label])
            <a href="{{ route('admin.imports.show', [$import, 'status' => $key]) }}" @class(['chip', 'chip-active' => $filter === $key])>{{ $label }} <span class="text-xs text-muted">{{ $pending($key) }}</span></a>
        @endforeach
        <a href="{{ route('admin.imports.show', [$import, 'status' => 'applied']) }}" @class(['chip', 'chip-active' => $filter === 'applied'])>Imported <span class="text-xs text-muted">{{ $appliedTotal }}</span></a>
    </nav>

    <form method="POST" action="{{ route('admin.imports.apply', $import) }}" class="admin-card" x-data="bulk">
        @csrf
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-3">
            <p class="text-sm"><strong x-text="count">0</strong> selected · new products are created as <strong>drafts</strong></p>
            <button type="submit" class="btn-primary btn-sm" :disabled="!any">Import selected</button>
        </div>
        @error('rows')<p class="px-4 pt-3 text-sm font-semibold text-deal">{{ $message }}</p>@enderror
        @if ($rows->isEmpty())
            <x-admin.empty icon="download" title="No rows in this view" />
        @else
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead><tr>
                        <th class="w-10"><input type="checkbox" class="size-4 accent-brand-700" aria-label="Select all importable rows on this page" @change="toggleAll"></th>
                        <th>Row</th><th>Product</th><th>SKU</th><th>Marketplaces</th><th>Status</th><th>Details</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php $d = $row->data; @endphp
                            <tr class="align-top">
                                <td>@if ($row->isSelectable())<input type="checkbox" name="rows[]" value="{{ $row->id }}" data-bulk-item class="size-4 accent-brand-700" aria-label="Select row {{ $row->row_number }}" @change="sync">@endif</td>
                                <td class="text-muted tabular-nums">{{ $row->row_number }}</td>
                                <td class="min-w-48">
                                    @if ($row->product)
                                        <a href="{{ route('admin.products.edit', $row->product) }}" class="font-semibold hover:text-brand-700">{{ $row->product->name }}</a>
                                    @else
                                        <span class="font-semibold">{{ $d['name'] ?? '—' }}</span>
                                    @endif
                                    @if (! empty($d['sizes']))<p class="text-xs text-muted">Sizes {{ implode(' · ', $d['sizes']) }}</p>@endif
                                </td>
                                <td class="font-mono text-xs">{{ $d['sku'] ?? '—' }}</td>
                                <td class="whitespace-nowrap text-xs">
                                    @forelse ($d['offers'] ?? [] as $m => $o)
                                        <div>{{ \App\Enums\Marketplace::from($m)->label() }} · ₹{{ number_format($o['price']) }}</div>
                                    @empty
                                        <span class="text-muted">—</span>
                                    @endforelse
                                </td>
                                <td>
                                    @if ($row->applied_at)
                                        <span class="badge-green">{{ ucfirst($row->result) }}</span>
                                    @else
                                        <span class="{{ $labels[$row->match_status][1] }}">{{ $labels[$row->match_status][0] }}</span>
                                    @endif
                                </td>
                                <td class="max-w-md text-xs">
                                    @if ($row->errors)
                                        <ul class="list-disc space-y-0.5 pl-4 text-deal">@foreach ($row->errors as $e)<li>{{ $e }}</li>@endforeach</ul>
                                    @elseif ($row->match_status === 'existing' && ! $row->applied_at)
                                        @if ($row->changes)
                                            <details>
                                                <summary class="cursor-pointer font-semibold text-brand-700">{{ count($row->changes) }} {{ Str::plural('change', count($row->changes)) }} to review</summary>
                                                <dl class="mt-1.5 space-y-1">
                                                    @foreach ($row->changes as $field => [$from, $to])
                                                        <div><dt class="inline font-semibold">{{ Str::headline($field) }}:</dt>
                                                            <dd class="inline"><del class="text-deal/80">{{ $from === null || $from === '' ? '∅' : (is_bool($from) ? ($from ? 'yes' : 'no') : Str::limit((string) $from, 60)) }}</del> → <ins class="text-brand-700 no-underline">{{ is_bool($to) ? ($to ? 'yes' : 'no') : Str::limit((string) $to, 60) }}</ins></dd></div>
                                                    @endforeach
                                                </dl>
                                            </details>
                                        @else
                                            <span class="text-muted">Already up to date</span>
                                        @endif
                                    @elseif ($row->match_status === 'new' && ! $row->applied_at)
                                        <span class="text-muted">Will be created as a draft{{ empty($d['offers']) ? ' (no marketplace link yet)' : '' }}.</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </form>
    <div class="mt-4">{{ $rows->links('admin.partials.pagination') }}</div>
</x-layouts.admin>

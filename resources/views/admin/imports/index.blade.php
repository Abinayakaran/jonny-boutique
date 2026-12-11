<x-layouts.admin title="Import & export" heading="Import &amp; export products" subheading="Bring existing marketplace listings into the website catalogue. Nothing changes until you review and approve rows.">
    <x-slot:actions>
        <a href="{{ route('admin.imports.export') }}" class="btn-ghost btn-sm"><x-icon name="download" class="size-4" /> Export catalogue (CSV)</a>
    </x-slot:actions>

    <ol class="mb-6 grid gap-3 md:grid-cols-3" aria-label="How importing works">
        @foreach (['Fetch or upload' => 'Upload a CSV'.($xlsx ? ' or Excel file' : '').', or fetch your own listings from a connected seller account.', 'Match & check' => 'Each row is validated and matched to existing products by SKU. Problems are explained row by row.', 'Review & import' => 'Pick the rows to apply. New products are created as drafts; existing ones show a field-by-field diff first.'] as $title => $text)
            <li class="admin-card flex gap-3 p-4">
                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-brand-700 text-sm font-bold text-white">{{ $loop->iteration }}</span>
                <div><p class="font-semibold">{{ $title }}</p><p class="mt-0.5 text-sm text-muted">{{ $text }}</p></div>
            </li>
        @endforeach
    </ol>

    <div class="grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('admin.imports.store') }}" enctype="multipart/form-data" class="admin-card p-5">
            @csrf
            <h2 class="font-semibold">Upload a file</h2>
            <p class="mt-1 text-sm text-muted">Use the template columns. Works with platform exports after renaming the headers. Up to {{ number_format(\App\Services\Catalog\CatalogImporter::MAX_ROWS) }} rows, 5 MB.</p>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <input type="file" name="file" required accept=".csv,text/csv{{ $xlsx ? ',.xlsx' : '' }}" class="text-sm file:mr-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:font-semibold file:text-brand-700">
                <button class="btn-primary btn-sm">Upload &amp; review</button>
            </div>
            @error('file')<p class="admin-error">{{ $message }}</p>@enderror
            <a href="{{ route('admin.imports.template') }}" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:underline"><x-icon name="download" class="size-4" /> Download the CSV template</a>
        </form>

        <section class="admin-card p-5">
            <h2 class="font-semibold">Fetch from a seller account</h2>
            <p class="mt-1 text-sm text-muted">Reads your own listings through the marketplace's official API into the same review queue.</p>
            <ul class="mt-4 divide-y divide-line">
                @foreach (\App\Enums\Marketplace::cases() as $m)
                    @php $c = $connections[$m->value]; $canFetch = $c->isConnected() && $m->value === 'amazon'; @endphp
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                        <span><x-admin.marketplace-badge :marketplace="$m" /> <span class="ml-2 text-xs text-muted">{{ \App\Models\MarketplaceConnection::STATUSES[$c->status] }}</span></span>
                        @if ($canFetch)
                            @can('settings.manage')
                                <form method="POST" action="{{ route('admin.integrations.fetch', $m->value) }}">@csrf<button class="btn-ghost btn-sm">Fetch listings</button></form>
                            @endcan
                        @elseif ($m->value === 'meesho')
                            <span class="text-xs text-muted">No public API — export from the supplier panel and upload the CSV</span>
                        @elseif ($m->value === 'flipkart')
                            <span class="text-xs text-muted">{{ $c->isConnected() ? 'Prices & stock sync by SKU; import listings via CSV export' : 'Not connected' }}</span>
                        @else
                            @can('settings.manage')<a href="{{ route('admin.integrations.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">Connect</a>@else<span class="text-xs text-muted">Not connected</span>@endcan
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <section class="admin-card mt-6">
        <div class="admin-card-head"><h2 class="font-semibold">Recent imports</h2></div>
        @if ($imports->isEmpty())
            <x-admin.empty icon="download" title="No imports yet" />
        @else
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead><tr><th>#</th><th>Source</th><th>File</th><th class="text-right">Rows</th><th class="text-right">Imported</th><th>Status</th><th>By</th><th>When</th></tr></thead>
                    <tbody>
                        @foreach ($imports as $i)
                            <tr>
                                <td><a href="{{ route('admin.imports.show', $i) }}" class="font-semibold text-brand-700 hover:underline">#{{ $i->id }}</a></td>
                                <td>{{ $i->sourceLabel() }}</td>
                                <td class="max-w-56 truncate text-muted">{{ $i->filename ?? '—' }}</td>
                                <td class="text-right tabular-nums">{{ $i->total_rows }}</td>
                                <td class="text-right tabular-nums">{{ $i->imported_rows }}</td>
                                <td><span @class(['badge-amber' => $i->status === 'review', 'badge-green' => $i->status === 'completed', 'badge-red' => $i->status === 'failed'])>{{ ['review' => 'Awaiting review', 'completed' => 'Completed', 'failed' => 'Failed'][$i->status] ?? $i->status }}</span></td>
                                <td class="text-muted">{{ $i->user?->name ?? 'System' }}</td>
                                <td class="whitespace-nowrap text-muted">{{ $i->created_at->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.admin>

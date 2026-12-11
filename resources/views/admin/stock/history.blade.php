<x-layouts.admin title="Stock history" heading="Stock history" :subheading="$product ? 'Every stock change for '.$product->name.'.' : 'Every stock change, newest first: who changed what, and why.'">
    <x-slot:breadcrumb><a href="{{ route('admin.stock.index') }}" class="hover:text-brand-700">Stock</a> / History</x-slot:breadcrumb>

    <nav class="mb-5 flex flex-wrap gap-2" aria-label="Filter by reason">
        @php $current = request('reason'); @endphp
        <a href="{{ route('admin.stock.history', array_filter(['product' => $product?->id])) }}" class="rounded-full px-4 py-2 text-sm font-semibold transition {{ ! $current ? 'bg-gradient-to-r from-brand-700 to-coral text-white shadow-card' : 'bg-white text-ink ring-1 ring-line hover:ring-brand-500' }}">All</a>
        @foreach (\App\Models\StockMovement::REASONS as $key => $label)
            <a href="{{ route('admin.stock.history', array_filter(['reason' => $key, 'product' => $product?->id])) }}" class="rounded-full px-4 py-2 text-sm font-semibold transition {{ $current === $key ? 'bg-gradient-to-r from-brand-700 to-coral text-white shadow-card' : 'bg-white text-ink ring-1 ring-line hover:ring-brand-500' }}">{{ $label }}</a>
        @endforeach
    </nav>

    @if ($movements->isEmpty())
        <x-admin.empty icon="clock" title="No stock changes yet" text="Changes appear here when you update stock or a website order is paid." />
    @else
        <section class="admin-card overflow-hidden">
            @include('admin.stock.partials.movements', ['movements' => $movements])
        </section>
        <div class="mt-4">{{ $movements->links('admin.partials.pagination') }}</div>
    @endif
</x-layouts.admin>

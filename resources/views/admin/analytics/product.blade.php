<x-layouts.admin :title="'Analytics · '.$product->name" :heading="$product->name" subheading="Views and marketplace redirections for this product.">
    <x-slot:breadcrumb><a href="{{ route('admin.analytics') }}" class="hover:text-brand-700">Analytics</a> / Product</x-slot:breadcrumb>
    <x-slot:actions>
        <a href="{{ route('product.show', $product->slug) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm"><x-icon name="external" class="size-4" /> View on store</a>
        @can('catalog.manage')<a href="{{ route('admin.products.edit', $product) }}" class="btn-ghost btn-sm"><x-icon name="edit" class="size-4" /> Edit product</a>@endcan
        <a href="{{ route('admin.analytics.export', ['product' => $product->id] + request()->only('preset', 'from', 'to', 'granularity')) }}" class="btn btn-sm rounded-full bg-gradient-to-r from-[#16a34a] to-[#4ade80] font-semibold text-white shadow-card hover:brightness-105"><x-icon name="download" class="size-4" /> Export CSV</a>
    </x-slot:actions>

    @include('admin.partials.analytics-range', ['action' => route('admin.analytics.product', $product)])
    @include('admin.partials.analytics-overview', ['prefix' => 'pa'])

    <p class="mt-6 text-xs text-muted">All-time totals: {{ number_format($product->views_count) }} views · {{ number_format($product->clicks_count) }} redirections.</p>
</x-layouts.admin>

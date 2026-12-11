<div class="overflow-x-auto">
    <table class="admin-table">
        <thead><tr><th>When</th><th>Product</th><th>Size</th><th class="text-right">Change</th><th class="text-right">Left</th><th>Why</th><th>By</th></tr></thead>
        <tbody>
            @foreach ($movements as $m)
                <tr>
                    <td class="whitespace-nowrap text-muted" title="{{ $m->created_at->timezone('Asia/Kolkata')->format('j M Y, g:i a') }}">{{ $m->created_at->diffForHumans() }}</td>
                    <td class="max-w-56 truncate font-medium text-ink">{{ $m->product?->name ?? '—' }}</td>
                    <td class="font-semibold">{{ $m->variant?->size ?? '—' }}</td>
                    <td class="text-right"><span class="inline-flex min-w-12 justify-center rounded-full px-2 py-0.5 text-xs font-bold tabular-nums {{ $m->change > 0 ? 'bg-[#dcfce7] text-[#15803d]' : 'bg-[#fee2e2] text-[#b91c1c]' }}">{{ $m->change > 0 ? '+' : '' }}{{ $m->change }}</span></td>
                    <td class="text-right font-semibold tabular-nums">{{ $m->stock_after }}</td>
                    <td class="text-sm">
                        <span class="text-ink">{{ $m->reasonLabel() }}</span>
                        @if ($m->order)
                            <a href="{{ auth()->user()->can('orders.manage') ? route('admin.orders.show', $m->order) : '#' }}" class="block text-xs font-semibold text-brand-700 hover:underline">{{ $m->order->number }}</a>
                        @elseif ($m->note)
                            <span class="block max-w-64 truncate text-xs text-muted">{{ $m->note }}</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap text-sm text-muted">{{ $m->user?->name ?? ($m->order ? 'Website' : 'System') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

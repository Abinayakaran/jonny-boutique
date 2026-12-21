@php
    /** @var \App\Models\Customer $customer */
    $ist = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->timezone('Asia/Kolkata') : null;
    $events = $events->mapWithKeys(fn ($e) => [$e => \App\Models\CustomerActivity::EVENTS[$e][0] ?? $e]);
@endphp
<x-layouts.admin :title="$customer->name" :heading="$customer->name" :subheading="'Customer since '.$ist($customer->created_at)->format('j M Y')">
    <x-slot:breadcrumb><a href="{{ route('admin.customers.index') }}" class="hover:text-brand-700">Customers</a> / {{ $customer->name }}</x-slot:breadcrumb>

    <div class="mb-6 grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.stat label="Orders paid" :value="(int) $customer->paid_orders_count" icon="bag" tone="green" hint="Not counting cancelled" />
        <x-admin.stat label="Total spent" :value="'₹'.number_format((float) $customer->spent, 2)" icon="trend-up" tone="purple" hint="On paid orders" />
        <x-admin.stat label="Reviews" :value="(int) $customer->reviews_count" icon="sparkle" tone="orange" hint="Written on the website" />
        <x-admin.stat label="Last active" :value="$customer->last_active_at ? $ist($customer->last_active_at)->diffForHumans() : '—'" icon="clock" tone="blue" :hint="$customer->last_active_at ? $ist($customer->last_active_at)->format('j M Y, g:i a') : 'No activity yet'" />
    </div>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="min-w-0 space-y-6">
            {{-- Activity log --}}
            <section class="admin-card overflow-hidden" aria-labelledby="h-activity">
                <div class="admin-card-head flex flex-wrap items-center justify-between gap-3">
                    <h2 id="h-activity" class="flex items-center gap-2 font-semibold"><x-icon name="clock" class="size-5 text-brand-700" /> Activity log</h2>
                    @if ($events->count() > 1)
                        <form method="GET" class="flex items-center gap-2">
                            <label for="a-event" class="sr-only">Show</label>
                            <select id="a-event" name="event" class="admin-input h-9 w-auto py-0 text-sm">
                                <option value="">Everything</option>
                                @foreach ($events as $key => $label)<option value="{{ $key }}" @selected($event === $key)>{{ $label }}</option>@endforeach
                            </select>
                            <button class="btn-sm inline-flex items-center rounded-full bg-brand-700 py-1.5 font-semibold text-white hover:bg-brand-800">Show</button>
                        </form>
                    @endif
                </div>
                @if ($activities->isEmpty())
                    <p class="p-5 text-sm text-muted">No activity recorded{{ $event ? ' of this kind' : '' }} yet.</p>
                @else
                    <ul class="relative px-5 before:absolute before:bottom-4 before:left-[37px] before:top-4 before:w-px before:bg-line" role="list">
                        @foreach ($activities as $a)
                            @include('admin.customers.partials.activity-row', ['a' => $a])
                        @endforeach
                    </ul>
                    @if ($activities->hasPages())
                        <div class="border-t border-line px-5 py-3">{{ $activities->links('admin.partials.pagination') }}</div>
                    @endif
                @endif
            </section>

            {{-- Orders --}}
            <section class="admin-card overflow-hidden" aria-labelledby="h-orders">
                <div class="admin-card-head"><h2 id="h-orders" class="flex items-center gap-2 font-semibold"><x-icon name="receipt" class="size-5 text-brand-700" /> Orders</h2></div>
                @if ($orders->isEmpty())
                    <p class="p-5 text-sm text-muted">No orders yet.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="admin-table">
                            <thead><tr><th>Order</th><th>Items</th><th class="text-right">Total</th><th>Status</th><th>Placed</th></tr></thead>
                            <tbody>
                                @foreach ($orders as $order)
                                    <tr class="transition hover:bg-brand-50/40">
                                        <td><a href="{{ route('admin.orders.show', $order) }}" class="font-bold text-ink hover:text-brand-700">{{ $order->number }}</a></td>
                                        <td class="tabular-nums text-muted">{{ $order->items_count }}</td>
                                        <td class="text-right font-semibold tabular-nums">₹{{ number_format((float) $order->total, 2) }}</td>
                                        <td><span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $order->statusClasses() }}">{{ $order->statusLabel() }}</span></td>
                                        <td class="whitespace-nowrap text-sm text-muted">{{ $ist($order->created_at)->format('j M Y, g:i a') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <div class="space-y-6">
            {{-- Contact --}}
            <section class="admin-card p-5" aria-labelledby="h-contact">
                <div class="flex items-center gap-3">
                    <span class="grid size-12 shrink-0 place-items-center rounded-full bg-gradient-to-br from-brand-700 to-[#e0457b] text-lg font-bold text-white">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <h2 id="h-contact" class="truncate font-semibold text-ink">{{ $customer->name }}</h2>
                        @if ($customer->email_verified_at)
                            <span class="inline-flex items-center gap-1 rounded-full bg-[#dcfce7] px-2 py-0.5 text-[11px] font-semibold text-[#15803d]"><x-icon name="check" class="size-3" /> Email verified</span>
                        @else
                            <span class="inline-flex rounded-full bg-[#fef3c7] px-2 py-0.5 text-[11px] font-semibold text-[#92400e]">Email not verified</span>
                        @endif
                    </div>
                </div>
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="text-xs text-muted">Email</dt><dd><a href="mailto:{{ $customer->email }}" class="break-all font-medium text-brand-800 hover:underline">{{ $customer->email }}</a></dd></div>
                    <div><dt class="text-xs text-muted">Phone</dt><dd>@if ($customer->phone)<a href="tel:+91{{ $customer->phone }}" class="font-medium text-brand-800 hover:underline">{{ $customer->phone }}</a>@else — @endif</dd></div>
                    <div><dt class="text-xs text-muted">Joined</dt><dd class="font-medium">{{ $ist($customer->created_at)->format('j M Y, g:i a') }}</dd></div>
                    <div><dt class="text-xs text-muted">Last login</dt><dd class="font-medium">{{ $customer->last_login_at ? $ist($customer->last_login_at)->format('j M Y, g:i a') : '—' }}</dd></div>
                    @if ($lastSeen)
                        <div><dt class="text-xs text-muted">Last seen on</dt><dd class="font-medium">{{ $lastSeen->device() ?? 'Unknown browser' }} <span class="font-mono text-xs text-muted">{{ $lastSeen->ip }}</span></dd></div>
                    @endif
                </dl>
            </section>

            {{-- Reviews --}}
            <section class="admin-card overflow-hidden" aria-labelledby="h-reviews">
                <div class="admin-card-head flex items-center justify-between gap-2">
                    <h2 id="h-reviews" class="flex items-center gap-2 font-semibold"><x-icon name="sparkle" class="size-5 text-brand-700" /> Reviews</h2>
                    @if ($reviews->isNotEmpty() && Gate::allows('catalog.manage'))<a href="{{ route('admin.reviews.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">Manage</a>@endif
                </div>
                @if ($reviews->isEmpty())
                    <p class="p-5 text-sm text-muted">No reviews yet.</p>
                @else
                    <ul class="divide-y divide-line" role="list">
                        @foreach ($reviews as $review)
                            <li class="p-4">
                                <div class="flex items-center gap-2"><x-stars :rating="$review->rating" size="size-3.5" />@if ($review->is_hidden)<span class="rounded-full bg-[#e2e8f0] px-2 py-0.5 text-[10.5px] font-semibold text-[#475569]">Hidden</span>@endif</div>
                                <p class="mt-1 text-sm font-semibold text-ink">{{ $review->product?->name ?? 'Deleted product' }}</p>
                                <p class="mt-0.5 line-clamp-2 text-sm text-muted">{{ $review->title ? $review->title.' — ' : '' }}{{ $review->body }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-layouts.admin>

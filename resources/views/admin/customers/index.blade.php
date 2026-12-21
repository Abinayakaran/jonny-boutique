@php
    $grads = ['' => ['users', 'from-brand-700 to-[#e0a020]', 'ring-brand-700'], 'buyers' => ['bag', 'from-[#16a34a] to-[#4ade80]', 'ring-[#16a34a]'],
        'no_orders' => ['cart', 'from-[#f08a3c] to-[#f0c040]', 'ring-[#f08a3c]'], 'unverified' => ['mail', 'from-[#475569] to-[#94a3b8]', 'ring-[#475569]']];
    $ist = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->timezone('Asia/Kolkata') : null;
@endphp
<x-layouts.admin title="Customers" heading="Customers" subheading="Everyone who has a shopper account on your website: their details, what they bought and what they did.">
    <x-slot:actions>
        <a href="{{ route('admin.customers.activity') }}" class="btn h-10 gap-2 rounded-full bg-white px-4 text-sm font-semibold text-ink shadow-card ring-1 ring-line hover:ring-brand-500"><x-icon name="clock" class="size-4" /> All customer activity</a>
    </x-slot:actions>

    <div class="mb-5 grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.stat label="Customers" :value="$stats['total']" icon="users" hint="Shopper accounts" />
        <x-admin.stat label="New this month" :value="$stats['new']" icon="sparkle" tone="purple" hint="Signed up since the 1st" />
        <x-admin.stat label="Have bought" :value="$stats['buyers']" icon="bag" tone="green" hint="At least one paid order" />
        <x-admin.stat label="Active in last 7 days" :value="$stats['active']" icon="clock" tone="orange" hint="Did something on the site" />
    </div>

    <div class="grid gap-6 2xl:grid-cols-[minmax(0,1fr)_340px]">
        <div class="min-w-0">
            <form method="GET" class="mb-4 flex flex-wrap items-center gap-2 rounded-2xl bg-[linear-gradient(120deg,#f3f5fb,#fff4ea_50%,#eef1fa)] p-3 ring-1 ring-brand-100" role="search">
                <label class="sr-only" for="c-q">Search customers</label>
                <div class="relative min-w-[200px] max-w-sm flex-1">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-brand-700" />
                    <input id="c-q" type="search" name="q" value="{{ $q }}" placeholder="Name, email or phone…" class="admin-input bg-white pl-10">
                </div>
                <label class="sr-only" for="c-show">Show</label>
                <select id="c-show" name="show" class="admin-input w-auto bg-white">
                    @foreach ($filters as $key => $label)<option value="{{ $key }}" @selected($filter === $key)>{{ $label }}</option>@endforeach
                </select>
                <label class="sr-only" for="c-sort">Sort</label>
                <select id="c-sort" name="sort" class="admin-input w-auto bg-white">
                    @foreach ($sorts as $key => $label)<option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>@endforeach
                </select>
                <button class="btn-primary h-10 min-h-10 px-5 text-sm">Apply</button>
                @if ($q !== '' || $filter !== '' || $sort !== 'newest')
                    <a href="{{ route('admin.customers.index') }}" class="text-xs font-semibold text-muted hover:text-brand-700">Clear</a>
                @endif
            </form>

            @if ($customers->isEmpty())
                <section class="admin-card"><x-admin.empty icon="users" title="No customers found" text="When shoppers create an account on your website, they appear here." /></section>
            @else
                <section class="admin-card overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="admin-table">
                            <thead><tr><th>Customer</th><th>Phone</th><th class="text-right">Orders</th><th class="text-right">Spent</th><th>Joined</th><th>Last active</th><th><span class="sr-only">Open</span></th></tr></thead>
                            <tbody>
                                @foreach ($customers as $c)
                                    <tr class="transition hover:bg-brand-50/40">
                                        <td>
                                            <a href="{{ route('admin.customers.show', $c) }}" class="flex items-center gap-3">
                                                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-gradient-to-br from-brand-700 to-[#e0457b] text-sm font-bold text-white">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</span>
                                                <span class="min-w-0">
                                                    <span class="block truncate font-semibold text-ink hover:text-brand-700">{{ $c->name }}</span>
                                                    <span class="block truncate text-xs text-muted">{{ $c->email }}
                                                        @unless ($c->email_verified_at)<span class="ml-1 rounded-full bg-[#fef3c7] px-1.5 py-px text-[10.5px] font-semibold text-[#92400e]">not verified</span>@endunless
                                                    </span>
                                                </span>
                                            </a>
                                        </td>
                                        <td class="whitespace-nowrap tabular-nums text-muted">{{ $c->phone ?: '—' }}</td>
                                        <td class="text-right tabular-nums">{{ (int) $c->paid_orders_count }}</td>
                                        <td class="whitespace-nowrap text-right font-semibold tabular-nums">₹{{ number_format((float) $c->spent, 2) }}</td>
                                        <td class="whitespace-nowrap text-sm text-muted" title="{{ $c->created_at->timezone('Asia/Kolkata')->format('j M Y, g:i a') }}">{{ $c->created_at->timezone('Asia/Kolkata')->format('j M Y') }}</td>
                                        <td class="whitespace-nowrap text-sm text-muted">
                                            @if ($c->last_active_at)<span title="{{ $ist($c->last_active_at)->format('j M Y, g:i a') }}">{{ $ist($c->last_active_at)->diffForHumans() }}</span>@else — @endif
                                        </td>
                                        <td class="text-right"><a href="{{ route('admin.customers.show', $c) }}" class="inline-grid size-9 place-items-center rounded-full bg-brand-50 text-brand-700 transition hover:bg-brand-700 hover:text-white" aria-label="Open {{ $c->name }}"><x-icon name="chevron-right" class="size-4" /></a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
                <div class="mt-4">{{ $customers->links('admin.partials.pagination') }}</div>
            @endif
        </div>

        <aside class="admin-card self-start overflow-hidden" aria-labelledby="h-recent">
            <div class="admin-card-head flex items-center justify-between gap-2">
                <h2 id="h-recent" class="flex items-center gap-2 font-semibold"><x-icon name="clock" class="size-5 text-brand-700" /> Latest activity</h2>
                <a href="{{ route('admin.customers.activity') }}" class="text-xs font-semibold text-brand-700 hover:underline">See all</a>
            </div>
            @if ($recent->isEmpty())
                <p class="p-5 text-sm text-muted">Nothing yet.</p>
            @else
                <ul class="relative px-5 before:absolute before:bottom-4 before:left-[37px] before:top-4 before:w-px before:bg-line" role="list">
                    @foreach ($recent as $a)
                        @include('admin.customers.partials.activity-row', ['a' => $a, 'showCustomer' => true])
                    @endforeach
                </ul>
            @endif
        </aside>
    </div>
</x-layouts.admin>

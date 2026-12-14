<x-layouts.admin title="Dashboard">
    {{-- Welcome banner --}}
    <section class="relative mb-6 overflow-hidden rounded-[1.75rem] bg-[linear-gradient(120deg,#01072a_0%,#6b1238_40%,#b3245a_75%,#e0a020_100%)] p-6 text-white shadow-lift sm:p-8">
        <span class="pointer-events-none absolute -left-20 -top-24 size-72 rounded-full bg-[#7c3aed]/35 blur-3xl" aria-hidden="true"></span>
        <span class="pointer-events-none absolute -bottom-28 right-24 size-72 rounded-full bg-[#f0c040]/35 blur-3xl" aria-hidden="true"></span>
        <span class="pointer-events-none absolute inset-0 bg-[radial-gradient(rgb(255_255_255/0.08)_1px,transparent_1px)] [background-size:20px_20px]" aria-hidden="true"></span>
        <x-icon name="sparkle" class="floaty pointer-events-none absolute right-[38%] top-6 hidden size-5 text-[#ffd36b] md:block" style="--d:0.5" />
        <div class="relative flex flex-wrap items-end justify-between gap-6">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-[0.16em] text-[#f3e3b5]"><x-icon name="clock" class="size-3.5" /> {{ now()->format('l, j F') }}</p>
                <h1 class="mt-2 text-[1.9rem] font-bold leading-tight sm:text-[2.3rem]">Welcome back, <span class="script text-gradient-warm inline-block pr-1 text-[1.3em] font-normal">{{ Str::before(auth()->user()->name, ' ') }}</span></h1>
                <p class="mt-2 max-w-lg text-[15px] text-white/80">Here’s how the store has done over the last 30 days.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                @can('catalog.manage')<a href="{{ route('admin.products.create') }}" class="btn min-h-11 gap-2 rounded-full bg-gradient-to-r from-[#ffe27a] via-[#f0c040] to-coral px-6 text-sm font-semibold text-brand-900 shadow-card transition hover:-translate-y-0.5"><x-icon name="plus" class="size-4" /> Add product</a>@endcan
                @can('analytics.view')<a href="{{ route('admin.analytics') }}" class="btn min-h-11 gap-2 rounded-full border border-white/40 bg-white/10 px-6 backdrop-blur text-sm font-semibold text-white transition hover:bg-white/10"><x-icon name="chart" class="size-4" /> Full analytics</a>@endcan
            </div>
        </div>
    </section>

    @if ($report)
        <section aria-label="Key metrics" class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            <x-admin.stat label="Product views" :value="$totals['views']['value']" :change="$totals['views']['change']" icon="eye" />
            <x-admin.stat label="Unique visitors" :value="$totals['visitors']['value']" :change="$totals['visitors']['change']" icon="users" />
            <x-admin.stat label="Marketplace redirections" :value="$totals['redirections']['value']" :change="$totals['redirections']['change']" icon="click" />
            <x-admin.stat label="Click-through rate" :value="$totals['ctr']['value']" suffix="%" :change="$totals['ctr']['change']" icon="trend-up" hint="Redirections ÷ product views" />
        </section>

        <section class="mt-6 grid gap-6 xl:grid-cols-3">
            <div class="admin-card xl:col-span-2">
                <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#f3f5fb,transparent)]">
                    <h2 class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-brand-700 to-[#e0a020] text-white shadow-card"><x-icon name="chart" class="size-4" /></span>Views &amp; redirections</h2>
                    <span class="rounded-full bg-white px-3 py-1 text-xs font-medium text-muted shadow-card">{{ $report->from->format('j M') }} – {{ $report->to->format('j M Y') }}</span>
                </div>
                <div class="h-72 p-4">
                    <x-admin.chart-data id="dash-series" :data="[
                        'labels' => $series['labels'],
                        'datasets' => [
                            ['label' => 'Product views', 'key' => 'views', 'data' => $series['views'], 'fill' => true],
                            ['label' => 'Redirections', 'key' => 'redirections', 'data' => $series['redirections'], 'axis' => 'right'],
                        ],
                    ]" />
                    <canvas x-data="chart" data-type="line" data-source="dash-series" role="img" aria-label="Line chart of daily product views and marketplace redirections"></canvas>
                </div>
            </div>

            <div class="admin-card">
                <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#eef4ff,transparent)]"><h2 class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#2563eb] to-[#60a5fa] text-white shadow-card"><x-icon name="store" class="size-4" /></span>Redirections by marketplace</h2></div>
                <div class="p-4">
                    @if ($totals['redirections']['value'] > 0)
                        <div class="h-48">
                            <x-admin.chart-data id="dash-share" :data="[
                                'labels' => $byMarketplace->map(fn ($m) => $m['marketplace']->label())->values(),
                                'datasets' => [['label' => 'Redirections', 'keys' => $byMarketplace->map(fn ($m) => $m['marketplace']->value)->values(), 'data' => $byMarketplace->pluck('redirections')->values()]],
                            ]" />
                            <canvas x-data="chart" data-type="doughnut" data-source="dash-share" role="img" aria-label="Share of redirections by marketplace"></canvas>
                        </div>
                    @endif
                    <ul class="mt-3 divide-y divide-line text-sm">
                        @foreach ($byMarketplace as $row)
                            <li class="flex items-center justify-between py-2.5">
                                <span class="inline-flex h-8 items-center rounded-lg border border-line bg-white px-2.5"><x-marketplace-logo :marketplace="$row['marketplace']" class="{{ ['amazon' => 'h-3.5', 'flipkart' => 'h-5', 'meesho' => 'h-5'][$row['marketplace']->value] }}" /></span>
                                <span class="tabular-nums"><strong>{{ number_format($row['redirections']) }}</strong> <span class="text-muted">· {{ $row['share'] }}%</span>
                                    @if ($row['change'] !== null)<span @class(['ml-1 rounded-full px-1.5 py-0.5 text-xs font-bold', 'bg-[#dcfce7] text-[#15803d]' => $row['change'] >= 0, 'bg-red-50 text-deal' => $row['change'] < 0])>{{ $row['change'] > 0 ? '+' : '' }}{{ $row['change'] }}%</span>@endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>

        <section class="mt-6 grid gap-6 lg:grid-cols-2">
            @foreach (['Most viewed products' => [$topViewed, 'views', 'eye', 'from-[#2563eb] to-[#60a5fa]', 'bg-[linear-gradient(90deg,#eef4ff,transparent)]', 'from-[#2563eb] to-[#60c3ff]'], 'Most redirected products' => [$topClicked, 'redirections', 'click', 'from-[#ea580c] to-[#ffc35a]', 'bg-[linear-gradient(90deg,#fff4ea,transparent)]', 'from-[#ea580c] to-[#ffc35a]']] as $heading => [$rows, $metric, $icon, $grad, $tint, $bar])
                <div class="admin-card">
                    <div class="admin-card-head rounded-t-2xl {{ $tint }}">
                        <h2 class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br {{ $grad }} text-white shadow-card"><x-icon :name="$icon" class="size-4" /></span>{{ $heading }}</h2>
                        <a href="{{ route('admin.analytics') }}#top-products" class="text-xs font-semibold text-brand-700 hover:underline">See all</a>
                    </div>
                    @if ($rows->isEmpty() || $rows->first()->{$metric} == 0)
                        <x-admin.empty :icon="$icon" title="No activity yet" text="Numbers appear here as soon as shoppers browse and click through." />
                    @else
                        @php $max = max(1, $rows->max($metric)); @endphp
                        <ol class="divide-y divide-line">
                            @foreach ($rows as $i => $p)
                                <li class="flex items-center gap-3 px-5 py-3">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-full text-xs font-bold {{ [0 => 'bg-gradient-to-br from-[#ffd36b] to-[#f5a623] text-brand-900 shadow-card', 1 => 'bg-gradient-to-br from-[#e5e7eb] to-[#9ca3af] text-white', 2 => 'bg-gradient-to-br from-[#f3b58a] to-[#c2703d] text-white'][$i] ?? 'bg-brand-50 text-brand-700' }}">{{ $i + 1 }}</span>
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('admin.analytics.product', $p->id) }}" class="block truncate text-sm font-semibold hover:text-brand-700">{{ $p->name }}</a>
                                        <div class="mt-1.5 h-2 rounded-full bg-sand"><div class="h-2 rounded-full bg-gradient-to-r {{ $bar }}" style="width: {{ round($p->{$metric} / $max * 100) }}%"></div></div>
                                    </div>
                                    <span class="w-16 text-right text-sm font-bold tabular-nums">{{ number_format($p->{$metric}) }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            @endforeach
        </section>
    @endif

    <section class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="admin-card lg:col-span-2">
            <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#fffbeb,transparent)]">
                <h2 class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#f59e0b] to-[#fcd34d] text-white shadow-card"><x-icon name="alert" class="size-4" /></span>Needs attention</h2>
                <span class="text-xs text-muted">{{ count($alerts) ? count($alerts).' '.Str::plural('issue', count($alerts)) : 'All clear' }}</span>
            </div>
            @forelse ($alerts as $key => $alert)
                <a href="{{ $alert['url'] }}" class="flex items-center gap-3 border-b border-line/70 px-5 py-3 text-sm last:border-0 hover:bg-cream">
                    @php $urgent = in_array($key, ['no_offers', 'out_of_stock']); @endphp
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl text-white shadow-card {{ $urgent ? 'bg-gradient-to-br from-[#dc2626] to-[#fb7185]' : 'bg-gradient-to-br from-[#f59e0b] to-[#fcd34d]' }}"><x-icon name="alert" class="size-4" /></span>
                    <span class="flex-1"><span class="mr-1.5 inline-grid min-w-7 place-items-center rounded-full px-2 py-0.5 text-xs font-bold tabular-nums {{ $urgent ? 'bg-red-50 text-deal' : 'bg-amber-50 text-amber-800' }}">{{ $alert['count'] }}</span>{{ $alert['label'] }}</span>
                    <x-icon name="chevron-right" class="size-4 text-muted" />
                </a>
            @empty
                <x-admin.empty icon="check" title="Nothing needs attention" text="Every active product has photos, verified marketplace links and fresh prices." />
            @endforelse
        </div>

        <div class="admin-card">
            <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#eef1fa,transparent)]"><h2 class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#102070] to-[#3050b0] text-white shadow-card"><x-icon name="box" class="size-4" /></span>Catalogue</h2></div>
            <dl class="grid grid-cols-2 gap-3 p-4">
                @foreach (['active' => ['Live products', 'eye', 'bg-[#dcfce7]', 'text-[#15803d]'], 'draft' => ['Drafts', 'edit', 'bg-[#fff1e0]', 'text-[#c2410c]'], 'categories' => ['Categories', 'folder', 'bg-[#e3e8f5]', 'text-lilac-deep'], 'listings' => ['Marketplace links', 'link', 'bg-[#e0f2fe]', 'text-[#0369a1]']] as $key => [$label, $icon, $bg, $fg])
                    <div class="rounded-2xl {{ $bg }} p-4">
                        <dt class="flex items-center gap-1.5 text-xs font-medium {{ $fg }}"><x-icon :name="$icon" class="size-3.5" /> {{ $label }}</dt>
                        <dd class="mt-1 text-2xl font-bold tabular-nums {{ $fg }}">{{ number_format($catalog[$key]) }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    @if ($report)
        <p class="mt-6 text-xs text-muted">Redirections count clicks that sent a shopper to Amazon, Flipkart or Meesho. They are not purchases — sales happen on the marketplace. Bot traffic is excluded.</p>
    @endif
</x-layouts.admin>

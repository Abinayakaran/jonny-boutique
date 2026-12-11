{{-- Stat tiles + trend charts + marketplace comparison. Expects viewData() variables and $prefix for element ids. --}}
@php $granLabel = ['day' => 'day', 'week' => 'week', 'month' => 'month'][$report->granularity]; @endphp
<section aria-label="Key metrics" class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-admin.stat label="Product views" :value="$totals['views']['value']" :change="$totals['views']['change']" icon="eye" />
    <x-admin.stat label="Unique visitors" :value="$totals['visitors']['value']" :change="$totals['visitors']['change']" icon="users" />
    <x-admin.stat label="Marketplace redirections" :value="$totals['redirections']['value']" :change="$totals['redirections']['change']" icon="click" />
    <x-admin.stat label="Click-through rate" :value="$totals['ctr']['value']" suffix="%" :change="$totals['ctr']['change']" icon="trend-up" />
</section>

<section class="mt-6 grid gap-6 xl:grid-cols-2">
    <div class="admin-card">
        <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#fff0f5,transparent)]">
            <h2 class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-brand-700 to-[#ff5c8a] text-white shadow-card"><x-icon name="chart" class="size-4" /></span>Views vs redirections <span class="font-normal text-muted">per {{ $granLabel }}</span></h2>
        </div>
        <div class="h-72 p-4">
            <x-admin.chart-data :id="$prefix.'-series'" :data="[
                'labels' => $series['labels'],
                'datasets' => [
                    ['label' => 'Product views', 'key' => 'views', 'data' => $series['views'], 'fill' => true],
                    ['label' => 'Redirections', 'key' => 'redirections', 'data' => $series['redirections'], 'axis' => 'right'],
                ],
            ]" />
            <canvas x-data="chart" data-type="line" data-source="{{ $prefix }}-series" role="img" aria-label="Product views and redirections over time"></canvas>
        </div>
    </div>
    <div class="admin-card">
        <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#eef4ff,transparent)]">
            <h2 class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#2563eb] to-[#60a5fa] text-white shadow-card"><x-icon name="store" class="size-4" /></span>Redirections by marketplace <span class="font-normal text-muted">per {{ $granLabel }}</span></h2>
        </div>
        <div class="h-72 p-4">
            <x-admin.chart-data :id="$prefix.'-mp'" :data="[
                'labels' => $series['labels'],
                'datasets' => collect(\App\Enums\Marketplace::cases())->map(fn ($m) => ['label' => $m->label(), 'key' => $m->value, 'data' => $seriesByMarketplace[$m->value]])->all(),
            ]" />
            <canvas x-data="chart" data-type="bar" data-stacked="true" data-source="{{ $prefix }}-mp" role="img" aria-label="Stacked bar chart of redirections per marketplace over time"></canvas>
        </div>
    </div>
</section>

<section class="admin-card mt-6">
    <div class="admin-card-head rounded-t-2xl bg-[linear-gradient(90deg,#f6eeff,transparent)]">
        <h2 class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-[#5b2a9e] to-[#c3a1ff] text-white shadow-card"><x-icon name="scale" class="size-4" /></span>Marketplace comparison</h2>
        <span class="text-xs text-muted">Change is against the previous {{ $report->days() }} days</span>
    </div>
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead><tr><th>Marketplace</th><th class="text-right">Redirections</th><th class="text-right">Unique shoppers</th><th>Share</th><th class="text-right">Previous period</th><th class="text-right">Change</th></tr></thead>
            <tbody>
                @foreach ($byMarketplace as $row)
                    <tr>
                        <td><span class="inline-flex h-8 items-center rounded-lg border border-line bg-white px-2.5"><x-marketplace-logo :marketplace="$row['marketplace']" class="{{ ['amazon' => 'h-3.5', 'flipkart' => 'h-5', 'meesho' => 'h-5'][$row['marketplace']->value] }}" /></span></td>
                        <td class="text-right font-bold tabular-nums">{{ number_format($row['redirections']) }}</td>
                        <td class="text-right tabular-nums">{{ number_format($row['visitors']) }}</td>
                        <td class="min-w-40">
                            <div class="flex items-center gap-2">
                                <div class="h-2.5 flex-1 rounded-full bg-sand"><div @class(['h-2.5 rounded-full', 'bg-amazon-dark' => $row['marketplace']->value === 'amazon', 'bg-flipkart' => $row['marketplace']->value === 'flipkart', 'bg-meesho' => $row['marketplace']->value === 'meesho']) style="width: {{ $row['share'] }}%"></div></div>
                                <span class="w-12 text-right text-xs tabular-nums text-muted">{{ $row['share'] }}%</span>
                            </div>
                        </td>
                        <td class="text-right tabular-nums text-muted">{{ number_format($row['previous']) }}</td>
                        <td class="text-right">
                            @if ($row['change'] === null)<span class="text-xs text-muted">—</span>
                            @else<span @class(['inline-flex rounded-full px-2 py-0.5 text-xs font-bold tabular-nums', 'bg-[#dcfce7] text-[#15803d]' => $row['change'] >= 0, 'bg-red-50 text-deal' => $row['change'] < 0])>{{ $row['change'] > 0 ? '+' : '' }}{{ $row['change'] }}%</span>@endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<section class="mt-6 grid gap-6 lg:grid-cols-3">
    @foreach ([
        'Redirections by device' => [collect($devices)->mapWithKeys(fn ($v, $k) => [Str::ucfirst($k) => $v])->all(), 'Clicks by the shopper\'s device type.', 'dashboard', 'from-[#2563eb] to-[#60a5fa]', 'bg-[linear-gradient(90deg,#eef4ff,transparent)]', 'from-[#2563eb] to-[#60c3ff]'],
        'Where clicks happen' => [collect($sources)->mapWithKeys(fn ($v, $k) => [['product' => 'Product page', 'card' => 'Product card', 'home' => 'Home page', 'category' => 'Category page', 'search' => 'Search results', 'related' => 'Related products', 'other' => 'Unknown'][$k] ?? Str::headline($k) => $v])->all(), 'The page the redirect button was on.', 'click', 'from-[#ea580c] to-[#ffc35a]', 'bg-[linear-gradient(90deg,#fff4ea,transparent)]', 'from-[#ea580c] to-[#ffc35a]'],
        'Traffic sources' => [$referrers, 'Referrer of product page views.', 'link', 'from-[#5b2a9e] to-[#c3a1ff]', 'bg-[linear-gradient(90deg,#f6eeff,transparent)]', 'from-[#5b2a9e] to-[#e0457b]'],
    ] as $heading => [$rows, $note, $icon, $grad, $tint, $bar])
        <div class="admin-card">
            <div class="admin-card-head rounded-t-2xl {{ $tint }}"><h2 class="flex items-center gap-2.5 font-semibold"><span class="grid size-8 shrink-0 place-items-center rounded-lg bg-gradient-to-br {{ $grad }} text-white shadow-card"><x-icon :name="$icon" class="size-4" /></span>{{ $heading }}</h2></div>
            @php $sum = max(1, array_sum($rows)); @endphp
            @if (array_sum($rows) === 0)
                <p class="px-5 py-8 text-center text-sm text-muted">No data in this period.</p>
            @else
                <ul class="space-y-3 p-5 text-sm">
                    @foreach ($rows as $label => $count)
                        <li>
                            <div class="flex justify-between gap-3"><span class="truncate">{{ $label }}</span><span class="tabular-nums font-semibold">{{ number_format($count) }} <span class="font-normal text-muted">({{ round($count / $sum * 100) }}%)</span></span></div>
                            <div class="mt-1.5 h-2 rounded-full bg-sand"><div class="h-2 rounded-full bg-gradient-to-r {{ $bar }}" style="width: {{ round($count / $sum * 100) }}%"></div></div>
                        </li>
                    @endforeach
                </ul>
            @endif
            <p class="border-t border-line px-5 py-2.5 text-xs text-muted">{{ $note }}</p>
        </div>
    @endforeach
</section>

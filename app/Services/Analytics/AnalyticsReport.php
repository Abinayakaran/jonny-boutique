<?php

namespace App\Services\Analytics;

use App\Enums\Marketplace;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Read-side analytics over product views and marketplace redirections.
 *
 * Bot traffic is always excluded. "Redirections" are clicks to a marketplace — not purchases.
 * Results are cached briefly so the dashboard stays fast as the event tables grow.
 */
final class AnalyticsReport
{
    public const GRANULARITIES = ['day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly'];

    public const PRESETS = [
        '7d' => 'Last 7 days',
        '30d' => 'Last 30 days',
        '90d' => 'Last 90 days',
        '12m' => 'Last 12 months',
        'custom' => 'Custom range',
    ];

    public readonly CarbonImmutable $from;
    public readonly CarbonImmutable $to;

    public function __construct(
        CarbonImmutable $from,
        CarbonImmutable $to,
        public readonly string $granularity = 'day',
        public readonly ?int $productId = null,
    ) {
        if (! isset(self::GRANULARITIES[$granularity])) {
            throw new InvalidArgumentException('Unknown granularity.');
        }
        $this->from = $from->startOfDay();
        $this->to = $to->endOfDay();
    }

    public static function preset(string $preset, string $granularity = 'day', ?int $productId = null): self
    {
        $today = CarbonImmutable::now();

        $from = match ($preset) {
            '7d' => $today->subDays(6),
            '90d' => $today->subDays(89),
            '12m' => $today->subMonthsNoOverflow(11)->startOfMonth(),
            default => $today->subDays(29),
        };

        return new self($from, $today, $granularity, $productId);
    }

    /** Number of calendar days covered (inclusive). */
    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to->startOfDay()) + 1;
    }

    /** The equally long period immediately before this one (for % change). */
    public function previous(): self
    {
        return new self($this->from->subDays($this->days()), $this->from->subDay(), $this->granularity, $this->productId);
    }

    // ---------------------------------------------------------------- Totals

    /** @return array{views:int,visitors:int,redirections:int,redirect_visitors:int,ctr:float} */
    public function totals(): array
    {
        return $this->remember('totals', function () {
            $views = $this->views()->selectRaw('COUNT(*) total, COUNT(DISTINCT visitor_hash) visitors')->first();
            $clicks = $this->clicks()->selectRaw('COUNT(*) total, COUNT(DISTINCT visitor_hash) visitors')->first();

            return [
                'views' => (int) $views->total,
                'visitors' => (int) $views->visitors,
                'redirections' => (int) $clicks->total,
                'redirect_visitors' => (int) $clicks->visitors,
                'ctr' => $views->total ? round($clicks->total / $views->total * 100, 1) : 0.0,
            ];
        });
    }

    /** Totals with % change versus the previous period. */
    public function totalsWithChange(): array
    {
        $now = $this->totals();
        $before = $this->previous()->totals();
        $out = [];

        foreach ($now as $key => $value) {
            $prev = $before[$key];
            $out[$key] = [
                'value' => $value,
                'previous' => $prev,
                'change' => $prev > 0 ? round(($value - $prev) / $prev * 100, 1) : null,
            ];
        }

        return $out;
    }

    // ---------------------------------------------------------------- Time series

    /**
     * Views and redirections per bucket, with empty buckets filled in.
     *
     * @return array{labels:array<string>,keys:array<string>,views:array<int>,redirections:array<int>}
     */
    public function series(): array
    {
        return $this->remember('series', function () {
            $views = $this->bucketed($this->views(), 'viewed_at');
            $clicks = $this->bucketed($this->clicks(), 'clicked_at');
            $buckets = $this->buckets();

            return [
                'labels' => array_values($buckets),
                'keys' => array_keys($buckets),
                'views' => array_map(fn ($k) => (int) ($views[$k] ?? 0), array_keys($buckets)),
                'redirections' => array_map(fn ($k) => (int) ($clicks[$k] ?? 0), array_keys($buckets)),
            ];
        });
    }

    /** Redirections per marketplace per bucket. @return array<string,array<int>> */
    public function seriesByMarketplace(): array
    {
        return $this->remember('series_mp', function () {
            $expr = $this->bucketExpression('clicked_at');
            $rows = $this->clicks()
                ->selectRaw("{$expr} bucket, marketplace, COUNT(*) total")
                ->groupBy('bucket', 'marketplace')
                ->get();
            $keys = array_keys($this->buckets());
            $out = [];

            foreach (Marketplace::cases() as $m) {
                $byBucket = $rows->where('marketplace', $m->value)->pluck('total', 'bucket');
                $out[$m->value] = array_map(fn ($k) => (int) ($byBucket[$k] ?? 0), $keys);
            }

            return $out;
        });
    }

    // ---------------------------------------------------------------- Breakdowns

    /** @return Collection<int,array{marketplace:Marketplace,redirections:int,visitors:int,share:float,previous:int,change:?float}> */
    public function byMarketplace(): Collection
    {
        $current = $this->remember('by_mp', fn () => $this->clicks()
            ->selectRaw('marketplace, COUNT(*) total, COUNT(DISTINCT visitor_hash) visitors')
            ->groupBy('marketplace')->get()->keyBy('marketplace')->map(fn ($r) => ['total' => (int) $r->total, 'visitors' => (int) $r->visitors])->all());
        $previous = $this->previous()->remember('by_mp_prev', fn () => $this->previous()->clicks()
            ->selectRaw('marketplace, COUNT(*) total')->groupBy('marketplace')->pluck('total', 'marketplace')->all());

        $sum = array_sum(array_column($current, 'total'));

        return collect(Marketplace::cases())->map(function (Marketplace $m) use ($current, $previous, $sum) {
            $total = $current[$m->value]['total'] ?? 0;
            $prev = (int) ($previous[$m->value] ?? 0);

            return [
                'marketplace' => $m,
                'redirections' => $total,
                'visitors' => $current[$m->value]['visitors'] ?? 0,
                'share' => $sum ? round($total / $sum * 100, 1) : 0.0,
                'previous' => $prev,
                'change' => $prev ? round(($total - $prev) / $prev * 100, 1) : null,
            ];
        });
    }

    /**
     * Products ranked by views or redirections, with per-marketplace click counts and click-through rate.
     *
     * @return Collection<int,object>
     */
    public function topProducts(string $by = 'views', int $limit = 10): Collection
    {
        return $this->remember("top_{$by}_{$limit}", function () use ($by, $limit) {
            $views = $this->views()->selectRaw('product_id, COUNT(*) views')->groupBy('product_id');
            $clicks = $this->clicks()->selectRaw(
                "product_id, COUNT(*) redirections,
                 SUM(marketplace = 'amazon') amazon, SUM(marketplace = 'flipkart') flipkart, SUM(marketplace = 'meesho') meesho"
            )->groupBy('product_id');

            $base = $by === 'views' ? $views : $clicks;
            $order = $by === 'views' ? 'v.views' : 'c.redirections';

            return DB::query()
                ->fromSub($base, 'b')
                ->join('products as p', 'p.id', '=', 'b.product_id')
                ->leftJoinSub($views, 'v', 'v.product_id', '=', 'b.product_id')
                ->leftJoinSub($clicks, 'c', 'c.product_id', '=', 'b.product_id')
                ->selectRaw('p.id, p.name, p.slug, p.sku, COALESCE(v.views,0) views, COALESCE(c.redirections,0) redirections,
                             COALESCE(c.amazon,0) amazon, COALESCE(c.flipkart,0) flipkart, COALESCE(c.meesho,0) meesho')
                ->orderByDesc(DB::raw($order))
                ->orderBy('p.name')
                ->limit($limit)
                ->get()
                ->map(function ($row) {
                    $row->ctr = $row->views ? round($row->redirections / $row->views * 100, 1) : null;

                    return $row;
                });
        });
    }

    /** Most-clicked individual marketplace links (product × marketplace). */
    public function topLinks(int $limit = 10): Collection
    {
        return $this->remember("top_links_{$limit}", fn () => $this->clicks()
            ->join('products as p', 'p.id', '=', 'marketplace_clicks.product_id')
            ->selectRaw('p.id, p.name, marketplace_clicks.marketplace, COUNT(*) redirections, AVG(marketplace_clicks.price_at_click) avg_price')
            ->groupBy('p.id', 'p.name', 'marketplace_clicks.marketplace')
            ->orderByDesc('redirections')
            ->limit($limit)
            ->get()
            ->map(function ($row) {
                $row->marketplace = Marketplace::from($row->marketplace);

                return $row;
            }));
    }

    /** @return array<string,int> device => redirections */
    public function devices(): array
    {
        return $this->remember('devices', fn () => $this->clicks()
            ->selectRaw("COALESCE(device, 'unknown') d, COUNT(*) total")->groupBy('d')->pluck('total', 'd')
            ->map(fn ($v) => (int) $v)->all());
    }

    /** @return array<string,int> page type the click came from => redirections */
    public function sources(): array
    {
        return $this->remember('sources', fn () => $this->clicks()
            ->selectRaw("COALESCE(source_page, 'other') s, COUNT(*) total")->groupBy('s')->orderByDesc('total')->pluck('total', 's')
            ->map(fn ($v) => (int) $v)->all());
    }

    /** @return array<string,int> referrer host => product views */
    public function referrers(int $limit = 8): array
    {
        return $this->remember("referrers_{$limit}", fn () => $this->views()
            ->selectRaw("COALESCE(referrer_host, 'Direct / internal') r, COUNT(*) total")->groupBy('r')
            ->orderByDesc('total')->limit($limit)->pluck('total', 'r')->map(fn ($v) => (int) $v)->all());
    }

    /**
     * One row per bucket for CSV export.
     *
     * @return array<int,array<string,int|string>>
     */
    public function exportRows(): array
    {
        $series = $this->series();
        $byMp = $this->seriesByMarketplace();
        $rows = [];

        foreach ($series['keys'] as $i => $key) {
            $views = $series['views'][$i];
            $clicks = $series['redirections'][$i];
            $rows[] = [
                'period' => $key,
                'product_views' => $views,
                'redirections' => $clicks,
                'amazon' => $byMp['amazon'][$i],
                'flipkart' => $byMp['flipkart'][$i],
                'meesho' => $byMp['meesho'][$i],
                'click_through_rate_pct' => $views ? round($clicks / $views * 100, 1) : 0,
            ];
        }

        return $rows;
    }

    // ---------------------------------------------------------------- Internals

    private function views()
    {
        return DB::table('product_views')
            ->where('is_bot', false)
            ->whereBetween('viewed_at', [$this->from, $this->to])
            ->when($this->productId, fn ($q) => $q->where('product_id', $this->productId));
    }

    private function clicks()
    {
        return DB::table('marketplace_clicks')
            ->where('marketplace_clicks.is_bot', false)
            ->whereBetween('marketplace_clicks.clicked_at', [$this->from, $this->to])
            ->when($this->productId, fn ($q) => $q->where('marketplace_clicks.product_id', $this->productId));
    }

    /** SQL expression mapping a timestamp to its bucket key (matches buckets() keys). */
    private function bucketExpression(string $column): string
    {
        return match ($this->granularity) {
            // ISO week start (Monday) so keys line up with Carbon's startOfWeek().
            'week' => "DATE_FORMAT(DATE_SUB({$column}, INTERVAL WEEKDAY({$column}) DAY), '%Y-%m-%d')",
            'month' => "DATE_FORMAT({$column}, '%Y-%m')",
            default => "DATE_FORMAT({$column}, '%Y-%m-%d')",
        };
    }

    private function bucketed($query, string $column): array
    {
        $expr = $this->bucketExpression($column);

        return $query->selectRaw("{$expr} bucket, COUNT(*) total")->groupBy('bucket')->pluck('total', 'bucket')->all();
    }

    /** @return array<string,string> bucket key => human label, covering the whole range */
    private function buckets(): array
    {
        $out = [];

        if ($this->granularity === 'month') {
            foreach (CarbonPeriod::create($this->from->startOfMonth(), '1 month', $this->to) as $d) {
                $out[$d->format('Y-m')] = $d->format('M Y');
            }
        } elseif ($this->granularity === 'week') {
            foreach (CarbonPeriod::create($this->from->startOfWeek(), '1 week', $this->to) as $d) {
                $out[$d->format('Y-m-d')] = 'w/c '.$d->format('j M');
            }
        } else {
            foreach (CarbonPeriod::create($this->from, '1 day', $this->to) as $d) {
                $out[$d->format('Y-m-d')] = $d->format('j M');
            }
        }

        return $out;
    }

    private function remember(string $key, \Closure $callback): mixed
    {
        // Short TTL keeps the dashboard near-real-time while protecting the DB from repeated heavy queries.
        $cacheKey = 'analytics:'.md5(implode('|', [$key, $this->from, $this->to, $this->granularity, $this->productId]));

        return Cache::remember($cacheKey, now()->addMinutes(2), $callback);
    }
}

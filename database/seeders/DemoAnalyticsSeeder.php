<?php

namespace Database\Seeders;

use App\Models\MarketplaceListing;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Illustrative product views + marketplace redirections for the last 90 days, so the admin
 * dashboards can be reviewed before real traffic exists. Never runs in production.
 *
 *   php artisan db:seed --class=DemoAnalyticsSeeder
 */
class DemoAnalyticsSeeder extends Seeder
{
    private const DAYS = 90;

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo analytics must not be seeded in production.');
        }

        $products = Product::visible()->with(['offers' => fn ($q) => $q->where('is_active', true)])->get();
        if ($products->isEmpty()) {
            $this->command?->warn('No live products — run DemoCatalogSeeder first.');

            return;
        }

        DB::table('marketplace_clicks')->truncate();
        DB::table('product_views')->truncate();

        mt_srand(20261208);
        // Some products are naturally more popular (long-tail distribution over a shuffled ranking).
        $popularity = $products->shuffle(20261208)->values()
            ->mapWithKeys(fn ($p, $rank) => [$p->id => 1 / (1 + $rank * 0.18) * (0.7 + mt_rand() / mt_getrandmax() * 0.6)]);
        $mpWeight = ['amazon' => 0.46, 'flipkart' => 0.33, 'meesho' => 0.21];
        $devices = ['mobile' => 0.72, 'desktop' => 0.22, 'tablet' => 0.06];
        $referrers = ['' => 0.38, 'www.google.com' => 0.34, 'l.instagram.com' => 0.14, 'www.facebook.com' => 0.06, 'www.bing.com' => 0.04, 'wa.me' => 0.04];
        $sources = ['product' => 0.83, 'card' => 0.1, 'search' => 0.04, 'related' => 0.03];
        $sizes = ['S', 'M', 'L', 'XL', null];

        $today = CarbonImmutable::now();
        $views = [];
        $clicks = [];
        $viewTotals = [];
        $clickTotals = [];

        for ($d = self::DAYS - 1; $d >= 0; $d--) {
            $day = $today->subDays($d)->startOfDay();
            $growth = 0.55 + (self::DAYS - $d) / self::DAYS * 0.65;               // traffic grows over the quarter
            $weekly = in_array($day->dayOfWeek, [0, 6], true) ? 1.35 : 1.0;      // weekend shopping peak
            $festive = $d < 20 && $d > 10 ? 1.4 : 1.0;                            // a short sale spike

            foreach ($products as $product) {
                $expected = 9 * $popularity[$product->id] * $growth * $weekly * $festive;
                $n = max(0, (int) round($expected + (mt_rand() / mt_getrandmax() - 0.5) * $expected * 0.6));

                for ($i = 0; $i < $n; $i++) {
                    // Visitors come from a finite pool, so the same shopper can view several products / days.
                    $visitor = hash('sha256', 'v'.mt_rand(1, (int) (900 * $growth)).'|'.intdiv($d, 3));
                    $at = $day->addSeconds($this->dayTime());
                    $device = $this->pick($devices);
                    $views[] = [
                        'product_id' => $product->id,
                        'visitor_hash' => $visitor,
                        'device' => $device,
                        'referrer_host' => $this->pick($referrers) ?: null,
                        'is_bot' => false,
                        'viewed_at' => $at,
                    ];
                    $viewTotals[$product->id] = ($viewTotals[$product->id] ?? 0) + 1;

                    // ~11% click through to a marketplace (some shoppers compare two).
                    if ($product->offers->isNotEmpty() && mt_rand(1, 100) <= 11) {
                        $available = array_intersect_key($mpWeight, $product->offers->keyBy(fn ($o) => $o->marketplace->value)->all());
                        $chosen = $this->pick($available);
                        $listing = $product->offers->first(fn ($o) => $o->marketplace->value === $chosen) ?? $product->offers->first();
                        $clicks[] = [
                            'product_id' => $product->id,
                            'marketplace_listing_id' => $listing->id,
                            'marketplace' => $listing->marketplace->value,
                            'size' => $sizes[array_rand($sizes)],
                            'price_at_click' => $listing->price,
                            'visitor_hash' => $visitor,
                            'source_page' => $this->pick($sources),
                            'device' => $device,
                            'is_bot' => false,
                            'clicked_at' => $at->addSeconds(mt_rand(15, 400)),
                        ];
                        $clickTotals[$listing->id] = ($clickTotals[$listing->id] ?? 0) + 1;
                    }
                }
            }

            if (count($views) > 2000) {
                $this->flush($views, $clicks);
            }
        }
        $this->flush($views, $clicks);

        // Some bot traffic, which every report must ignore.
        DB::table('product_views')->insert(collect(range(1, 150))->map(fn ($i) => [
            'product_id' => $products->random()->id, 'visitor_hash' => hash('sha256', "bot{$i}"), 'device' => 'desktop',
            'referrer_host' => null, 'is_bot' => true, 'viewed_at' => $today->subDays(mt_rand(0, 60)),
        ])->all());

        // Keep the denormalised counters in line with the event tables.
        DB::table('products')->update(['views_count' => 0, 'clicks_count' => 0]);
        DB::table('marketplace_listings')->update(['clicks_count' => 0]);
        foreach ($viewTotals as $id => $count) {
            DB::table('products')->where('id', $id)->update(['views_count' => $count]);
        }
        foreach ($clickTotals as $listingId => $count) {
            DB::table('marketplace_listings')->where('id', $listingId)->update(['clicks_count' => $count]);
        }
        foreach (MarketplaceListing::query()->selectRaw('product_id, SUM(clicks_count) c')->groupBy('product_id')->pluck('c', 'product_id') as $pid => $c) {
            DB::table('products')->where('id', $pid)->update(['clicks_count' => $c]);
        }

        Cache::flush();
        $this->command?->info(sprintf('Seeded %s views and %s redirections over %d days.',
            number_format(array_sum($viewTotals)), number_format(array_sum($clickTotals)), self::DAYS));
    }

    private function flush(array &$views, array &$clicks): void
    {
        foreach (array_chunk($views, 1000) as $chunk) {
            DB::table('product_views')->insert($chunk);
        }
        foreach (array_chunk($clicks, 1000) as $chunk) {
            DB::table('marketplace_clicks')->insert($chunk);
        }
        $views = $clicks = [];
    }

    /** Seconds after midnight, weighted to evening shopping hours (IST). */
    private function dayTime(): int
    {
        $hour = $this->pick([9 => 0.04, 11 => 0.08, 13 => 0.12, 15 => 0.1, 17 => 0.12, 19 => 0.2, 21 => 0.24, 23 => 0.1]);

        return min(86399, $hour * 3600 + mt_rand(0, 7199));
    }

    private function pick(array $weights): string|int|null
    {
        $r = mt_rand() / mt_getrandmax() * array_sum($weights);
        foreach ($weights as $key => $w) {
            if (($r -= $w) <= 0) {
                return $key;
            }
        }

        return array_key_last($weights);
    }
}

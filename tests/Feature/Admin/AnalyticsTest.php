<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Product;
use App\Services\Analytics\AnalyticsReport;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AnalyticsTest extends AdminTestCase
{
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-08 12:00'));
        $this->product = Product::factory()->withOffers()->create(['name' => '=HYPERLINK("x") Kurta']);
        $listings = $this->product->listings->keyBy(fn ($l) => $l->marketplace->value);

        $view = fn ($at, $visitor = 'v1', $bot = false) => DB::table('product_views')->insert([
            'product_id' => $this->product->id, 'visitor_hash' => $visitor, 'device' => 'mobile', 'referrer_host' => 'www.google.com', 'is_bot' => $bot, 'viewed_at' => $at,
        ]);
        $click = fn ($at, $mp, $bot = false) => DB::table('marketplace_clicks')->insert([
            'product_id' => $this->product->id, 'marketplace_listing_id' => $listings[$mp]->id, 'marketplace' => $mp, 'price_at_click' => 899,
            'visitor_hash' => 'v1', 'source_page' => 'product', 'device' => 'mobile', 'is_bot' => $bot, 'clicked_at' => $at,
        ]);

        $view('2026-12-08 10:00');
        $view('2026-12-08 11:00', 'v2');
        $view('2026-12-07 09:00');
        $view('2026-12-01 09:00');            // the week before (w/c Mon 30 Nov)
        $view('2026-12-08 10:00', 'bot', true); // excluded
        $view('2026-11-01 09:00');            // previous 30-day period
        $click('2026-12-08 10:05', 'amazon');
        $click('2026-12-07 09:05', 'flipkart');
        $click('2026-12-08 10:06', 'amazon', true); // excluded
        $click('2026-11-02 10:00', 'amazon');       // previous period
    }

    public function test_totals_exclude_bots_and_compare_with_previous_period(): void
    {
        $report = AnalyticsReport::preset('30d');
        $totals = $report->totals();

        $this->assertSame(['views' => 4, 'visitors' => 2, 'redirections' => 2, 'redirect_visitors' => 1, 'ctr' => 50.0], $totals);

        $withChange = $report->totalsWithChange();
        $this->assertSame(1, $withChange['views']['previous']);
        $this->assertSame(300.0, $withChange['views']['change']);

        $byMp = $report->byMarketplace()->keyBy(fn ($r) => $r['marketplace']->value);
        $this->assertSame(1, $byMp['amazon']['redirections']);
        $this->assertSame(50.0, $byMp['flipkart']['share']);
        $this->assertSame(0.0, $byMp['amazon']['change']);
    }

    public function test_daily_weekly_and_monthly_series_are_gap_filled(): void
    {
        $daily = AnalyticsReport::preset('7d')->series();
        $this->assertCount(7, $daily['keys']);
        $this->assertSame('2026-12-08', end($daily['keys']));
        $this->assertSame(2, end($daily['views']));
        $this->assertSame([0, 0, 0, 0, 0, 1, 1], $daily['redirections']);

        $weekly = AnalyticsReport::preset('30d', 'week')->series();
        $i = array_search('2026-11-30', $weekly['keys'], true); // Monday of the week containing 1 Dec
        $this->assertNotFalse($i);
        $this->assertSame(1, $weekly['views'][$i]);            // Tue 1 Dec
        $this->assertSame(3, $weekly['views'][$i + 1]);        // Mon 7 Dec + Tue 8 Dec (×2)

        $monthly = AnalyticsReport::preset('12m', 'month')->series();
        $this->assertCount(12, $monthly['keys']);
        $this->assertSame([1, 4], array_slice($monthly['views'], -2));
    }

    public function test_top_products_and_links(): void
    {
        $report = AnalyticsReport::preset('30d');
        $top = $report->topProducts('redirections')->first();

        $this->assertSame($this->product->id, $top->id);
        $this->assertEquals(1, $top->amazon);
        $this->assertEquals(1, $top->flipkart);
        $this->assertSame(50.0, $top->ctr);
        $this->assertCount(2, $report->topLinks());
    }

    public function test_analytics_pages_render(): void
    {
        $this->admin(Role::Analyst);

        $this->get('/admin/analytics')->assertOk()->assertSee('Marketplace comparison')->assertSee('an-series');
        $this->get('/admin/analytics?preset=90d&granularity=month')->assertOk();
        $this->get('/admin/analytics?preset=custom&from=2026-11-01&to=2026-12-08&granularity=week')->assertOk();
        $this->get(route('admin.analytics.product', $this->product))->assertOk()->assertSee('Kurta');
        $this->get('/admin/analytics?preset=custom&from=2026-12-01&to=2027-01-01')->assertSessionHasErrors('to');
        $this->get('/admin/analytics?granularity=hour')->assertSessionHasErrors('granularity');
    }

    public function test_csv_export_is_safe_for_spreadsheets(): void
    {
        $this->admin(Role::Analyst);

        $response = $this->get('/admin/analytics/export?preset=7d');
        $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('2026-12-08,2,1,1,0,0,50', $csv);
        $this->assertStringContainsString("\"'=HYPERLINK(\"\"x\"\") Kurta\"", $csv);
        $this->assertStringContainsString('not completed purchases', $csv);
    }

    public function test_dashboard_shows_metrics_only_with_analytics_permission(): void
    {
        $this->admin(Role::Owner);
        $this->get('/admin')->assertOk()->assertSee('Marketplace redirections')->assertSee('dash-series');

        $this->admin(Role::Editor);
        $this->get('/admin')->assertOk()->assertDontSee('dash-series')->assertSee('Needs attention');
    }
}

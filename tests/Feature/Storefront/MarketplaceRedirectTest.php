<?php

namespace Tests\Feature\Storefront;

use App\Models\MarketplaceClick;
use App\Models\MarketplaceListing;
use App\Models\Product;
use App\Models\ProductView;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class MarketplaceRedirectTest extends TestCase
{
    use RefreshDatabase;

    private function listing(string $marketplace = 'flipkart'): MarketplaceListing
    {
        $product = Product::factory()->withOffers([$marketplace => 849])->create();

        return $product->listings()->firstOrFail();
    }

    public function test_click_is_recorded_before_redirecting_to_the_marketplace(): void
    {
        $listing = $this->listing('flipkart');

        $this->get(route('go', ['listing' => $listing, 'src' => 'product']))
            ->assertStatus(302)
            ->assertRedirect($listing->url)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $click = MarketplaceClick::sole();
        $this->assertSame($listing->product_id, $click->product_id);
        $this->assertSame('flipkart', $click->marketplace->value);
        $this->assertSame('849.00', $click->price_at_click);
        $this->assertSame('product', $click->source_page);
        $this->assertSame('desktop', $click->device);
        $this->assertFalse($click->is_bot);
        $this->assertSame(1, $listing->fresh()->clicks_count);
        $this->assertSame(1, $listing->product->fresh()->clicks_count);
    }

    public function test_every_click_is_stored_separately(): void
    {
        $listing = $this->listing();

        $this->get(route('go', $listing));
        $this->get(route('go', $listing));
        $this->get(route('go', $listing));

        $this->assertSame(3, MarketplaceClick::count());
        $this->assertSame(3, $listing->fresh()->clicks_count);
    }

    public function test_bot_clicks_are_stored_but_flagged_and_not_counted(): void
    {
        $listing = $this->listing();

        $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)')
            ->get(route('go', $listing))->assertRedirect($listing->url);

        $this->assertTrue(MarketplaceClick::sole()->is_bot);
        $this->assertSame(0, $listing->fresh()->clicks_count);
    }

    public function test_mobile_device_is_detected(): void
    {
        $listing = $this->listing();

        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148 Safari/604.1')
            ->get(route('go', $listing));

        $this->assertSame('mobile', MarketplaceClick::sole()->device);
    }

    public function test_unknown_source_values_are_discarded(): void
    {
        $listing = $this->listing();

        $this->get(route('go', ['listing' => $listing, 'src' => '<script>']));

        $this->assertNull(MarketplaceClick::sole()->source_page);
    }

    public function test_inactive_listing_or_hidden_product_does_not_redirect(): void
    {
        $listing = $this->listing();
        $listing->update(['is_active' => false]);
        $this->get(route('go', $listing))->assertNotFound();

        $other = $this->listing('amazon');
        $other->product->update(['status' => Product::STATUS_DRAFT]);
        $this->get(route('go', $other))->assertNotFound();

        $this->get('/go/999999')->assertNotFound();
        $this->assertSame(0, MarketplaceClick::count());
    }

    public function test_listing_urls_outside_marketplace_domains_are_rejected(): void
    {
        $product = Product::factory()->create();

        foreach ([
            ['amazon', 'https://evil.example.com/www.amazon.in'],
            ['amazon', 'http://www.amazon.in/dp/B0123'],          // not https
            ['flipkart', 'https://www.amazon.in/dp/B0123'],      // wrong marketplace
            ['meesho', 'https://user:pass@meesho.com/p/1'],      // credentials trick
            ['amazon', 'javascript:alert(1)'],
        ] as [$marketplace, $url]) {
            try {
                MarketplaceListing::create(['product_id' => $product->id, 'marketplace' => $marketplace, 'url' => $url, 'price' => 100]);
                $this->fail("Accepted unsafe URL {$url}");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_redirect_endpoint_is_rate_limited(): void
    {
        $listing = $this->listing();

        for ($i = 0; $i < 30; $i++) {
            $this->get(route('go', $listing))->assertStatus(302);
        }

        $this->get(route('go', $listing))->assertStatus(429);
        $this->assertSame(30, MarketplaceClick::count());
    }

    public function test_product_view_is_counted_once_per_visitor_per_day(): void
    {
        $product = Product::factory()->withOffers()->create();

        $this->get($product->url())->assertOk();
        $this->get($product->url())->assertOk();

        $this->assertSame(1, ProductView::count());
        $this->assertSame(1, $product->fresh()->views_count);

        $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14; Pixel 8) Mobile Safari/537.36')->get($product->url());
        $this->assertSame(2, ProductView::count());
        $this->assertSame(2, $product->fresh()->views_count);
    }

    public function test_price_summary_updates_when_listings_change(): void
    {
        $product = Product::factory()->withOffers(['amazon' => 900, 'flipkart' => 700])->create();
        $this->assertSame('700.00', $product->min_price);
        $this->assertSame('900.00', $product->max_price);

        $product->listings()->where('marketplace', 'flipkart')->first()->update(['in_stock' => false]);
        $product->refresh();
        $this->assertSame('900.00', $product->min_price, 'Out-of-stock offers must not set the "from" price');
        $this->assertTrue($product->in_stock);

        $product->listings()->where('marketplace', 'amazon')->first()->update(['in_stock' => false]);
        $this->assertFalse($product->fresh()->in_stock);
    }
}

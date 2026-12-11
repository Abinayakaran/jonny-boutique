<?php

namespace Tests\Feature\Storefront;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_robots_txt_blocks_everything_outside_production(): void
    {
        $this->get('/robots.txt')->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee("Disallow: /\n", false);
    }

    public function test_robots_txt_in_production_allows_crawling_and_lists_sitemap(): void
    {
        $this->app['env'] = 'production';

        $body = $this->get('/robots.txt')->assertOk()->getContent();

        $this->assertStringContainsString('Allow: /', $body);
        $this->assertStringContainsString('Disallow: /go/', $body);
        $this->assertStringContainsString('Disallow: /search', $body);
        $this->assertStringContainsString('Sitemap: '.route('sitemap.index'), $body);
    }

    public function test_sitemaps_list_only_indexable_content(): void
    {
        $visible = Product::factory()->withOffers()->create(['name' => 'Visible Kurta']);
        $visible->images()->create(['path' => 'products/x/visible-kurta', 'alt' => 'Visible Kurta', 'width' => 1200, 'height' => 1500, 'widths' => [400, 1200]]);
        Product::factory()->draft()->create(['name' => 'Draft Kurta']);
        Product::factory()->create(['name' => 'Hidden Kurta', 'noindex' => true]);
        Category::factory()->create(['name' => 'Noindex Cat', 'noindex' => true]);
        Page::create(['title' => 'About Us', 'body' => '<p>Hello</p>']);

        $this->get('/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('sitemap.products', 1), false);

        $products = $this->get('/sitemaps/products-1.xml')->assertOk()->getContent();
        $this->assertStringContainsString($visible->url(), $products);
        $this->assertStringContainsString('<image:image>', $products);
        $this->assertStringNotContainsString('draft-kurta', $products);
        $this->assertStringNotContainsString('hidden-kurta', $products);
        $this->assertNotFalse(simplexml_load_string($products), 'Product sitemap must be valid XML');

        $this->get('/sitemaps/categories.xml')->assertOk()->assertDontSee('noindex-cat');
        $this->get('/sitemaps/pages.xml')->assertOk()->assertSee(url('/page/about-us'), false);
    }

    public function test_sitemap_refreshes_after_catalogue_changes(): void
    {
        $this->get('/sitemaps/products-1.xml')->assertDontSee('new-arrival-dress');

        Product::factory()->withOffers()->create(['name' => 'New Arrival Dress']);

        $this->get('/sitemaps/products-1.xml')->assertSee('new-arrival-dress');
    }

    public function test_noindex_product_has_robots_noindex(): void
    {
        $product = Product::factory()->withOffers()->create(['noindex' => true]);

        $this->get($product->url())->assertSee('<meta name="robots" content="noindex,follow">', false);
    }

    public function test_search_results_are_noindex(): void
    {
        Product::factory()->withOffers()->create(['name' => 'Mustard Wrap Dress']);

        $this->get('/search?q=mustard')->assertOk()
            ->assertSee('Mustard Wrap Dress')
            ->assertSee('<meta name="robots" content="noindex,follow">', false);
    }

    public function test_search_handles_hostile_input_safely(): void
    {
        Product::factory()->withOffers()->create(['name' => 'Indigo Kurta']);

        foreach (["' OR 1=1 --", '"+-><()~*@', '%_%', str_repeat('a', 500), '<script>alert(1)</script>', 'in'] as $q) {
            $this->get('/search?q='.urlencode($q))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
        }

        $this->getJson('/api/search-suggest?q='.urlencode("' OR 1=1"))->assertOk()->assertExactJson([]);
        $this->getJson('/api/search-suggest?q=indi')->assertOk()->assertJsonPath('0.name', 'Indigo Kurta');
    }

    public function test_invalid_filter_values_are_ignored(): void
    {
        $category = Category::factory()->create(['name' => 'Kurtas']);
        Product::factory()->withOffers()->create(['category_id' => $category->id]);

        $this->get('/category/kurtas?size[]=HUGE&sort=DROP TABLE&min=-5&max=abc&marketplace[]=ebay')->assertOk();
        $this->get('/category/kurtas?size=M&colour[a]=b')->assertOk();
    }

    public function test_security_headers_are_sent(): void
    {
        $response = $this->get('/')->assertOk();

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);
        $this->assertMatchesRegularExpression("/script-src[^;]*'nonce-[A-Za-z0-9]+'/", $csp);

        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_only_one_h1_per_page(): void
    {
        $product = Product::factory()->withOffers()->create();

        foreach (['/', $product->url(), $product->category->url(), '/search?q=x'] as $url) {
            $this->assertSame(1, substr_count($this->get($url)->getContent(), '<h1'), "Exactly one <h1> expected on {$url}");
        }
    }
}

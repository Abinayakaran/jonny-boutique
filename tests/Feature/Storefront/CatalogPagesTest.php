<?php

namespace Tests\Feature\Storefront;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_with_organization_and_website_schema(): void
    {
        Product::factory()->withOffers()->create(['is_featured' => true, 'name' => 'Sage Linen Kurta']);

        $response = $this->get('/')->assertOk()->assertSee('Sage Linen Kurta');

        $types = array_column($this->jsonLd($response->getContent()), '@type');
        $this->assertContains('Organization', $types);
        $this->assertContains('WebSite', $types);
        $response->assertSee('<link rel="canonical" href="'.url('/').'">', false);
    }

    public function test_category_page_lists_products_from_sub_categories(): void
    {
        $parent = Category::factory()->create(['name' => 'Women']);
        $child = Category::factory()->create(['name' => 'Kurtas', 'parent_id' => $parent->id]);
        Product::factory()->withOffers()->create(['category_id' => $child->id, 'name' => 'Indigo Block Print Kurta']);

        $this->get('/category/women')
            ->assertOk()
            ->assertSee('Indigo Block Print Kurta')
            ->assertSee('<meta name="robots" content="index,follow', false)
            ->assertSee('<link rel="canonical" href="'.url('/category/women').'">', false);
    }

    public function test_filtered_or_sorted_category_pages_are_noindex_with_clean_canonical(): void
    {
        $category = Category::factory()->create(['name' => 'Dresses']);
        Product::factory()->withOffers()->create(['category_id' => $category->id]);

        foreach (['?size[]=M', '?sort=price_asc', '?min=100', '?marketplace[]=amazon'] as $qs) {
            $this->get('/category/dresses'.$qs)
                ->assertOk()
                ->assertSee('<meta name="robots" content="noindex,follow">', false)
                ->assertSee('<link rel="canonical" href="'.url('/category/dresses').'">', false);
        }
    }

    public function test_category_filters_narrow_results(): void
    {
        $category = Category::factory()->create(['name' => 'Tops']);
        $cheap = Product::factory()->withOffers(['amazon' => 400])->create(['category_id' => $category->id, 'name' => 'Budget Cotton Top']);
        $dear = Product::factory()->withOffers(['flipkart' => 2000])->create(['category_id' => $category->id, 'name' => 'Premium Silk Top']);
        $cheap->variants()->create(['sku' => 'C-M', 'size' => 'M']);
        $dear->variants()->create(['sku' => 'D-L', 'size' => 'L']);

        $this->get('/category/tops?max=500')->assertSee('Budget Cotton Top')->assertDontSee('Premium Silk Top');
        $this->get('/category/tops?size[]=L')->assertSee('Premium Silk Top')->assertDontSee('Budget Cotton Top');
        $this->get('/category/tops?marketplace[]=amazon')->assertSee('Budget Cotton Top')->assertDontSee('Premium Silk Top');
    }

    public function test_out_of_range_page_redirects_to_first_page(): void
    {
        $category = Category::factory()->create(['name' => 'Shirts']);
        Product::factory()->withOffers()->create(['category_id' => $category->id]);

        $this->get('/category/shirts?page=99')->assertRedirect('/category/shirts')->assertStatus(301);
    }

    public function test_product_page_shows_price_comparison_and_product_schema(): void
    {
        $product = Product::factory()->withOffers(['amazon' => 899, 'flipkart' => 849, 'meesho' => 799])
            ->create(['name' => 'Classic Cotton Kurta']);

        $response = $this->get('/product/classic-cotton-kurta')
            ->assertOk()
            ->assertSee('Buy on Amazon')->assertSee('Buy on Flipkart')->assertSee('Buy on Meesho')
            ->assertSee('Best price')
            ->assertSee(route('go', ['listing' => $product->listings()->where('marketplace', 'meesho')->value('id'), 'src' => 'product']), false)
            ->assertSee('<meta property="og:type" content="product">', false);

        $schema = collect($this->jsonLd($response->getContent()))->firstWhere('@type', 'Product');
        $this->assertSame('Classic Cotton Kurta', $schema['name']);
        $this->assertSame('AggregateOffer', $schema['offers']['@type']);
        $this->assertSame('799.00', $schema['offers']['lowPrice']);
        $this->assertSame('899.00', $schema['offers']['highPrice']);
        $this->assertSame(3, $schema['offers']['offerCount']);
        $this->assertSame('INR', $schema['offers']['priceCurrency']);

        $crumbs = collect($this->jsonLd($response->getContent()))->firstWhere('@type', 'BreadcrumbList');
        $this->assertSame('Classic Cotton Kurta', end($crumbs['itemListElement'])['name']);
    }

    public function test_marketplace_urls_are_never_exposed_directly_on_the_page(): void
    {
        $product = Product::factory()->withOffers(['amazon' => 999])->create();

        $this->get($product->url())->assertOk()->assertDontSee('amazon.in/dp/', false);
    }

    public function test_unpublished_products_are_not_reachable(): void
    {
        $draft = Product::factory()->draft()->create(['name' => 'Secret Draft Dress']);
        $future = Product::factory()->create(['name' => 'Future Dress', 'published_at' => now()->addWeek()]);
        $archived = Product::factory()->create(['name' => 'Old Dress', 'status' => Product::STATUS_ARCHIVED]);
        $deleted = Product::factory()->create(['name' => 'Deleted Dress']);
        $deleted->delete();

        foreach ([$draft, $future, $archived, $deleted] as $product) {
            $this->get('/product/'.$product->slug)->assertNotFound();
        }

        $this->get('/')->assertDontSee('Secret Draft Dress')->assertDontSee('Future Dress');
    }

    public function test_renamed_product_slug_redirects_permanently(): void
    {
        $product = Product::factory()->withOffers()->create(['name' => 'Midi Dress']);
        $product->update(['slug' => 'tiered-midi-dress']);

        $this->get('/product/midi-dress')->assertStatus(301)->assertRedirect('/product/tiered-midi-dress');
        $this->get('/product/tiered-midi-dress')->assertOk();
    }

    public function test_renamed_category_slug_redirects_permanently_and_keeps_query(): void
    {
        $category = Category::factory()->create(['name' => 'Kurta Sets']);
        $category->update(['slug' => 'festive-kurta-sets']);

        $this->get('/category/kurta-sets?page=2')->assertStatus(301)->assertRedirect('/category/festive-kurta-sets?page=2');
    }

    public function test_slugs_stay_unique(): void
    {
        $a = Product::factory()->create(['name' => 'Linen Shirt']);
        $b = Product::factory()->create(['name' => 'Linen Shirt']);

        $this->assertSame('linen-shirt', $a->slug);
        $this->assertSame('linen-shirt-2', $b->slug);
    }

    public function test_product_description_html_is_sanitised(): void
    {
        $product = Product::factory()->create([
            'description' => '<p onclick="steal()">Soft cotton<script>alert(1)</script></p><a href="javascript:alert(1)">x</a><img src=x onerror=alert(1)>',
        ]);

        $this->assertStringNotContainsString('<script', $product->description);
        $this->assertStringNotContainsString('onclick', $product->description);
        $this->assertStringNotContainsString('javascript:', $product->description);
        $this->assertStringNotContainsString('onerror', $product->description);
        $this->assertStringContainsString('Soft cotton', $product->description);
    }

    public function test_unknown_pages_return_branded_404(): void
    {
        $this->get('/category/does-not-exist')->assertNotFound()->assertSee('We couldn', false)
            ->assertSee('<meta name="robots" content="noindex,follow">', false);
    }
}

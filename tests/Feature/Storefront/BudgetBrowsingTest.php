<?php

namespace Tests\Feature\Storefront;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetBrowsingTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_offers_budget_tiers_that_list_matching_styles(): void
    {
        $cheap = Product::factory()->withOffers()->create(['name' => 'Budget Cotton Top']);
        $cheap->forceFill(['min_price' => 499])->save();
        $dear = Product::factory()->withOffers()->create(['name' => 'Bridal Silk Set']);
        $dear->forceFill(['min_price' => 4999])->save();

        $this->get('/')->assertOk()
            ->assertSee('Shop by budget')
            ->assertSee(route('search', ['max' => 599]), false);

        $this->get(route('search', ['max' => 599]))->assertOk()
            ->assertSee('Styles under')
            ->assertSee('Budget Cotton Top')
            ->assertDontSee('Bridal Silk Set')
            ->assertSee('noindex', false);
    }

    public function test_an_empty_search_still_lists_nothing(): void
    {
        Product::factory()->withOffers()->create(['name' => 'Budget Cotton Top']);

        $this->get(route('search'))->assertOk()->assertDontSee('Budget Cotton Top');
    }

    public function test_the_new_arrivals_link_lists_every_style_newest_first(): void
    {
        Product::factory()->withOffers()->create(['name' => 'Older Linen Kurta', 'published_at' => now()->subDays(9)]);
        Product::factory()->withOffers()->create(['name' => 'Fresh Rose Dress', 'published_at' => now()->subDay()]);

        $this->get('/')->assertSee(route('search', ['sort' => 'newest']), false);
        $this->get(route('search', ['sort' => 'newest']))->assertOk()
            ->assertSee('<title>New arrivals', false)
            ->assertSeeInOrder(['Fresh Rose Dress', 'Older Linen Kurta']);
    }

    public function test_hero_shows_a_live_price_comparison_with_the_lowest_store_first(): void
    {
        $product = Product::factory()->withOffers()->create(['is_featured' => true]);
        $product->images()->create(['path' => 'products/x/kurta', 'alt' => 'Kurta', 'width' => 1200, 'height' => 1500, 'widths' => [400, 800, 1200]]);
        $lowest = $product->offers()->where('price', '>', 0)->orderBy('price')->first();

        $this->get('/')->assertOk()
            ->assertSee('Live price check')
            ->assertSeeInOrder(['Live price check', $lowest->marketplace->label(), 'Lowest']);
    }
}

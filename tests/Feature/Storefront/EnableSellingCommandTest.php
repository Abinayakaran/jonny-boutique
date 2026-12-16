<?php

namespace Tests\Feature\Storefront;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnableSellingCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sells_every_product_with_sample_stock_without_lowering_real_stock(): void
    {
        // Has its own price and a size with real stock, plus a size with none.
        $priced = Product::factory()->create(['price' => 799, 'sell_online' => false]);
        $priced->variants()->create(['sku' => 'A-M', 'size' => 'M'])->forceFill(['stock' => 25])->save();
        $priced->variants()->create(['sku' => 'A-L', 'size' => 'L']);

        // Marketplace-only: no website price and no sizes yet.
        $marketplace = Product::factory()->create(['price' => null, 'sell_online' => false]);
        $marketplace->listings()->create(['marketplace' => 'amazon', 'url' => 'https://www.amazon.in/dp/B000TEST01', 'price' => 649, 'in_stock' => true, 'is_active' => true]);

        $this->artisan('shop:enable-selling', ['--stock' => 7, '--force' => true])->assertSuccessful();

        $priced->refresh();
        $this->assertTrue($priced->isSoldOnline());
        $this->assertSame(25, $priced->variants()->where('size', 'M')->value('stock'));
        $this->assertSame(7, $priced->variants()->where('size', 'L')->value('stock'));

        $marketplace->refresh();
        $this->assertTrue($marketplace->isSoldOnline());
        $this->assertSame('649.00', (string) $marketplace->price);
        $this->assertSame(['S', 'M', 'L', 'XL'], $marketplace->variants()->orderBy('sort_order')->pluck('size')->all());
        $this->assertSame(28, (int) $marketplace->variants()->sum('stock'));

        $this->get($marketplace->url())->assertOk()->assertSee('Buy now');
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\Shop\Inventory;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Support\Facades\Cache;

/**
 * Test-site helper: switch on "Sell on this website" for every product and give each size sample stock,
 * so Add to cart / Buy now can be tried. Real stock is never lowered: only sizes at 0 get the sample count.
 */
class EnableSelling extends Command
{
    use ConfirmableTrait;

    protected $signature = 'shop:enable-selling
        {--stock=10 : Sample stock for each size that has none}
        {--sizes=S,M,L,XL : Sizes to add to a product that has no sizes yet}
        {--force : Run without asking in production}';

    protected $description = 'Sell every product on this website, with sample stock (for the test site)';

    public function handle(Inventory $inventory): int
    {
        if (! $this->confirmToProceed('This switches on selling for ALL products and adds sample stock.')) {
            return self::FAILURE;
        }

        $stock = max(1, (int) $this->option('stock'));
        $sizes = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('sizes')))));
        $enabled = $skipped = 0;

        Product::query()->with(['variants', 'listings'])->orderBy('id')->each(function (Product $product) use ($inventory, $stock, $sizes, &$enabled, &$skipped) {
            // A website price is needed to sell. Without one, use the lowest marketplace price.
            $price = (float) $product->price > 0
                ? (float) $product->price
                : (float) $product->listings->where('is_active', true)->where('price', '>', 0)->min('price');
            if ($price <= 0) {
                $this->warn("Skipped {$product->name}: no price and no marketplace price.");
                $skipped++;

                return;
            }

            if ($product->variants->isEmpty()) {
                foreach ($sizes as $i => $size) {
                    $product->variants()->create([
                        'sku' => ($product->sku ?: 'SJ'.$product->id).'-'.$size,
                        'size' => $size,
                        'sort_order' => $i,
                    ]);
                }
                $product->load('variants');
            }

            foreach ($product->variants->where('is_active', true) as $variant) {
                if ($variant->stock <= 0) {
                    $inventory->set($variant, $stock, 'set', 'Sample stock for testing');
                }
            }

            $product->forceFill(['price' => $price, 'sell_online' => true])->save();
            $product->refreshPriceSummary();
            $enabled++;
        });

        Cache::flush();
        $this->info("Selling switched on for {$enabled} products".($skipped ? ", {$skipped} skipped" : '').'.');

        return self::SUCCESS;
    }
}

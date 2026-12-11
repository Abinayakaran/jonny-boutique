<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\MarketplaceListing;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => ucwords($this->faker->unique()->words(3, true)),
            'sku' => 'T-'.$this->faker->unique()->numerify('######'),
            'short_description' => $this->faker->sentence(),
            'description' => '<p>'.$this->faker->paragraph().'</p>',
            'gender' => 'women',
            'colour' => 'Sage Green',
            'colour_hex' => '#5b7f6c',
            'fabric' => 'Cotton',
            'mrp' => 1499,
            'status' => Product::STATUS_ACTIVE,
            'published_at' => now()->subDay(),
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => Product::STATUS_DRAFT]);
    }

    /** Adds active product-level listings: ['amazon' => 899, 'flipkart' => 849, ...] */
    public function withOffers(array $prices = ['amazon' => 899, 'flipkart' => 849, 'meesho' => 799]): static
    {
        return $this->afterCreating(function (Product $product) use ($prices) {
            $urls = [
                'amazon' => 'https://www.amazon.in/dp/B0TEST'.$product->id,
                'flipkart' => 'https://www.flipkart.com/p/itm'.$product->id,
                'meesho' => 'https://www.meesho.com/p/'.$product->id,
            ];

            foreach ($prices as $marketplace => $price) {
                MarketplaceListing::create([
                    'product_id' => $product->id,
                    'marketplace' => $marketplace,
                    'url' => $urls[$marketplace],
                    'price' => $price,
                    'mrp' => 1499,
                    'in_stock' => true,
                    'is_verified' => true,
                    'last_checked_at' => now(),
                ]);
            }

            $product->refresh();
        });
    }
}

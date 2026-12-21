<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Support\Facades\Cache;

/**
 * Test-site helper: give every product without reviews a few sample reviews, so the reviews section,
 * star ratings and rating filter can be tried. They are labelled "Sample review" on the site (never
 * "Verified buyer"), left out of Google's star ratings, and removed together with --remove.
 */
class SampleReviews extends Command
{
    use ConfirmableTrait;

    protected $signature = 'reviews:samples
        {--remove : Delete every sample review instead}
        {--force : Run without asking in production}';

    protected $description = 'Add (or --remove) labelled sample reviews on every product (for the test site)';

    private const NAMES = ['Priya K.', 'Asha R.', 'Meena S.', 'Divya N.', 'Kavitha M.', 'Lakshmi P.', 'Nandhini V.', 'Sowmya G.', 'Revathi B.', 'Anitha J.'];

    /** [stars, headline, text] */
    private const SAMPLES = [
        [5, 'Lovely fabric, true to size', 'Soft, breathable fabric and the fit is exactly as the size chart says. Very happy with it.'],
        [5, 'Got so many compliments', 'Wore it to a family function and everyone asked where I bought it. The colour is beautiful.'],
        [4, 'Beautiful colour', 'Colour is just like the photos. Sleeves are slightly long for me but otherwise great.'],
        [4, 'Good quality for the price', 'Stitching is neat and the material feels good. Delivery was quick too.'],
        [5, 'Perfect for daily wear', 'Comfortable all day and easy to wash. Planning to buy another colour.'],
        [3, 'Okay, runs a little big', 'Nice design, but it is slightly loose. I would suggest taking one size smaller.'],
        [4, 'Nice and comfortable', 'Light fabric, good for the heat. The size chart helped me pick the right size.'],
    ];

    public function handle(): int
    {
        if ($this->option('remove')) {
            if (! $this->confirmToProceed('This deletes ALL sample reviews.')) {
                return self::FAILURE;
            }
            $n = 0;
            // One by one, so each product's rating is recalculated.
            ProductReview::where('is_sample', true)->orderBy('id')->each(function (ProductReview $r) use (&$n) {
                $r->delete();
                $n++;
            });
            Cache::flush();
            $this->info("Deleted {$n} sample reviews.");

            return self::SUCCESS;
        }

        if (! $this->confirmToProceed('This adds sample reviews to every product without reviews.')) {
            return self::FAILURE;
        }

        $added = $products = 0;
        Product::query()->whereDoesntHave('reviews')->with('variants:id,product_id,size')->orderBy('id')
            ->each(function (Product $product) use (&$added, &$products) {
                $count = 2 + $product->id % 3;   // 2–4 reviews, the same each run
                $sizes = $product->variants->pluck('size')->values();
                for ($i = 0; $i < $count; $i++) {
                    [$stars, $title, $body] = self::SAMPLES[($product->id + $i * 3) % count(self::SAMPLES)];
                    (new ProductReview)->forceFill([
                        'product_id' => $product->id,
                        'rating' => $stars,
                        'title' => $title,
                        'body' => $body,
                        'author_name' => self::NAMES[($product->id + $i) % count(self::NAMES)],
                        'size' => $sizes->isNotEmpty() ? $sizes[($product->id + $i) % $sizes->count()] : null,
                        'is_sample' => true,
                        'created_at' => now()->subDays(3 + ($product->id * 7 + $i * 11) % 40),
                    ])->save();
                    $added++;
                }
                $products++;
            });

        Cache::flush();
        $this->info("Added {$added} sample reviews to {$products} products.");

        return self::SUCCESS;
    }
}

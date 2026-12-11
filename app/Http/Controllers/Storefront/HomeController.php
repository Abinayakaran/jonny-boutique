<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Setting;
use App\Support\Seo\SeoData;
use App\Support\Seo\StructuredData;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $data = Cache::remember('home.sections', now()->addMinutes(10), function () {
            $cards = Product::query()->visible()->forCard();

            $categories = Category::active()->whereNull('parent_id')
                ->with(['media', 'children' => fn ($q) => $q->active()->with('media')])
                ->orderBy('sort_order')->get();

            return [
                'banners' => Banner::live()->with('media')->get(),
                'categories' => $categories,
                'tileImages' => $this->tileImages($categories),
                'tileCounts' => $this->tileCounts($categories),
                // "Shop by budget": per price cap, how many styles fit, the cheapest price, the best saving
                // and three popular pieces to show on the offer card (empty tiers are hidden).
                'budgets' => collect([599, 999, 1499])
                    ->mapWithKeys(function (int $max) use ($cards) {
                        $inBudget = Product::visible()->whereNotNull('min_price')->where('min_price', '<=', $max);

                        return [$max => [
                            'count' => (clone $inBudget)->count(),
                            'from' => (clone $inBudget)->min('min_price'),
                            'save' => (int) round((float) (clone $inBudget)->whereNotNull('mrp')->whereColumn('min_price', '<', 'mrp')->max(DB::raw('(mrp - min_price) / mrp * 100'))),
                            'picks' => (clone $cards)->whereNotNull('min_price')->where('min_price', '<=', $max)->orderByDesc('clicks_count')->orderByDesc('views_count')->take(3)->get(),
                        ]];
                    })
                    ->filter(fn ($b) => $b['count'] > 0)
                    ->all(),
                'featured' => (clone $cards)->where('is_featured', true)->latest('published_at')->take(12)->get(),
                'newArrivals' => (clone $cards)->latest('published_at')->take(12)->get(),
                'popular' => (clone $cards)->orderByDesc('clicks_count')->orderByDesc('views_count')->take(12)->get(),
                'deals' => (clone $cards)->whereNotNull('mrp')->whereColumn('min_price', '<', 'mrp')
                    ->orderByRaw('(mrp - min_price) / mrp DESC')->take(12)->get(),
            ];
        });

        $seo = SeoData::make(Setting::get('home_meta_title'), Setting::get('default_meta_description'))->canonical(url('/'))->schema(StructuredData::organization(), StructuredData::website());

        return view('storefront.home', $data + ['seo' => $seo]);
    }

    /**
     * Number of visible products per category tile (including sub-categories).
     *
     * @return array<int, int>
     */
    private function tileCounts(Collection $categories): array
    {
        $counts = [];
        foreach ($categories->concat($categories->flatMap->children) as $category) {
            $counts[$category->id] = Product::visible()->whereIn('category_id', $category->descendantIds())->count();
        }

        return $counts;
    }

    /**
     * One representative product photo per category tile (most popular visible product).
     *
     * @return array<int, ProductImage|\App\Models\Media>
     */
    private function tileImages(Collection $categories): array
    {
        $images = [];

        foreach ($categories as $category) {
            $tiles = $category->children->isNotEmpty() ? $category->children->take(4) : collect([$category]);

            foreach ($tiles as $tile) {
                // A photo uploaded on the category wins; otherwise its most popular product's photo.
                if ($tile->media) {
                    $images[$tile->id] = $tile->media;

                    continue;
                }
                $product = Product::visible()
                    ->whereIn('category_id', $tile->descendantIds())
                    ->whereHas('images')
                    ->with('primaryImage')
                    ->orderByDesc('is_featured')->orderByDesc('clicks_count')
                    ->first(['id']);

                if ($product?->primaryImage) {
                    $images[$tile->id] = $product->primaryImage;
                }
            }
        }

        return $images;
    }
}

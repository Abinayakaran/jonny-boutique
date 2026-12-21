<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Analytics\AnalyticsRecorder;
use App\Support\Seo\SeoData;
use App\Support\Seo\StructuredData;
use App\Support\Visitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(Request $request, string $slug, AnalyticsRecorder $analytics): View|RedirectResponse
    {
        $product = Product::visible()->where('slug', $slug)->first();

        if (! $product) {
            $moved = Product::findByOldSlug($slug);
            abort_unless($moved?->isVisible(), 404);

            return redirect()->to($moved->url(), 301);
        }

        $product->load([
            'category.sizeChartMedia',
            'category.parent.sizeChartMedia',
            'sizeChartMedia',
            'images',
            'variants' => fn ($q) => $q->where('is_active', true),
            'offers',
            'listings' => fn ($q) => $q->whereNotNull('product_variant_id')->where('is_active', true)->with('variant:id,size'),
            'sizeChart.rows',
        ]);

        $analytics->recordView($product, new Visitor($request));

        $related = Product::visible()->forCard()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->orderByDesc('in_stock')->orderByDesc('clicks_count')->latest('published_at')
            ->take(12)->get();

        $crumbs = StructuredData::categoryCrumbs($product->category);
        $crumbs[] = ['name' => $product->name, 'url' => $product->url()];

        $image = $product->images->first();
        $seo = SeoData::make($product->seoTitle(), $product->seoDescription())
            ->canonical($product->url())
            ->type('product')
            ->image($image?->largestUrl(), $image?->alt)
            ->schema(StructuredData::product($product), StructuredData::breadcrumbs($crumbs));

        if ($product->noindex) {
            $seo->noindex();
        }

        return view('storefront.product', [
            'product' => $product,
            'offers' => $product->sortedOffers(),
            'sizeLinks' => $this->sizeLinks($product),
            'channelSizes' => $this->channelSizes($product),
            'fitChart' => $product->sizeChart?->isLive()
                ? $product->sizeChart->toEnginePayload($product->variants->pluck('size')->all())
                : null,
            'sizeChartImage' => $product->sizeChartImage(),
            'colours' => $product->colourSiblings(),
            'sizeGuide' => \App\Models\Page::where('slug', 'size-guide')->where('is_published', true)->first(['slug', 'title']),
            'related' => $related,
            'reviews' => $this->reviews($request, $product),
            'crumbs' => $crumbs,
            'seo' => $seo,
        ]);
    }

    /**
     * Reviews section: summary, the visible reviews (newest first, 8 per page), and what the
     * signed-in shopper may do (write, edit their own, or nothing because they haven't bought it).
     *
     * @return array<string,mixed>
     */
    private function reviews(Request $request, Product $product): array
    {
        $visible = $product->reviews()->visible();
        $breakdown = (clone $visible)->selectRaw('rating, COUNT(*) as n')->groupBy('rating')->pluck('n', 'rating');
        $total = (int) $breakdown->sum();

        /** @var \App\Models\Customer|null $customer */
        $customer = $request->user('customer');
        $mine = $customer ? $product->reviews()->where('customer_id', $customer->id)->first() : null;

        return [
            'total' => $total,
            'average' => $total ? round($breakdown->map(fn ($n, $stars) => $n * $stars)->sum() / $total, 1) : null,
            'breakdown' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($s) => [$s => (int) ($breakdown[$s] ?? 0)]),
            'list' => (clone $visible)->latest()->latest('id')
                ->paginate(8, ['id', 'rating', 'title', 'body', 'author_name', 'size', 'is_sample', 'created_at'], 'reviews_page')
                ->withQueryString()->fragment('reviews'),
            'mine' => $mine,
            'canWrite' => $customer && ($mine || $customer->purchaseOf($product)),
        ];
    }

    /**
     * Size-specific marketplace links: size => [marketplace => trackedUrl].
     * Only verified size-level listings are used; otherwise the product-level link is used
     * and the customer is told which size to choose on the marketplace.
     *
     * @return array<string,array<string,string>>
     */
    private function sizeLinks(Product $product): array
    {
        return $product->listings
            ->filter(fn ($l) => $l->is_verified && $l->in_stock && $l->variant)
            ->groupBy(fn ($l) => $l->variant->size)
            ->map(fn ($group) => $group->mapWithKeys(fn ($l) => [$l->marketplace->value => $l->trackedUrl('product')])->all())
            ->all();
    }

    /**
     * The marketplace's own size label where it differs from ours (e.g. "Medium" on Amazon for M),
     * so shoppers know exactly what to pick on the destination page.
     *
     * @return array<string,array<string,string>>
     */
    private function channelSizes(Product $product): array
    {
        return $product->listings
            ->filter(fn ($l) => $l->variant && $l->channel_size && $l->channel_size !== $l->variant->size)
            ->groupBy(fn ($l) => $l->variant->size)
            ->map(fn ($group) => $group->mapWithKeys(fn ($l) => [$l->marketplace->value => $l->channel_size])->all())
            ->all();
    }
}

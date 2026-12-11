<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Catalog\ProductQuery;
use App\Support\Seo\SeoData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $query = ProductQuery::fromRequest($request);
        $term = $query->filters['q'];
        // A term, a filter (e.g. "under ₹999") or a sort (e.g. the header's "New arrivals") lists products; an empty search lists none.
        $browsing = $term || $query->hasFilters() || $query->isSorted();
        $products = $browsing ? $query->paginate() : Product::query()->whereRaw('1 = 0')->paginate(ProductQuery::PER_PAGE);

        // Internal search results are never indexed (Google guidelines: avoid indexing search pages).
        $seo = SeoData::make($term ? "Results for “{$term}”" : ($browsing ? ($query->filters['sort'] === 'newest' && ! $query->hasFilters() ? 'New arrivals' : 'Shop the collection') : 'Search'))
            ->canonical(route('search'))
            ->noindex();

        return view('storefront.search', [
            'products' => $products,
            'query' => $query,
            'term' => $term,
            'browsing' => $browsing,
            'facets' => $query->facets(),
            'seo' => $seo,
        ]);
    }

    /** Lightweight type-ahead suggestions for the header search box. */
    public function suggest(Request $request): JsonResponse
    {
        $term = mb_substr(trim((string) $request->query('q', '')), 0, 60);

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $items = Product::visible()
            ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('colour', 'like', $like))
            ->orderByDesc('clicks_count')
            ->take(8)
            ->get(['name', 'slug', 'min_price'])
            ->map(fn ($p) => [
                'name' => $p->name,
                'url' => $p->url(),
                'price' => $p->min_price ? '₹'.number_format((float) $p->min_price) : null,
            ]);

        return response()->json($items)->header('Cache-Control', 'public, max-age=300');
    }
}

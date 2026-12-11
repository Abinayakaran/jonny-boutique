<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\Catalog\ProductQuery;
use App\Support\Seo\SeoData;
use App\Support\Seo\StructuredData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function show(Request $request, string $slug): View|RedirectResponse
    {
        $category = Category::active()->where('slug', $slug)->first();

        if (! $category) {
            $moved = Category::findByOldSlug($slug);
            abort_unless($moved?->is_active, 404);

            return redirect()->to($moved->url().$this->queryString($request), 301);
        }

        $category->load(['parent', 'children' => fn ($q) => $q->active()]);

        $query = ProductQuery::fromRequest($request);
        $ids = $category->descendantIds();
        $products = $query->paginate($ids);

        // Out-of-range page numbers are thin/duplicate content: send them back to page 1.
        if ($products->currentPage() > 1 && $products->isEmpty()) {
            return redirect()->to($category->url(), 301);
        }

        $page = $products->currentPage();
        $canonical = $category->url().($page > 1 ? '?page='.$page : '');
        $title = $category->seoTitle().($page > 1 ? " – Page {$page}" : '');

        $seo = SeoData::make($title, $category->seoDescription())
            ->canonical($canonical)
            ->pagination($products->previousPageUrl(), $products->nextPageUrl())
            ->schema(
                StructuredData::breadcrumbs(StructuredData::categoryCrumbs($category)),
                StructuredData::itemList($products->getCollection(), ($page - 1) * $products->perPage()),
            );

        if ($category->noindex || $query->hasFilters() || $query->isSorted()) {
            $seo->noindex();
        }

        return view('storefront.category', [
            'category' => $category,
            'products' => $products,
            'query' => $query,
            'facets' => $query->facets($ids),
            'crumbs' => StructuredData::categoryCrumbs($category),
            'seo' => $seo,
        ]);
    }

    private function queryString(Request $request): string
    {
        $qs = $request->getQueryString();

        return $qs ? '?'.$qs : '';
    }
}

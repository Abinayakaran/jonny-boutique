<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * XML sitemaps (index + per-type), with image entries for products.
 * Cached for an hour; the cache is cleared whenever catalogue content changes (see SitemapCache).
 */
class SitemapController extends Controller
{
    public const CACHE_PREFIX = 'sitemap:';
    private const PER_FILE = 5000;

    public function index(): Response
    {
        $xml = Cache::remember(self::CACHE_PREFIX.'index', now()->addHour(), function () {
            $productPages = max(1, (int) ceil(Product::visible()->where('noindex', false)->count() / self::PER_FILE));
            $lastProduct = Product::visible()->max('updated_at');

            $entries = [
                ['loc' => route('sitemap.pages'), 'lastmod' => Page::max('updated_at')],
                ['loc' => route('sitemap.categories'), 'lastmod' => Category::max('updated_at')],
            ];

            for ($i = 1; $i <= $productPages; $i++) {
                $entries[] = ['loc' => route('sitemap.products', ['page' => $i]), 'lastmod' => $lastProduct];
            }

            return view('sitemaps.index', ['entries' => $entries])->render();
        });

        return $this->xml($xml);
    }

    public function pages(): Response
    {
        $xml = Cache::remember(self::CACHE_PREFIX.'pages', now()->addHour(), function () {
            $urls = collect([['loc' => url('/'), 'lastmod' => Product::visible()->max('updated_at'), 'images' => []]])
                ->concat(Page::where('is_published', true)->where('noindex', false)->get()
                    ->map(fn ($p) => ['loc' => $p->url(), 'lastmod' => $p->updated_at, 'images' => []]));

            return view('sitemaps.urlset', ['urls' => $urls])->render();
        });

        return $this->xml($xml);
    }

    public function categories(): Response
    {
        $xml = Cache::remember(self::CACHE_PREFIX.'categories', now()->addHour(), function () {
            $urls = Category::active()->where('noindex', false)->orderBy('sort_order')->get()
                ->map(fn ($c) => ['loc' => $c->url(), 'lastmod' => $c->updated_at, 'images' => []]);

            return view('sitemaps.urlset', ['urls' => $urls])->render();
        });

        return $this->xml($xml);
    }

    public function products(int $page = 1): Response
    {
        $xml = Cache::remember(self::CACHE_PREFIX."products:{$page}", now()->addHour(), function () use ($page) {
            $products = Product::visible()->where('noindex', false)
                ->with('images')
                ->orderBy('id')
                ->skip(($page - 1) * self::PER_FILE)->take(self::PER_FILE)
                ->get(['id', 'slug', 'name', 'updated_at']);

            abort_if($products->isEmpty() && $page > 1, 404);

            $urls = $products->map(fn ($p) => [
                'loc' => $p->url(),
                'lastmod' => $p->updated_at,
                'images' => $p->images->map(fn ($i) => ['loc' => $i->largestUrl(), 'title' => $i->alt])->all(),
            ]);

            return view('sitemaps.urlset', ['urls' => $urls])->render();
        });

        return $this->xml($xml);
    }

    private function xml(string $xml): Response
    {
        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}

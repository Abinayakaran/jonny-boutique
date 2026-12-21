<?php

namespace App\Support\Seo;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Collection;

/**
 * schema.org JSON-LD builders (Google rich results: Product snippets, Breadcrumbs, Sitelinks search box, ItemList).
 *
 * Products are sold on marketplaces, so offers are expressed as an AggregateOffer
 * (price range across sellers) — the pattern Google documents for product snippets
 * on pages that list offers from multiple sellers.
 */
final class StructuredData
{
    public static function organization(): array
    {
        $s = Setting::allValues();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => url('/').'#organization',
            'name' => $s['site_name'],
            'url' => url('/'),
            'logo' => asset('images/logo-512.png'),
            'email' => $s['contact_email'] ?: null,
            'telephone' => $s['contact_phone'] ?: null,
            'sameAs' => array_values(array_filter([$s['social_instagram'], $s['social_facebook'], $s['social_youtube']])) ?: null,
        ]);
    }

    public static function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => url('/').'#website',
            'name' => Setting::get('site_name'),
            'url' => url('/'),
            'publisher' => ['@id' => url('/').'#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('search').'?q={search_term_string}'],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /** @param  array<int,array{name:string,url:string}>  $crumbs */
    public static function breadcrumbs(array $crumbs): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $c['name'],
                'item' => $c['url'],
            ])->all(),
        ];
    }

    public static function product(Product $product): array
    {
        $offers = $product->offers;
        $inStock = $offers->where('in_stock', true);
        $pool = $inStock->isNotEmpty() ? $inStock : $offers;

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            '@id' => $product->url().'#product',
            'name' => $product->name,
            'description' => strip_tags((string) ($product->short_description ?: $product->description)),
            'sku' => $product->sku,
            'url' => $product->url(),
            'image' => $product->images->map->largestUrl()->values()->all(),
            'brand' => ['@type' => 'Brand', 'name' => Setting::get('site_name')],
            'category' => $product->category?->name,
            'color' => $product->colour,
            'material' => $product->fabric,
            'audience' => in_array($product->gender, ['women', 'men'], true)
                ? ['@type' => 'PeopleAudience', 'suggestedGender' => $product->gender === 'women' ? 'female' : 'male']
                : null,
            'size' => $product->variants->pluck('size')->all() ?: null,
        ];

        if ($pool->isNotEmpty()) {
            $data['offers'] = [
                '@type' => 'AggregateOffer',
                'priceCurrency' => 'INR',
                'lowPrice' => number_format((float) $pool->min('price'), 2, '.', ''),
                'highPrice' => number_format((float) $pool->max('price'), 2, '.', ''),
                'offerCount' => $offers->count(),
                'availability' => $inStock->isNotEmpty() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'offers' => $offers->map(fn ($o) => [
                    '@type' => 'Offer',
                    'price' => number_format((float) $o->price, 2, '.', ''),
                    'priceCurrency' => 'INR',
                    'availability' => $o->in_stock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                    'itemCondition' => 'https://schema.org/NewCondition',
                    'seller' => ['@type' => 'Organization', 'name' => $o->marketplace->label()],
                ])->values()->all(),
            ];
        }

        // Star rating in search results: only from this website's own verified-buyer reviews.
        $reviews = $product->reviews()->visible()->latest()->take(5)->get(['rating', 'title', 'body', 'author_name', 'created_at']);
        if ($reviews->isNotEmpty() && $product->rating && $product->rating_count) {
            $data['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => number_format((float) $product->rating, 1, '.', ''),
                'reviewCount' => (int) $product->rating_count,
                'bestRating' => 5,
                'worstRating' => 1,
            ];
            $data['review'] = $reviews->map(fn ($r) => array_filter([
                '@type' => 'Review',
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $r->rating, 'bestRating' => 5, 'worstRating' => 1],
                'author' => ['@type' => 'Person', 'name' => $r->author_name],
                'name' => $r->title,
                'reviewBody' => $r->body,
                'datePublished' => $r->created_at->toDateString(),
            ]))->values()->all();
        }

        return array_filter($data, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    /** @param  Collection<int,Product>  $products */
    public static function itemList(Collection $products, int $offset = 0): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'itemListElement' => $products->values()->map(fn (Product $p, $i) => [
                '@type' => 'ListItem',
                'position' => $offset + $i + 1,
                'url' => $p->url(),
                'name' => $p->name,
            ])->all(),
        ];
    }

    /** @return array<int,array{name:string,url:string}> */
    public static function categoryCrumbs(?Category $category): array
    {
        $crumbs = [['name' => 'Home', 'url' => url('/')]];

        foreach ($category?->ancestry() ?? [] as $node) {
            $crumbs[] = ['name' => $node->name, 'url' => $node->url()];
        }

        return $crumbs;
    }
}
<?php

namespace App\Support\Seo;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Collection;

/**
 * schema.org JSON-LD builders (Google rich results: Product snippets, Breadcrumbs, Sitelinks search box, ItemList).
 *
 * Products are sold on marketplaces, so offers are expressed as an AggregateOffer
 * (price range across sellers) — the pattern Google documents for product snippets
 * on pages that list offers from multiple sellers.
 */
final class StructuredData
{
    public static function organization(): array
    {
        $s = Setting::allValues();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => url('/').'#organization',
            'name' => $s['site_name'],
            'url' => url('/'),
            'logo' => asset('images/logo-512.png'),
            'email' => $s['contact_email'] ?: null,
            'telephone' => $s['contact_phone'] ?: null,
            'sameAs' => array_values(array_filter([$s['social_instagram'], $s['social_facebook'], $s['social_youtube']])) ?: null,
        ]);
    }

    public static function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => url('/').'#website',
            'name' => Setting::get('site_name'),
            'url' => url('/'),
            'publisher' => ['@id' => url('/').'#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('search').'?q={search_term_string}'],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /** @param  array<int,array{name:string,url:string}>  $crumbs */
    public static function breadcrumbs(array $crumbs): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $c['name'],
                'item' => $c['url'],
            ])->all(),
        ];
    }

    public static function product(Product $product): array
    {
        $offers = $product->offers;
        $inStock = $offers->where('in_stock', true);
        $pool = $inStock->isNotEmpty() ? $inStock : $offers;

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            '@id' => $product->url().'#product',
            'name' => $product->name,
            'description' => strip_tags((string) ($product->short_description ?: $product->description)),
            'sku' => $product->sku,
            'url' => $product->url(),
            'image' => $product->images->map->largestUrl()->values()->all(),
            'brand' => ['@type' => 'Brand', 'name' => Setting::get('site_name')],
            'category' => $product->category?->name,
            'color' => $product->colour,
            'material' => $product->fabric,
            'audience' => in_array($product->gender, ['women', 'men'], true)
                ? ['@type' => 'PeopleAudience', 'suggestedGender' => $product->gender === 'women' ? 'female' : 'male']
                : null,
            'size' => $product->variants->pluck('size')->all() ?: null,
        ];

        if ($pool->isNotEmpty()) {
            $data['offers'] = [
                '@type' => 'AggregateOffer',
                'priceCurrency' => 'INR',
                'lowPrice' => number_format((float) $pool->min('price'), 2, '.', ''),
                'highPrice' => number_format((float) $pool->max('price'), 2, '.', ''),
                'offerCount' => $offers->count(),
                'availability' => $inStock->isNotEmpty() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'offers' => $offers->map(fn ($o) => [
                    '@type' => 'Offer',
                    'price' => number_format((float) $o->price, 2, '.', ''),
                    'priceCurrency' => 'INR',
                    'availability' => $o->in_stock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                    'itemCondition' => 'https://schema.org/NewCondition',
                    'seller' => ['@type' => 'Organization', 'name' => $o->marketplace->label()],
                ])->values()->all(),
            ];
        }

        return array_filter($data, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    /** @param  Collection<int,Product>  $products */
    public static function itemList(Collection $products, int $offset = 0): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'itemListElement' => $products->values()->map(fn (Product $p, $i) => [
                '@type' => 'ListItem',
                'position' => $offset + $i + 1,
                'url' => $p->url(),
                'name' => $p->name,
            ])->all(),
        ];
    }

    /** @return array<int,array{name:string,url:string}> */
    public static function categoryCrumbs(?Category $category): array
    {
        $crumbs = [['name' => 'Home', 'url' => url('/')]];

        foreach ($category?->ancestry() ?? [] as $node) {
            $crumbs[] = ['name' => $node->name, 'url' => $node->url()];
        }

        return $crumbs;
    }
}

<?php

namespace App\Services\Catalog;

use App\Enums\Marketplace;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Builds the storefront listing query from validated request filters.
 * Every filter is whitelisted; nothing from the request reaches SQL unbound.
 */
final class ProductQuery
{
    public const SORTS = [
        'relevance' => 'Featured',
        'newest' => 'Newest arrivals',
        'price_asc' => 'Price: Low to High',
        'price_desc' => 'Price: High to Low',
        'popular' => 'Most popular',
    ];

    public const PER_PAGE = 24;

    /** Customer rating filter: minimum average stars => label. */
    public const RATINGS = [4 => '4★ & above', 3 => '3★ & above'];

    /** @var array{size:array<string>,colour:array<string>,marketplace:array<string>,min:?int,max:?int,rating:?int,in_stock:bool,sort:string,q:?string} */
    public array $filters;

    public function __construct(array $filters)
    {
        $this->filters = $filters;
    }

    public static function fromRequest(Request $request): self
    {
        $list = function (string $key, int $max = 20) use ($request): array {
            $value = $request->query($key, []);
            $value = is_array($value) ? $value : explode(',', (string) $value);

            return collect($value)->filter(fn ($v) => is_string($v) && $v !== '')
                ->map(fn ($v) => mb_substr(trim($v), 0, 40))->unique()->take($max)->values()->all();
        };

        $int = function (string $key): ?int {
            $v = request()->query($key);

            return is_numeric($v) && $v >= 0 && $v <= 1_000_000 ? (int) $v : null;
        };

        $sort = (string) $request->query('sort', 'relevance');
        $q = $request->query('q');

        return new self([
            'size' => array_values(array_intersect(array_map('strtoupper', $list('size')), ProductVariant::SIZE_ORDER)),
            'colour' => $list('colour'),
            'marketplace' => array_values(array_intersect($list('marketplace'), array_map(fn ($m) => $m->value, Marketplace::cases()))),
            'min' => $int('min'),
            'max' => $int('max'),
            'rating' => array_key_exists((int) $request->query('rating'), self::RATINGS) ? (int) $request->query('rating') : null,
            'in_stock' => $request->boolean('in_stock'),
            'sort' => array_key_exists($sort, self::SORTS) ? $sort : 'relevance',
            'q' => is_string($q) ? mb_substr(trim($q), 0, 100) : null,
        ]);
    }

    /** True when any filter (other than sort/page) is active — such pages are noindex to avoid duplicate content. */
    public function hasFilters(): bool
    {
        $f = $this->filters;

        return $f['size'] || $f['colour'] || $f['marketplace'] || $f['min'] !== null || $f['max'] !== null || $f['rating'] !== null || $f['in_stock'];
    }

    public function isSorted(): bool
    {
        return $this->filters['sort'] !== 'relevance';
    }

    /** @param  array<int>|null  $categoryIds */
    public function base(?array $categoryIds = null): Builder
    {
        return Product::query()->visible()
            ->when($categoryIds, fn (Builder $q) => $q->whereIn('category_id', $categoryIds));
    }

    /** @param  array<int>|null  $categoryIds */
    public function paginate(?array $categoryIds = null): LengthAwarePaginator
    {
        $f = $this->filters;
        $query = $this->base($categoryIds)->forCard();

        $relevance = $f['q'] ? $this->applySearch($query, $f['q']) : null;

        $query
            ->when($f['size'], fn (Builder $q) => $q->whereHas('variants', fn ($v) => $v->where('is_active', true)->whereIn('size', $f['size'])))
            ->when($f['colour'], fn (Builder $q) => $q->whereIn('colour', $f['colour']))
            ->when($f['marketplace'], fn (Builder $q) => $q->whereHas('offers', fn ($o) => $o->whereIn('marketplace', $f['marketplace'])))
            ->when($f['min'] !== null, fn (Builder $q) => $q->where('min_price', '>=', $f['min']))
            ->when($f['max'] !== null, fn (Builder $q) => $q->where('min_price', '<=', $f['max']))
            ->when($f['rating'] !== null, fn (Builder $q) => $q->where('rating', '>=', $f['rating']))
            ->when($f['in_stock'], fn (Builder $q) => $q->where('in_stock', true));

        match ($f['sort']) {
            'newest' => $query->orderByDesc('published_at'),
            'price_asc' => $query->orderByRaw('min_price IS NULL')->orderBy('min_price'),
            'price_desc' => $query->orderByDesc('min_price'),
            'popular' => $query->orderByDesc('clicks_count')->orderByDesc('views_count'),
            default => $relevance
                ? $query->orderByRaw('MATCH(name, short_description, fabric, colour) AGAINST (? IN BOOLEAN MODE) DESC', [$relevance])
                : $query->orderByDesc('is_featured')->orderByDesc('in_stock')->orderByDesc('published_at'),
        };

        return $query->orderByDesc('id')->paginate(self::PER_PAGE)->withQueryString();
    }

    /** Adds search constraints and returns the boolean-mode expression used for relevance ordering. */
    private function applySearch(Builder $query, string $term): ?string
    {
        // Strip boolean-mode operators so user input can't alter the query's meaning.
        $clean = trim(preg_replace('/[+\-><()~*"@]+/u', ' ', $term));
        if ($clean === '') {
            $query->whereRaw('1 = 0');

            return null;
        }

        // InnoDB ignores tokens shorter than 3 chars, so very short queries rely on LIKE only.
        // Words are OR-ed (no "+") and ranked by relevance, so one unusual word doesn't empty the results.
        $words = array_filter(preg_split('/\s+/u', $clean), fn ($w) => mb_strlen($w) >= 3);
        $boolean = $words ? implode(' ', array_map(fn ($w) => $w.'*', $words)) : null;
        $like = '%'.addcslashes($clean, '%_\\').'%';

        $query->where(function (Builder $q) use ($boolean, $like) {
            $q->when($boolean, fn ($q) => $q->whereFullText(['name', 'short_description', 'fabric', 'colour'], $boolean, ['mode' => 'boolean']))
                ->orWhere('name', 'like', $like)
                ->orWhere('sku', 'like', $like)
                ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like));
        });

        return $boolean;
    }

    /**
     * Facet values available within the given categories (for the filter sidebar).
     *
     * @param  array<int>|null  $categoryIds
     * @return array{sizes:Collection,ratings:array<int,int>,price:array{min:int,max:int}}
     */
    public function facets(?array $categoryIds = null): array
    {
        $ids = $this->base($categoryIds)->pluck('id');

        $sizes = ProductVariant::whereIn('product_id', $ids)->where('is_active', true)
            ->distinct()->pluck('size')
            ->sortBy(fn ($s) => ProductVariant::sortIndex($s))->values();

        // How many products reach each rating step (shown next to the rating filter).
        $rated = Product::whereIn('id', $ids)->whereNotNull('rating')
            ->selectRaw('SUM(rating >= 4) as four, SUM(rating >= 3) as three')->first();

        $range = Product::whereIn('id', $ids)->selectRaw('MIN(min_price) lo, MAX(min_price) hi')->first();

        return [
            'sizes' => $sizes,
            'ratings' => [4 => (int) $rated?->four, 3 => (int) $rated?->three],
            'price' => ['min' => (int) floor((float) $range?->lo), 'max' => (int) ceil((float) $range?->hi)],
        ];
    }
}

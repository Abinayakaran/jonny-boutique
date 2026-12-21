<?php

namespace App\Models;

use App\Enums\Marketplace;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasSlugHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Support\Html;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Product extends Model
{
    use Auditable, HasFactory, HasSlugHistory, SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'category_id', 'name', 'slug', 'sku', 'short_description', 'description', 'gender',
        'fabric', 'care', 'colour', 'colour_hex', 'mrp', 'price', 'sell_online', 'status', 'is_featured', 'published_at',
        'meta_title', 'meta_description', 'focus_keyword', 'noindex',
        'size_chart_media_id', 'colour_group', 'rating', 'rating_count',
    ];

    protected function casts(): array
    {
        return [
            'mrp' => 'decimal:2',
            'price' => 'decimal:2',
            'sell_online' => 'boolean',
            'min_price' => 'decimal:2',
            'max_price' => 'decimal:2',
            'is_featured' => 'boolean',
            'in_stock' => 'boolean',
            'noindex' => 'boolean',
            'published_at' => 'datetime',
            'rating' => 'decimal:1',
            'rating_count' => 'integer',
        ];
    }

    /** Rich text is sanitised on write, so it is always safe to render unescaped. */
    protected function description(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => Html::clean($value));
    }

    public static function slugType(): string
    {
        return 'product';
    }


    // ---- Relations -------------------------------------------------------

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /** Size chart picture uploaded for this product; see sizeChartImage() for the category fallback. */
    public function sizeChartMedia(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Media::class, 'size_chart_media_id');
    }

    /** The product's own size chart picture, else its category's (or the parent category's). */
    public function sizeChartImage(): ?Media
    {
        return $this->sizeChartMedia
            ?? $this->category?->sizeChartMedia
            ?? $this->category?->parent?->sizeChartMedia;
    }

    /**
     * The same style in other colours: visible products sharing this product's colour group, this one included.
     *
     * @return \Illuminate\Support\Collection<int, self>
     */
    public function colourSiblings(): \Illuminate\Support\Collection
    {
        if (blank($this->colour_group)) {
            return collect();
        }

        return self::visible()->where('colour_group', $this->colour_group)
            ->with('primaryImage')
            ->orderBy('colour')->orderBy('id')
            ->get(['id', 'name', 'slug', 'colour', 'colour_hex', 'in_stock']);
    }

    public function sizeChart(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(SizeChart::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(MarketplaceListing::class);
    }

    /** Product-level listings shown in the price comparison box. */
    public function offers(): HasMany
    {
        return $this->hasMany(MarketplaceListing::class)
            ->whereNull('product_variant_id')
            ->where('is_active', true);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    // ---- Scopes ----------------------------------------------------------

    /** Visible on the storefront: active, published, not in the future. */
    public function scopeVisible(Builder $query): void
    {
        $query->where('status', self::STATUS_ACTIVE)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeForCard(Builder $query): void
    {
        $query->select([
            'id', 'category_id', 'name', 'slug', 'mrp', 'min_price', 'max_price', 'in_stock',
            'colour', 'colour_hex', 'fabric', 'is_featured', 'published_at', 'views_count', 'clicks_count',
            'rating', 'rating_count',
        ])->with([
            'primaryImage',
            'offers' => fn ($q) => $q->select(['id', 'product_id', 'marketplace', 'price', 'in_stock']),
        ])->withExists(['sizeChart as has_smart_fit' => fn ($q) => $q->where('is_enabled', true)->where('status', 'verified')]);
    }

    // ---- Domain helpers --------------------------------------------------

    public function isVisible(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && $this->published_at !== null
            && $this->published_at->lte(now())
            && ! $this->trashed();
    }

    /**
     * Recalculate cached price range / availability from active product-level listings,
     * plus our own website price when the product is sold here and has stock.
     */
    public function refreshPriceSummary(): void
    {
        $offers = $this->listings()->whereNull('product_variant_id')->where('is_active', true)->get(['price', 'in_stock'])
            ->map(fn ($o) => ['price' => (float) $o->price, 'in_stock' => (bool) $o->in_stock]);

        if ($this->sell_online && $this->price) {
            $offers->push([
                'price' => (float) $this->price,
                'in_stock' => $this->variants()->where('is_active', true)->where('stock', '>', 0)->exists(),
            ]);
        }

        $available = $offers->where('in_stock', true);
        $pool = $available->isNotEmpty() ? $available : $offers;

        $this->forceFill([
            'min_price' => $pool->min('price'),
            'max_price' => $pool->max('price'),
            'in_stock' => $available->isNotEmpty(),
        ])->saveQuietly();
    }

    /**
     * The star rating comes only from this website's visible customer reviews.
     * A product without reviews keeps whatever rating it already had until its first review arrives.
     */
    public function refreshRating(bool $force = false): void
    {
        $stats = $this->reviews()->visible()->selectRaw('COUNT(*) as n, AVG(rating) as avg')->first();
        $count = (int) $stats?->n;

        if ($count === 0 && ! $force && ! $this->reviews()->exists()) {
            return;
        }

        // A normal save, so the catalogue cache (cards, rating filter) is refreshed too.
        $this->forceFill([
            'rating' => $count ? round((float) $stats->avg, 1) : null,
            'rating_count' => $count,
        ])->save();
    }

    /** Sold on this website (has a price and selling is switched on). Stock is checked per size. */
    public function isSoldOnline(): bool
    {
        return $this->sell_online && $this->price !== null && (float) $this->price > 0;
    }

    /** Cheapest in-stock offer, or null. Expects `offers` to be loaded. */
    public function bestOffer(): ?MarketplaceListing
    {
        return $this->offers->where('in_stock', true)->sortBy('price')->first();
    }

    /**
     * Offers ordered by the fixed marketplace order, so the comparison table is stable.
     *
     * @return Collection<int, MarketplaceListing>
     */
    public function sortedOffers(): Collection
    {
        $order = array_flip(array_map(fn ($m) => $m->value, Marketplace::cases()));

        return $this->offers->sortBy(fn ($o) => $order[$o->marketplace->value] ?? 99)->values();
    }

    public function discountPercent(): ?int
    {
        if (! $this->mrp || ! $this->min_price || $this->min_price >= $this->mrp) {
            return null;
        }

        return (int) floor((($this->mrp - $this->min_price) / $this->mrp) * 100);
    }

    public function url(): string
    {
        return route('product.show', $this->slug);
    }

    public function seoTitle(): string
    {
        if ($this->meta_title) {
            return $this->meta_title;
        }

        $title = $this->name.($this->colour && ! Str::contains(Str::lower($this->name), Str::lower($this->colour)) ? " – {$this->colour}" : '');

        return Str::limit($title, 55, '');
    }

    public function seoDescription(): string
    {
        if ($this->meta_description) {
            return $this->meta_description;
        }

        $price = $this->min_price ? ' from ₹'.number_format((float) $this->min_price) : '';
        $base = $this->short_description ?: strip_tags((string) $this->description);

        return Str::limit(trim("{$base} Compare prices{$price} on Amazon, Flipkart & Meesho."), 160);
    }
}

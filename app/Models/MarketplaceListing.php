<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Enums\Marketplace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class MarketplaceListing extends Model
{
    use Auditable;

    protected $fillable = [
        'product_id', 'product_variant_id', 'marketplace', 'external_id', 'seller_sku', 'channel_size', 'url', 'price', 'mrp',
        'in_stock', 'is_verified', 'is_active', 'last_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'marketplace' => Marketplace::class,
            'price' => 'decimal:2',
            'mrp' => 'decimal:2',
            'in_stock' => 'boolean',
            'is_verified' => 'boolean',
            'is_active' => 'boolean',
            'last_checked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Defence in depth: never persist a URL outside the marketplace's own domains.
        static::saving(function (self $listing) {
            if (! $listing->marketplace->isAllowedUrl($listing->url)) {
                throw new InvalidArgumentException("URL is not an https {$listing->marketplace->label()} address.");
            }
        });

        $refresh = fn (self $listing) => $listing->product?->refreshPriceSummary();
        static::saved($refresh);
        static::deleted($refresh);
    }

    public function auditLabel(): string
    {
        return $this->marketplace->label().' listing for product #'.$this->product_id;
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /** Tracked outbound URL on our own domain. */
    public function trackedUrl(string $source = 'product'): string
    {
        return route('go', ['listing' => $this->id, 'src' => $source]);
    }

    public function discountPercent(): ?int
    {
        if (! $this->mrp || $this->price >= $this->mrp) {
            return null;
        }

        return (int) floor((($this->mrp - $this->price) / $this->mrp) * 100);
    }
}

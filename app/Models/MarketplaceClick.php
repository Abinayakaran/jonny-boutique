<?php

namespace App\Models;

use App\Enums\Marketplace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One outbound redirection to a marketplace. This is NOT a purchase. */
class MarketplaceClick extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'product_id', 'marketplace_listing_id', 'marketplace', 'size', 'price_at_click',
        'visitor_hash', 'source_page', 'device', 'is_bot', 'clicked_at',
    ];

    protected function casts(): array
    {
        return [
            'marketplace' => Marketplace::class,
            'price_at_click' => 'decimal:2',
            'is_bot' => 'boolean',
            'clicked_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeHuman(Builder $query): void
    {
        $query->where('is_bot', false);
    }
}

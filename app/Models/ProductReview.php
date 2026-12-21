<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A shopper's review of a product they bought on this website. */
class ProductReview extends Model
{
    use Auditable;

    protected $fillable = ['rating', 'title', 'body'];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_hidden' => 'boolean',
            'is_sample' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Every change to a review (new, edited, hidden, deleted) updates the product's star rating.
        static::saved(fn (ProductReview $review) => $review->product?->refreshRating());
        static::deleted(fn (ProductReview $review) => $review->product?->refreshRating(force: true));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where('is_hidden', false);
    }

    /** "Priya K." — first name and last initial, so shoppers' full names are never shown. */
    public static function displayName(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($parts === []) {
            return 'Customer';
        }
        $first = mb_substr($parts[0], 0, 30);

        return count($parts) > 1 ? $first.' '.mb_strtoupper(mb_substr(end($parts), 0, 1)).'.' : $first;
    }

    public function auditLabel(): string
    {
        return 'Review by '.$this->author_name.' on '.($this->product?->name ?? 'a product');
    }
}

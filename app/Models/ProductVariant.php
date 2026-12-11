<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    use Auditable;

    public const SIZE_ORDER = ['XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL', '4XL', 'FREE'];

    // `stock` is deliberately not fillable: it changes only through App\Services\Shop\Inventory, which logs every change.
    protected $fillable = ['product_id', 'sku', 'size', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'stock' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Activity-log label (variants have no name column of their own). */
    public function auditLabel(): string
    {
        return 'Size '.$this->size.' · '.$this->sku;
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest('id');
    }

    public function isLowStock(): bool
    {
        return $this->stock > 0 && $this->stock <= (int) config('shop.low_stock');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(MarketplaceListing::class);
    }

    public static function sortIndex(string $size): int
    {
        $i = array_search(strtoupper($size), self::SIZE_ORDER, true);

        return $i === false ? 50 : $i;
    }
}

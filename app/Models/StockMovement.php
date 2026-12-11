<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One change to a size's stock, with who or what caused it. Written only by App\Services\Shop\Inventory. */
class StockMovement extends Model
{
    public const REASONS = [
        'set' => 'Stock count corrected',
        'restock' => 'New stock arrived',
        'order' => 'Sold on the website',
        'release' => 'Unpaid or cancelled order',
        'return' => 'Customer return',
        'damaged' => 'Damaged or lost',
    ];

    protected $fillable = ['product_variant_id', 'product_id', 'change', 'stock_after', 'reason', 'note', 'order_id', 'user_id'];

    protected function casts(): array
    {
        return ['change' => 'integer', 'stock_after' => 'integer'];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? ucfirst($this->reason);
    }
}

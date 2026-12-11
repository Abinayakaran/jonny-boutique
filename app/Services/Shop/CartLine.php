<?php

namespace App\Services\Shop;

use App\Models\Product;
use App\Models\ProductVariant;

/** One size in the bag. $quantity is what can be bought now; $wanted is what the shopper asked for. */
final class CartLine
{
    public function __construct(
        public readonly ProductVariant $variant,
        public readonly Product $product,
        public readonly int $quantity,
        public readonly int $wanted,
    ) {}

    public function unitPrice(): float
    {
        return (float) $this->product->price;
    }

    public function lineTotal(): float
    {
        return round($this->unitPrice() * $this->quantity, 2);
    }

    public function soldOut(): bool
    {
        return $this->quantity === 0;
    }

    /** Fewer are left than the shopper asked for. */
    public function reduced(): bool
    {
        return $this->quantity > 0 && $this->quantity < $this->wanted;
    }

    public function maxQuantity(): int
    {
        return max(1, min($this->variant->stock, (int) config('shop.max_quantity')));
    }
}

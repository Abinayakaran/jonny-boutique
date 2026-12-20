<?php

namespace App\Services\Shop;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;

/**
 * The shopping bag, kept in the visitor's session as [variant id => quantity].
 * Prices and stock are always read fresh from the database; the session holds no prices.
 */
class Cart
{
    private const KEY = 'bag';

    /** Products that ship free when nothing else is in the bag (the Rs 1 payment test product). */
    private const FREE_SHIPPING_SKUS = ['TEST-1RS'];

    /** @return array<int,int> */
    public function items(): array
    {
        return array_filter((array) session(self::KEY, []), fn ($q, $id) => is_int($id) && is_int($q) && $q > 0, ARRAY_FILTER_USE_BOTH);
    }

    public function count(): int
    {
        return array_sum($this->items());
    }

    public function quantityOf(int $variantId): int
    {
        return $this->items()[$variantId] ?? 0;
    }

    /** Set a size's quantity (0 removes it), capped at the stock left and the per-order limit. */
    public function put(ProductVariant $variant, int $quantity): int
    {
        $quantity = max(0, min($quantity, $variant->stock, (int) config('shop.max_quantity')));
        $items = $this->items();

        if ($quantity === 0) {
            unset($items[$variant->id]);
        } else {
            $items[$variant->id] = $quantity;
        }

        session([self::KEY => $items]);

        return $quantity;
    }

    public function remove(int $variantId): void
    {
        $items = $this->items();
        unset($items[$variantId]);
        session([self::KEY => $items]);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    /**
     * The bag's lines with live product data. Lines that can no longer be bought here (product
     * hidden, no longer sold online, size removed) are dropped; sizes that sold out stay, marked.
     *
     * @return Collection<int,CartLine>
     */
    public function lines(): Collection
    {
        $items = $this->items();
        if (! $items) {
            return collect();
        }

        $variants = ProductVariant::whereIn('id', array_keys($items))->where('is_active', true)
            ->with(['product' => fn ($q) => $q->visible()->with(['primaryImage', 'category:id,name,slug'])])
            ->get()->keyBy('id');

        $lines = collect();
        $clean = [];

        foreach ($items as $id => $quantity) {
            $variant = $variants->get($id);
            $product = $variant?->product;
            if (! $variant || ! $product instanceof Product || ! $product->isSoldOnline()) {
                continue;
            }

            $wanted = min($quantity, (int) config('shop.max_quantity'));
            $buyable = min($wanted, $variant->stock);
            $clean[$id] = $wanted;
            $lines->push(new CartLine($variant, $product, $buyable, $wanted));
        }

        if ($clean !== $items) {
            session([self::KEY => $clean]);
        }

        return $lines;
    }

    /** @param Collection<int,CartLine> $lines  @return array{subtotal:float,shipping:float,total:float,free_over:int,to_free:float,count:int} */
    public function totals(Collection $lines): array
    {
        $buyable = $lines->filter(fn (CartLine $l) => $l->quantity > 0);
        $subtotal = round($buyable->sum(fn (CartLine $l) => $l->lineTotal()), 2);
        $freeOver = (int) config('shop.free_shipping_over');
        $fee = (float) config('shop.shipping_fee');
        $shipsFree = $buyable->every(fn (CartLine $l) => in_array($l->product->sku, self::FREE_SHIPPING_SKUS, true));
        $shipping = ($subtotal <= 0 || $shipsFree || ($freeOver > 0 && $subtotal >= $freeOver)) ? 0.0 : $fee;

        return [
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => round($subtotal + $shipping, 2),
            'free_over' => $freeOver,
            'to_free' => $freeOver > 0 && $shipping > 0 ? max(0, $freeOver - $subtotal) : 0,
            'count' => (int) $buyable->sum(fn (CartLine $l) => $l->quantity),
        ];
    }
}

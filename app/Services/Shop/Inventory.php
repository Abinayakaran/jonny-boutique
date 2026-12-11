<?php

namespace App\Services\Shop;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Observers\CatalogCacheObserver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The only place stock changes. Every change locks the size's row, can never go below zero,
 * and writes a StockMovement so the owner can see why a count changed.
 */
class Inventory
{
    /** Reasons an admin can choose by hand (the rest are written by orders). */
    public const MANUAL_REASONS = ['set', 'restock', 'return', 'damaged'];

    /** Make a size's stock exactly $count. Returns null when nothing changed. */
    public function set(ProductVariant $variant, int $count, string $reason = 'set', ?string $note = null): ?StockMovement
    {
        return DB::transaction(function () use ($variant, $count, $reason, $note) {
            $locked = ProductVariant::whereKey($variant->id)->lockForUpdate()->firstOrFail();

            return $this->apply($locked, max(0, $count) - $locked->stock, $reason, $note);
        });
    }

    /**
     * Add (positive) or remove (negative) stock. Removing more than is left stops at zero.
     * Returns null when nothing changed.
     */
    public function adjust(ProductVariant $variant, int $change, string $reason, ?string $note = null): ?StockMovement
    {
        return DB::transaction(function () use ($variant, $change, $reason, $note) {
            $locked = ProductVariant::whereKey($variant->id)->lockForUpdate()->firstOrFail();

            return $this->apply($locked, max($change, -$locked->stock), $reason, $note);
        });
    }

    /**
     * Hold stock for every line of an unpaid order. All or nothing: if any size is short,
     * nothing is taken and OutOfStock lists what is missing.
     *
     * @throws OutOfStock
     */
    public function reserve(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $items = $order->items()->get();
            $variants = ProductVariant::whereIn('id', $items->pluck('product_variant_id')->filter())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $short = [];
            foreach ($items as $item) {
                $variant = $variants->get($item->product_variant_id);
                $available = ($variant && $variant->is_active) ? $variant->stock : 0;
                if ($available < $item->quantity) {
                    $short[] = ['name' => $item->name, 'size' => $item->size, 'available' => $available, 'variant_id' => $item->product_variant_id];
                }
            }

            if ($short) {
                throw new OutOfStock($short);
            }

            foreach ($items as $item) {
                $this->apply($variants->get($item->product_variant_id), -$item->quantity, 'order', "Order {$order->number}", $order);
            }

            $order->forceFill(['stock_reserved' => true])->save();
        });
    }

    /** Give back the stock held by an order (unpaid and expired, or cancelled before shipping). */
    public function release(Order $order, string $note): void
    {
        DB::transaction(function () use ($order, $note) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $order->stock_reserved) {
                return;
            }

            $items = $order->items()->get();
            $variants = ProductVariant::whereIn('id', $items->pluck('product_variant_id')->filter())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($items as $item) {
                // A size deleted since the order was placed has nowhere to go back to.
                if ($variant = $variants->get($item->product_variant_id)) {
                    $this->apply($variant, $item->quantity, 'release', "Order {$order->number}: {$note}", $order);
                }
            }

            $order->forceFill(['stock_reserved' => false])->save();
        });
    }

    private function apply(ProductVariant $variant, int $change, string $reason, ?string $note, ?Order $order = null): ?StockMovement
    {
        if ($change === 0) {
            return null;
        }

        $variant->forceFill(['stock' => $variant->stock + $change])->saveQuietly();

        $movement = StockMovement::create([
            'product_variant_id' => $variant->id,
            'product_id' => $variant->product_id,
            'change' => $change,
            'stock_after' => $variant->stock,
            'reason' => $reason,
            'note' => $note !== null ? mb_substr($note, 0, 255) : null,
            'order_id' => $order?->id,
            // Only hand-made changes are credited to a person.
            'user_id' => in_array($reason, self::MANUAL_REASONS, true) ? Auth::id() : null,
        ]);

        $this->refreshProduct($variant->product_id);

        return $movement;
    }

    /** Keep the product's "in stock" and "from" price in step, and clear storefront caches when they change. */
    private function refreshProduct(int $productId): void
    {
        $product = Product::withTrashed()->find($productId);
        if (! $product) {
            return;
        }

        $before = [$product->in_stock, (string) $product->min_price];
        $product->refreshPriceSummary();

        if ($before !== [$product->in_stock, (string) $product->min_price]) {
            CatalogCacheObserver::flush();
        }
    }
}

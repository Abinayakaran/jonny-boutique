<?php

namespace App\Services\Catalog;

use App\Enums\Marketplace;
use App\Models\MarketplaceListing;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Shop\Inventory;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Persists a product with its sizes and marketplace links in one transaction,
 * so the storefront never sees a half-saved product.
 */
class ProductWriter
{
    public function __construct(private Inventory $inventory) {}

    public function save(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            $attributes = Arr::only($data, [
                'name', 'slug', 'sku', 'category_id', 'gender', 'status', 'published_at', 'is_featured',
                'short_description', 'description', 'colour', 'colour_hex', 'fabric', 'care', 'mrp', 'price', 'sell_online',
                'meta_title', 'meta_description', 'focus_keyword', 'noindex', 'colour_group',
            ]);

            // Publishing for the first time without a date means "now".
            if (($attributes['status'] ?? null) === Product::STATUS_ACTIVE && empty($attributes['published_at'])) {
                $attributes['published_at'] = $product->published_at ?? now();
            }

            $product->fill($attributes)->save();

            $this->syncSizes($product, (array) ($data['sizes'] ?? []));
            $this->syncStock($product, (array) ($data['stock'] ?? []), (array) ($data['stock_was'] ?? []));
            $this->syncOffers($product, (array) ($data['offers'] ?? []));
            $this->syncSizeLinks($product, (array) ($data['size_links'] ?? []));

            $product->refreshPriceSummary();

            return $product->refresh();
        });
    }

    /**
     * The product's current state in the same shape as the admin form, so partial updates
     * (CSV import, API sync) can merge changes without deleting sizes, offers or size links.
     */
    public function currentData(Product $product): array
    {
        $product->loadMissing(['variants', 'listings.variant']);
        $data = $product->only(['name', 'slug', 'sku', 'category_id', 'gender', 'status', 'published_at', 'is_featured',
            'short_description', 'description', 'colour', 'colour_hex', 'fabric', 'care', 'mrp', 'price', 'sell_online',
            'meta_title', 'meta_description', 'focus_keyword', 'noindex', 'colour_group']);
        $data['sizes'] = $product->variants->pluck('size')->all();
        $data['offers'] = [];
        $data['size_links'] = [];

        foreach ($product->listings as $l) {
            if ($l->product_variant_id === null) {
                $data['offers'][$l->marketplace->value] = [
                    'url' => $l->url, 'external_id' => $l->external_id, 'seller_sku' => $l->seller_sku,
                    'price' => (float) $l->price, 'mrp' => $l->mrp ? (float) $l->mrp : null,
                    'in_stock' => $l->in_stock, 'is_verified' => $l->is_verified, 'is_active' => $l->is_active,
                ];
            } elseif ($l->variant) {
                $data['size_links'][$l->variant->size][$l->marketplace->value] = $l->url;
            }
        }

        return $data;
    }

    private function syncSizes(Product $product, array $sizes): void
    {
        $sizes = collect($sizes)->unique()->sortBy(fn ($s) => ProductVariant::sortIndex($s))->values();

        $product->variants()->whereNotIn('size', $sizes->all())->get()->each->delete();

        foreach ($sizes as $i => $size) {
            $variant = $product->variants()->firstOrNew(['size' => $size]);
            $variant->fill([
                'sku' => $variant->sku ?: "{$product->sku}-{$size}",
                'sort_order' => $i,
                'is_active' => true,
            ])->save();
        }
    }

    /**
     * Stock typed on the product form: stock[SIZE] => count. Only sizes whose number was actually
     * changed are written (compared with stock_was, the count shown when the form opened), so a
     * sale made while the form was open isn't overwritten by an unchanged field.
     */
    private function syncStock(Product $product, array $stock, array $was): void
    {
        if (! $stock) {
            return;
        }

        foreach ($product->variants()->get() as $variant) {
            $value = $stock[$variant->size] ?? null;
            if ($value === null || $value === '') {
                continue;
            }
            $before = $was[$variant->size] ?? null;
            if ($before !== null && $before !== '' && (int) $before === (int) $value) {
                continue;
            }
            $this->inventory->set($variant, (int) $value, 'set', 'Product form');
        }
    }

    private function syncOffers(Product $product, array $offers): void
    {
        foreach (Marketplace::cases() as $marketplace) {
            $input = $offers[$marketplace->value] ?? [];
            $url = trim((string) ($input['url'] ?? ''));
            $existing = $product->listings()->whereNull('product_variant_id')->where('marketplace', $marketplace->value)->first();

            if ($url === '') {
                $existing?->delete();

                continue;
            }

            $listing = $existing ?? new MarketplaceListing(['product_id' => $product->id, 'marketplace' => $marketplace->value]);
            $priceChanged = ! $existing || (float) $existing->price !== (float) $input['price'] || $existing->url !== $url;

            $listing->fill([
                'url' => $url,
                'external_id' => $input['external_id'] ?? null ?: null,
                'seller_sku' => $input['seller_sku'] ?? null ?: null,
                'price' => $input['price'],
                'mrp' => ($input['mrp'] ?? null) ?: null,
                'in_stock' => (bool) ($input['in_stock'] ?? false),
                'is_verified' => (bool) ($input['is_verified'] ?? false),
                'is_active' => (bool) ($input['is_active'] ?? true),
            ]);

            // Saving a price in the admin counts as the owner having checked it.
            if ($priceChanged || ! empty($input['mark_checked'])) {
                $listing->last_checked_at = now();
            }

            $listing->save();
        }
    }

    /** Size-specific listing URLs inherit price/stock from the product-level offer for that marketplace. */
    private function syncSizeLinks(Product $product, array $sizeLinks): void
    {
        $variants = $product->variants()->get()->keyBy('size');
        $offers = $product->listings()->whereNull('product_variant_id')->get()->keyBy(fn ($l) => $l->marketplace->value);
        $keep = [];

        foreach ($sizeLinks as $size => $links) {
            $variant = $variants->get($size);
            if (! $variant) {
                continue;
            }

            foreach ((array) $links as $key => $url) {
                $url = trim((string) $url);
                $offer = $offers->get($key);
                if ($url === '' || ! $offer) {
                    continue;
                }

                $listing = MarketplaceListing::firstOrNew([
                    'product_id' => $product->id,
                    'product_variant_id' => $variant->id,
                    'marketplace' => $key,
                ]);
                $listing->fill([
                    'url' => $url,
                    'price' => $offer->price,
                    'mrp' => $offer->mrp,
                    'in_stock' => $offer->in_stock,
                    'is_verified' => $offer->is_verified,
                    'is_active' => $offer->is_active,
                    'last_checked_at' => $offer->last_checked_at,
                ])->save();
                $keep[] = $listing->id;
            }
        }

        $product->listings()->whereNotNull('product_variant_id')->whereNotIn('id', $keep ?: [0])->get()->each->delete();
    }
}
<?php

namespace App\Services\Catalog;

use App\Enums\Marketplace;
use App\Models\MarketplaceListing;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Shop\Inventory;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Persists a product with its sizes and marketplace links in one transaction,
 * so the storefront never sees a half-saved product.
 */
class ProductWriter
{
    public function __construct(private Inventory $inventory) {}

    public function save(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            $attributes = Arr::only($data, [
                'name', 'slug', 'sku', 'category_id', 'gender', 'status', 'published_at', 'is_featured',
                'short_description', 'description', 'colour', 'colour_hex', 'fabric', 'care', 'mrp', 'price', 'sell_online',
                'meta_title', 'meta_description', 'focus_keyword', 'noindex', 'colour_group', 'rating', 'rating_count',
            ]);

            // Publishing for the first time without a date means "now".
            if (($attributes['status'] ?? null) === Product::STATUS_ACTIVE && empty($attributes['published_at'])) {
                $attributes['published_at'] = $product->published_at ?? now();
            }

            $product->fill($attributes)->save();

            $this->syncSizes($product, (array) ($data['sizes'] ?? []));
            $this->syncStock($product, (array) ($data['stock'] ?? []), (array) ($data['stock_was'] ?? []));
            $this->syncOffers($product, (array) ($data['offers'] ?? []));
            $this->syncSizeLinks($product, (array) ($data['size_links'] ?? []));

            $product->refreshPriceSummary();

            return $product->refresh();
        });
    }

    /**
     * The product's current state in the same shape as the admin form, so partial updates
     * (CSV import, API sync) can merge changes without deleting sizes, offers or size links.
     */
    public function currentData(Product $product): array
    {
        $product->loadMissing(['variants', 'listings.variant']);
        $data = $product->only(['name', 'slug', 'sku', 'category_id', 'gender', 'status', 'published_at', 'is_featured',
            'short_description', 'description', 'colour', 'colour_hex', 'fabric', 'care', 'mrp', 'price', 'sell_online',
            'meta_title', 'meta_description', 'focus_keyword', 'noindex', 'colour_group', 'rating', 'rating_count']);
        $data['sizes'] = $product->variants->pluck('size')->all();
        $data['offers'] = [];
        $data['size_links'] = [];

        foreach ($product->listings as $l) {
            if ($l->product_variant_id === null) {
                $data['offers'][$l->marketplace->value] = [
                    'url' => $l->url, 'external_id' => $l->external_id, 'seller_sku' => $l->seller_sku,
                    'price' => (float) $l->price, 'mrp' => $l->mrp ? (float) $l->mrp : null,
                    'in_stock' => $l->in_stock, 'is_verified' => $l->is_verified, 'is_active' => $l->is_active,
                ];
            } elseif ($l->variant) {
                $data['size_links'][$l->variant->size][$l->marketplace->value] = $l->url;
            }
        }

        return $data;
    }

    private function syncSizes(Product $product, array $sizes): void
    {
        $sizes = collect($sizes)->unique()->sortBy(fn ($s) => ProductVariant::sortIndex($s))->values();

        $product->variants()->whereNotIn('size', $sizes->all())->get()->each->delete();

        foreach ($sizes as $i => $size) {
            $variant = $product->variants()->firstOrNew(['size' => $size]);
            $variant->fill([
                'sku' => $variant->sku ?: "{$product->sku}-{$size}",
                'sort_order' => $i,
                'is_active' => true,
            ])->save();
        }
    }

    /**
     * Stock typed on the product form: stock[SIZE] => count. Only sizes whose number was actually
     * changed are written (compared with stock_was, the count shown when the form opened), so a
     * sale made while the form was open isn't overwritten by an unchanged field.
     */
    private function syncStock(Product $product, array $stock, array $was): void
    {
        if (! $stock) {
            return;
        }

        foreach ($product->variants()->get() as $variant) {
            $value = $stock[$variant->size] ?? null;
            if ($value === null || $value === '') {
                continue;
            }
            $before = $was[$variant->size] ?? null;
            if ($before !== null && $before !== '' && (int) $before === (int) $value) {
                continue;
            }
            $this->inventory->set($variant, (int) $value, 'set', 'Product form');
        }
    }

    private function syncOffers(Product $product, array $offers): void
    {
        foreach (Marketplace::cases() as $marketplace) {
            $input = $offers[$marketplace->value] ?? [];
            $url = trim((string) ($input['url'] ?? ''));
            $existing = $product->listings()->whereNull('product_variant_id')->where('marketplace', $marketplace->value)->first();

            if ($url === '') {
                $existing?->delete();

                continue;
            }

            $listing = $existing ?? new MarketplaceListing(['product_id' => $product->id, 'marketplace' => $marketplace->value]);
            $priceChanged = ! $existing || (float) $existing->price !== (float) $input['price'] || $existing->url !== $url;

            $listing->fill([
                'url' => $url,
                'external_id' => $input['external_id'] ?? null ?: null,
                'seller_sku' => $input['seller_sku'] ?? null ?: null,
                'price' => $input['price'],
                'mrp' => ($input['mrp'] ?? null) ?: null,
                'in_stock' => (bool) ($input['in_stock'] ?? false),
                'is_verified' => (bool) ($input['is_verified'] ?? false),
                'is_active' => (bool) ($input['is_active'] ?? true),
            ]);

            // Saving a price in the admin counts as the owner having checked it.
            if ($priceChanged || ! empty($input['mark_checked'])) {
                $listing->last_checked_at = now();
            }

            $listing->save();
        }
    }

    /** Size-specific listing URLs inherit price/stock from the product-level offer for that marketplace. */
    private function syncSizeLinks(Product $product, array $sizeLinks): void
    {
        $variants = $product->variants()->get()->keyBy('size');
        $offers = $product->listings()->whereNull('product_variant_id')->get()->keyBy(fn ($l) => $l->marketplace->value);
        $keep = [];

        foreach ($sizeLinks as $size => $links) {
            $variant = $variants->get($size);
            if (! $variant) {
                continue;
            }

            foreach ((array) $links as $key => $url) {
                $url = trim((string) $url);
                $offer = $offers->get($key);
                if ($url === '' || ! $offer) {
                    continue;
                }

                $listing = MarketplaceListing::firstOrNew([
                    'product_id' => $product->id,
                    'product_variant_id' => $variant->id,
                    'marketplace' => $key,
                ]);
                $listing->fill([
                    'url' => $url,
                    'price' => $offer->price,
                    'mrp' => $offer->mrp,
                    'in_stock' => $offer->in_stock,
                    'is_verified' => $offer->is_verified,
                    'is_active' => $offer->is_active,
                    'last_checked_at' => $offer->last_checked_at,
                ])->save();
                $keep[] = $listing->id;
            }
        }

        $product->listings()->whereNotNull('product_variant_id')->whereNotIn('id', $keep ?: [0])->get()->each->delete();
    }
}

<?php

namespace App\Services\Marketplaces;

/** Price/stock for one seller SKU as reported by the marketplace. */
final class OfferSnapshot
{
    public function __construct(
        public readonly string $sellerSku,
        public readonly ?float $price,
        public readonly ?float $mrp,
        public readonly bool $inStock,
        public readonly ?string $externalId = null,
        public readonly ?string $title = null,
        public readonly ?string $url = null,
    ) {}
}

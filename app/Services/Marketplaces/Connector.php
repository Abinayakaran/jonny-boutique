<?php

namespace App\Services\Marketplaces;

use App\Enums\Marketplace;
use App\Models\MarketplaceConnection;

/**
 * An authorised connection to the owner's own seller account on one marketplace.
 * Implementations must only use official, provider-supported APIs and the owner's credentials.
 */
interface Connector
{
    public function marketplace(): Marketplace;

    /** API access is possible (false = manual / CSV mode only). */
    public function hasApi(): bool;

    /**
     * Credential fields the owner enters: key => [label, secret, help].
     *
     * @return array<string,array{0:string,1:bool,2:string}>
     */
    public function credentialFields(): array;

    /** Validates the credentials and permissions without changing anything. */
    public function test(MarketplaceConnection $connection): ConnectionResult;

    /**
     * Current price and availability for the given seller SKUs. Missing SKUs are omitted.
     *
     * @param  array<int,string>  $sellerSkus
     * @return array<string,OfferSnapshot>
     */
    public function fetchOffers(MarketplaceConnection $connection, array $sellerSkus): array;

    public function canImportListings(): bool;

    /**
     * The seller's own listings as rows for the catalogue import queue.
     *
     * @return iterable<int,array<string,mixed>>
     */
    public function fetchListings(MarketplaceConnection $connection, int $limit = 500): iterable;
}

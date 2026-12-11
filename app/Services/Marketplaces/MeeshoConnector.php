<?php

namespace App\Services\Marketplaces;

use App\Enums\Marketplace;
use App\Models\MarketplaceConnection;

/**
 * Meesho has no public seller API. Unless approved partner access is granted, Meesho runs in
 * manual mode: prices in admin and catalogue import from the supplier-panel CSV export.
 */
class MeeshoConnector implements Connector
{
    public function marketplace(): Marketplace
    {
        return Marketplace::Meesho;
    }

    public function hasApi(): bool
    {
        return false;
    }

    public function canImportListings(): bool
    {
        return false;
    }

    public function credentialFields(): array
    {
        return [];
    }

    public function test(MarketplaceConnection $connection): ConnectionResult
    {
        return new ConnectionResult(false, 'Meesho does not provide a public seller API. Use manual mode: update prices in admin and import listings from the supplier panel CSV.');
    }

    public function fetchOffers(MarketplaceConnection $connection, array $sellerSkus): array
    {
        throw new ConnectorException('Meesho price sync needs approved partner API access.');
    }

    public function fetchListings(MarketplaceConnection $connection, int $limit = 500): iterable
    {
        throw new ConnectorException('Meesho listing import works through the supplier panel CSV export.');
    }
}

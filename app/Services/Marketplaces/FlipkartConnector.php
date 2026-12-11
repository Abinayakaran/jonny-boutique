<?php

namespace App\Services\Marketplaces;

use App\Enums\Marketplace;
use App\Models\MarketplaceConnection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Flipkart Marketplace Seller API (self-access application).
 *
 * Auth: OAuth client-credentials with the app ID/secret from the Seller API portal.
 * Calls: Listings API v3 — price and inventory for known seller SKUs (up to 10 per request).
 * Flipkart has no "list all my listings" endpoint, so catalogue import uses the seller-panel export (CSV).
 */
class FlipkartConnector implements Connector
{
    public const BASE = 'https://api.flipkart.net';

    public function marketplace(): Marketplace
    {
        return Marketplace::Flipkart;
    }

    public function hasApi(): bool
    {
        return true;
    }

    public function canImportListings(): bool
    {
        return false;
    }

    public function credentialFields(): array
    {
        return [
            'app_id' => ['Application ID', false, 'Seller API portal › Applications (self-access app).'],
            'app_secret' => ['Application secret', true, 'Stored encrypted. Never shown again.'],
        ];
    }

    public function test(MarketplaceConnection $connection): ConnectionResult
    {
        try {
            $this->accessToken($connection, fresh: true);

            return new ConnectionResult(true, 'Connected to the Flipkart Seller API.', 'App '.substr((string) $connection->credential('app_id'), 0, 8).'…', ['Seller_Api']);
        } catch (ConnectorException $e) {
            return new ConnectionResult(false, $e->getMessage(), expired: $e->authFailed);
        }
    }

    public function fetchOffers(MarketplaceConnection $connection, array $sellerSkus): array
    {
        $out = [];

        foreach (array_chunk(array_values(array_unique($sellerSkus)), 10) as $chunk) {
            try {
                $response = Http::withToken($this->accessToken($connection))->acceptJson()->timeout(20)
                    ->get(self::BASE.'/sellers/listings/v3/'.implode(',', array_map('rawurlencode', $chunk)));
            } catch (ConnectionException) {
                throw new ConnectorException('Could not reach Flipkart. Please try again shortly.');
            }
            $this->ensureOk($response);

            foreach ((array) $response->json('available', []) as $sku => $listing) {
                $price = $listing['price']['selling_price'] ?? null;
                $mrp = $listing['price']['mrp'] ?? null;
                $qty = collect($listing['inventory'] ?? $listing['locations'] ?? [])->sum(fn ($l) => (int) ($l['inventory'] ?? 0));
                $active = strtoupper((string) ($listing['listing_status'] ?? 'ACTIVE')) === 'ACTIVE';
                $fsn = $listing['product_id'] ?? null;

                $out[(string) $sku] = new OfferSnapshot(
                    sellerSku: (string) $sku,
                    price: is_numeric($price) ? (float) $price : null,
                    mrp: is_numeric($mrp) ? (float) $mrp : null,
                    inStock: $active && $qty > 0,
                    externalId: $fsn,
                );
            }
        }

        return $out;
    }

    public function fetchListings(MarketplaceConnection $connection, int $limit = 500): iterable
    {
        throw new ConnectorException('Flipkart does not offer a listing export API. Download your listings from the Seller Hub and upload the CSV.');
    }

    private function accessToken(MarketplaceConnection $connection, bool $fresh = false): string
    {
        $key = 'mp-token:flipkart:'.md5((string) $connection->credential('app_id').$connection->updated_at);
        if (! $fresh && ($cached = Cache::get($key))) {
            return Crypt::decryptString($cached);
        }
        if (! $connection->credential('app_id') || ! $connection->credential('app_secret')) {
            throw new ConnectorException('Flipkart credentials are incomplete. Add them under Marketplace connections.', true);
        }

        try {
            $response = Http::withBasicAuth($connection->credential('app_id'), $connection->credential('app_secret'))
                ->acceptJson()->timeout(15)
                ->get(self::BASE.'/oauth-service/oauth/token', ['grant_type' => 'client_credentials', 'scope' => 'Seller_Api']);
        } catch (ConnectionException) {
            throw new ConnectorException('Could not reach Flipkart. Please try again shortly.');
        }

        if (! $response->successful() || ! $response->json('access_token')) {
            throw new ConnectorException('Flipkart rejected the application ID or secret ('.($response->json('error') ?: 'HTTP '.$response->status()).').', true);
        }

        Cache::put($key, Crypt::encryptString($response->json('access_token')), now()->addSeconds(max(60, (int) $response->json('expires_in', 3600) - 120)));

        return $response->json('access_token');
    }

    private function ensureOk(Response $response): void
    {
        if (! $response->successful()) {
            throw new ConnectorException('Flipkart error while reading listings: '.($response->json('errors.0.description') ?? $response->json('error') ?? 'HTTP '.$response->status()), in_array($response->status(), [401, 403], true));
        }
    }
}

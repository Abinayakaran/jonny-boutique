<?php

namespace App\Services\Marketplaces;

use App\Enums\Marketplace;
use App\Models\MarketplaceConnection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Amazon Selling Partner API (India marketplace).
 *
 * Auth: Login with Amazon (LWA) refresh token from the owner's self-authorised private app.
 * Calls: Sellers API (validate access) and Listings Items API 2021-08-01 (own listings, price, stock).
 * SP-API no longer requires AWS SigV4 signing; the LWA access token goes in x-amz-access-token.
 */
class AmazonSpApiConnector implements Connector
{
    public const TOKEN_URL = 'https://api.amazon.com/auth/o2/token';
    public const ENDPOINT = 'https://sellingpartnerapi-eu.amazon.com'; // India is served from the EU region
    public const MARKETPLACE_ID = 'A21TJRUUN4KGV';                      // amazon.in

    public function marketplace(): Marketplace
    {
        return Marketplace::Amazon;
    }

    public function hasApi(): bool
    {
        return true;
    }

    public function canImportListings(): bool
    {
        return true;
    }

    public function credentialFields(): array
    {
        return [
            'seller_id' => ['Seller (merchant) ID', false, 'Seller Central › Settings › Account Info › Merchant Token.'],
            'client_id' => ['LWA client ID', false, 'From your SP-API app in Seller Central › Develop Apps.'],
            'client_secret' => ['LWA client secret', true, 'Stored encrypted. Never shown again.'],
            'refresh_token' => ['Refresh token', true, 'Generated when you self-authorise the app. Stored encrypted.'],
        ];
    }

    public function test(MarketplaceConnection $connection): ConnectionResult
    {
        try {
            $response = $this->get($connection, '/sellers/v1/marketplaceParticipations');
            $this->ensureOk($response, 'checking your seller account');

            $india = collect($response->json('payload', []))
                ->first(fn ($p) => ($p['marketplace']['id'] ?? null) === self::MARKETPLACE_ID);

            if (! $india) {
                return new ConnectionResult(false, 'Connected, but this account is not registered on amazon.in.');
            }
            if (! ($india['participation']['isParticipating'] ?? false)) {
                return new ConnectionResult(false, 'Connected, but the amazon.in account is not active.');
            }

            return new ConnectionResult(true, 'Connected to amazon.in.', $connection->credential('seller_id'), ['sellers', 'listings']);
        } catch (ConnectorException $e) {
            return new ConnectionResult(false, $e->getMessage(), expired: $e->authFailed);
        }
    }

    public function fetchOffers(MarketplaceConnection $connection, array $sellerSkus): array
    {
        $out = [];
        $sellerId = $this->sellerId($connection);

        foreach (array_unique($sellerSkus) as $sku) {
            $response = $this->get($connection, '/listings/2021-08-01/items/'.rawurlencode($sellerId).'/'.rawurlencode($sku), [
                'marketplaceIds' => self::MARKETPLACE_ID,
                'includedData' => 'summaries,offers,fulfillmentAvailability',
            ]);

            if ($response->status() === 404) {
                continue; // SKU not found on Amazon: reported as missing by the caller
            }
            $this->ensureOk($response, "reading SKU {$sku}");
            $out[$sku] = $this->snapshot($sku, $response->json());
            $this->throttle();
        }

        return $out;
    }

    public function fetchListings(MarketplaceConnection $connection, int $limit = 500): iterable
    {
        $sellerId = $this->sellerId($connection);
        $token = null;
        $count = 0;

        do {
            $response = $this->get($connection, '/listings/2021-08-01/items/'.rawurlencode($sellerId), array_filter([
                'marketplaceIds' => self::MARKETPLACE_ID,
                'includedData' => 'summaries,offers,fulfillmentAvailability',
                'pageSize' => 20,
                'pageToken' => $token,
            ]));
            $this->ensureOk($response, 'reading your listings');

            foreach ($response->json('items', []) as $item) {
                if ($count++ >= $limit) {
                    return;
                }
                $snap = $this->snapshot((string) ($item['sku'] ?? ''), $item);
                yield $count => array_filter([
                    'sku' => preg_replace('/[^A-Za-z0-9\-_]/', '-', $snap->sellerSku),
                    'name' => $snap->title,
                    'amazon_url' => $snap->url,
                    'amazon_price' => $snap->price,
                    'amazon_mrp' => $snap->mrp,
                    'amazon_id' => $snap->externalId,
                    'amazon_seller_sku' => $snap->sellerSku,
                    'amazon_in_stock' => $snap->inStock ? 'yes' : 'no',
                ], fn ($v) => $v !== null && $v !== '');
            }

            $token = $response->json('pagination.nextToken');
            $this->throttle();
        } while ($token);
    }

    // ---------------------------------------------------------------- Internals

    private function snapshot(string $sku, array $item): OfferSnapshot
    {
        $summary = $item['summaries'][0] ?? [];
        $offer = collect($item['offers'] ?? [])->first(fn ($o) => ($o['offerType'] ?? 'B2C') === 'B2C') ?? [];
        $qty = collect($item['fulfillmentAvailability'] ?? [])->sum(fn ($f) => (int) ($f['quantity'] ?? 0));
        $buyable = in_array('BUYABLE', (array) ($summary['status'] ?? []), true);
        $asin = $summary['asin'] ?? null;
        $price = $offer['price']['amount'] ?? null;

        return new OfferSnapshot(
            sellerSku: $sku,
            price: is_numeric($price) ? (float) $price : null,
            mrp: null, // MRP is a catalogue attribute on Amazon; keep the value entered in admin
            inStock: $buyable && ($qty > 0 || collect($item['fulfillmentAvailability'] ?? [])->contains(fn ($f) => ($f['fulfillmentChannelCode'] ?? '') !== 'DEFAULT')),
            externalId: $asin,
            title: $summary['itemName'] ?? null,
            url: $asin ? 'https://www.amazon.in/dp/'.$asin : null,
        );
    }

    private function get(MarketplaceConnection $connection, string $path, array $query = []): Response
    {
        try {
            return $this->api($connection)->get($path, $query);
        } catch (ConnectionException) {
            throw new ConnectorException('Could not reach Amazon. Please try again shortly.');
        }
    }

    private function api(MarketplaceConnection $connection): PendingRequest
    {
        return Http::baseUrl(self::ENDPOINT)
            ->acceptJson()
            ->timeout(20)
            ->retry(2, 500, fn ($e) => $e instanceof ConnectionException || ($e instanceof RequestException && $e->response->status() === 429), throw: false)
            ->withHeaders(['x-amz-access-token' => $this->accessToken($connection), 'user-agent' => 'JonnyBoutique/1.0 (Language=PHP)']);
    }

    /** Short-lived LWA access token, cached encrypted for its lifetime. */
    private function accessToken(MarketplaceConnection $connection): string
    {
        $key = 'mp-token:amazon:'.md5((string) $connection->credential('client_id').$connection->updated_at);
        if ($cached = Cache::get($key)) {
            return Crypt::decryptString($cached);
        }

        foreach (['client_id', 'client_secret', 'refresh_token'] as $field) {
            if (! $connection->credential($field)) {
                throw new ConnectorException('Amazon credentials are incomplete. Add them under Marketplace connections.', true);
            }
        }

        try {
            $response = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
                'grant_type' => 'refresh_token',
                'refresh_token' => $connection->credential('refresh_token'),
                'client_id' => $connection->credential('client_id'),
                'client_secret' => $connection->credential('client_secret'),
            ]);
        } catch (ConnectionException) {
            throw new ConnectorException('Could not reach Amazon. Please try again shortly.');
        }

        if (! $response->successful() || ! $response->json('access_token')) {
            $code = $response->json('error');
            throw new ConnectorException(match ($code) {
                'invalid_grant' => 'Amazon rejected the refresh token (revoked or expired). Re-authorise the app and paste the new token.',
                'invalid_client' => 'Amazon rejected the client ID or secret.',
                default => 'Amazon sign-in failed ('.($code ?: 'HTTP '.$response->status()).').',
            }, true);
        }

        Cache::put($key, Crypt::encryptString($response->json('access_token')), now()->addSeconds(max(60, (int) $response->json('expires_in', 3600) - 120)));

        return $response->json('access_token');
    }

    private function ensureOk(Response $response, string $doing): void
    {
        if ($response->successful()) {
            return;
        }
        $message = $response->json('errors.0.message') ?? 'HTTP '.$response->status();
        throw new ConnectorException(match (true) {
            $response->status() === 403 => "Amazon denied access while {$doing}. Check the app has the Product Listing role. ({$message})",
            $response->status() === 429 => "Amazon rate limit reached while {$doing}. The next sync will continue.",
            default => "Amazon error while {$doing}: {$message}",
        }, $response->status() === 401 || $response->status() === 403);
    }

    private function sellerId(MarketplaceConnection $connection): string
    {
        return $connection->credential('seller_id') ?: throw new ConnectorException('Add your Amazon seller (merchant) ID.', true);
    }

    private function throttle(): void
    {
        // Listings Items API allows ~5 requests/second; stay well under it.
        if (! app()->runningUnitTests()) {
            usleep(250_000);
        }
    }
}

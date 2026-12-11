<?php

namespace App\Services\Marketplaces;

use App\Enums\Marketplace;
use App\Models\CatalogImport;
use App\Models\MarketplaceConnection;
use App\Models\MarketplaceListing;
use App\Models\MarketplaceSyncRun;
use App\Models\User;
use App\Services\Audit\ActivityLogger;
use App\Services\Catalog\CatalogImporter;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Runs connection tests, price & stock sync and listing fetches, recording every run.
 *
 * Sync only updates that marketplace's own listing (its price, MRP, stock and IDs) — exactly what the
 * price comparison shows. Website product content is never overwritten by a sync.
 */
class MarketplaceSync
{
    public const MAX_LISTINGS_PER_RUN = 500;

    public function __construct(private ConnectorRegistry $registry) {}

    public function test(MarketplaceConnection $connection, ?User $user = null): ConnectionResult
    {
        $connector = $this->registry->for($connection->marketplace);
        $result = $connector->test($connection);

        $connection->forceFill([
            'status' => $result->ok ? 'connected' : ($result->expired ? 'expired' : ($connector->hasApi() ? 'error' : 'manual')),
            'account_id' => $result->accountId ?? $connection->account_id,
            'scopes' => $result->scopes ?: $connection->scopes,
            'last_tested_at' => now(),
            'last_error' => $result->ok ? null : $result->message,
        ])->save();

        $this->log($connection->marketplace, 'test', 'manual', $result->ok ? 'success' : 'failed', $user, error: $result->ok ? null : $result->message);

        return $result;
    }

    public function syncPrices(MarketplaceConnection $connection, string $trigger = 'manual', ?User $user = null): MarketplaceSyncRun
    {
        $lock = Cache::lock('marketplace-sync:'.$connection->marketplace->value, 600);
        if (! $lock->get()) {
            return $this->log($connection->marketplace, 'prices', $trigger, 'failed', $user, error: 'A sync for this marketplace is already running.');
        }

        $run = MarketplaceSyncRun::create([
            'marketplace' => $connection->marketplace, 'type' => 'prices', 'trigger' => $trigger,
            'status' => 'running', 'user_id' => $user?->id, 'started_at' => now(),
        ]);

        try {
            if (! $connection->isConnected()) {
                throw new ConnectorException('Not connected. Test the connection first.');
            }

            $listings = MarketplaceListing::where('marketplace', $connection->marketplace->value)
                ->whereNotNull('seller_sku')->whereHas('product')->with('product')
                ->orderBy('last_checked_at')->limit(self::MAX_LISTINGS_PER_RUN)->get();

            $snapshots = $this->registry->for($connection->marketplace)->fetchOffers($connection, $listings->pluck('seller_sku')->all());
            $details = [];
            $updated = $failed = 0;

            foreach ($listings as $listing) {
                $snap = $snapshots[$listing->seller_sku] ?? null;
                if (! $snap) {
                    $failed++;
                    $details[] = ['sku' => $listing->seller_sku, 'product_id' => $listing->product_id, 'result' => 'not_found', 'message' => 'SKU not found on '.$connection->marketplace->label().'. Check the seller SKU.'];

                    continue;
                }

                $before = ['price' => (float) $listing->price, 'in_stock' => $listing->in_stock];
                $listing->fill(array_filter([
                    'price' => $snap->price,
                    'mrp' => $snap->mrp,
                    'external_id' => $listing->external_id ?: $snap->externalId,
                ], fn ($v) => $v !== null) + ['in_stock' => $snap->inStock]);
                $listing->last_checked_at = now();
                $changed = $listing->isDirty(['price', 'mrp', 'in_stock', 'external_id']);
                $listing->save();

                if ($changed) {
                    $updated++;
                    $details[] = ['sku' => $listing->seller_sku, 'product_id' => $listing->product_id, 'result' => 'updated',
                        'message' => sprintf('₹%s → ₹%s%s', number_format($before['price']), number_format((float) $listing->price),
                            $before['in_stock'] !== $listing->in_stock ? ($listing->in_stock ? ', back in stock' : ', now out of stock') : '')];
                }
            }

            $run->update([
                'status' => $failed && $failed === $listings->count() && $listings->count() > 0 ? 'failed' : ($failed ? 'partial' : 'success'),
                'checked' => $listings->count(), 'updated' => $updated, 'failed' => $failed,
                'details' => array_slice($details, 0, 200), 'finished_at' => now(),
            ]);
            $connection->forceFill(['last_synced_at' => now(), 'last_error' => null])->save();
        } catch (ConnectorException $e) {
            $run->update(['status' => 'failed', 'error' => $e->getMessage(), 'finished_at' => now()]);
            $connection->forceFill(['last_error' => $e->getMessage(), 'status' => $e->authFailed ? 'expired' : $connection->status])->save();
        } catch (Throwable $e) {
            report($e);
            $run->update(['status' => 'failed', 'error' => 'Unexpected error during sync. Details are in the server log.', 'finished_at' => now()]);
        } finally {
            $lock->release();
        }

        return $run->fresh();
    }

    /** Fetch the seller's own listings into the catalogue import review queue. */
    public function fetchListings(MarketplaceConnection $connection, CatalogImporter $importer, ?User $user, ?int $defaultCategoryId = null): CatalogImport
    {
        $connector = $this->registry->for($connection->marketplace);
        if (! $connection->isConnected() || ! $connector->canImportListings()) {
            throw new ConnectorException('Listing import is not available for '.$connection->marketplace->label().'.');
        }

        $category = $defaultCategoryId ? \App\Models\Category::find($defaultCategoryId)?->name : null;
        $rows = (function () use ($connector, $connection, $category) {
            foreach ($connector->fetchListings($connection) as $i => $row) {
                yield $i => $category ? $row + ['category' => $category] : $row;
            }
        })();

        $import = $importer->stage($rows, $connection->marketplace->value, $user, $connection->marketplace->label().' listings');
        $this->log($connection->marketplace, 'listings', 'manual', 'success', $user, checked: $import->total_rows);
        ActivityLogger::log('marketplace_listings_fetched', $import, ['rows' => $import->total_rows], label: "Import #{$import->id}");

        return $import;
    }

    private function log(Marketplace $m, string $type, string $trigger, string $status, ?User $user, ?string $error = null, int $checked = 0): MarketplaceSyncRun
    {
        return MarketplaceSyncRun::create([
            'marketplace' => $m, 'type' => $type, 'trigger' => $trigger, 'status' => $status, 'checked' => $checked,
            'error' => $error, 'user_id' => $user?->id, 'started_at' => now(), 'finished_at' => now(),
        ]);
    }
}

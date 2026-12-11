<?php

namespace App\Console\Commands;

use App\Enums\Marketplace;
use App\Models\MarketplaceConnection;
use App\Services\Marketplaces\MarketplaceSync;
use Illuminate\Console\Command;

class SyncMarketplaces extends Command
{
    protected $signature = 'marketplaces:sync {marketplace? : amazon or flipkart (default: all connected)}';

    protected $description = 'Refresh marketplace prices and stock for listings with a seller SKU';

    public function handle(MarketplaceSync $sync): int
    {
        $targets = $this->argument('marketplace') ? [Marketplace::from($this->argument('marketplace'))] : Marketplace::cases();

        foreach ($targets as $m) {
            $connection = MarketplaceConnection::where('marketplace', $m->value)->first();
            if (! $connection?->isConnected()) {
                $this->line("{$m->label()}: not connected, skipped.");

                continue;
            }
            $run = $sync->syncPrices($connection, 'schedule');
            $this->line("{$m->label()}: {$run->status} — {$run->checked} checked, {$run->updated} updated, {$run->failed} not found".($run->error ? " ({$run->error})" : ''));
        }

        return self::SUCCESS;
    }
}

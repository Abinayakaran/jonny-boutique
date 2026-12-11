<?php

namespace App\Console\Commands;

use App\Services\Shop\OrderService;
use Illuminate\Console\Command;

class ReleaseExpiredOrders extends Command
{
    protected $signature = 'shop:release-expired';

    protected $description = 'Put back stock held by orders that were never paid';

    public function handle(OrderService $orders): int
    {
        $count = $orders->expireStale();
        $this->info($count === 1 ? '1 unpaid order expired.' : "{$count} unpaid orders expired.");

        return self::SUCCESS;
    }
}

<?php

namespace App\Services\Marketplaces;

use App\Enums\Marketplace;

class ConnectorRegistry
{
    public function for(Marketplace $marketplace): Connector
    {
        return match ($marketplace) {
            Marketplace::Amazon => app(AmazonSpApiConnector::class),
            Marketplace::Flipkart => app(FlipkartConnector::class),
            Marketplace::Meesho => app(MeeshoConnector::class),
        };
    }
}

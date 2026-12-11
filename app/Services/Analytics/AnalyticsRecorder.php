<?php

namespace App\Services\Analytics;

use App\Models\MarketplaceClick;
use App\Models\MarketplaceListing;
use App\Models\Product;
use App\Models\ProductView;
use App\Support\Visitor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsRecorder
{
    /**
     * Record a product page view. One view per visitor per product per day, so refreshes
     * don't inflate "most viewed". Bot views are stored (flagged) but excluded from counters.
     */
    public function recordView(Product $product, Visitor $visitor): void
    {
        $hash = $visitor->hash();
        $isBot = $visitor->isBot();

        if (! Cache::add("pv:{$product->id}:{$hash}", 1, now()->endOfDay())) {
            return;
        }

        ProductView::create([
            'product_id' => $product->id,
            'visitor_hash' => $hash,
            'device' => $visitor->device(),
            'referrer_host' => $visitor->referrerHost(),
            'is_bot' => $isBot,
            'viewed_at' => now(),
        ]);

        if (! $isBot) {
            Product::whereKey($product->id)->increment('views_count');
        }
    }

    /**
     * Record an outbound marketplace redirection. Every click is stored before the redirect is sent.
     * Counters on product/listing are only incremented for human traffic.
     */
    public function recordClick(MarketplaceListing $listing, Visitor $visitor, ?string $source): MarketplaceClick
    {
        $isBot = $visitor->isBot();

        return DB::transaction(function () use ($listing, $visitor, $source, $isBot) {
            $click = MarketplaceClick::create([
                'product_id' => $listing->product_id,
                'marketplace_listing_id' => $listing->id,
                'marketplace' => $listing->marketplace,
                'size' => $listing->variant?->size,
                'price_at_click' => $listing->price,
                'visitor_hash' => $visitor->hash(),
                'source_page' => $source,
                'device' => $visitor->device(),
                'is_bot' => $isBot,
                'clicked_at' => now(),
            ]);

            if (! $isBot) {
                MarketplaceListing::whereKey($listing->id)->increment('clicks_count');
                Product::whereKey($listing->product_id)->increment('clicks_count');
            }

            return $click;
        });
    }
}

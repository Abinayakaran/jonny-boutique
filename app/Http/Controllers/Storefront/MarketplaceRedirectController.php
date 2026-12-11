<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceListing;
use App\Services\Analytics\AnalyticsRecorder;
use App\Support\Visitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * /go/{listing} — records the click in our database, THEN redirects to the marketplace.
 *
 * Only listing IDs are accepted (never a URL parameter), and the stored URL is re-checked
 * against the marketplace's allowed hosts, so this endpoint cannot be abused as an open redirect.
 */
class MarketplaceRedirectController extends Controller
{
    private const SOURCES = ['product', 'card', 'home', 'category', 'search', 'related'];

    public function __invoke(Request $request, MarketplaceListing $listing, AnalyticsRecorder $analytics): RedirectResponse
    {
        $listing->loadMissing(['product', 'variant']);

        abort_unless(
            $listing->is_active
            && $listing->product?->isVisible()
            && $listing->marketplace->isAllowedUrl($listing->url),
            404,
        );

        $source = in_array($request->query('src'), self::SOURCES, true) ? $request->query('src') : null;

        $analytics->recordClick($listing, new Visitor($request), $source);

        return redirect()->away($listing->url, 302)->withHeaders([
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'X-Robots-Tag' => 'noindex, nofollow',
            // Marketplaces don't need to see which product page on our site the visitor came from.
            'Referrer-Policy' => 'origin',
        ]);
    }
}

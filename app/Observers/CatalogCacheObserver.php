<?php

namespace App\Observers;

use App\Http\Controllers\Storefront\SitemapController;
use Illuminate\Support\Facades\Cache;

/**
 * Clears storefront caches (home sections, menu, sitemaps) whenever catalogue or content changes,
 * so Google and visitors always see fresh data without waiting for cache expiry.
 */
class CatalogCacheObserver
{
    public const KEYS = ['home.sections', 'nav.categories', 'nav.extras', 'footer.pages'];

    public function saved(): void
    {
        self::flush();
    }

    public function deleted(): void
    {
        self::flush();
    }

    public function restored(): void
    {
        self::flush();
    }

    public static function flush(): void
    {
        foreach (self::KEYS as $key) {
            Cache::forget($key);
        }

        foreach (['index', 'pages', 'categories'] as $key) {
            Cache::forget(SitemapController::CACHE_PREFIX.$key);
        }

        for ($i = 1; $i <= 20; $i++) {
            Cache::forget(SitemapController::CACHE_PREFIX."products:{$i}");
        }
    }
}

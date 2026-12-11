<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\MarketplaceListing;
use App\Models\Product;
use App\Services\Analytics\AnalyticsReport;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $canAnalytics = $request->user()->can('analytics.view');
        $report = $canAnalytics ? AnalyticsReport::preset('30d') : null;

        return view('admin.dashboard', [
            'report' => $report,
            'totals' => $report?->totalsWithChange(),
            'series' => $report?->series(),
            'byMarketplace' => $report?->byMarketplace(),
            'topViewed' => $report?->topProducts('views', 5),
            'topClicked' => $report?->topProducts('redirections', 5),
            'catalog' => [
                'active' => Product::where('status', Product::STATUS_ACTIVE)->count(),
                'draft' => Product::where('status', Product::STATUS_DRAFT)->count(),
                'categories' => Category::count(),
                'listings' => MarketplaceListing::where('is_active', true)->count(),
            ],
            'alerts' => $this->alerts(),
        ]);
    }

    /** Operational issues the owner should fix (each links to a filtered product list). */
    private function alerts(): array
    {
        $staleDays = (int) config('admin.stale_price_days');

        return array_filter([
            'unverified' => [
                'count' => MarketplaceListing::where('is_active', true)->where('is_verified', false)->count(),
                'label' => 'marketplace links not verified',
                'url' => route('admin.marketplaces', ['filter' => 'unverified']),
            ],
            'stale' => [
                'count' => MarketplaceListing::where('is_active', true)
                    ->where(fn ($q) => $q->whereNull('last_checked_at')->orWhere('last_checked_at', '<', now()->subDays($staleDays)))->count(),
                'label' => "prices not checked in {$staleDays}+ days",
                'url' => route('admin.marketplaces', ['filter' => 'stale']),
            ],
            'no_offers' => [
                'count' => Product::where('status', Product::STATUS_ACTIVE)->doesntHave('offers')->count(),
                'label' => 'active products with no marketplace link',
                'url' => route('admin.products.index', ['issue' => 'no_offers']),
            ],
            'no_images' => [
                'count' => Product::where('status', Product::STATUS_ACTIVE)->doesntHave('images')->count(),
                'label' => 'active products without photos',
                'url' => route('admin.products.index', ['issue' => 'no_images']),
            ],
            'out_of_stock' => [
                'count' => Product::where('status', Product::STATUS_ACTIVE)->where('in_stock', false)->count(),
                'label' => 'active products out of stock everywhere',
                'url' => route('admin.products.index', ['issue' => 'out_of_stock']),
            ],
            'seo' => [
                'count' => Product::where('status', Product::STATUS_ACTIVE)
                    ->where(fn ($q) => $q->whereNull('description')->orWhereRaw('CHAR_LENGTH(description) < 150'))->count(),
                'label' => 'products with thin descriptions (weak for SEO)',
                'url' => route('admin.products.index', ['issue' => 'thin']),
            ],
        ], fn ($a) => $a['count'] > 0);
    }
}

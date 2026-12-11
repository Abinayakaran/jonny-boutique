<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Marketplace;
use App\Http\Controllers\Controller;
use App\Models\MarketplaceListing;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Overview of all marketplace links: coverage per marketplace, unverified links and stale prices.
 * (Automatic seller-account connections via official APIs are part of Stage 3.)
 */
class MarketplaceController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'marketplace' => ['nullable', Rule::enum(Marketplace::class)],
            'filter' => ['nullable', Rule::in(['unverified', 'stale', 'out_of_stock', 'inactive'])],
        ]);
        $staleDays = (int) config('admin.stale_price_days');

        $listings = MarketplaceListing::query()
            ->whereNull('product_variant_id')
            ->with(['product:id,name,slug,status', 'product.primaryImage'])
            ->whereHas('product')
            ->when($filters['marketplace'] ?? null, fn ($q, $m) => $q->where('marketplace', $m))
            ->when($filters['filter'] ?? null, fn ($q, $f) => match ($f) {
                'unverified' => $q->where('is_active', true)->where('is_verified', false),
                'stale' => $q->where('is_active', true)->where(fn ($w) => $w->whereNull('last_checked_at')->orWhere('last_checked_at', '<', now()->subDays($staleDays))),
                'out_of_stock' => $q->where('in_stock', false),
                'inactive' => $q->where('is_active', false),
            })
            ->orderBy('last_checked_at')
            ->paginate(40)
            ->withQueryString();

        $summary = MarketplaceListing::whereNull('product_variant_id')
            ->whereHas('product')
            ->selectRaw('marketplace, COUNT(*) total, SUM(is_active) active, SUM(is_verified) verified, SUM(in_stock) in_stock,
                         SUM(last_checked_at IS NULL OR last_checked_at < ?) stale, AVG(price) avg_price, SUM(clicks_count) clicks', [now()->subDays($staleDays)])
            ->groupBy('marketplace')->get()->keyBy(fn ($r) => $r->getRawOriginal('marketplace'));

        return view('admin.marketplaces', compact('listings', 'summary', 'filters', 'staleDays'));
    }
}

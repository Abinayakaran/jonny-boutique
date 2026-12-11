<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\Shop\Inventory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Stock for every size in one place: see what is low or sold out and update counts in bulk. */
class StockController extends Controller
{
    public function index(Request $request): View
    {
        $low = (int) config('shop.low_stock');
        $filter = in_array($request->query('show'), ['low', 'out', 'online'], true) ? $request->query('show') : 'all';
        $search = trim((string) $request->query('q', ''));

        $products = Product::query()
            ->whereHas('variants')
            ->with(['variants', 'primaryImage', 'category:id,name'])
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('sku', 'like', '%'.addcslashes(strtoupper($search), '%_\\').'%')))
            ->when($filter === 'low', fn (Builder $q) => $q->whereHas('variants', fn ($v) => $v->whereBetween('stock', [1, $low])))
            ->when($filter === 'out', fn (Builder $q) => $q->whereHas('variants', fn ($v) => $v->where('stock', 0)))
            ->when($filter === 'online', fn (Builder $q) => $q->where('sell_online', true))
            ->orderByDesc('sell_online')->orderBy('name')
            ->paginate(20)->withQueryString();

        $variants = ProductVariant::query()->whereHas('product');
        $summary = [
            'units' => (int) (clone $variants)->sum('stock'),
            'out' => (clone $variants)->where('stock', 0)->count(),
            'low' => (clone $variants)->whereBetween('stock', [1, $low])->count(),
            'online' => Product::where('sell_online', true)->count(),
            'value' => (float) ProductVariant::query()->join('products', 'products.id', '=', 'product_variants.product_id')
                ->whereNull('products.deleted_at')->where('products.sell_online', true)
                ->selectRaw('COALESCE(SUM(product_variants.stock * products.price), 0) as v')->value('v'),
        ];

        return view('admin.stock.index', [
            'products' => $products,
            'summary' => $summary,
            'filter' => $filter,
            'search' => $search,
            'low' => $low,
            'recent' => StockMovement::with(['product:id,name', 'variant:id,size', 'user:id,name', 'order:id,number'])->latest('id')->take(8)->get(),
        ]);
    }

    /** Save every changed count on the page. A count is written only if it differs from what the page showed. */
    public function update(Request $request, Inventory $inventory): RedirectResponse
    {
        $data = $request->validate([
            'stock' => ['required', 'array'],
            'stock.*' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'stock_was' => ['array'],
            'stock_was.*' => ['nullable', 'integer', 'min:0'],
            'reason' => ['required', Rule::in(Inventory::MANUAL_REASONS)],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        $ids = array_map('intval', array_keys($data['stock']));
        $variants = ProductVariant::whereIn('id', $ids)->get()->keyBy('id');
        $changed = 0;

        foreach ($data['stock'] as $id => $value) {
            $variant = $variants->get((int) $id);
            $was = $data['stock_was'][$id] ?? null;
            if (! $variant || $value === null || ($was !== null && (int) $was === (int) $value)) {
                continue;
            }
            if ($inventory->set($variant, (int) $value, $data['reason'], $data['note'] ?? null)) {
                $changed++;
            }
        }

        return back()->with('status', $changed === 0 ? 'No stock numbers were changed.' : "Stock updated for {$changed} ".str('size')->plural($changed).'.');
    }

    public function history(Request $request): View
    {
        $movements = StockMovement::with(['product:id,name,sku', 'variant:id,size', 'user:id,name', 'order:id,number'])
            ->when($request->integer('product'), fn ($q, $id) => $q->where('product_id', $id))
            ->when(array_key_exists((string) $request->query('reason'), StockMovement::REASONS), fn ($q) => $q->where('reason', $request->query('reason')))
            ->latest('id')->paginate(40)->withQueryString();

        return view('admin.stock.history', [
            'movements' => $movements,
            'product' => $request->integer('product') ? Product::withTrashed()->find($request->integer('product'), ['id', 'name']) : null,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Customer reviews go live at once; staff can hide (and show again) or delete them here. */
class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $filter = in_array($request->query('show'), ['hidden', 'low'], true) ? $request->query('show') : null;
        $product = $request->filled('product') ? Product::withTrashed()->find((int) $request->query('product'), ['id', 'name']) : null;
        $search = trim((string) $request->query('q', ''));

        $reviews = ProductReview::query()
            ->with(['product:id,name,slug,deleted_at', 'order:id,number'])
            ->when($product, fn (Builder $q) => $q->where('product_id', $product->id))
            ->when($filter === 'hidden', fn (Builder $q) => $q->where('is_hidden', true))
            ->when($filter === 'low', fn (Builder $q) => $q->where('rating', '<=', 2))
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('title', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('body', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('author_name', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.reviews.index', [
            'reviews' => $reviews,
            'filter' => $filter,
            'product' => $product,
            'search' => $search,
            'counts' => [
                'all' => ProductReview::count(),
                'hidden' => ProductReview::where('is_hidden', true)->count(),
                'low' => ProductReview::where('rating', '<=', 2)->count(),
            ],
        ]);
    }

    public function update(Request $request, ProductReview $review): RedirectResponse
    {
        $hide = $request->boolean('hidden');
        $review->forceFill(['is_hidden' => $hide])->save();

        return back()->with('status', $hide ? 'Review hidden from the product page.' : 'Review is showing on the product page again.');
    }

    public function destroy(ProductReview $review): RedirectResponse
    {
        $review->delete();

        return back()->with('status', 'Review deleted.');
    }
}

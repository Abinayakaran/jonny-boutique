<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Services\Shop\Cart;
use App\Support\Seo\SeoData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Cart $cart): View
    {
        $lines = $cart->lines();

        return view('storefront.bag', [
            'lines' => $lines,
            'totals' => $cart->totals($lines),
            'seo' => SeoData::make('Your cart', 'Your shopping cart.')->noindex(),
        ]);
    }

    /** Add a size to the bag ("Add to cart"), or add it and go straight to checkout ("Buy now"). */
    public function store(Request $request, Cart $cart): RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.config('shop.max_quantity')],
            'buy_now' => ['nullable', 'boolean'],
        ], [
            'variant_id.required' => 'Please select a size first.',
        ]);

        $variant = $this->sellable((int) $data['variant_id']);
        if (! $variant) {
            return back()->withErrors(['variant_id' => 'Sorry, this size can no longer be bought here.']);
        }
        if ($variant->stock < 1) {
            return back()->withErrors(['variant_id' => "Size {$variant->size} has just sold out."]);
        }

        // "Add to cart" adds to what is there. "Buy now" on a size already in the cart must not add it twice.
        $inCart = $cart->quantityOf($variant->id);
        $quantity = (int) ($data['quantity'] ?? 1);
        $wanted = $request->boolean('buy_now') ? max($inCart, $quantity) : $inCart + $quantity;
        $added = $cart->put($variant, $wanted);
        $note = $added < $wanted ? " Only {$added} available, so your cart has {$added}." : '';

        if ($request->boolean('buy_now')) {
            return redirect()->route('checkout.show')->with('bag_status', trim($note) ?: null);
        }

        return back()->with('bag_status', "Added {$variant->product->name} (size {$variant->size}) to your cart.{$note}")
            ->with('bag_added', true);
    }

    public function update(Request $request, Cart $cart, int $variant): RedirectResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:'.config('shop.max_quantity')]]);

        $found = $this->sellable($variant);
        if (! $found) {
            $cart->remove($variant);

            return back()->with('bag_status', 'That item is no longer available and was removed.');
        }

        $set = $cart->put($found, (int) $data['quantity']);

        return back()->with('bag_status', $set < (int) $data['quantity'] ? "Only {$set} left in size {$found->size}." : 'Cart updated.');
    }

    public function destroy(Cart $cart, int $variant): RedirectResponse
    {
        $cart->remove($variant);

        return back()->with('bag_status', 'Removed from your cart.');
    }

    private function sellable(int $id): ?ProductVariant
    {
        $variant = ProductVariant::where('is_active', true)->with('product')->find($id);

        return $variant?->product?->isVisible() && $variant->product->isSoldOnline() ? $variant : null;
    }
}

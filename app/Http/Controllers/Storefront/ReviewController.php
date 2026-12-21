<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductReview;
use App\Services\Shop\CustomerActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Shoppers who bought a product write, update or delete their own review of it. */
class ReviewController extends Controller
{
    public function store(Request $request, string $slug): RedirectResponse
    {
        $product = Product::visible()->where('slug', $slug)->firstOrFail();
        /** @var Customer $customer */
        $customer = $request->user('customer');
        $back = $product->url().'#reviews';

        $order = $customer->purchaseOf($product);
        if (! $order) {
            return redirect()->to($back)->withErrors(['review' => 'Only shoppers who bought this product on our website can review it.'], 'review');
        }

        $data = $request->validateWithBag('review', [
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:120'],
            'body' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'rating.required' => 'Please choose a star rating.',
            'body.required' => 'Please tell other shoppers what you thought.',
            'body.min' => 'Please write at least 10 characters.',
        ]);

        $review = $product->reviews()->where('customer_id', $customer->id)->first()
            ?? (new ProductReview)->forceFill(['product_id' => $product->id, 'customer_id' => $customer->id]);
        $isNew = ! $review->exists;
        $review->fill([
            'rating' => (int) $data['rating'],
            'title' => filled($data['title'] ?? null) ? trim($data['title']) : null,
            'body' => trim($data['body']),
        ])->forceFill([
            'order_id' => $order->id,
            'author_name' => ProductReview::displayName($customer->name),
            'size' => $order->items()->where('product_id', $product->id)->value('size'),
        ])->save();
        CustomerActivityLog::record($customer, $isNew ? 'review_posted' : 'review_updated',
            ($isNew ? 'Reviewed ' : 'Edited their review of ').$product->name.' ('.$review->rating.'★)', $review);

        return redirect()->to($back)->with('review_status', $isNew ? 'Thank you! Your review is now live.' : 'Your review has been updated.');
    }

    public function destroy(Request $request, string $slug): RedirectResponse
    {
        $product = Product::visible()->where('slug', $slug)->firstOrFail();
        if ($review = $product->reviews()->where('customer_id', $request->user('customer')->id)->first()) {
            $review->delete();
            CustomerActivityLog::record($request->user('customer'), 'review_deleted', 'Deleted their review of '.$product->name);
        }

        return redirect()->to($product->url().'#reviews')->with('review_status', 'Your review has been deleted.');
    }
}

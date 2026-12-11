<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Seo\SeoData;
use Illuminate\View\View;

/** The customer's order page, reached through a signed link (no account needed). */
class OrderController extends Controller
{
    public function show(string $number): View
    {
        $order = Order::where('number', $number)->with('items')->firstOrFail();

        return view('storefront.order', [
            'order' => $order,
            'seo' => SeoData::make('Order '.$order->number, 'Your order.')->noindex(),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Support\Seo\SeoData;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function __invoke(): View
    {
        return view('storefront.wishlist', [
            'seo' => SeoData::make('Your wishlist')->canonical(route('wishlist'))->noindex(),
        ]);
    }
}

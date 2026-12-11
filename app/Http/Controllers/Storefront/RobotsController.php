<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        // Only production is crawlable; staging/local must never be indexed.
        $lines = app()->environment('production')
            ? [
                'User-agent: *',
                'Disallow: /go/',
                'Disallow: /search',
                'Disallow: /wishlist',
                'Disallow: /api/',
                'Disallow: /admin',
                'Disallow: /*?*sort=',
                'Disallow: /*?*size=',
                'Disallow: /*?*colour=',
                'Disallow: /*?*marketplace=',
                'Disallow: /*?*min=',
                'Disallow: /*?*max=',
                'Disallow: /*?*in_stock=',
                'Allow: /',
                '',
                'Sitemap: '.route('sitemap.index'),
            ]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}

<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\Seo\SeoData;
use App\Support\Seo\StructuredData;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(string $slug): View|RedirectResponse
    {
        $page = Page::where('is_published', true)->where('slug', $slug)->first();

        if (! $page) {
            $moved = Page::findByOldSlug($slug);
            abort_unless($moved?->is_published, 404);

            return redirect()->to($moved->url(), 301);
        }

        $crumbs = [['name' => 'Home', 'url' => url('/')], ['name' => $page->title, 'url' => $page->url()]];

        $seo = SeoData::make($page->meta_title ?: $page->title, $page->seoDescription())
            ->canonical($page->url())
            ->schema(StructuredData::breadcrumbs($crumbs));

        if ($page->noindex) {
            $seo->noindex();
        }

        $view = ['about-us' => 'storefront.about', 'contact-us' => 'storefront.contact'][$page->slug] ?? 'storefront.page';

        return view($view, compact('page', 'crumbs', 'seo'));
    }
}

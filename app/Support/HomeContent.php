<?php

namespace App\Support;

use App\Models\Media;
use App\Models\Setting;

/**
 * Admin-editable home page content: every section's wording, visibility and photographs.
 *
 * Values live in the settings table under "home_*" keys (images store a Media id). Each field has a
 * sensible default, so the page is complete before anything is edited.
 */
class HomeContent
{
    /**
     * section => [label, help, fields]; field => [type, label, default, max]
     * Types: toggle, text, textarea, image.
     */
    public const SECTIONS = [
        'announce' => ['Announcement bar', 'The scrolling strip at the very top of every page. Leave a line empty to hide it.', [
            'announce_show' => ['toggle', 'Show the announcement bar', '1'],
            'announce_1' => ['text', 'Message 1', 'Amazon, Flipkart & Meesho prices side by side', 90],
            'announce_2' => ['text', 'Message 2', 'Free size check — no login needed', 90],
            'announce_3' => ['text', 'Message 3', 'Buy here with Razorpay, or on the marketplace you choose', 90],
            'announce_4' => ['text', 'Message 4', 'Save favourites to your wishlist — no account needed', 90],
        ]],
        'hero' => ['Hero photos', 'The model photo in the colour circle on the dark hero. A photo with a transparent background (a PNG cut-out of the model) stands free in front of the circle with leaves around it; an ordinary photo is shown in an arched frame. The headline, text and button come from the first Home banner; the second banner becomes the dark promo under Best sellers, the third a light promo further down.', [
            'hero_stats_show' => ['toggle', 'Show the three feature points under the button', '1'],
            'hero_feature_1' => ['text', 'Feature point 1', 'Real product photos', 30],
            'hero_feature_2' => ['text', 'Feature point 2', 'Compare 3 marketplaces', 30],
            'hero_feature_3' => ['text', 'Feature point 3', 'Free size check', 30],
            'hero_image_1' => ['image', 'Model photo (a transparent PNG cut-out looks best)'],
            'hero_caption_1' => ['text', 'Photo description (for screen readers and Google)', '', 60],
            'promo_script' => ['text', 'Handwritten line on the promo banner', 'Fashion for every you', 40],
        ]],
        'categories' => ['Shop by category', 'Each category’s tile photo is set on the category itself (Categories › Edit › Photo).', [
            'categories_show' => ['toggle', 'Show this section', '1'],
            'categories_heading' => ['text', 'Heading', 'Shop by category', 60],
            'categories_text' => ['text', 'Sub-heading', 'Kurtas, sets, dresses and shirts, each priced on three marketplaces.', 120],
        ]],
        'how' => ['How it works', 'The three numbered step cards.', [
            'how_show' => ['toggle', 'Show this section', '1'],
            'how_eyebrow' => ['text', 'Small heading', 'How it works', 40],
            'how_heading' => ['text', 'Heading', 'Three steps to the right price', 80],
            'how_1_title' => ['text', 'Step 1 title', 'Find your style', 40],
            'how_1_text' => ['textarea', 'Step 1 text', 'Browse kurtas, dresses, tops and shirts, or search for exactly what you have in mind.', 200],
            'how_2_title' => ['text', 'Step 2 title', 'Check size & compare', 40],
            'how_2_text' => ['textarea', 'Step 2 text', 'Get a free size suggestion from the garment’s own measurements, and see every marketplace price side by side.', 200],
            'how_3_title' => ['text', 'Step 3 title', 'Choose where you shop', 40],
            'how_3_text' => ['textarea', 'Step 3 text', 'Order from our listing on Amazon, Flipkart or Meesho. The marketplace takes care of payment, delivery and returns.', 200],
        ]],
        'featured' => ['Featured styles', 'Featured products in an even row. Upload a lifestyle photo to show the first one large, with that photo, beside four smaller cards.', [
            'featured_show' => ['toggle', 'Show this section', '1'],
            'featured_heading' => ['text', 'Heading', 'The featured edit', 60],
            'featured_image' => ['image', 'Large feature photo (optional)'],
        ]],
        'deals' => ['Best deals', 'Products whose lowest price is below MRP, biggest discount first.', [
            'deals_show' => ['toggle', 'Show this section', '1'],
            'deals_eyebrow' => ['text', 'Small heading', 'Lowest prices across marketplaces', 60],
            'deals_heading' => ['text', 'Heading', 'This week’s best prices', 60],
        ]],
        'fit' => ['Smart Fit banner', 'Links to a product that has a verified size chart. Hidden when none has one.', [
            'fit_show' => ['toggle', 'Show this section', '1'],
            'fit_eyebrow' => ['text', 'Small heading', 'Smart Fit · your personal size guide', 60],
            'fit_heading' => ['text', 'Heading', 'Your perfect fit, made effortless.', 80],
            'fit_text' => ['textarea', 'Text', 'Share a few simple measurements, or those of a piece you already love, and we’ll gently match them to this garment’s own size chart. It’s free, stays private on your phone and needs no login.', 260],
            'fit_image' => ['image', 'Photo (optional — replaces the size scale)'],
        ]],
        'new' => ['New arrivals', 'The eight most recently published products.', [
            'new_show' => ['toggle', 'Show this section', '1'],
            'new_heading' => ['text', 'Heading', 'New arrivals', 60],
        ]],
        'popular' => ['Best sellers', 'The four most popular styles, ranked by product views and marketplace clicks.', [
            'popular_show' => ['toggle', 'Show this section', '1'],
            'popular_heading' => ['text', 'Heading', 'Our best sellers', 60],
            'popular_text' => ['textarea', 'Text', 'The styles shoppers open and compare most this month.', 200],
        ]],
        'footer' => ['Footer', 'The name beside the logo at the bottom of every page.', [
            'footer_wordmark' => ['text', 'Footer name', 'Style Journey', 30],
        ]],
    ];

    /** Per-request memo, held in the container so it never leaks between requests or tests. */
    private static function memo(): \ArrayObject
    {
        $app = app();
        if (! $app->bound('home-content.memo')) {
            $app->instance('home-content.memo', new \ArrayObject);
        }

        return $app->make('home-content.memo');
    }

    /** @return array<string,array> key => field definition */
    public static function fields(): array
    {
        return collect(self::SECTIONS)->flatMap(fn ($section) => $section[2])->all();
    }

    public static function key(string $field): string
    {
        return 'home_'.$field;
    }

    public static function get(string $field): string
    {
        $memo = self::memo();
        $values = $memo['values'] ??= Setting::allValues();
        $def = self::fields()[$field] ?? null;

        return (string) ($values[self::key($field)] ?? $def[2] ?? '');
    }

    public static function on(string $field): bool
    {
        return self::get($field) === '1';
    }

    public static function image(string $field): ?Media
    {
        $id = (int) self::get($field);
        if (! $id) {
            return null;
        }
        $memo = self::memo();
        $memo['media'] ??= Media::whereIn('id', collect(self::fields())
            ->filter(fn ($f) => $f[0] === 'image')->keys()
            ->map(fn ($k) => (int) self::get($k))->filter()->values())->get()->keyBy('id');

        return $memo['media']->get($id);
    }

    /** @return array<int,string> non-empty announcement lines */
    public static function announcements(): array
    {
        return self::on('announce_show')
            ? array_values(array_filter(array_map(fn ($i) => self::get("announce_{$i}"), [1, 2, 3, 4]), fn ($t) => trim($t) !== ''))
            : [];
    }

    /** Reset the per-request memo (after saving, and between tests). */
    public static function flush(): void
    {
        self::memo()->exchangeArray([]);
    }
}

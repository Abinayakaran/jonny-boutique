<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Observers\CatalogCacheObserver;
use App\Services\Media\ProductImageService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Replaces the generated demo garment drawings with real photographs, and reshapes the demo catalogue so
 * every visible product matches its photo (name, colour, fabric, copy). Demo products that have no
 * matching photograph are set to draft, so nothing on the storefront shows a drawing.
 *
 * The photos are openly licensed stand-ins (credits in demo-photos/products/credits.json and on the
 * "Photo credits" page). Replace them with the boutique's own product photos before launch.
 */
class DemoProductPhotoSeeder extends Seeder
{
    /** sku => [category slug, name, colour, hex, fabric, short description, photos] */
    private const CATALOGUE = [
        'JB-K001' => ['kurtas', 'Mustard Straight Kurta', 'Mustard', '#c8901e', 'Cotton',
            'A straight-cut mustard kurta with three-quarter sleeves and side slits. Easy over jeans or leggings.',
            ['products/yellow-kurti.jpg']],
        'JB-K003' => ['kurtas', 'Green Anarkali with Zari Border', 'Leaf Green', '#4f7a2d', 'Chanderi',
            'A full-length angrakha anarkali in leaf green, finished with a wide woven zari border at the hem.',
            ['products/anarkali-a.jpg', 'products/anarkali-b.jpg']],
        'JB-T013' => ['tops', 'Lime Collared Tunic', 'Lime', '#9fc43a', 'Cotton',
            'A sleeveless tunic with a notched collar and a relaxed fit, long enough to wear over denim.',
            ['products/green-kurti.jpg']],
        'JB-S006' => ['kurta-sets', 'Navy Kurta & Palazzo Set', 'Navy', '#24306b', 'Cotton Silk',
            'A navy kurta with sheer sleeves, paired with wide palazzos in a gold-toned panel weave.',
            ['products/navy-palazzo.jpg']],
        'JB-D009' => ['dresses', 'Pink Puff-Sleeve Midi Dress', 'Pink', '#e07ba0', 'Chanderi',
            'A square-neck midi dress with puff sleeves and a softly gathered skirt that moves as you walk.',
            ['products/pink-dress-a.jpg', 'products/pink-dress-b.jpg']],
        'JB-D010' => ['dresses', 'Lavender Gathered Midi Dress', 'Lavender', '#8f84c9', 'Cotton Voile',
            'A V-neck midi with a gathered empire waist and long sleeves, light enough for warm days.',
            ['products/purple-dress.jpg']],
        'JB-D011' => ['dresses', 'Aqua Organza-Sleeve Dress', 'Aqua', '#8fd3d8', 'Organza',
            'A knee-length aqua dress with sheer bishop sleeves and an easy A-line shape.',
            ['products/blue-dress.jpg']],
        'JB-D012' => ['dresses', 'Magenta Strappy Jumpsuit', 'Magenta', '#9c2a7a', 'Cotton Silk',
            'A wide-leg jumpsuit with thin straps and a contrast woven hem. One piece, fully dressed.',
            ['products/jumpsuit-a.jpg', 'products/jumpsuit-b.jpg']],
        'JB-S017' => ['shirts', 'Pale Pink Oxford Shirt', 'Pale Pink', '#f2d6dc', 'Cotton Oxford',
            'A classic pale pink oxford shirt with a cutaway collar. Smart with chinos, easy with denim.',
            ['products/pink-shirt.jpg']],
        'JB-S019' => ['shirts', 'Blue Gingham Check Shirt', 'Blue Check', '#5f7fb8', 'Cotton',
            'A blue and white gingham shirt in soft cotton, cut for a regular fit.',
            ['products/check-shirt.jpg']],
        'JB-S018' => ['shirts', 'White Linen Shirt', 'White', '#f4f1ea', 'Linen',
            'A crisp white linen shirt with a spread collar. Breathable and better with every wash.',
            ['products/white-shirts.webp']],
        'JB-K021' => ['mens-kurtas', 'Sky Blue Cotton Kurta', 'Sky Blue', '#b9c9de', 'Cotton',
            'A sky blue kurta with a band collar and a concealed button placket. Clean, cool and easy.',
            ['sky-blue-kurta.jpg']],
        'JB-K022' => ['mens-kurtas', 'Cream Chikan Kurta', 'Cream', '#efe6cf', 'Cotton',
            'An off-white cotton kurta with hand chikan embroidery and carved sandalwood buttons.',
            ['kurta-buttons.jpg']],
    ];

    public function run(ProductImageService $images): void
    {
        $dir = __DIR__.'/demo-photos/';
        $keep = [];

        foreach (self::CATALOGUE as $sku => [$catSlug, $name, $colour, $hex, $fabric, $short, $photos]) {
            $product = Product::with('images')->where('sku', $sku)->first();
            $category = Category::where('slug', $catSlug)->first();
            if (! $product || ! $category) {
                continue;
            }
            $keep[] = $product->id;

            DB::transaction(function () use ($product, $category, $name, $colour, $hex, $fabric, $short, $photos, $images, $dir) {
                $product->update([
                    'category_id' => $category->id,
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'colour' => $colour,
                    'colour_hex' => $hex,
                    'fabric' => $fabric,
                    'short_description' => $short,
                    'description' => '<p>'.e($short).'</p><p>Check the size chart before you buy, and compare the price on each marketplace — checkout, delivery and returns are handled by the store you choose.</p>',
                    'meta_title' => null,
                    'meta_description' => null,
                    'status' => Product::STATUS_ACTIVE,
                ]);

                // Swap the drawings for the photographs (only when the product still has generated images).
                foreach ($product->images as $old) {
                    $images->delete($old);
                }
                foreach ($photos as $i => $file) {
                    $images->storeFromFile($product, $dir.$file, $i === 0 ? $name : "{$name} – another view", $i);
                }
            });
        }

        // Everything without a matching photograph is hidden rather than shown as a drawing.
        if ($keep) {
            Product::whereNotIn('id', $keep)->where('status', Product::STATUS_ACTIVE)->update(['status' => Product::STATUS_DRAFT]);
        }

        $this->creditsPage($dir.'products/credits.json');
        CatalogCacheObserver::flush();
    }

    /** CC BY / BY-SA photos must be credited: one page, linked from the footer. */
    private function creditsPage(string $file): void
    {
        $credits = json_decode((string) file_get_contents($file), true) ?: [];
        $rows = collect($credits)->map(function (array $c) {
            $licence = strtoupper(str_replace('-', ' ', $c['license'])) === 'CC0' || $c['license'] === 'cc0'
                ? 'CC0 (public domain)'
                : 'CC '.strtoupper($c['license']).' '.$c['version'];

            return '<li>“'.e($c['title']).'” by '.e($c['creator'] ?: 'unknown').' — '.e($licence).' — <a href="'.e($c['page']).'" rel="nofollow noopener">source</a></li>';
        })->implode('');

        Page::updateOrCreate(['slug' => 'photo-credits'], [
            'title' => 'Photo credits',
            'body' => '<p>Some product and home-page photographs are openly licensed images used with thanks. Photos from Wikimedia Commons marked public domain or CC0 need no credit; they are listed in the project repository.</p><ul>'.$rows.'</ul><p>The model photos on the home page banners are cut from two of these photographs (the magenta jumpsuit and the green anarkali) with the background removed. These edited versions are shared under the same CC BY-SA 2.0 licence.</p>',
            'is_published' => true,
            'show_in_footer' => true,
            'noindex' => true,
        ]);
    }
}

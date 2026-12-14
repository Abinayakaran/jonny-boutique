<?php

namespace Database\Seeders;

use App\Enums\Marketplace;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Services\Media\DemoGarmentRenderer;
use App\Services\Media\ProductImageService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * ILLUSTRATIVE demo catalogue so the storefront can be reviewed before real products are added.
 * Marketplace links point to marketplace SEARCH pages (not invented product IDs), are marked
 * unverified, and must be replaced with the boutique's real listing URLs in the admin.
 */
class DemoCatalogSeeder extends Seeder
{
    private const SIZES_WOMEN = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
    private const SIZES_MEN = ['S', 'M', 'L', 'XL', 'XXL'];

    public function run(ProductImageService $images, DemoGarmentRenderer $renderer): void
    {
        Storage::disk('public')->deleteDirectory('products');

        $women = Category::create([
            'name' => 'Women', 'sort_order' => 1,
            'description' => "Discover Style Journey's women's collection – breathable cotton kurtas, easy everyday tops, flowing midi dresses and coordinated kurta sets. Every piece is designed in-house and listed on Amazon, Flipkart and Meesho, so you can compare prices and buy from the marketplace you trust.",
            'meta_title' => "Women's Ethnic & Western Wear – Kurtas, Dresses, Tops",
        ]);
        $men = Category::create([
            'name' => 'Men', 'sort_order' => 2,
            'description' => "Men's shirts and kurtas from Style Journey in breathable linen and cotton. Compare prices across Amazon, Flipkart and Meesho and choose where to buy.",
            'meta_title' => "Men's Shirts & Kurtas – Linen and Cotton",
        ]);

        $cats = [];
        foreach ([
            [$women, 'Kurtas', 'kurta', "Cotton and rayon kurtas for women – straight, A-line and anarkali cuts for office, festive and everyday wear. Breathable fabrics, comfortable fits and sizes from XS to XXL."],
            [$women, 'Kurta Sets', 'set', 'Kurta sets with matching pants and dupattas – coordinated festive and casual looks, ready to wear.'],
            [$women, 'Dresses', 'dress', 'Midi, maxi and fit-and-flare dresses for brunch, work and evenings out. Easy, flattering silhouettes in soft fabrics.'],
            [$women, 'Tops', 'top', 'Everyday tops and tunics for women – cotton, linen-blend and printed styles that pair with jeans or palazzos.'],
            [$men, 'Shirts', 'shirt', "Men's casual and formal shirts in linen and cotton – regular and slim fits for work and weekends."],
            [$men, 'Men\'s Kurtas', 'kurta', "Men's cotton and silk-blend kurtas for festivals, weddings and everyday comfort."],
        ] as $i => [$parent, $name, $style, $desc]) {
            $cats[$style.$i] = ['model' => Category::create([
                'parent_id' => $parent->id, 'name' => $name, 'sort_order' => $i, 'description' => $desc,
            ]), 'style' => $style, 'gender' => $parent->is($women) ? 'women' : 'men'];
        }

        $colours = [
            'Sage Green' => '#5b7f6c', 'Dusty Rose' => '#c48b84', 'Indigo' => '#36457a', 'Mustard' => '#c99a2e',
            'Ivory' => '#e9e2d0', 'Maroon' => '#6e2a35', 'Teal' => '#2e6f73', 'Plum' => '#64485e',
            'Charcoal' => '#3d4144', 'Sky Blue' => '#7da7cf', 'Terracotta' => '#b5653f', 'Olive' => '#6b6b3a',
        ];
        $fabrics = ['Cotton', 'Rayon', 'Linen Blend', 'Cotton Silk', 'Pure Linen', 'Georgette', 'Modal'];
        $names = [
            'kurta' => ['Classic Cotton Kurta', 'Block Print A-Line Kurta', 'Straight Fit Chikankari Kurta', 'Anarkali Flared Kurta', 'Everyday Rayon Kurta'],
            'set' => ['Festive Kurta Set with Dupatta', 'Printed Kurta & Palazzo Set', 'Cotton Kurta Pant Set'],
            'dress' => ['Tiered Midi Dress', 'Wrap Maxi Dress', 'Fit and Flare Dress', 'Smocked Summer Dress'],
            'top' => ['Everyday Cotton Top', 'Puff Sleeve Tunic Top', 'Embroidered Yoke Top', 'Linen Blend Shirt Top'],
            'shirt' => ['Linen Casual Shirt', 'Mandarin Collar Shirt', 'Oxford Cotton Shirt', 'Printed Resort Shirt'],
        ];

        $n = 0;
        $colourKeys = array_keys($colours);

        foreach ($cats as $entry) {
            $category = $entry['model'];
            $style = $entry['style'];
            $pool = $entry['gender'] === 'men' && $style === 'kurta'
                ? ['Festive Silk Blend Kurta', 'Classic Men\'s Cotton Kurta', 'Pathani Style Kurta']
                : $names[$style];

            foreach ($pool as $k => $baseName) {
                $n++;
                $colour = $colourKeys[($n * 5 + $k) % count($colourKeys)];
                // Keep the fabric consistent with the product name (e.g. "Linen Casual Shirt" is linen).
                $byKeyword = ['Linen' => 'Linen', 'Cotton' => 'Cotton', 'Silk' => 'Silk Blend', 'Rayon' => 'Rayon', 'Chikankari' => 'Cotton', 'Oxford' => 'Cotton'];
                $fabric = collect($byKeyword)->first(fn ($f, $word) => Str::contains($baseName, $word)) ?? $fabrics[$n % count($fabrics)];
                $mrp = [999, 1299, 1499, 1799, 2199, 2499][$n % 6];
                $isMen = $entry['gender'] === 'men';

                $product = Product::create([
                    'category_id' => $category->id,
                    'name' => "{$baseName}",
                    'sku' => sprintf('JB-%s%03d', strtoupper(substr($style, 0, 1)), $n),
                    'gender' => $entry['gender'],
                    'colour' => $colour,
                    'colour_hex' => $colours[$colour],
                    'fabric' => $fabric,
                    'care' => 'Gentle machine wash cold. Do not bleach. Dry in shade.',
                    'mrp' => $mrp,
                    'short_description' => "A {$colour} {$fabric} ".Str::lower($baseName)." with a comfortable, ".($isMen ? 'regular' : 'relaxed').' fit for everyday wear.',
                    'description' => "<p>The <strong>{$baseName}</strong> in {$colour} is cut from soft {$fabric} that stays breathable through long days. "
                        .'It is finished with neat seams and a comfortable '.($isMen ? 'regular fit' : 'easy silhouette').' that works for work, outings and festive occasions.</p>'
                        .'<h3>Highlights</h3><ul>'
                        ."<li>Fabric: {$fabric}</li><li>Colour: {$colour}</li>"
                        .'<li>Fit: '.($isMen ? 'Regular' : 'Relaxed').'</li><li>Occasion: Casual, office and festive</li></ul>'
                        .'<p>Compare prices across Amazon, Flipkart and Meesho, then buy on the marketplace you prefer.</p>',
                    'status' => Product::STATUS_ACTIVE,
                    'is_featured' => $n % 3 === 0,
                    'published_at' => now()->subDays(60 - $n),
                ]);

                foreach ($isMen ? self::SIZES_MEN : self::SIZES_WOMEN as $s => $size) {
                    $product->variants()->create(['sku' => "{$product->sku}-{$size}", 'size' => $size, 'sort_order' => $s]);
                }

                for ($v = 0; $v < 3; $v++) {
                    $images->storeFromGd(
                        $product,
                        $renderer->render($style, $colours[$colour], $v),
                        "{$product->name} in {$colour}".['', ' – side view', ' – detail'][$v],
                        $v,
                    );
                }

                $query = urlencode("Style Journey {$baseName} {$colour}");
                $base = $mrp * [0.55, 0.62, 0.7][$n % 3];
                $offers = [
                    Marketplace::Amazon->value => ['url' => "https://www.amazon.in/s?k={$query}", 'price' => round($base + 40, -1) - 1],
                    Marketplace::Flipkart->value => ['url' => "https://www.flipkart.com/search?q={$query}", 'price' => round($base, -1) - 1],
                    Marketplace::Meesho->value => ['url' => "https://www.meesho.com/search?q={$query}", 'price' => round($base - 30, -1) - 1],
                ];

                foreach ($offers as $marketplace => $offer) {
                    // Not every product is on every marketplace (realistic), and some are out of stock.
                    if ($marketplace === 'meesho' && $n % 4 === 0) {
                        continue;
                    }
                    $product->listings()->create([
                        'marketplace' => $marketplace,
                        'url' => $offer['url'],
                        'price' => $offer['price'],
                        'mrp' => $mrp,
                        'in_stock' => ! ($marketplace === 'amazon' && $n % 7 === 0),
                        'is_verified' => false,
                        'last_checked_at' => now()->subHours($n % 20 + 1),
                    ]);
                }
            }
        }

        Banner::insert([
            ['eyebrow' => 'The new collection', 'title' => 'Everyday elegance.', 'subtitle' => 'Kurtas, dresses and tops made for every occasion – compare prices and buy on your favourite marketplace.', 'cta_label' => 'Shop women', 'cta_url' => $women->url(), 'theme' => 'sand', 'sort_order' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['eyebrow' => 'Festive edit', 'title' => 'Kurta sets that celebrate.', 'subtitle' => 'Coordinated sets with dupattas and palazzos, ready for every festival.', 'cta_label' => 'Explore kurta sets', 'cta_url' => $cats['set1']['model']->url(), 'theme' => 'plum', 'sort_order' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['eyebrow' => 'For him', 'title' => 'Linen shirts, easy weekends.', 'subtitle' => 'Breathable linen and cotton shirts in relaxed and slim fits.', 'cta_label' => 'Shop men', 'cta_url' => $men->url(), 'theme' => 'sage', 'sort_order' => 3, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        foreach ([
            ['About Us', '<p>Style Journey designs comfortable, everyday clothing for women and men. Our products are sold on Amazon, Flipkart and Meesho – this website helps you compare prices and choose where to buy.</p>'],
            ['How Buying Works', '<p>Every product page shows the price on each marketplace where it is listed. Tap <strong>Buy on Amazon</strong>, <strong>Buy on Flipkart</strong> or <strong>Buy on Meesho</strong> and you will be taken to our listing on that marketplace to complete your purchase.</p><p>Payment, delivery, returns and refunds are handled by the marketplace you buy from, under its own policies.</p>'],
            ['Privacy Policy', '<p>Style Journey collects information such as your name, email, phone number, address, order details, device information and website activity to fulfil orders, provide support, prevent fraud and meet legal obligations.</p><p>Necessary information may be shared with payment, delivery, hosting and technology partners or authorities where legally required. We do not sell personal information. Payments are processed by Razorpay; we do not directly store full card numbers, CVVs or UPI PINs.</p><p>We use reasonable security safeguards and retain data only as needed or legally required. Customers may request access, correction, erasure, consent withdrawal, nomination and grievance resolution, as applicable under Indian data protection law. Marketing consent may be withdrawn at any time. Purchases are intended for adults; applicable parental consent rules are followed for children’s data.</p><p>Privacy requests: <a href="mailto:janakiramanchand2000@gmail.com">janakiramanchand2000@gmail.com</a> | Phone / WhatsApp: <a href="tel:+919597220346">+91 95972 20346</a>. This policy may be updated when our practices or legal requirements change.</p>'],
            ['Terms of Use', '<p>Prices and availability shown on this website are provided for comparison and may change on the marketplace at any time. The price, size, colour and stock shown on the marketplace at checkout apply.</p>'],
            ['Contact Us', '<p>Questions about a product? Write to us using the contact details in the footer. For questions about an order, please contact the marketplace you purchased from.</p>'],
        ] as [$title, $body]) {
            Page::create(['title' => $title, 'body' => $body]);
        }
    }
}

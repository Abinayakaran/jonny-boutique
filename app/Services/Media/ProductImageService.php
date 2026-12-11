<?php

namespace App\Services\Media;

use App\Models\Product;
use App\Models\ProductImage;
use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Turns one source image into responsive, SEO-named WebP renditions (4:5 portrait crop).
 * Files: products/{id}/{product-slug}-{rand}-{width}.webp — descriptive names help Google Images.
 */
class ProductImageService
{
    public const WIDTHS = [200, 400, 800, 1200];
    public const RATIO = 1.25; // height / width (4:5)
    private const QUALITY = 80;

    public function storeFromFile(Product $product, string $sourcePath, ?string $alt = null, int $sortOrder = 0): ProductImage
    {
        return $this->storeFromGd($product, $this->load($sourcePath), $alt, $sortOrder);
    }

    public function storeFromGd(Product $product, GdImage $source, ?string $alt = null, int $sortOrder = 0): ProductImage
    {
        $master = $this->cropToRatio($source);
        $masterWidth = imagesx($master);
        $base = 'products/'.$product->id.'/'.Str::limit(Str::slug($product->name), 60, '').'-'.Str::lower(Str::random(6));
        $disk = Storage::disk('public');
        $written = [];

        foreach (self::WIDTHS as $width) {
            if ($width > $masterWidth && $written) {
                break;
            }
            $w = min($width, $masterWidth);
            $h = (int) round($w * self::RATIO);
            $canvas = imagecreatetruecolor($w, $h);
            imagecopyresampled($canvas, $master, 0, 0, 0, 0, $w, $h, $masterWidth, imagesy($master));

            ob_start();
            imagewebp($canvas, null, self::QUALITY);
            $disk->put("{$base}-{$width}.webp", ob_get_clean(), 'public');
            imagedestroy($canvas);
            $written[] = $width;
        }

        $largest = min(max($written), $masterWidth);

        return $product->images()->create([
            'path' => $base,
            'alt' => Str::limit($alt ?: trim($product->name.' '.($product->colour ? '– '.$product->colour : '')), 160, ''),
            'width' => $largest,
            'height' => (int) round($largest * self::RATIO),
            'widths' => $written,
            'sort_order' => $sortOrder,
        ]);
    }

    public function delete(ProductImage $image): void
    {
        foreach ($image->widths as $w) {
            Storage::disk('public')->delete("{$image->path}-{$w}.webp");
        }
        $image->delete();
    }

    private function load(string $path): GdImage
    {
        return ImageDecoder::load($path);
    }

    /** Centre-crop to 4:5 on a white background (handles transparent PNGs). */
    private function cropToRatio(GdImage $src): GdImage
    {
        $sw = imagesx($src);
        $sh = imagesy($src);

        if ($sh / $sw > self::RATIO) {
            $cw = $sw;
            $ch = (int) round($sw * self::RATIO);
        } else {
            $ch = $sh;
            $cw = (int) round($sh / self::RATIO);
        }

        $out = imagecreatetruecolor($cw, $ch);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopy($out, $src, 0, 0, (int) (($sw - $cw) / 2), (int) (($sh - $ch) / 2), $cw, $ch);

        return $out;
    }
}

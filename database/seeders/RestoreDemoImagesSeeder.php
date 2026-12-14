<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\ProductImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Uploaded photos live in storage/app/public, which is not in git. After cloning the repo and importing a
 * database dump, every image row points at a file that is not there. This recreates those files at the
 * exact paths the database expects:
 *   - from the bundled demo photos (database/seeders/demo-photos) where the row is one of the demo images;
 *   - otherwise as a branded placeholder (navy + gold, with the product name).
 * Existing files are never overwritten.
 *
 *   php artisan db:seed --class=RestoreDemoImagesSeeder
 */
class RestoreDemoImagesSeeder extends Seeder
{
    private string $photos;
    private int $restored = 0;
    private int $placeholders = 0;

    public function run(): void
    {
        $this->photos = database_path('seeders/demo-photos');
        $catalogue = (new \ReflectionClassConstant(DemoProductPhotoSeeder::class, 'CATALOGUE'))->getValue();

        foreach (Media::all() as $media) {
            $source = $this->findPhoto((string) $media->original_name, (bool) $media->is_cutout);
            $this->writeRenditions($media->path, (array) $media->widths, $media->width, $media->height, $source, $media->alt ?? 'Style Journey', (bool) $media->is_cutout);
        }

        foreach (ProductImage::with('product:id,sku,name')->get() as $image) {
            $photos = $catalogue[$image->product?->sku][6] ?? [];
            $file = $photos[$image->sort_order] ?? null;
            $source = $file && is_file("{$this->photos}/{$file}") ? "{$this->photos}/{$file}" : null;
            $this->writeRenditions($image->path, (array) $image->widths, $image->width, $image->height, $source, $image->product?->name ?? $image->alt, false);
        }

        $this->command?->info("Restored {$this->restored} photo files and {$this->placeholders} placeholder files.");
    }

    private function findPhoto(string $name, bool $cutout): ?string
    {
        if ($name === '') {
            return null;
        }
        foreach ($cutout ? ['cutouts', '', 'products'] : ['', 'products', 'cutouts'] as $dir) {
            $path = rtrim("{$this->photos}/{$dir}", '/')."/{$name}";
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /** @param array<int,int> $widths */
    private function writeRenditions(string $base, array $widths, int $width, int $height, ?string $source, string $label, bool $transparent): void
    {
        $disk = Storage::disk('public');
        $missing = array_values(array_filter($widths, fn ($w) => ! $disk->exists("{$base}-{$w}.webp")));
        if (! $missing || $width < 1 || $height < 1) {
            return;
        }

        $master = $source ? $this->load($source) : null;
        $ratio = $height / $width;

        foreach ($missing as $w) {
            $h = max(1, (int) round($w * $ratio));
            $canvas = $master ? $this->cover($master, $w, $h, $transparent) : $this->placeholder($w, $h, $label);
            ob_start();
            imagewebp($canvas, null, 82);
            $disk->put("{$base}-{$w}.webp", ob_get_clean(), 'public');
            imagedestroy($canvas);
            $master ? $this->restored++ : $this->placeholders++;
        }
    }

    private function load(string $path): ?\GdImage
    {
        $image = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => @imagecreatefrompng($path),
            'webp' => @imagecreatefromwebp($path),
            default => @imagecreatefromjpeg($path),
        };

        return $image ?: null;
    }

    /** Scale and centre-crop the photo to fill exactly w × h. */
    private function cover(\GdImage $src, int $w, int $h, bool $transparent): \GdImage
    {
        $sw = imagesx($src);
        $sh = imagesy($src);
        $scale = max($w / $sw, $h / $sh);
        $cw = (int) round($w / $scale);
        $ch = (int) round($h / $scale);

        $canvas = imagecreatetruecolor($w, $h);
        if ($transparent) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        }
        imagecopyresampled($canvas, $src, 0, 0, intdiv($sw - $cw, 2), intdiv($sh - $ch, 2), $w, $h, $cw, $ch);

        return $canvas;
    }

    /** Navy velvet panel with a gold ring, "SJ" monogram and the product name. */
    private function placeholder(int $w, int $h, string $label): \GdImage
    {
        $im = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) {   // vertical gradient #102070 → #01072a
            $t = $y / max(1, $h - 1);
            $c = imagecolorallocate($im, (int) (16 - 15 * $t), (int) (32 - 25 * $t), (int) (112 - 70 * $t));
            imageline($im, 0, $y, $w, $y, $c);
        }
        $gold = imagecolorallocate($im, 224, 160, 32);
        $pale = imagecolorallocate($im, 251, 226, 137);
        imagesetthickness($im, max(1, (int) round($w / 160)));
        $r = (int) round(min($w, $h) * 0.42);
        imagearc($im, intdiv($w, 2), (int) round($h * 0.42), $r, $r, 0, 360, $gold);

        $serif = $this->font(['georgiab.ttf', 'timesbd.ttf', 'georgia.ttf', 'times.ttf']);
        $sans = $this->font(['segoeui.ttf', 'arial.ttf']);
        if ($serif) {
            $this->centred($im, $serif, $r * 0.32, (int) round($h * 0.42 + $r * 0.12), 'SJ', $pale, $w);
            if ($sans) {
                foreach ($this->wrap($label, $sans, $w * 0.045, $w * 0.84) as $i => $line) {
                    $this->centred($im, $sans, $w * 0.045, (int) round($h * 0.78 + $i * $w * 0.07), $line, $gold, $w);
                }
            }
        } else {
            imagestring($im, 5, 10, intdiv($h, 2), 'Style Journey', $pale);
        }

        return $im;
    }

    private function font(array $names): ?string
    {
        foreach ($names as $n) {
            foreach (['C:/Windows/Fonts/', '/usr/share/fonts/truetype/dejavu/', '/Library/Fonts/'] as $dir) {
                if (is_file($dir.$n)) {
                    return $dir.$n;
                }
            }
        }
        foreach (['/usr/share/fonts/truetype/dejavu/DejaVuSerif-Bold.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf'] as $f) {
            if (is_file($f)) {
                return $f;
            }
        }

        return null;
    }

    private function centred(\GdImage $im, string $font, float $size, int $baseline, string $text, int $colour, int $w): void
    {
        $box = imagettfbbox($size, 0, $font, $text);
        imagettftext($im, $size, 0, (int) round(($w - ($box[2] - $box[0])) / 2), $baseline, $colour, $font, $text);
    }

    /** @return array<int,string> at most two lines */
    private function wrap(string $text, string $font, float $size, float $max): array
    {
        $lines = [''];
        foreach (preg_split('/\s+/', trim($text)) as $word) {
            $try = trim(end($lines).' '.$word);
            $box = imagettfbbox($size, 0, $font, $try);
            if ($box[2] - $box[0] > $max && end($lines) !== '') {
                $lines[] = $word;
            } else {
                $lines[array_key_last($lines)] = $try;
            }
        }

        return array_slice($lines, 0, 2);
    }
}

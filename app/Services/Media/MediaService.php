<?php

namespace App\Services\Media;

use App\Models\Media;
use App\Models\User;
use GdImage;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores site photographs as responsive WebP renditions, keeping their original proportions.
 * The original upload is not kept: only re-encoded WebP files are served (strips EXIF/GPS data).
 */
class MediaService
{
    public const WIDTHS = [400, 800, 1200, 1800];
    private const MAX_EDGE = 2400;
    private const QUALITY = 82;

    public function store(UploadedFile $file, ?string $alt = null, ?User $user = null, string $folder = 'site'): Media
    {
        $source = ImageDecoder::load($file->getRealPath());
        $source = $this->limit($source);
        $sw = imagesx($source);
        $sh = imagesy($source);

        $name = Str::limit(Str::slug($alt ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), 50, '') ?: 'photo';
        $base = trim($folder, '/').'/'.now()->format('Y/m').'/'.$name.'-'.Str::lower(Str::random(8));
        $disk = Storage::disk('public');
        $written = [];
        $bytes = 0;

        foreach (self::WIDTHS as $width) {
            if ($width > $sw && $written) {
                break;
            }
            $w = min($width, $sw);
            $h = (int) round($w * $sh / $sw);
            $canvas = imagecreatetruecolor($w, $h);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $w, $h, $sw, $sh);

            ob_start();
            imagewebp($canvas, null, self::QUALITY);
            $data = ob_get_clean();
            $disk->put("{$base}-{$width}.webp", $data, 'public');
            $bytes += strlen($data);
            imagedestroy($canvas);
            $written[] = $width;
        }

        $largest = min(max($written), $sw);

        return Media::create([
            'path' => $base,
            'alt' => $alt ? Str::limit($alt, 160, '') : null,
            'width' => $largest,
            'height' => (int) round($largest * $sh / $sw),
            'is_cutout' => $this->isCutout($source),
            'widths' => $written,
            'bytes' => $bytes,
            'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'uploaded_by' => $user?->id,
        ]);
    }

    /** Validation rules for an image field and its companion "_alt" / "_remove" inputs. */
    public static function rules(string $field): array
    {
        return [
            $field => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:min_width=500,min_height=500'],
            "{$field}_alt" => ['nullable', 'string', 'max:160'],
            "{$field}_remove" => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string,string> */
    public static function messages(string $field, string $label): array
    {
        return [
            "{$field}.mimes" => "{$label}: upload a JPG, PNG or WebP photo.",
            "{$field}.max" => "{$label}: the photo must be 10 MB or smaller.",
            "{$field}.dimensions" => "{$label}: use a photo at least 500 × 500 pixels so it stays sharp.",
            "{$field}.uploaded" => "{$label}: the upload failed. Try a smaller file.",
        ];
    }

    /**
     * Apply an image field from a request: a new upload replaces the current photo, "_remove" clears it,
     * otherwise only the alt text is updated. Returns the media id to store (or null).
     */
    public function apply(Request $request, string $field, ?Media $current, string $folder, ?User $user = null): ?int
    {
        $alt = trim((string) $request->input("{$field}_alt")) ?: null;

        if ($request->hasFile($field)) {
            $new = $this->store($request->file($field), $alt, $user, $folder);
            $this->delete($current);

            return $new->id;
        }

        if ($current && $request->boolean("{$field}_remove")) {
            $this->delete($current);

            return null;
        }

        if ($current && $current->alt !== $alt) {
            $current->update(['alt' => $alt]);
        }

        return $current?->id;
    }

    public function delete(?Media $media): void
    {
        if (! $media) {
            return;
        }
        foreach ($media->widths as $w) {
            Storage::disk('public')->delete("{$media->path}-{$w}.webp");
        }
        $media->delete();
    }

    /**
     * A cut-out has a transparent background: most of its border pixels are fully or mostly transparent.
     * Samples the outer edge, so a photo with a few transparent pixels inside is not mistaken for one.
     */
    private function isCutout(GdImage $image): bool
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $points = [];
        for ($i = 0; $i <= 20; $i++) {
            $x = (int) round(($w - 1) * $i / 20);
            $y = (int) round(($h - 1) * $i / 20);
            array_push($points, [$x, 0], [$x, $h - 1], [0, $y], [$w - 1, $y]);
        }
        $clear = 0;
        foreach ($points as [$x, $y]) {
            $alpha = (imagecolorat($image, $x, $y) >> 24) & 0x7F;   // 0 = opaque, 127 = transparent
            if ($alpha >= 100) {
                $clear++;
            }
        }

        return $clear >= count($points) * 0.6;
    }

    private function limit(GdImage $image): GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = self::MAX_EDGE / max($w, $h);
        if ($scale >= 1) {
            return $image;
        }

        return imagescale($image, (int) round($w * $scale), (int) round($h * $scale), IMG_BICUBIC);
    }
}

<?php

namespace App\Services\Media;

use GdImage;
use RuntimeException;

/** Safely decodes an uploaded JPEG/PNG/WebP into GD, honouring phone-camera orientation. */
class ImageDecoder
{
    public const MAX_SOURCE_PIXELS = 40_000_000;

    public static function load(string $path): GdImage
    {
        $info = @getimagesize($path);

        if (! $info || $info[0] * $info[1] > self::MAX_SOURCE_PIXELS) {
            throw new RuntimeException('Unsupported or oversized image.');
        }

        $image = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => throw new RuntimeException('Only JPEG, PNG or WebP images are allowed.'),
        };

        if (! $image instanceof GdImage) {
            throw new RuntimeException('The image file is damaged or could not be read.');
        }

        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $orientation = @exif_read_data($path)['Orientation'] ?? 1;
            $image = match ($orientation) {
                3 => imagerotate($image, 180, 0),
                6 => imagerotate($image, -90, 0),
                8 => imagerotate($image, 90, 0),
                default => $image,
            };
        }

        return $image;
    }
}

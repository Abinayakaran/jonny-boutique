<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Setting;
use App\Services\Media\MediaService;
use App\Support\HomeContent;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * Puts real photographs into the editable home-page slots, through the same pipeline an admin upload
 * uses (WebP renditions in the media library). They are licensed stand-ins (see demo-photos/SOURCES.md and
 * demo-photos/products/credits.json) and are meant to be replaced with the boutique's own photos in
 * Admin › Home page and Admin › Home banners.
 */
class DemoPhotoSeeder extends Seeder
{
    /** Cut-outs (background removed) of two CC BY-SA product photos, so the model stands free on the banner. */
    private const HERO = [
        1 => ['cutouts/jumpsuit-a.png', 'Woman in a magenta strappy jumpsuit', 'Magenta strappy jumpsuit'],
    ];

    /** Banner sort order => photo (the first banner is the headline; 2 is the wine promo, 3 the light promo). */
    private const EDITS = [
        2 => ['cutouts/anarkali-a.png', 'Woman in a green anarkali with a zari border'],
        3 => ['kurta-buttons.jpg', 'Cream cotton kurta with carved sandalwood buttons'],
    ];

    public function run(MediaService $media): void
    {
        foreach (self::HERO as $n => [$file, $alt, $caption]) {
            if (Setting::where('key', HomeContent::key("hero_image_{$n}"))->whereNotNull('value')->where('value', '!=', '')->exists()) {
                continue;   // never replace a photo the admin chose
            }
            $stored = $media->store($this->file($file), $alt, null, 'home');
            Setting::updateOrCreate(['key' => HomeContent::key("hero_image_{$n}")], ['value' => (string) $stored->id]);
            Setting::updateOrCreate(['key' => HomeContent::key("hero_caption_{$n}")], ['value' => $caption]);
        }

        foreach (self::EDITS as $order => [$file, $alt]) {
            $banner = Banner::where('sort_order', $order)->first();
            if ($banner && ! $banner->media_id) {
                $banner->update(['media_id' => $media->store($this->file($file), $alt, null, 'banners')->id]);
            }
        }

        Setting::flushCache();
        HomeContent::flush();
    }

    private function file(string $name): UploadedFile
    {
        $path = __DIR__.'/demo-photos/'.$name;

        return new UploadedFile($path, basename($name), str_ends_with($name, '.png') ? 'image/png' : 'image/jpeg', null, true);
    }
}

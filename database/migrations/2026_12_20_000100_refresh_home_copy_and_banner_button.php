<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Owner's copy changes: no "Shop women" button on the main banner, and a warmer Smart Fit heading.
 * Only text still matching the old wording is replaced, so anything already edited in the admin stays.
 */
return new class extends Migration
{
    private const COPY = [
        'home_fit_eyebrow' => ['Smart Fit · free size check', 'Smart Fit · your personal size guide'],
        'home_fit_heading' => ['Know your size before you buy.', 'Your perfect fit, made effortless.'],
        'home_fit_text' => [
            'Enter your measurements, or measure a piece you already love. We compare them with this garment’s own chart. Nothing leaves your phone, and no login is needed.',
            'Share a few simple measurements, or those of a piece you already love, and we’ll gently match them to this garment’s own size chart. It’s free, stays private on your phone and needs no login.',
        ],
    ];

    public function up(): void
    {
        DB::table('banners')->where('cta_label', 'Shop women')->update(['cta_label' => null]);

        foreach (self::COPY as $key => [$old, $new]) {
            DB::table('settings')->where('key', $key)->where('value', $old)->update(['value' => $new]);
        }

        Cache::forget(\App\Models\Setting::CACHE_KEY);
    }

    public function down(): void
    {
        foreach (self::COPY as $key => [$old, $new]) {
            DB::table('settings')->where('key', $key)->where('value', $new)->update(['value' => $old]);
        }
    }
};

<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Simple key/value site settings (store name, contact, social links, SEO defaults, verification codes). */
class Setting extends Model
{
    use Auditable;

    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    public const CACHE_KEY = 'settings.all';

    public const DEFAULTS = [
        'site_name' => 'Style Journey',
        'home_meta_title' => 'Style Journey – Kurtas, Dresses, Tops & Shirts Online',
        'site_tagline' => 'Everyday elegance. Compare & buy on your favourite marketplace.',
        'default_meta_description' => 'Style Journey – kurtas, tops, dresses and shirts. Compare prices on Amazon, Flipkart and Meesho and buy where it suits you.',
        'contact_email' => '',
        'contact_phone' => '',
        'business_address' => '',
        'social_instagram' => '',
        'social_facebook' => '',
        'social_youtube' => '',
        'google_site_verification' => '',
        'bing_site_verification' => '',
    ];

    protected static function booted(): void
    {
        static::saved(function () {
            Cache::forget(self::CACHE_KEY);
            \App\Support\HomeContent::flush();
        });
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        \App\Support\HomeContent::flush();
    }

    /** @return array<string,string> */
    public static function allValues(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn () => self::query()->pluck('value', 'key')->all());

        return array_merge(self::DEFAULTS, array_filter($stored, fn ($v) => $v !== null));
    }

    /**
     * Shown on the storefront (footer, WhatsApp button) when the admin has left these blank.
     * Display only: emails to the owner still go to the saved contact_email alone.
     */
    public const STOREFRONT_FALLBACKS = [
        'contact_email' => 'janakiramanchand2000@gmail.com',
        'contact_phone' => '+91 95972 20346',
        'social_instagram' => 'https://www.instagram.com/stylejourney.in/',
    ];

    public static function storefrontValues(): array
    {
        $values = self::allValues();
        foreach (self::STOREFRONT_FALLBACKS as $key => $fallback) {
            if (blank($values[$key] ?? null)) {
                $values[$key] = $fallback;
            }
        }

        return $values;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return self::allValues()[$key] ?? $default;
    }
}

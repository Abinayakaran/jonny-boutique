<?php

namespace App\Models\Concerns;

use App\Models\SlugRedirect;
use Illuminate\Support\Str;

/**
 * Keeps slugs unique and records old slugs so renamed URLs 301-redirect instead of 404-ing
 * (protects rankings and backlinks when the owner edits a product or category name).
 */
trait HasSlugHistory
{
    abstract public static function slugType(): string;

    public static function bootHasSlugHistory(): void
    {
        static::saving(function ($model) {
            $base = Str::slug($model->slug ?: $model->name ?? $model->title);
            $model->slug = static::uniqueSlug($base ?: Str::lower(Str::random(8)), $model->getKey());
        });

        static::updated(function ($model) {
            if ($model->wasChanged('slug') && $old = $model->getOriginal('slug')) {
                SlugRedirect::updateOrCreate(
                    ['type' => static::slugType(), 'old_slug' => $old],
                    ['target_id' => $model->getKey()],
                );
                // A slug that is live again must not keep redirecting elsewhere.
                SlugRedirect::where('type', static::slugType())->where('old_slug', $model->slug)->delete();
            }
        });
    }

    protected static function uniqueSlug(string $base, $ignoreId = null): string
    {
        $base = Str::limit($base, 170, '');
        $slug = $base;
        $i = 2;

        while (static::withoutGlobalScopes()
            ->when(method_exists(static::class, 'bootSoftDeletes'), fn ($q) => $q->withTrashed())
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    /** Look up the current model for an old slug, if one exists. */
    public static function findByOldSlug(string $slug): ?static
    {
        $redirect = SlugRedirect::where('type', static::slugType())->where('old_slug', $slug)->first();

        return $redirect ? static::find($redirect->target_id) : null;
    }
}

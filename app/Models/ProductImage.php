<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * An image stored as several WebP widths: {path}-{width}.webp on the public disk.
 */
class ProductImage extends Model
{
    use Auditable;

    protected $fillable = ['product_id', 'path', 'alt', 'width', 'height', 'widths', 'sort_order'];

    protected function casts(): array
    {
        return ['widths' => 'array'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function urlFor(int $width): string
    {
        return Storage::disk('public')->url($this->pathFor($width));
    }

    /** Path on the public disk of the smallest rendition at least $width wide. */
    public function pathFor(int $width): string
    {
        $available = collect($this->widths)->sort()->values();
        $chosen = $available->first(fn ($w) => $w >= $width) ?? $available->last();

        return "{$this->path}-{$chosen}.webp";
    }

    public function srcset(): string
    {
        return collect($this->widths)->sort()
            ->map(fn ($w) => Storage::disk('public')->url("{$this->path}-{$w}.webp")." {$w}w")
            ->implode(', ');
    }

    /** Largest rendition, for Open Graph and Product schema. */
    public function largestUrl(): string
    {
        return $this->urlFor((int) max($this->widths));
    }

    public function heightFor(int $width): int
    {
        return (int) round($width * $this->height / max(1, $this->width));
    }
}

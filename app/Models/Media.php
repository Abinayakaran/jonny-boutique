<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * An uploaded photograph stored as several WebP widths ({path}-{width}.webp on the public disk),
 * keeping the original proportions. Same rendering API as ProductImage, so <x-picture> works with both.
 */
class Media extends Model
{
    use Auditable;

    protected $table = 'media';

    protected $fillable = ['path', 'alt', 'width', 'height', 'is_cutout', 'widths', 'bytes', 'original_name', 'uploaded_by'];

    protected array $auditExclude = ['widths', 'bytes'];

    protected function casts(): array
    {
        return ['widths' => 'array', 'is_cutout' => 'boolean'];
    }

    public function urlFor(int $width): string
    {
        $available = collect($this->widths)->sort()->values();
        $chosen = $available->first(fn ($w) => $w >= $width) ?? $available->last();

        return Storage::disk('public')->url("{$this->path}-{$chosen}.webp");
    }

    public function srcset(): string
    {
        return collect($this->widths)->sort()
            ->map(fn ($w) => Storage::disk('public')->url("{$this->path}-{$w}.webp")." {$w}w")
            ->implode(', ');
    }

    public function largestUrl(): string
    {
        return $this->urlFor((int) max($this->widths));
    }

    public function heightFor(int $width): int
    {
        return (int) round($width * $this->height / max(1, $this->width));
    }

    public function auditLabel(): string
    {
        return 'Photo · '.($this->original_name ?: basename($this->path));
    }
}

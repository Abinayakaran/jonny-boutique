<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasSlugHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Category extends Model
{
    use Auditable, HasFactory, HasSlugHistory;

    protected $fillable = [
        'parent_id', 'name', 'slug', 'description', 'image_path', 'media_id', 'size_chart_media_id', 'sort_order',
        'is_active', 'show_in_menu', 'meta_title', 'meta_description', 'noindex',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_in_menu' => 'boolean',
            'noindex' => 'boolean',
        ];
    }

    public static function slugType(): string
    {
        return 'category';
    }


    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    /** Size chart picture shown on product pages in this category (a product's own chart wins). */
    public function sizeChartMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'size_chart_media_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** IDs of this category and every active descendant, so a parent page lists its sub-categories' products. */
    public function descendantIds(): array
    {
        $ids = [$this->id];
        $frontier = [$this->id];

        while ($frontier) {
            $frontier = self::active()->whereIn('parent_id', $frontier)->pluck('id')->all();
            $ids = array_merge($ids, $frontier);
        }

        return $ids;
    }

    /** Root-to-self chain, used for breadcrumbs and BreadcrumbList schema. */
    public function ancestry(): Collection
    {
        $chain = collect([$this]);
        $node = $this;
        $guard = 0;

        while ($node->parent_id && $guard++ < 10) {
            $node = $node->parent;
            if (! $node) {
                break;
            }
            $chain->prepend($node);
        }

        return $chain;
    }

    public function url(): string
    {
        return route('category.show', $this->slug);
    }

    public function seoTitle(): string
    {
        return $this->meta_title ?: "{$this->name} for ".($this->parent?->name ?? 'Women & Men').' – Compare Prices Online';
    }

    public function seoDescription(): string
    {
        return $this->meta_description
            ?: \Illuminate\Support\Str::limit(strip_tags((string) $this->description) ?: "Shop {$this->name} by Style Journey. Compare prices on Amazon, Flipkart and Meesho and buy where it suits you.", 160);
    }
}

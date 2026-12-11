<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A product-specific size chart used by Smart Fit.
 *
 * Garment charts store finished garment dimensions (ease = garment − body).
 * Body charts store the body-measurement range each size is made for.
 */
class SizeChart extends Model
{
    use Auditable;

    public const CM_PER_INCH = 2.54;

    public const MEASURES = [
        'bust' => 'Bust / chest',
        'waist' => 'Waist',
        'hip' => 'Hip',
        'shoulder' => 'Shoulder',
        'length' => 'Length',
    ];

    /** Which measurements each garment style needs (required) and can use (optional). */
    public const FIT_CATEGORIES = [
        'kurta' => ['label' => 'Kurta / tunic', 'required' => ['bust', 'waist', 'hip'], 'optional' => ['shoulder', 'length']],
        'dress' => ['label' => 'Dress', 'required' => ['bust', 'waist', 'hip'], 'optional' => ['shoulder', 'length']],
        'top' => ['label' => 'Top / blouse', 'required' => ['bust'], 'optional' => ['waist', 'shoulder', 'length']],
        'shirt' => ['label' => 'Shirt', 'required' => ['bust', 'shoulder'], 'optional' => ['waist', 'length']],
        'bottom' => ['label' => 'Trousers / palazzo / skirt', 'required' => ['waist', 'hip'], 'optional' => ['length']],
    ];

    public const CUTS = ['slim' => 'Slim / fitted cut', 'regular' => 'Regular cut', 'relaxed' => 'Relaxed / loose cut'];

    public const STRETCH = ['none' => 'No stretch (woven)', 'low' => 'Low stretch', 'medium' => 'Medium stretch', 'high' => 'High stretch (knit)'];

    protected $fillable = [
        'product_id', 'is_enabled', 'chart_type', 'unit', 'fit_category', 'cut', 'stretch', 'tolerance',
        'status', 'source', 'version', 'notes', 'approved_by', 'approved_at',
    ];

    protected array $auditExclude = ['version'];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean', 'tolerance' => 'float', 'version' => 'integer', 'approved_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function rows(): HasMany
    {
        return $this->hasMany(SizeChartRow::class)->orderBy('sort_order');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return array<int,string> */
    public function requiredMeasures(): array
    {
        return self::FIT_CATEGORIES[$this->fit_category]['required'] ?? ['bust'];
    }

    /** @return array<int,string> */
    public function usedMeasures(): array
    {
        $c = self::FIT_CATEGORIES[$this->fit_category] ?? self::FIT_CATEGORIES['top'];

        return array_values(array_intersect(array_keys(self::MEASURES), [...$c['required'], ...$c['optional']]));
    }

    public function isVerified(): bool
    {
        return $this->status === 'verified';
    }

    /**
     * Problems that prevent verification (empty list = complete).
     *
     * @return array<int,string>
     */
    public function completenessIssues(): array
    {
        $issues = [];
        $rows = $this->relationLoaded('rows') ? $this->rows : $this->rows()->get();

        if ($rows->count() < 1) {
            return ['Add at least one size.'];
        }

        foreach ($rows as $row) {
            foreach ($this->requiredMeasures() as $m) {
                $v = $row->measurements[$m] ?? null;
                $ok = $this->chart_type === 'body'
                    ? is_array($v) && count($v) === 2 && is_numeric($v[0]) && is_numeric($v[1]) && $v[0] > 0 && $v[1] >= $v[0]
                    : is_numeric($v) && $v > 0;
                if (! $ok) {
                    $issues[] = "Size {$row->size}: ".self::MEASURES[$m].' is missing'.($this->chart_type === 'body' ? ' (enter a from–to range)' : '').'.';
                }
            }
        }

        // Sizes should grow with the size order; a smaller bust in a bigger size usually means a typo.
        $key = $this->requiredMeasures()[0];
        $prev = null;
        foreach ($rows as $row) {
            $v = $row->measurements[$key] ?? null;
            $v = is_array($v) ? ($v[1] ?? null) : $v;
            if (is_numeric($v) && $prev !== null && $v < $prev[1]) {
                $issues[] = "Size {$row->size} has a smaller ".strtolower(self::MEASURES[$key])." than size {$prev[0]} — please check.";
            }
            if (is_numeric($v)) {
                $prev = [$row->size, (float) $v];
            }
        }

        return $issues;
    }

    /** Shown on the storefront only when switched on, verified and complete. */
    public function isLive(): bool
    {
        return $this->is_enabled && $this->isVerified() && $this->completenessIssues() === [];
    }

    /**
     * Payload for the in-browser fit engine (all values converted to inches).
     *
     * @param  array<int,string>  $availableSizes
     */
    public function toEnginePayload(array $availableSizes = []): array
    {
        $factor = $this->unit === 'cm' ? 1 / self::CM_PER_INCH : 1;
        $convert = fn ($v) => is_array($v) ? array_map(fn ($x) => round($x * $factor, 2), $v) : round($v * $factor, 2);

        return [
            'type' => $this->chart_type,
            'category' => $this->fit_category,
            'cut' => $this->cut,
            'stretch' => $this->stretch,
            'tolerance' => round((float) $this->tolerance * $factor, 2), // entered in the chart's unit
            'required' => $this->requiredMeasures(),
            'measures' => $this->usedMeasures(),
            'version' => $this->version,
            'rows' => $this->rows->map(fn (SizeChartRow $r) => [
                'size' => $r->size,
                'available' => $availableSizes === [] || in_array($r->size, $availableSizes, true),
                'm' => collect($r->measurements)->only($this->usedMeasures())->filter(fn ($v) => $v !== null && $v !== [])->map($convert)->all(),
            ])->values()->all(),
        ];
    }

    public function auditLabel(): string
    {
        return 'Size chart · '.($this->product?->name ?? "#{$this->product_id}");
    }
}

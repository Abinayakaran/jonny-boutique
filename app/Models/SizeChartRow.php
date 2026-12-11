<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SizeChartRow extends Model
{
    public $timestamps = false;

    protected $fillable = ['size_chart_id', 'size', 'measurements', 'sort_order'];

    protected function casts(): array
    {
        return ['measurements' => 'array'];
    }

    public function chart(): BelongsTo
    {
        return $this->belongsTo(SizeChart::class, 'size_chart_id');
    }
}

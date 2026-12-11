<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductView extends Model
{
    public $timestamps = false;

    protected $fillable = ['product_id', 'visitor_hash', 'device', 'referrer_host', 'is_bot', 'viewed_at'];

    protected function casts(): array
    {
        return ['is_bot' => 'boolean', 'viewed_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeHuman(Builder $query): void
    {
        $query->where('is_bot', false);
    }
}

<?php

namespace App\Models;

use App\Enums\Marketplace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketplaceSyncRun extends Model
{
    public $timestamps = false;

    protected $fillable = ['marketplace', 'type', 'trigger', 'status', 'checked', 'updated', 'failed', 'details', 'error', 'user_id', 'started_at', 'finished_at'];

    protected function casts(): array
    {
        return ['marketplace' => Marketplace::class, 'details' => 'array', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

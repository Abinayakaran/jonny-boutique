<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatalogImportRow extends Model
{
    public $timestamps = false;

    protected $fillable = ['catalog_import_id', 'row_number', 'data', 'match_status', 'product_id', 'errors', 'changes', 'result', 'applied_at'];

    protected function casts(): array
    {
        return ['data' => 'array', 'errors' => 'array', 'changes' => 'array', 'applied_at' => 'datetime'];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(CatalogImport::class, 'catalog_import_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function isSelectable(): bool
    {
        return $this->applied_at === null && in_array($this->match_status, ['new', 'existing'], true);
    }
}

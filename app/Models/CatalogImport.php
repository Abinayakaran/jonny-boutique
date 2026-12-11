<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatalogImport extends Model
{
    protected $fillable = ['user_id', 'source', 'filename', 'status', 'total_rows', 'imported_rows', 'error'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rows(): HasMany
    {
        return $this->hasMany(CatalogImportRow::class)->orderBy('row_number');
    }

    public function sourceLabel(): string
    {
        return ['csv' => 'CSV file', 'amazon' => 'Amazon (API)', 'flipkart' => 'Flipkart (API)'][$this->source] ?? ucfirst($this->source);
    }
}

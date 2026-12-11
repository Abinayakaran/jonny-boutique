<?php

namespace App\Models;

use App\Enums\Marketplace;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Owner-authorised access to one seller account. Credentials are encrypted at rest
 * (APP_KEY) and are never rendered back to the browser.
 */
class MarketplaceConnection extends Model
{
    use Auditable;

    public const STATUSES = [
        'not_connected' => 'Not connected',
        'connected' => 'Connected',
        'error' => 'Error',
        'expired' => 'Authorisation expired',
        'manual' => 'Manual / CSV mode',
    ];

    protected $fillable = ['marketplace', 'status', 'credentials', 'account_id', 'scopes', 'last_tested_at', 'last_synced_at', 'last_error', 'connected_by'];

    protected $hidden = ['credentials'];

    protected array $auditExclude = ['credentials', 'last_tested_at', 'last_synced_at', 'last_error'];

    protected function casts(): array
    {
        return [
            'marketplace' => Marketplace::class,
            'credentials' => 'encrypted:array',
            'scopes' => 'array',
            'last_tested_at' => 'datetime',
            'last_synced_at' => 'datetime',
        ];
    }

    public static function for(Marketplace $marketplace): self
    {
        return self::firstOrNew(['marketplace' => $marketplace->value], ['status' => 'not_connected']);
    }

    public function connectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'connected_by');
    }

    public function credential(string $key): ?string
    {
        return $this->credentials[$key] ?? null;
    }

    public function hasCredentials(): bool
    {
        return ! empty($this->credentials);
    }

    public function isConnected(): bool
    {
        return $this->status === 'connected';
    }

    public function auditLabel(): string
    {
        return $this->marketplace->label().' connection';
    }
}

<?php

namespace App\Models\Concerns;

use App\Services\Audit\ActivityLogger;
use Illuminate\Support\Facades\Auth;

/**
 * Records create/update/delete of this model in the activity log when an admin is logged in.
 * Long text fields are summarised rather than copied, and $auditExclude fields are never logged.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn ($model) => $model->writeAudit('created', $model->auditValues($model->getAttributes())));

        static::updated(function ($model) {
            $changes = [];
            foreach ($model->auditValues($model->getChanges()) as $key => $new) {
                $changes[$key] = ['from' => $model->auditValue($key, $model->getOriginal($key)), 'to' => $new];
            }
            if ($changes) {
                $model->writeAudit('updated', $changes);
            }
        });

        static::deleted(fn ($model) => $model->writeAudit('deleted'));
    }

    protected function writeAudit(string $event, ?array $changes = null): void
    {
        // Staff only: a shopper's own actions (on the customer guard) are not admin activity.
        if (Auth::guard('web')->check()) {
            ActivityLogger::log($event, $this, $changes);
        }
    }

    protected function auditValues(array $attributes): array
    {
        $exclude = array_merge(['created_at', 'updated_at', 'id', 'views_count', 'clicks_count'], $this->auditExclude ?? []);
        $out = [];

        foreach ($attributes as $key => $value) {
            if (! in_array($key, $exclude, true)) {
                $out[$key] = $this->auditValue($key, $value);
            }
        }

        return $out;
    }

    protected function auditValue(string $key, mixed $value): mixed
    {
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i');
        }
        if (is_string($value) && mb_strlen($value) > 200) {
            return mb_substr(strip_tags($value), 0, 120).'… ('.mb_strlen($value).' chars)';
        }

        return $value;
    }
}

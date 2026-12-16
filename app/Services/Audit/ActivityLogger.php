<?php

namespace App\Services\Audit;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Append-only audit trail of admin actions (who changed what, when, from where).
 */
class ActivityLogger
{
    public static function log(string $event, ?Model $subject = null, ?array $changes = null, ?User $user = null, ?string $label = null): void
    {
        $request = app()->runningInConsole() ? null : request();
        $user ??= Auth::guard('web')->user(); // staff only, never a signed-in shopper

        ActivityLog::create([
            'user_id' => $user?->getKey(),
            'event' => $event,
            'subject_type' => $subject ? $subject::class : null,
            // Only numeric keys fit subject_id; string-keyed models (Setting) are identified by subject_label.
            'subject_id' => is_int($subject?->getKey()) ? $subject->getKey() : null,
            'subject_label' => mb_substr($label ?? ($subject ? self::label($subject) : ''), 0, 190) ?: null,
            'changes' => $changes ?: null,
            'ip' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
        ]);
    }

    private static function label(Model $subject): string
    {
        if (method_exists($subject, 'auditLabel')) {
            return $subject->auditLabel();
        }

        return (string) ($subject->getAttribute('name') ?? $subject->getAttribute('title') ?? $subject->getAttribute('key') ?? '#'.$subject->getKey());
    }
}

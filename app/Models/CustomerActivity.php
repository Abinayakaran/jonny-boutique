<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One thing a shopper did on the website. Written by App\Services\Shop\CustomerActivityLog. */
class CustomerActivity extends Model
{
    public const UPDATED_AT = null;

    /** event => [label, icon, pill classes] for the admin pages. */
    public const EVENTS = [
        'signed_up' => ['Signed up', 'user', 'bg-[#dbeafe] text-[#1d4ed8]'],
        'email_verified' => ['Email verified', 'check', 'bg-[#dcfce7] text-[#15803d]'],
        'login' => ['Logged in', 'lock', 'bg-[#e0e7ff] text-[#3730a3]'],
        'login_failed' => ['Failed login', 'alert', 'bg-[#fee2e2] text-[#b91c1c]'],
        'logout' => ['Logged out', 'logout', 'bg-[#f1f5f9] text-[#475569]'],
        'password_reset_requested' => ['Asked for password reset', 'mail', 'bg-[#fef3c7] text-[#92400e]'],
        'password_reset' => ['Reset password', 'lock', 'bg-[#fef3c7] text-[#92400e]'],
        'password_changed' => ['Changed password', 'lock', 'bg-[#fef3c7] text-[#92400e]'],
        'profile_updated' => ['Updated details', 'edit', 'bg-[#f1f5f9] text-[#475569]'],
        'order_placed' => ['Placed order', 'receipt', 'bg-[#efe4ff] text-[#6b3fb0]'],
        'upi_submitted' => ['Sent UPI reference', 'card', 'bg-[#efe4ff] text-[#6b3fb0]'],
        'order_paid' => ['Paid', 'card', 'bg-[#dcfce7] text-[#15803d]'],
        'order_status' => ['Order update', 'truck', 'bg-[#ccfbf1] text-[#0f766e]'],
        'order_expired' => ['Payment not completed', 'close', 'bg-[#f1f5f9] text-[#64748b]'],
        'review_posted' => ['Wrote a review', 'sparkle', 'bg-[#fff4d6] text-[#8a5a00]'],
        'review_updated' => ['Edited a review', 'sparkle', 'bg-[#fff4d6] text-[#8a5a00]'],
        'review_deleted' => ['Deleted a review', 'trash', 'bg-[#f1f5f9] text-[#475569]'],
    ];

    protected $fillable = ['customer_id', 'event', 'description', 'subject_type', 'subject_id', 'meta', 'ip', 'user_agent'];

    protected function casts(): array
    {
        return ['meta' => 'array', 'created_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function label(): string
    {
        return self::EVENTS[$this->event][0] ?? ucfirst(str_replace('_', ' ', $this->event));
    }

    public function icon(): string
    {
        return self::EVENTS[$this->event][1] ?? 'clock';
    }

    public function classes(): string
    {
        return self::EVENTS[$this->event][2] ?? 'bg-[#f1f5f9] text-[#475569]';
    }

    /** Admin link for the thing this activity is about (an order), if staff can open it. */
    public function orderId(): ?int
    {
        return $this->subject_type === Order::class ? $this->subject_id : null;
    }

    /** "Chrome on Android" style summary of the browser, for the admin. */
    public function device(): ?string
    {
        $ua = (string) $this->user_agent;
        if ($ua === '') {
            return null;
        }
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') => 'Opera',
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Browser',
        };
        $os = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone'), str_contains($ua, 'iPad') => 'iPhone/iPad',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS') => 'Mac',
            str_contains($ua, 'Linux') => 'Linux',
            default => null,
        };

        return $os ? "{$browser} on {$os}" : $browser;
    }
}

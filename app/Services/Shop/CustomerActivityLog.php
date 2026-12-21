<?php

namespace App\Services\Shop;

use App\Models\Customer;
use App\Models\CustomerActivity;
use App\Models\Order;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/** Records what shoppers do, for the admin Customers page. Never breaks the shopper's request if it fails. */
class CustomerActivityLog
{
    public static function record(Customer|int|null $customer, string $event, string $description, ?Model $subject = null, ?array $meta = null): void
    {
        $id = $customer instanceof Customer ? $customer->getKey() : $customer;
        if (! $id) {
            return;
        }

        try {
            // IP / device only when the shopper is the one making this request (not a staff member
            // confirming a payment, a payment webhook or a scheduled job).
            $own = (! app()->runningInConsole() || app()->runningUnitTests()) && (auth('customer')->id() === $id || in_array($event, ['login_failed', 'password_reset_requested'], true));
            $request = $own ? request() : null;
            CustomerActivity::create([
                'customer_id' => $id,
                'event' => $event,
                'description' => mb_substr($description, 0, 255),
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'meta' => $meta ?: null,
                'ip' => $request?->ip(),
                'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Shortcut for order events: logged against the order's customer account, if it has one. */
    public static function order(Order $order, string $event, string $description, ?array $meta = null): void
    {
        self::record($order->customer_id, $event, $description, $order, $meta);
    }

    public static function money(float|string $amount): string
    {
        return '₹'.number_format((float) $amount, 2);
    }
}

<?php

namespace App\Services\Shop;

use App\Mail\NewOrderForOwner;
use App\Mail\OrderConfirmation;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/** The order lifecycle: place (hold stock) → paid → packed → shipped → delivered, or cancelled / expired. */
class OrderService
{
    public function __construct(private Inventory $inventory, private Razorpay $razorpay) {}

    /**
     * Create a pending order from the bag, hold its stock and open a Razorpay order for it.
     *
     * @param  array<string,string|null>  $customer  validated checkout fields
     * @param  Collection<int,CartLine>  $lines
     *
     * @throws OutOfStock|RuntimeException
     */
    public function place(array $customer, Collection $lines, array $totals): Order
    {
        $lines = $lines->filter(fn (CartLine $l) => $l->quantity > 0)->values();
        if ($lines->isEmpty()) {
            throw new RuntimeException('Your cart is empty.');
        }

        $order = DB::transaction(function () use ($customer, $lines, $totals) {
            $order = Order::create($customer + [
                'subtotal' => $totals['subtotal'],
                'shipping' => $totals['shipping'],
                'total' => $totals['total'],
            ]);
            if ($account = auth('customer')->user()) {
                $order->forceFill(['customer_id' => $account->getKey()])->save();
            }

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line->product->id,
                    'product_variant_id' => $line->variant->id,
                    'name' => $line->product->name,
                    'sku' => $line->variant->sku,
                    'size' => $line->variant->size,
                    'image' => $line->product->primaryImage?->pathFor(200),
                    'unit_price' => $line->unitPrice(),
                    'quantity' => $line->quantity,
                    'line_total' => $line->lineTotal(),
                ]);
            }

            // Throws OutOfStock and rolls the whole order back if a size ran out meanwhile.
            $this->inventory->reserve($order);

            return $order;
        });
        CustomerActivityLog::order($order, 'order_placed', "Placed order {$order->number} (".CustomerActivityLog::money($order->total).', '.$lines->sum('quantity').' '.str('item')->plural($lines->sum('quantity')).')');

        // No Razorpay keys yet: the customer pays by scanning the shop's UPI QR instead.
        if (! $this->razorpay->isConfigured()) {
            $order->forceFill(['payment_method' => 'upi'])->save();

            return $order;
        }

        try {
            $order->forceFill(['razorpay_order_id' => $this->razorpay->createOrder($order)])->save();
        } catch (RuntimeException $e) {
            $this->inventory->release($order, 'payment could not start');
            $order->forceFill(['status' => Order::EXPIRED, 'cancelled_at' => now()])->save();
            CustomerActivityLog::order($order, 'order_expired', "Payment for order {$order->number} could not start");
            throw $e;
        }

        return $order;
    }

    /**
     * Record a successful payment. Safe to call twice (browser callback and webhook both arrive).
     * Returns true only the first time.
     */
    public function markPaid(Order $order, ?string $paymentId, ?string $method = null): bool
    {
        $newlyPaid = DB::transaction(function () use ($order, $paymentId, $method) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->isPaid()) {
                return false;
            }

            // Paid after the hold ran out: take the stock again if it's still there, otherwise flag it.
            if (! $order->stock_reserved) {
                try {
                    $this->inventory->reserve($order);
                } catch (OutOfStock $e) {
                    $order->attention = 'Paid after the stock hold expired and some sizes have sold out: '.$e->message().' Refund or arrange stock.';
                }
            }

            $order->forceFill([
                'status' => Order::PAID,
                'paid_at' => now(),
                'cancelled_at' => null,
                'razorpay_payment_id' => $paymentId ?? $order->razorpay_payment_id,
                'payment_method' => $method ? mb_substr($method, 0, 30) : $order->payment_method,
            ])->save();

            return true;
        });

        if ($newlyPaid) {
            $order = $order->fresh('items');
            CustomerActivityLog::order($order, 'order_paid', "Paid for order {$order->number} (".CustomerActivityLog::money($order->total).($order->payment_method ? ' by '.strtoupper($order->payment_method) : '').')');
            $this->notify($order);
        }

        return $newlyPaid;
    }

    /** Release stock held by unpaid orders older than the hold time. Returns how many were expired. */
    public function expireStale(): int
    {
        $count = 0;
        Order::where('status', Order::PENDING)
            ->whereNull('upi_reference') // the customer says they paid by UPI: the owner decides
            ->where('created_at', '<', now()->subMinutes((int) config('shop.hold_minutes')))
            ->orderBy('id')
            ->each(function (Order $order) use (&$count) {
                DB::transaction(function () use ($order, &$count) {
                    $order = Order::whereKey($order->id)->lockForUpdate()->first();
                    if ($order?->status !== Order::PENDING) {
                        return;
                    }
                    $this->inventory->release($order, 'payment not completed');
                    $order->forceFill(['status' => Order::EXPIRED, 'cancelled_at' => now()])->save();
                    CustomerActivityLog::order($order, 'order_expired', "Did not finish paying for order {$order->number}");
                    $count++;
                });
            });

        return $count;
    }

    /**
     * Move an order along (admin). Cancelling before it ships puts its stock back.
     *
     * @param  array{courier?:?string,tracking_number?:?string}  $shipping
     */
    public function changeStatus(Order $order, string $status, array $shipping = []): void
    {
        if (! in_array($status, $order->nextStatuses(), true)) {
            throw new InvalidArgumentException("An order that is {$order->statusLabel()} can't be marked {$status}.");
        }

        DB::transaction(function () use ($order, $status, $shipping) {
            if ($status === Order::CANCELLED) {
                $this->inventory->release($order, 'cancelled by the shop');
                $order->refresh();
            }

            $stamp = [
                Order::PACKED => 'packed_at', Order::SHIPPED => 'shipped_at',
                Order::DELIVERED => 'delivered_at', Order::CANCELLED => 'cancelled_at',
            ][$status];

            $order->forceFill(array_filter([
                'status' => $status,
                $stamp => now(),
                'courier' => $shipping['courier'] ?? null,
                'tracking_number' => $shipping['tracking_number'] ?? null,
            ], fn ($v) => $v !== null))->save();
        });
        $by = $status === Order::SHIPPED && $order->courier ? " via {$order->courier}".($order->tracking_number ? " ({$order->tracking_number})" : '') : '';
        CustomerActivityLog::order($order, 'order_status', "Order {$order->number} marked ".strtolower(Order::STATUSES[$status][0]).' by the shop'.$by);
    }

    /** Confirmation to the customer and a heads-up to the shop. Mail trouble never undoes a payment. */
    private function notify(Order $order): void
    {
        try {
            Mail::to($order->email, $order->customer_name)->send(new OrderConfirmation($order));

            $owner = Setting::get('contact_email');
            if ($owner && filter_var($owner, FILTER_VALIDATE_EMAIL)) {
                Mail::to($owner)->send(new NewOrderForOwner($order));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}

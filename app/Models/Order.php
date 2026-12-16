<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/** An order placed on this website and paid through Razorpay. */
class Order extends Model
{
    public const PENDING = 'pending';
    public const PAID = 'paid';
    public const PACKED = 'packed';
    public const SHIPPED = 'shipped';
    public const DELIVERED = 'delivered';
    public const CANCELLED = 'cancelled';
    public const EXPIRED = 'expired';

    /** Status => [label, admin pill classes]. Order of keys is the fulfilment order. */
    public const STATUSES = [
        self::PENDING => ['Awaiting payment', 'bg-[#f1f5f9] text-[#475569]'],
        self::PAID => ['Paid · to pack', 'bg-[#dcfce7] text-[#15803d]'],
        self::PACKED => ['Packed', 'bg-[#dbeafe] text-[#1d4ed8]'],
        self::SHIPPED => ['Shipped', 'bg-[#efe4ff] text-[#6b3fb0]'],
        self::DELIVERED => ['Delivered', 'bg-[#ccfbf1] text-[#0f766e]'],
        self::CANCELLED => ['Cancelled', 'bg-[#fee2e2] text-[#b91c1c]'],
        self::EXPIRED => ['Payment not completed', 'bg-[#f1f5f9] text-[#64748b]'],
    ];

    /** Where the owner can move an order from each status. */
    public const NEXT = [
        self::PAID => [self::PACKED, self::SHIPPED, self::CANCELLED],
        self::PACKED => [self::SHIPPED, self::CANCELLED],
        self::SHIPPED => [self::DELIVERED],
    ];

    protected $fillable = [
        'customer_name', 'email', 'phone', 'address_line1', 'address_line2', 'city', 'state', 'pincode',
        'subtotal', 'shipping', 'total',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'shipping' => 'decimal:2',
            'total' => 'decimal:2',
            'stock_reserved' => 'boolean',
            'paid_at' => 'datetime',
            'packed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->number ??= self::newNumber();
        });
    }

    /** e.g. JB-2612-7KQ4M2: short enough to read out on the phone, not guessable in sequence. */
    public static function newNumber(): string
    {
        do {
            $number = 'JB-'.now()->format('ym').'-'.Str::upper(Str::random(6));
            $number = strtr($number, ['0' => '7', 'O' => 'Q', 'I' => 'K', 'L' => 'M', '1' => '4']);
        } while (self::where('number', $number)->exists());

        return $number;
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeNeedsAction(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereIn('status', [self::PAID, self::PACKED])
            ->orWhere(fn (Builder $w) => $w->where('status', self::PENDING)->whereNotNull('upi_reference')));
    }

    /** Paid by scanning the shop's UPI QR (no Razorpay): the owner confirms the money arrived. */
    public function isDirectUpi(): bool
    {
        return $this->payment_method === 'upi' && $this->razorpay_order_id === null;
    }

    /** The customer says they paid by UPI and gave a transaction id, but the owner hasn't confirmed yet. */
    public function awaitingUpiCheck(): bool
    {
        return $this->status === self::PENDING && $this->upi_reference !== null;
    }

    public function auditLabel(): string
    {
        return 'Order '.$this->number;
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    public function statusLabel(): string
    {
        if ($this->awaitingUpiCheck()) {
            return 'UPI payment to confirm';
        }

        return self::STATUSES[$this->status][0] ?? ucfirst($this->status);
    }

    public function statusClasses(): string
    {
        return self::STATUSES[$this->status][1] ?? 'bg-[#f1f5f9] text-[#475569]';
    }

    /** @return array<int,string> */
    public function nextStatuses(): array
    {
        if ($this->awaitingUpiCheck()) {
            return [self::CANCELLED];
        }

        return self::NEXT[$this->status] ?? [];
    }

    public function amountInPaise(): int
    {
        return (int) round((float) $this->total * 100);
    }

    /** A signed link the customer can keep to check the order (works without an account). */
    public function customerUrl(): string
    {
        return URL::signedRoute('order.show', $this->number);
    }

    public function fullAddress(): string
    {
        return collect([$this->address_line1, $this->address_line2, $this->city, $this->state.' '.$this->pincode])
            ->filter()->implode(', ');
    }
}

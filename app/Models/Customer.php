<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** A shopper's account. Signs in on the `customer` guard, never the staff (`web`) guard. */
class Customer extends Authenticatable
{
    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    /** The most recent paid (not cancelled) order of this shopper that contains the product, if any. */
    public function purchaseOf(Product $product): ?Order
    {
        return $this->orders()
            ->whereNotNull('paid_at')
            ->where('status', '!=', Order::CANCELLED)
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->latest('paid_at')
            ->first();
    }

    public function isVerified(): bool
    {
        return $this->email_verified_at !== null;
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** A shopper's account. Signs in on the `customer` guard, never the staff (`web`) guard. */
class Customer extends Authenticatable
{
    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function isVerified(): bool
    {
        return $this->email_verified_at !== null;
    }
}

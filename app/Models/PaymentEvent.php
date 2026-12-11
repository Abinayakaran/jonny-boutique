<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A Razorpay webhook event that has been processed (its id is unique, so retries are ignored). */
class PaymentEvent extends Model
{
    protected $fillable = ['event_id', 'type', 'order_id'];
}

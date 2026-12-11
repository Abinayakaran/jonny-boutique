<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent to the customer once the payment is confirmed. */
class OrderConfirmation extends Mailable
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Order '.$this->order->number.' confirmed – '.Setting::get('site_name'));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.order', with: ['order' => $this->order, 'forOwner' => false]);
    }
}

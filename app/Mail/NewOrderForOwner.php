<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent to the store's contact email when a new paid order comes in. */
class NewOrderForOwner extends Mailable
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'New order '.$this->order->number.' – ₹'.number_format((float) $this->order->total));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.order', with: ['order' => $this->order, 'forOwner' => true]);
    }
}

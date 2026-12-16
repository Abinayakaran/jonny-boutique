<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A message sent from the Contact Us form. Replying goes straight to the customer. */
class ContactEnquiry extends Mailable
{
    use Queueable;

    /** @param array{name: string, email: string, phone?: ?string, topics?: array<string>, subject?: ?string, message: string} $enquiry */
    public function __construct(public array $enquiry) {}

    public function envelope(): Envelope
    {
        $subject = trim((string) ($this->enquiry['subject'] ?? ''));

        return new Envelope(
            replyTo: [new Address($this->enquiry['email'], $this->enquiry['name'])],
            subject: ($subject !== '' ? $subject : 'Website enquiry').' – '.$this->enquiry['name'],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.contact', with: ['enquiry' => $this->enquiry]);
    }
}

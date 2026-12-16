<?php

namespace App\Mail;

use App\Models\Setting;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The one-time code for verifying a new account ('verify') or resetting a password ('reset'). */
class CustomerOtp extends Mailable
{
    public function __construct(public string $code, public string $purpose, public string $name) {}

    public function envelope(): Envelope
    {
        $what = $this->purpose === 'reset' ? 'password reset code' : 'verification code';

        return new Envelope(subject: $this->code.' is your '.Setting::get('site_name').' '.$what);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.otp');
    }
}

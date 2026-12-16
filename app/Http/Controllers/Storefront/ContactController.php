<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Mail\ContactEnquiry;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** The enquiry form on the Contact Us page: emails the message to the shop's contact address. */
class ContactController extends Controller
{
    /** "What can we help you with?" choices; at least one is required and they become the email subject. */
    public const TOPICS = [
        'Product Enquiry',
        'Size & Colour Availability',
        'Order Status',
        'Shipping & Delivery',
        'Return / Exchange',
        'Payment Issue',
        'Cancellation',
        'Bulk Order Enquiry',
        'Other',
    ];

    public function send(Request $request): RedirectResponse
    {
        $back = redirect()->to(url()->previous().'#contact-form');

        // Honeypot: real visitors never see or fill this field, so quietly accept and drop bot posts.
        if (filled($request->input('website'))) {
            return $back->with('contact_sent', true);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:160'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'topics' => ['required', 'array', 'min:1', 'max:'.count(self::TOPICS)],
            'topics.*' => ['string', \Illuminate\Validation\Rule::in(self::TOPICS)],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ], [
            'phone.regex' => 'Please enter a valid phone number.',
            'message.min' => 'Please tell us a little more (at least 10 characters).',
            'topics.required' => 'Please choose what we can help you with.',
            'topics.min' => 'Please choose what we can help you with.',
        ]);

        // Keep the form's order, whatever order the browser sent them in.
        $data['topics'] = array_values(array_intersect(self::TOPICS, $data['topics']));
        $data['subject'] = implode(', ', $data['topics']);

        $to = Setting::get('contact_email');
        if (! $to || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $to = config('mail.from.address');
        }

        try {
            Mail::to($to)->send(new ContactEnquiry($data));
        } catch (Throwable $e) {
            report($e);

            return $back->withInput()->withErrors(['contact' => 'Sorry, your message could not be sent right now. Please try again in a few minutes, or email us directly.']);
        }

        return $back->with('contact_sent', true);
    }
}

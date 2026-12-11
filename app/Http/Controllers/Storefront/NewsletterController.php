<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NewsletterController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        // Bots fill every field; people never see this one.
        if (filled($request->input('website'))) {
            return back()->with('newsletter', 'Thank you — you are on the list.');
        }

        $data = $request->validateWithBag('newsletter', [
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'source' => ['nullable', 'string', 'in:footer,home'],
        ], [
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address, like name@example.com.',
        ]);

        $email = Str::lower(trim($data['email']));
        $subscriber = NewsletterSubscriber::firstOrNew(['email' => $email]);
        $subscriber->fill([
            'source' => $data['source'] ?? 'footer',
            'ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')),
            'unsubscribed_at' => null,
        ])->save();

        // Same message whether new or existing, so the form never reveals who is subscribed.
        return back()->with('newsletter', 'Thank you — you are on the list.');
    }
}

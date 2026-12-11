<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use App\Services\Audit\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $subscribers = NewsletterSubscriber::query()
            ->when($q !== '', fn ($query) => $query->where('email', 'like', '%'.addcslashes($q, '%_\\').'%'))
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('admin.subscribers.index', [
            'subscribers' => $subscribers,
            'q' => $q,
            'activeCount' => NewsletterSubscriber::active()->count(),
        ]);
    }

    public function export(): StreamedResponse
    {
        ActivityLogger::log('subscribers_exported', null, [], label: 'Newsletter subscribers');

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['email', 'source', 'subscribed_at']);
            NewsletterSubscriber::active()->orderBy('id')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $row) {
                    // Guard against spreadsheet formula injection.
                    $email = preg_match('/^[=+\-@]/', $row->email) ? "'".$row->email : $row->email;
                    fputcsv($out, [$email, $row->source, $row->created_at?->toDateTimeString()]);
                }
            });
            fclose($out);
        }, 'newsletter-subscribers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function destroy(NewsletterSubscriber $subscriber): RedirectResponse
    {
        $subscriber->update(['unsubscribed_at' => now()]);
        ActivityLogger::log('subscriber_removed', null, [], label: 'Newsletter subscriber');

        return back()->with('success', 'Subscriber removed from the list.');
    }
}

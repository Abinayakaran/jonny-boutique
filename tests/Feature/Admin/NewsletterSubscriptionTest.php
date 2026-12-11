<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\NewsletterSubscriber;

class NewsletterSubscriptionTest extends AdminTestCase
{
    public function test_shoppers_can_subscribe_from_the_footer(): void
    {
        $this->get('/')->assertOk()->assertSee(route('newsletter.subscribe'), false);

        $this->from('/')->post(route('newsletter.subscribe'), ['email' => '  Asha@Example.COM ', 'source' => 'footer'])
            ->assertRedirect('/')
            ->assertSessionHas('newsletter');

        $subscriber = NewsletterSubscriber::sole();
        $this->assertSame('asha@example.com', $subscriber->email);
        $this->assertSame('footer', $subscriber->source);
        $this->assertSame(64, strlen($subscriber->ip_hash));
        $this->assertNotSame('127.0.0.1', $subscriber->ip_hash);    // the raw IP is never stored

        $this->followingRedirects()->from('/')->post(route('newsletter.subscribe'), ['email' => 'x@example.com'])
            ->assertSee('you are on the list');
    }

    public function test_subscribing_twice_keeps_one_row_and_resubscribes(): void
    {
        NewsletterSubscriber::create(['email' => 'asha@example.com', 'source' => 'footer', 'unsubscribed_at' => now()]);

        $this->from('/')->post(route('newsletter.subscribe'), ['email' => 'ASHA@example.com'])->assertSessionHas('newsletter');

        $this->assertSame(1, NewsletterSubscriber::count());
        $this->assertNull(NewsletterSubscriber::sole()->unsubscribed_at);
    }

    public function test_invalid_emails_and_bots_are_turned_away(): void
    {
        $this->from('/')->post(route('newsletter.subscribe'), ['email' => 'not-an-email'])
            ->assertRedirect('/')
            ->assertSessionHasErrors('email', null, 'newsletter');
        $this->from('/')->post(route('newsletter.subscribe'), ['email' => 'a@example.com', 'source' => 'evil'])
            ->assertSessionHasErrors('source', null, 'newsletter');

        // The honeypot answers like a success but stores nothing.
        $this->from('/')->post(route('newsletter.subscribe'), ['email' => 'bot@example.com', 'website' => 'http://spam.example'])
            ->assertSessionHas('newsletter');

        $this->assertSame(0, NewsletterSubscriber::count());
    }

    public function test_the_owner_can_list_export_and_remove_subscribers(): void
    {
        $sub = NewsletterSubscriber::create(['email' => 'asha@example.com', 'source' => 'footer']);
        NewsletterSubscriber::create(['email' => '=cmd@example.com', 'source' => 'home']);
        $this->admin();

        $this->get(route('admin.subscribers.index'))->assertOk()->assertSee('asha@example.com');
        $this->get(route('admin.subscribers.index', ['q' => 'cmd']))->assertOk()->assertDontSee('asha@example.com');

        $csv = $this->get(route('admin.subscribers.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('asha@example.com', $csv);
        $this->assertStringContainsString("'=cmd@example.com", $csv);   // spreadsheet formulas are neutralised

        $this->delete(route('admin.subscribers.destroy', $sub))->assertRedirect();
        $this->assertNotNull($sub->fresh()->unsubscribed_at);
    }

    public function test_staff_without_settings_access_cannot_see_subscribers(): void
    {
        $sub = NewsletterSubscriber::create(['email' => 'asha@example.com', 'source' => 'footer']);

        foreach ([Role::Analyst, Role::Editor] as $role) {
            $this->admin($role);
            $this->get(route('admin.subscribers.index'))->assertForbidden();
            $this->get(route('admin.subscribers.export'))->assertForbidden();
            $this->delete(route('admin.subscribers.destroy', $sub))->assertForbidden();
        }

        $this->assertNull($sub->fresh()->unsubscribed_at);
    }
}

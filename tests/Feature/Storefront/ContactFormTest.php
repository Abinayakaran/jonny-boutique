<?php

namespace Tests\Feature\Storefront;

use App\Mail\ContactEnquiry;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    private function contactPage(): Page
    {
        return Page::create(['title' => 'Contact Us', 'slug' => 'contact-us', 'body' => '<p>Write to us.</p>', 'is_published' => true]);
    }

    public function test_contact_page_shows_the_form_and_other_pages_do_not(): void
    {
        $this->contactPage();
        Page::create(['title' => 'Privacy Policy', 'slug' => 'privacy-policy', 'body' => '<p>Privacy.</p>', 'is_published' => true]);

        $this->get('/page/contact-us')->assertOk()->assertSee('Send us a message')->assertSee('What can we help you with?')->assertSee('Bulk Order Enquiry')->assertSee('action="'.route('contact.send').'"', false);
        $this->get('/page/privacy-policy')->assertOk()->assertDontSee('Send us a message');
    }

    public function test_enquiry_is_emailed_to_the_shop_with_reply_to_the_customer(): void
    {
        Mail::fake();
        Setting::updateOrCreate(['key' => 'contact_email'], ['value' => 'support@example.test']);
        $page = $this->contactPage();

        $this->from($page->url())->post('/contact', [
            'name' => 'Priya',
            'email' => 'priya@example.com',
            'phone' => '98765 43210',
            'topics' => ['Order Status', 'Size & Colour Availability'],
            'message' => 'Is the lavender midi dress true to size?',
        ])->assertRedirect($page->url().'#contact-form')->assertSessionHas('contact_sent');

        Mail::assertSent(ContactEnquiry::class, function (ContactEnquiry $mail) {
            return $mail->hasTo('support@example.test')
                && $mail->hasReplyTo('priya@example.com')
                && $mail->envelope()->subject === 'Size & Colour Availability, Order Status – Priya'
                && str_contains($mail->render(), 'Is the lavender midi dress true to size?');
        });
    }

    public function test_falls_back_to_the_mail_from_address_when_no_contact_email_is_set(): void
    {
        Mail::fake();
        config(['mail.from.address' => 'hello@example.test']);

        $this->post('/contact', ['name' => 'Ravi', 'email' => 'ravi@example.com', 'topics' => ['Shipping & Delivery'], 'message' => 'Do you ship to Madurai?'])
            ->assertSessionHas('contact_sent');

        Mail::assertSent(ContactEnquiry::class, fn (ContactEnquiry $mail) => $mail->hasTo('hello@example.test'));
    }

    public function test_invalid_input_is_rejected_and_nothing_is_sent(): void
    {
        Mail::fake();

        $this->post('/contact', ['name' => '', 'email' => 'not-an-email', 'message' => 'short'])
            ->assertSessionHasErrors(['name', 'email', 'message', 'topics']);

        // Only the listed topics are accepted.
        $this->post('/contact', ['name' => 'Asha', 'email' => 'asha@example.com', 'topics' => ['Free gift'], 'message' => 'Please send me something.'])
            ->assertSessionHasErrors('topics.0');

        Mail::assertNothingSent();
    }

    public function test_honeypot_submissions_are_dropped_silently(): void
    {
        Mail::fake();

        $this->post('/contact', ['name' => 'Bot', 'email' => 'bot@example.com', 'message' => 'Buy cheap followers now!!', 'website' => 'http://spam.test'])
            ->assertSessionHas('contact_sent');

        Mail::assertNothingSent();
    }
}

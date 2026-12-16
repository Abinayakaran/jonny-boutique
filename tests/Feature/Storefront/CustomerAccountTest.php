<?php

namespace Tests\Feature\Storefront;

use App\Mail\CustomerOtp;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function registration(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Priya Kumar', 'email' => 'Priya@Example.test', 'phone' => '98765 43210',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ];
    }

    private function sentCode(): string
    {
        $code = null;
        Mail::assertSent(CustomerOtp::class, function (CustomerOtp $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return $code;
    }

    public function test_guests_can_browse_but_must_log_in_to_use_the_cart(): void
    {
        $product = Product::factory()->create(['price' => 599, 'sell_online' => true]);
        $variant = $product->variants()->create(['sku' => $product->sku.'-M', 'size' => 'M']);
        $variant->forceFill(['stock' => 3])->save();
        $product->refreshPriceSummary();

        $this->get('/')->assertOk()->assertSee('Log in or sign up');
        $this->get($product->url())->assertOk()->assertSee('to add to cart and buy');
        $this->get('/bag')->assertRedirect('/account/login');
        $this->get('/checkout')->assertRedirect('/account/login');
        $this->from($product->url())->post('/bag', ['variant_id' => $variant->id, 'buy_now' => 1])->assertRedirect('/account/login');
        $this->assertEmpty(session('bag', []));
        // After logging in, the shopper lands back on the product page.
        $this->assertSame($product->url(), session('url.intended'));
    }

    public function test_sign_up_sends_a_code_and_verifying_it_logs_the_shopper_in(): void
    {
        $this->post('/account/register', $this->registration())->assertRedirect('/account/verify');

        $customer = Customer::sole();
        $this->assertSame('priya@example.test', $customer->email);
        $this->assertSame('9876543210', $customer->phone);
        $this->assertFalse($customer->isVerified());
        $this->assertGuest('customer');
        Mail::assertSent(CustomerOtp::class, fn ($m) => $m->hasTo('priya@example.test') && preg_match('/^\d{6}$/', $m->code));

        $this->get('/account/verify')->assertOk()->assertSee('priya@example.test');
        $this->post('/account/verify', ['code' => $this->sentCode()])->assertRedirect('/account');

        $this->assertTrue($customer->fresh()->isVerified());
        $this->assertAuthenticatedAs($customer->fresh(), 'customer');
        $this->get('/account')->assertOk()->assertSee('Profile information')->assertSee('Priya Kumar');
    }

    public function test_wrong_codes_are_refused_and_five_misses_kill_the_code(): void
    {
        $this->post('/account/register', $this->registration());
        $code = $this->sentCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        $this->post('/account/verify', ['code' => $wrong])->assertSessionHasErrors('code');
        $this->assertGuest('customer');

        for ($i = 0; $i < 4; $i++) {
            $this->post('/account/verify', ['code' => $wrong]);
        }
        // The right code no longer works after five wrong tries.
        $this->post('/account/verify', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertFalse(Customer::sole()->isVerified());
    }

    public function test_a_verified_email_cannot_be_registered_again(): void
    {
        Customer::create(['name' => 'Priya', 'email' => 'priya@example.test', 'phone' => '9876543210', 'password' => 'secret123'])
            ->forceFill(['email_verified_at' => now()])->save();

        $this->post('/account/register', $this->registration())->assertSessionHasErrors('email');
        Mail::assertNothingSent();
    }

    public function test_login_needs_the_right_password_and_a_verified_email(): void
    {
        $customer = Customer::create(['name' => 'Priya', 'email' => 'priya@example.test', 'phone' => '9876543210', 'password' => 'secret123']);

        $this->post('/account/login', ['email' => 'priya@example.test', 'password' => 'wrong-one'])->assertSessionHasErrors('email');
        $this->assertGuest('customer');

        // Not verified yet: a code is sent instead of logging in.
        $this->post('/account/login', ['email' => 'priya@example.test', 'password' => 'secret123'])->assertRedirect('/account/verify');
        $this->assertGuest('customer');
        Mail::assertSent(CustomerOtp::class);

        $customer->forceFill(['email_verified_at' => now()])->save();
        $this->post('/account/login', ['email' => 'priya@example.test', 'password' => 'secret123'])->assertRedirect('/account');
        $this->assertAuthenticatedAs($customer, 'customer');

        $this->post('/account/logout')->assertRedirect('/');
        $this->assertGuest('customer');
    }

    public function test_password_can_be_reset_with_an_emailed_code(): void
    {
        $customer = Customer::create(['name' => 'Priya', 'email' => 'priya@example.test', 'phone' => '9876543210', 'password' => 'secret123']);
        $customer->forceFill(['email_verified_at' => now()])->save();

        $this->post('/account/forgot-password', ['email' => 'priya@example.test'])->assertRedirect('/account/reset-password');
        $this->post('/account/reset-password', ['code' => $this->sentCode(), 'password' => 'newpass456', 'password_confirmation' => 'newpass456'])
            ->assertRedirect('/account');

        $this->assertAuthenticatedAs($customer->fresh(), 'customer');
        $this->assertTrue(password_verify('newpass456', $customer->fresh()->password));
    }

    public function test_forgot_password_does_not_reveal_unknown_emails(): void
    {
        $this->post('/account/forgot-password', ['email' => 'nobody@example.test'])->assertRedirect('/account/reset-password')
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'If nobody@example.test has an account'));
        Mail::assertNothingSent();
    }

    public function test_a_shopper_cannot_reach_the_admin(): void
    {
        $customer = Customer::create(['name' => 'Priya', 'email' => 'priya@example.test', 'phone' => '9876543210', 'password' => 'secret123']);
        $this->actingAs($customer, 'customer');

        $this->get('/admin')->assertRedirect('/admin/login');
    }
}

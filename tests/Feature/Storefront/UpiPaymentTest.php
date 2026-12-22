<?php

namespace Tests\Feature\Storefront;

use App\Enums\Role;
use App\Mail\OrderConfirmation;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Payments go through Razorpay only: the UPI QR step is gone. Orders already paid by UPI QR
 * before the switch can still be confirmed by the owner.
 */
class UpiPaymentTest extends TestCase
{
    use RefreshDatabase;

    private Customer $shopper;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shop.razorpay.key_id' => 'rzp_test_ABC123', 'shop.razorpay.key_secret' => 'test_key_secret_123', 'shop.shipping_fee' => 0]);
        Mail::fake();
        Http::fake(['api.razorpay.com/v1/orders' => fn ($request) => Http::response(['id' => 'order_TESTUPI123', 'amount' => $request['amount'], 'currency' => 'INR', 'status' => 'created'])]);

        $this->shopper = Customer::create(['name' => 'Priya Kumar', 'email' => 'priya@example.test', 'phone' => '9876543210', 'password' => 'secret123']);
        $this->shopper->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($this->shopper, 'customer');
    }

    private function placeOrder(): Order
    {
        $product = Product::factory()->create(['price' => 599, 'sell_online' => true]);
        $variant = $product->variants()->create(['sku' => $product->sku.'-M', 'size' => 'M']);
        $variant->forceFill(['stock' => 2])->save();
        $product->refreshPriceSummary();

        $this->post('/bag', ['variant_id' => $variant->id, 'buy_now' => 1])->assertRedirect('/checkout');
        $this->post('/checkout', [
            'customer_name' => 'Priya Kumar', 'email' => 'priya@example.test', 'phone' => '9876543210',
            'address_line1' => '12, Lake View Road', 'city' => 'Chennai', 'state' => 'Tamil Nadu', 'pincode' => '600001',
        ])->assertRedirect()->assertSessionHasNoErrors();

        return Order::sole();
    }

    public function test_payment_opens_razorpay_and_shows_no_upi_qr(): void
    {
        $order = $this->placeOrder();

        $this->assertSame('order_TESTUPI123', $order->razorpay_order_id);
        $this->assertFalse($order->isDirectUpi());

        $this->get("/checkout/pay/{$order->number}")->assertOk()
            ->assertSee('checkout.razorpay.com')
            ->assertDontSee('upi://pay', false);
        $this->post("/checkout/upi/{$order->number}", ['upi_reference' => '412345678901'])->assertNotFound();
    }

    public function test_an_earlier_upi_qr_order_can_still_be_marked_paid_by_the_owner(): void
    {
        $order = $this->placeOrder();
        // As saved by the old QR step: no Razorpay order, the customer's UPI transaction id.
        $order->forceFill(['payment_method' => 'upi', 'razorpay_order_id' => null, 'upi_reference' => '412345678901'])->save();
        $this->assertTrue($order->awaitingUpiCheck());

        $owner = User::factory()->role(Role::Owner)->create()->fresh();
        $this->actingAs($owner, 'web')->get("/admin/orders/{$order->id}")->assertOk()->assertSee('412345678901')->assertSee('Payment received: mark paid');
        $this->actingAs($owner, 'web')->post("/admin/orders/{$order->id}/confirm-upi")->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::PAID, $order->status);
        Mail::assertSent(OrderConfirmation::class);
    }
}

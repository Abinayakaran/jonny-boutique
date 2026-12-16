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

/** Until Razorpay keys are set, shoppers pay by scanning the shop's UPI QR and the owner confirms. */
class UpiPaymentTest extends TestCase
{
    use RefreshDatabase;

    private Customer $shopper;

    protected function setUp(): void
    {
        parent::setUp();
        config(['shop.razorpay.key_id' => null, 'shop.razorpay.key_secret' => null, 'shop.upi.id' => 'shop@okicici', 'shop.upi.name' => 'Style Shop', 'shop.shipping_fee' => 0]);
        Mail::fake();
        Http::fake();

        $this->shopper = Customer::create(['name' => 'Priya Kumar', 'email' => 'priya@example.test', 'phone' => '9876543210', 'password' => 'secret123']);
        $this->shopper->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($this->shopper, 'customer');
    }

    private function placeOrder(int $stock = 2): Order
    {
        $product = Product::factory()->create(['price' => 599, 'sell_online' => true]);
        $variant = $product->variants()->create(['sku' => $product->sku.'-M', 'size' => 'M']);
        $variant->forceFill(['stock' => $stock])->save();
        $product->refreshPriceSummary();

        $this->post('/bag', ['variant_id' => $variant->id, 'buy_now' => 1])->assertRedirect('/checkout');
        $this->post('/checkout', [
            'customer_name' => 'Priya Kumar', 'email' => 'priya@example.test', 'phone' => '9876543210',
            'address_line1' => '12, Lake View Road', 'city' => 'Chennai', 'state' => 'Tamil Nadu', 'pincode' => '600001',
        ])->assertRedirect();

        return Order::sole();
    }

    public function test_checkout_shows_a_upi_qr_with_the_exact_amount(): void
    {
        $order = $this->placeOrder();

        $this->assertSame('upi', $order->payment_method);
        $this->assertNull($order->razorpay_order_id);
        $this->assertSame($this->shopper->id, $order->customer_id);
        $this->assertTrue($order->stock_reserved);
        Http::assertNothingSent();

        $this->get("/checkout/pay/{$order->number}")->assertOk()
            ->assertSee('shop@okicici')
            ->assertSee('upi://pay?pa=shop@okicici&amp;pn=Style%20Shop&amp;am=599.00&amp;cu=INR', false)
            ->assertDontSee('checkout.razorpay.com');
    }

    public function test_transaction_id_waits_for_the_owner_who_marks_it_paid(): void
    {
        $order = $this->placeOrder();

        $this->post("/checkout/upi/{$order->number}", ['upi_reference' => 'abc'])->assertSessionHasErrors('upi_reference');
        $this->post("/checkout/upi/{$order->number}", ['upi_reference' => '4123 4567 8901'])->assertRedirect($order->customerUrl());

        $order->refresh();
        $this->assertSame('412345678901', $order->upi_reference);
        $this->assertTrue($order->awaitingUpiCheck());
        $this->assertFalse($order->isPaid());
        $this->assertSame([], session('bag', []));
        $this->get($order->customerUrl())->assertSee('412345678901');

        // It is not expired by the stock-hold clean-up while the owner checks.
        $this->travel(2)->hours();
        $this->artisan('shop:release-expired')->assertSuccessful();
        $this->assertSame(Order::PENDING, $order->fresh()->status);

        config(['admin.require_two_factor' => false]);
        $owner = User::factory()->role(Role::Owner)->create()->fresh();
        $this->actingAs($owner, 'web')->get("/admin/orders/{$order->id}")->assertOk()->assertSee('412345678901')->assertSee('Payment received: mark paid');
        $this->actingAs($owner, 'web')->post("/admin/orders/{$order->id}/confirm-upi")->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::PAID, $order->status);
        $this->assertSame('upi', $order->payment_method);
        Mail::assertSent(OrderConfirmation::class);
    }

    public function test_a_transaction_id_cannot_be_reused(): void
    {
        $first = $this->placeOrder(5);
        $this->post("/checkout/upi/{$first->number}", ['upi_reference' => '412345678901']);

        $product = Product::factory()->create(['price' => 300, 'sell_online' => true]);
        $variant = $product->variants()->create(['sku' => $product->sku.'-S', 'size' => 'S']);
        $variant->forceFill(['stock' => 1])->save();
        $this->post('/bag', ['variant_id' => $variant->id]);
        $this->post('/checkout', [
            'customer_name' => 'Priya Kumar', 'email' => 'priya@example.test', 'phone' => '9876543210',
            'address_line1' => '12, Lake View Road', 'city' => 'Chennai', 'state' => 'Tamil Nadu', 'pincode' => '600001',
        ]);
        $second = Order::latest('id')->first();

        $this->post("/checkout/upi/{$second->number}", ['upi_reference' => '412345678901'])->assertSessionHasErrors('upi_reference');
    }
}

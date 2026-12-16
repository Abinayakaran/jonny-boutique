<?php

namespace Tests\Feature\Storefront;

use App\Mail\NewOrderForOwner;
use App\Models\Customer;
use App\Mail\OrderConfirmation;
use App\Models\Order;
use App\Models\PaymentEvent;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Services\Shop\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ShopCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private const KEY_SECRET = 'test_key_secret_123';
    private const HOOK_SECRET = 'test_webhook_secret_456';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'shop.razorpay.key_id' => 'rzp_test_ABC123',
            'shop.razorpay.key_secret' => self::KEY_SECRET,
            'shop.razorpay.webhook_secret' => self::HOOK_SECRET,
            'shop.shipping_fee' => 79,
            'shop.free_shipping_over' => 999,
        ]);
        Mail::fake();

        // The cart and checkout need a verified shopper account.
        $shopper = Customer::create(['name' => 'Priya Kumar', 'email' => 'priya@example.test', 'phone' => '9876543210', 'password' => 'secret123']);
        $shopper->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($shopper, 'customer');
    }

    /** A product sold on the website at ₹599 with stock per size. */
    private function sellable(array $stock = ['M' => 3, 'L' => 0], float $price = 599): Product
    {
        $product = Product::factory()->create(['price' => $price, 'sell_online' => true]);
        $i = 0;
        foreach ($stock as $size => $count) {
            $variant = $product->variants()->create(['sku' => $product->sku.'-'.$size, 'size' => $size, 'sort_order' => $i++]);
            $variant->forceFill(['stock' => $count])->save();
        }
        $product->refreshPriceSummary();

        return $product->fresh('variants');
    }

    private function variant(Product $product, string $size): ProductVariant
    {
        return $product->variants->firstWhere('size', $size);
    }

    private function address(array $overrides = []): array
    {
        return $overrides + [
            'customer_name' => 'Priya Kumar',
            'email' => 'priya@example.test',
            'phone' => '9876543210',
            'address_line1' => '12, Lake View Road',
            'address_line2' => 'Near the park',
            'city' => 'Chennai',
            'state' => 'Tamil Nadu',
            'pincode' => '600001',
        ];
    }

    private function fakeRazorpayOrder(string $id = 'order_TEST12345'): void
    {
        Http::fake(['api.razorpay.com/v1/orders' => function ($request) use ($id) {
            return Http::response(['id' => $id, 'amount' => $request['amount'], 'currency' => 'INR', 'status' => 'created']);
        }]);
    }

    /** Puts the product in the bag and places the order; returns the pending order. */
    private function placeOrder(Product $product, string $size = 'M', int $qty = 1): Order
    {
        $this->post('/bag', ['variant_id' => $this->variant($product, $size)->id, 'quantity' => $qty]);
        $this->fakeRazorpayOrder();
        $this->post('/checkout', $this->address())->assertRedirect();

        return Order::latest('id')->firstOrFail();
    }

    private function signature(string $orderId, string $paymentId): string
    {
        return hash_hmac('sha256', $orderId.'|'.$paymentId, self::KEY_SECRET);
    }

    private function webhook(array $payload, ?string $eventId = 'evt_1', ?string $secret = self::HOOK_SECRET)
    {
        $body = json_encode($payload);

        return $this->call('POST', '/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, $secret),
            'HTTP_X_RAZORPAY_EVENT_ID' => $eventId,
        ], $body);
    }

    private function capturedPayload(Order $order, ?int $amount = null): array
    {
        return ['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => [
            'id' => 'pay_HOOK12345', 'order_id' => $order->razorpay_order_id, 'amount' => $amount ?? $order->amountInPaise(),
            'currency' => 'INR', 'status' => 'captured', 'method' => 'upi',
        ]]]];
    }

    // ---- Product page & bag -------------------------------------------------

    public function test_product_page_shows_buy_box_only_when_sold_online(): void
    {
        $product = $this->sellable();
        $this->get($product->url())->assertOk()->assertSee('Buy from')->assertSee('Add to cart')->assertSee('Buy now');

        $product->forceFill(['sell_online' => false])->save();
        $this->get($product->url())->assertOk()->assertDontSee('Add to cart');
    }

    public function test_add_to_bag_caps_quantity_at_stock_and_shows_count(): void
    {
        $product = $this->sellable(['M' => 2]);

        $this->post('/bag', ['variant_id' => $this->variant($product, 'M')->id, 'quantity' => 5])
            ->assertRedirect()->assertSessionHas('bag_status');

        $this->assertSame([$this->variant($product, 'M')->id => 2], session('bag'));
        $this->get('/bag')->assertOk()->assertSee($product->name)->assertSee('Shopping cart, 2 items');
    }

    public function test_sold_out_or_unsold_sizes_cannot_be_added(): void
    {
        $product = $this->sellable(['M' => 1, 'L' => 0]);
        $this->post('/bag', ['variant_id' => $this->variant($product, 'L')->id])->assertSessionHasErrors('variant_id');

        $hidden = $this->sellable(['M' => 5]);
        $hidden->forceFill(['sell_online' => false])->save();
        $this->post('/bag', ['variant_id' => $this->variant($hidden, 'M')->id])->assertSessionHasErrors('variant_id');

        $this->assertEmpty(session('bag', []));
    }

    public function test_bag_quantity_can_be_changed_and_removed(): void
    {
        $product = $this->sellable(['M' => 5]);
        $id = $this->variant($product, 'M')->id;
        $this->post('/bag', ['variant_id' => $id]);

        $this->patch("/bag/{$id}", ['quantity' => 3])->assertRedirect();
        $this->assertSame([$id => 3], session('bag'));

        $this->delete("/bag/{$id}")->assertRedirect();
        $this->assertSame([], session('bag'));
    }

    public function test_bag_totals_add_delivery_below_the_free_threshold(): void
    {
        $product = $this->sellable(['M' => 5], 599);
        $this->post('/bag', ['variant_id' => $this->variant($product, 'M')->id]);
        $this->get('/bag')->assertSee('₹79.00')->assertSee('₹678.00')->assertSee('more for');

        $this->patch('/bag/'.$this->variant($product, 'M')->id, ['quantity' => 2]);
        $this->get('/bag')->assertSee('₹1,198.00')->assertSee('You get free delivery');
    }

    // ---- Checkout -----------------------------------------------------------

    public function test_checkout_validates_indian_phone_and_pincode(): void
    {
        $product = $this->sellable();
        $this->post('/bag', ['variant_id' => $this->variant($product, 'M')->id]);

        $this->post('/checkout', $this->address(['phone' => '12345', 'pincode' => '0123', 'state' => 'Atlantis']))
            ->assertSessionHasErrors(['phone', 'pincode', 'state']);
        $this->assertSame(0, Order::count());
    }

    public function test_checkout_holds_stock_and_opens_razorpay_with_server_side_amount(): void
    {
        $product = $this->sellable(['M' => 3], 599);
        $order = $this->placeOrder($product, 'M', 2);

        $this->assertSame(Order::PENDING, $order->status);
        $this->assertSame('1198.00', (string) $order->total);
        $this->assertSame('0.00', (string) $order->shipping);
        $this->assertSame('order_TEST12345', $order->razorpay_order_id);
        $this->assertTrue($order->stock_reserved);
        $this->assertSame(1, $this->variant($product, 'M')->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['order_id' => $order->id, 'change' => -2, 'reason' => 'order']);

        Http::assertSent(fn ($request) => $request->url() === 'https://api.razorpay.com/v1/orders'
            && $request['amount'] === 119800 && $request['receipt'] === $order->number);

        $page = $this->get("/checkout/pay/{$order->number}")->assertOk()->assertSee('order_TEST12345')->assertSee('rzp_test_ABC123');
        $csp = $page->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('frame-src https://api.razorpay.com', $csp);
        $this->assertStringContainsString('https://checkout.razorpay.com', $csp);
        $this->assertStringNotContainsString('; ;', $csp);
        // The rest of the site keeps the strict policy.
        $this->assertStringNotContainsString('razorpay', $this->get('/')->headers->get('Content-Security-Policy'));
    }

    public function test_pay_page_is_private_to_the_browser_that_placed_the_order(): void
    {
        $order = $this->placeOrder($this->sellable());

        $this->flushSession();
        $this->get("/checkout/pay/{$order->number}")->assertNotFound();
    }

    public function test_checkout_stops_when_a_size_sold_out_meanwhile(): void
    {
        $product = $this->sellable(['M' => 1]);
        $this->post('/bag', ['variant_id' => $this->variant($product, 'M')->id]);
        $this->variant($product, 'M')->forceFill(['stock' => 0])->save();
        $this->fakeRazorpayOrder();

        $this->post('/checkout', $this->address())->assertRedirect('/bag');
        $this->assertSame(0, Order::count());
        Http::assertNothingSent();
    }

    public function test_razorpay_failure_gives_the_stock_back(): void
    {
        $product = $this->sellable(['M' => 2]);
        $this->post('/bag', ['variant_id' => $this->variant($product, 'M')->id]);
        Http::fake(['api.razorpay.com/*' => Http::response(['error' => ['description' => 'Authentication failed']], 401)]);

        $this->post('/checkout', $this->address())->assertSessionHasErrors('payment');

        $this->assertSame(2, $this->variant($product, 'M')->fresh()->stock);
        $this->assertSame(Order::EXPIRED, Order::sole()->status);
    }

    public function test_checkout_is_blocked_without_razorpay_keys_or_a_upi_id(): void
    {
        config(['shop.razorpay.key_id' => null, 'shop.upi.id' => null]);
        $product = $this->sellable();
        $this->post('/bag', ['variant_id' => $this->variant($product, 'M')->id]);

        $this->get('/checkout')->assertOk()->assertSee('Online payment is being set up');
        $this->post('/checkout', $this->address())->assertSessionHasErrors('payment');
        $this->assertSame(0, Order::count());
    }

    // ---- Payment confirmation ----------------------------------------------

    public function test_valid_payment_signature_marks_the_order_paid_and_emails(): void
    {
        Setting::create(['key' => 'contact_email', 'value' => 'shop@example.test']);
        $order = $this->placeOrder($this->sellable());

        $response = $this->post('/checkout/verify', [
            'razorpay_order_id' => $order->razorpay_order_id,
            'razorpay_payment_id' => 'pay_ABC12345',
            'razorpay_signature' => $this->signature($order->razorpay_order_id, 'pay_ABC12345'),
        ]);

        $order->refresh();
        $response->assertRedirect($order->customerUrl());
        $this->assertSame(Order::PAID, $order->status);
        $this->assertSame('pay_ABC12345', $order->razorpay_payment_id);
        $this->assertNotNull($order->paid_at);
        $this->assertSame([], session('bag', []));
        Mail::assertSent(OrderConfirmation::class, fn ($m) => $m->hasTo('priya@example.test'));
        Mail::assertSent(NewOrderForOwner::class, fn ($m) => $m->hasTo('shop@example.test'));

        $this->get($order->customerUrl())->assertOk()->assertSee($order->number)->assertSee('Order progress');
        $this->get("/order/{$order->number}")->assertForbidden();
    }

    public function test_forged_payment_signature_is_rejected(): void
    {
        $order = $this->placeOrder($this->sellable());

        $this->post('/checkout/verify', [
            'razorpay_order_id' => $order->razorpay_order_id,
            'razorpay_payment_id' => 'pay_ABC12345',
            'razorpay_signature' => hash_hmac('sha256', $order->razorpay_order_id.'|pay_ABC12345', 'wrong-secret'),
        ])->assertRedirect("/checkout/pay/{$order->number}")->assertSessionHasErrors('payment');

        $this->assertFalse($order->fresh()->isPaid());
        Mail::assertNothingSent();
    }

    public function test_verify_rejects_an_order_from_another_session(): void
    {
        $order = $this->placeOrder($this->sellable());
        $this->flushSession();

        $this->post('/checkout/verify', [
            'razorpay_order_id' => $order->razorpay_order_id,
            'razorpay_payment_id' => 'pay_ABC12345',
            'razorpay_signature' => $this->signature($order->razorpay_order_id, 'pay_ABC12345'),
        ])->assertNotFound();
    }

    public function test_webhook_confirms_payment_once(): void
    {
        $order = $this->placeOrder($this->sellable());

        $this->webhook($this->capturedPayload($order))->assertOk()->assertJson(['status' => 'ok']);
        $order->refresh();
        $this->assertSame(Order::PAID, $order->status);
        $this->assertSame('upi', $order->payment_method);
        Mail::assertSentCount(1);

        // Razorpay retries the same event: nothing happens twice.
        $this->webhook($this->capturedPayload($order))->assertOk()->assertJson(['status' => 'duplicate']);
        // The browser callback arriving after the webhook is harmless too.
        $this->assertFalse(app(OrderService::class)->markPaid($order, 'pay_HOOK12345'));
        Mail::assertSentCount(1);
        $this->assertSame(1, PaymentEvent::count());
    }

    public function test_webhook_with_bad_signature_or_wrong_amount_is_not_trusted(): void
    {
        $order = $this->placeOrder($this->sellable());

        $this->webhook($this->capturedPayload($order), 'evt_bad', 'not-the-secret')->assertStatus(400);
        $this->assertFalse($order->fresh()->isPaid());

        $this->webhook($this->capturedPayload($order, 100), 'evt_amount')->assertOk()->assertJson(['status' => 'amount mismatch']);
        $this->assertFalse($order->fresh()->isPaid());
        $this->assertNotNull($order->fresh()->attention);
    }

    // ---- Abandoned payments -------------------------------------------------

    public function test_unpaid_orders_expire_and_release_stock(): void
    {
        $product = $this->sellable(['M' => 1]);
        $order = $this->placeOrder($product);
        $this->assertSame(0, $this->variant($product, 'M')->fresh()->stock);

        $this->travel(31)->minutes();
        $this->artisan('shop:release-expired')->assertSuccessful();

        $this->assertSame(Order::EXPIRED, $order->fresh()->status);
        $this->assertSame(1, $this->variant($product, 'M')->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['order_id' => $order->id, 'change' => 1, 'reason' => 'release']);
    }

    public function test_late_payment_takes_stock_again_or_flags_the_order(): void
    {
        $product = $this->sellable(['M' => 1]);
        $order = $this->placeOrder($product);
        $this->travel(31)->minutes();
        app(OrderService::class)->expireStale();

        // Someone else buys the last piece meanwhile.
        $this->variant($product, 'M')->forceFill(['stock' => 0])->save();

        $this->webhook($this->capturedPayload($order))->assertOk();
        $order->refresh();
        $this->assertSame(Order::PAID, $order->status);
        $this->assertStringContainsString('sold out', (string) $order->attention);
        $this->assertSame(0, $this->variant($product, 'M')->fresh()->stock);
    }

    public function test_paid_order_makes_product_show_sold_out_when_last_piece_goes(): void
    {
        $product = $this->sellable(['M' => 1]);
        $this->assertTrue($product->fresh()->in_stock);

        $this->placeOrder($product);

        $this->assertFalse($product->fresh()->in_stock);
        $this->assertSame(0, (int) StockMovement::where('product_id', $product->id)->sum('stock_after'));
    }
}

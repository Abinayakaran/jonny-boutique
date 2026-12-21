<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Mail\CustomerOtp;
use App\Models\Customer;
use App\Models\CustomerActivity;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Shop\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CustomersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function customer(string $name = 'Priya Kumar', string $email = 'priya@example.test'): Customer
    {
        $c = Customer::create(['name' => $name, 'email' => $email, 'phone' => '9876543210', 'password' => 'secret123']);
        $c->forceFill(['email_verified_at' => now()])->save();

        return $c->fresh();
    }

    private function paidOrder(Customer $customer, float $total = 799): Order
    {
        $order = Order::create([
            'customer_name' => $customer->name, 'email' => $customer->email, 'phone' => '9876543210',
            'address_line1' => '4 Temple Street', 'city' => 'Madurai', 'state' => 'Tamil Nadu', 'pincode' => '625001',
            'subtotal' => $total, 'shipping' => 0, 'total' => $total,
        ]);
        $product = Product::factory()->create();
        $order->items()->create(['product_id' => $product->id, 'name' => $product->name, 'sku' => $product->sku, 'size' => 'M', 'unit_price' => $total, 'quantity' => 1, 'line_total' => $total]);
        $order->forceFill(['customer_id' => $customer->id])->save();
        $order->forceFill(['stock_reserved' => true])->save();
        app(OrderService::class)->markPaid($order, 'pay_test', 'upi');

        return $order->fresh();
    }

    private function manager(): User
    {
        return User::factory()->role(Role::Manager)->create()->fresh();
    }

    private function sentCode(): string
    {
        $code = null;
        Mail::assertSent(CustomerOtp::class, function (CustomerOtp $m) use (&$code) {
            $code = $m->code;

            return true;
        });

        return $code;
    }

    public function test_shopper_actions_are_recorded_in_the_activity_log(): void
    {
        $this->post('/account/register', ['name' => 'Priya Kumar', 'email' => 'priya@example.test', 'phone' => '9876543210', 'password' => 'secret123', 'password_confirmation' => 'secret123']);
        $this->post('/account/verify', ['code' => $this->sentCode()]);
        $customer = Customer::sole();

        $this->put('/account', ['name' => 'Priya K Raman', 'phone' => '9123456780']);
        $this->put('/account/password', ['current_password' => 'secret123', 'password' => 'newpass456', 'password_confirmation' => 'newpass456']);
        $this->post('/account/logout');
        $this->post('/account/login', ['email' => 'priya@example.test', 'password' => 'wrong-pass1']);
        $this->post('/account/login', ['email' => 'priya@example.test', 'password' => 'newpass456']);

        $events = $customer->activities()->orderBy('id')->pluck('event')->all();
        $this->assertSame(['signed_up', 'email_verified', 'login', 'profile_updated', 'password_changed', 'logout', 'login_failed', 'login'], $events);

        $profile = $customer->activities()->where('event', 'profile_updated')->sole();
        $this->assertSame(['name' => ['Priya Kumar', 'Priya K Raman'], 'phone' => ['9876543210', '9123456780']], $profile->meta);
        $this->assertNotNull($customer->activities()->where('event', 'login')->first()->ip);

        // Wrong passwords for emails that have no account are not logged against anyone.
        $this->post('/account/logout');
        $this->post('/account/login', ['email' => 'nobody@example.test', 'password' => 'whatever1']);
        $this->assertSame(8, CustomerActivity::count() - 1); // only the logout above was added
    }

    public function test_orders_and_shop_updates_are_recorded(): void
    {
        $customer = $this->customer();
        $order = $this->paidOrder($customer);
        app(OrderService::class)->changeStatus($order, Order::SHIPPED, ['courier' => 'Delhivery', 'tracking_number' => 'DL123']);

        $paid = $customer->activities()->where('event', 'order_paid')->sole();
        $this->assertStringContainsString($order->number, $paid->description);
        $this->assertStringContainsString('₹799.00', $paid->description);
        $this->assertNull($paid->ip); // not the shopper's own browser
        $this->assertStringContainsString('via Delhivery (DL123)', $customer->activities()->where('event', 'order_status')->sole()->description);
    }

    public function test_managers_see_the_customer_list_search_and_details(): void
    {
        $priya = $this->customer();
        $this->paidOrder($priya, 1299);
        $asha = $this->customer('Asha Raman', 'asha@example.test');
        $asha->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($this->manager(), 'web');
        $this->get('/admin/customers')->assertOk()
            ->assertSee('Priya Kumar')->assertSee('Asha Raman')->assertSee('₹1,299.00')->assertSee('not verified');
        $this->get('/admin/customers?q=asha')->assertSee('asha@example.test')->assertDontSee('priya@example.test');
        $this->get('/admin/customers?show=buyers')->assertSee('priya@example.test')->assertDontSee('asha@example.test');
        $this->get('/admin/customers?q=98765')->assertSee('priya@example.test');
        $this->get('/admin/customers?sort=spent')->assertOk();

        $this->get("/admin/customers/{$priya->id}")->assertOk()
            ->assertSee('Activity log')->assertSee('Paid for order')->assertSee($priya->orders()->first()->number);
        $this->get("/admin/customers/{$priya->id}?event=order_paid")->assertOk()->assertSee('Paid for order');
        $this->get('/admin/customers/activity')->assertOk()->assertSee('Priya Kumar');
    }

    public function test_only_staff_who_manage_orders_can_see_customers(): void
    {
        $customer = $this->customer();
        $this->get('/admin/customers')->assertRedirect();

        $editor = User::factory()->role(Role::Editor)->create()->fresh();
        $this->actingAs($editor, 'web')->get('/admin/customers')->assertForbidden();
        $this->get("/admin/customers/{$customer->id}")->assertForbidden();
        $this->get('/admin/customers/activity')->assertForbidden();
    }
}

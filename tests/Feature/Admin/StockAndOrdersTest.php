<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\Shop\Inventory;
use App\Services\Shop\OutOfStock;

class StockAndOrdersTest extends AdminTestCase
{
    private function productWithStock(array $stock = ['S' => 4, 'M' => 2]): Product
    {
        $product = Product::factory()->create(['price' => 799, 'sell_online' => true, 'mrp' => 1299]);
        foreach (array_keys($stock) as $i => $size) {
            $v = $product->variants()->create(['sku' => $product->sku.'-'.$size, 'size' => $size, 'sort_order' => $i]);
            $v->forceFill(['stock' => $stock[$size]])->save();
        }

        return $product->fresh('variants');
    }

    /** A paid order holding one piece of size M. */
    private function paidOrder(Product $product): Order
    {
        $variant = $product->variants->firstWhere('size', 'M');
        $order = Order::create([
            'customer_name' => 'Asha', 'email' => 'asha@example.test', 'phone' => '9123456780',
            'address_line1' => '4 Temple Street', 'city' => 'Madurai', 'state' => 'Tamil Nadu', 'pincode' => '625001',
            'subtotal' => 799, 'shipping' => 79, 'total' => 878,
        ]);
        $order->items()->create([
            'product_id' => $product->id, 'product_variant_id' => $variant->id, 'name' => $product->name,
            'sku' => $variant->sku, 'size' => 'M', 'unit_price' => 799, 'quantity' => 1, 'line_total' => 799,
        ]);
        app(Inventory::class)->reserve($order);
        $order->forceFill(['status' => Order::PAID, 'paid_at' => now(), 'razorpay_payment_id' => 'pay_X1234567'])->save();

        return $order->fresh();
    }

    // ---- Product form ---------------------------------------------------------

    public function test_product_form_saves_website_price_and_stock_per_size(): void
    {
        $user = $this->admin(Role::Editor);

        $this->post('/admin/products', [
            'name' => 'Mirror Work Kurta', 'sku' => 'jb-mw-1', 'category_id' => Category::factory()->create()->id,
            'gender' => 'women', 'status' => 'active', 'mrp' => 1499,
            'sell_online' => '1', 'price' => '999',
            'sizes' => ['S', 'M'], 'stock' => ['S' => '5', 'M' => '0', 'L' => '9'],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $product = Product::where('sku', 'JB-MW-1')->firstOrFail();
        $this->assertTrue($product->sell_online);
        $this->assertSame('999.00', (string) $product->price);
        $this->assertSame(['S' => 5, 'M' => 0], $product->variants()->pluck('stock', 'size')->all());
        $this->assertTrue($product->in_stock);
        $this->assertSame('999.00', (string) $product->min_price);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'change' => 5, 'reason' => 'set', 'user_id' => $user->id]);
    }

    public function test_unchanged_stock_on_the_form_does_not_overwrite_a_sale(): void
    {
        $this->admin(Role::Editor);
        $product = $this->productWithStock(['S' => 4, 'M' => 2]);
        // The form opened showing M = 2, then a website sale took one.
        $product->variants->firstWhere('size', 'M')->forceFill(['stock' => 1])->save();

        $this->put("/admin/products/{$product->id}", [
            'name' => $product->name, 'sku' => $product->sku, 'category_id' => $product->category_id,
            'gender' => 'women', 'status' => 'active', 'sell_online' => '1', 'price' => '799', 'mrp' => '1299',
            'sizes' => ['S', 'M'],
            'stock' => ['S' => '10', 'M' => '2'], 'stock_was' => ['S' => '4', 'M' => '2'],
        ])->assertRedirect();

        $this->assertSame(['S' => 10, 'M' => 1], $product->variants()->pluck('stock', 'size')->all());
    }

    public function test_selling_online_needs_a_price_sizes_and_price_within_mrp(): void
    {
        $this->admin(Role::Editor);
        $base = ['name' => 'Plain Top', 'sku' => 'jb-pt-1', 'category_id' => Category::factory()->create()->id, 'gender' => 'women', 'status' => 'draft'];

        $this->post('/admin/products', $base + ['sell_online' => '1'])->assertSessionHasErrors(['price', 'sizes']);
        $this->post('/admin/products', $base + ['sell_online' => '1', 'price' => '2000', 'mrp' => '1500', 'sizes' => ['M']])->assertSessionHasErrors('price');
    }

    // ---- Stock page -------------------------------------------------------------

    public function test_stock_page_lists_sizes_and_filters_low_stock(): void
    {
        $this->admin(Role::Editor);
        $low = $this->productWithStock(['S' => 1]);
        $plenty = $this->productWithStock(['M' => 40]);

        $this->get('/admin/stock')->assertOk()->assertSee($low->name)->assertSee($plenty->name)->assertSee('Pieces in stock');
        $this->get('/admin/stock?show=low')->assertOk()->assertSee($low->name)->assertDontSee($plenty->name);
    }

    public function test_bulk_stock_update_logs_reason_and_skips_untouched_sizes(): void
    {
        $user = $this->admin(Role::Editor);
        $product = $this->productWithStock(['S' => 4, 'M' => 2]);
        [$s, $m] = [$product->variants->firstWhere('size', 'S'), $product->variants->firstWhere('size', 'M')];

        $this->put('/admin/stock', [
            'stock' => [$s->id => 9, $m->id => 2],
            'stock_was' => [$s->id => 4, $m->id => 2],
            'reason' => 'restock', 'note' => 'Bill 2231',
        ])->assertRedirect()->assertSessionHas('status', 'Stock updated for 1 size.');

        $this->assertSame(9, $s->fresh()->stock);
        $movement = StockMovement::sole();
        $this->assertSame([5, 9, 'restock', 'Bill 2231', $user->id], [$movement->change, $movement->stock_after, $movement->reason, $movement->note, $movement->user_id]);

        $this->get('/admin/stock/history')->assertOk()->assertSee('New stock arrived')->assertSee('Bill 2231');
    }

    public function test_stock_cannot_go_below_zero_and_reservations_are_all_or_nothing(): void
    {
        $product = $this->productWithStock(['S' => 1, 'M' => 0]);
        $inventory = app(Inventory::class);

        $inventory->adjust($product->variants->firstWhere('size', 'S'), -5, 'damaged');
        $this->assertSame(0, $product->variants->firstWhere('size', 'S')->fresh()->stock);

        $this->expectException(OutOfStock::class);
        $this->paidOrder($product);
    }

    // ---- Orders -------------------------------------------------------------------

    public function test_orders_are_hidden_from_editors_and_open_for_managers(): void
    {
        $order = $this->paidOrder($this->productWithStock());

        $this->admin(Role::Editor);
        $this->get('/admin/orders')->assertForbidden();
        $this->get("/admin/orders/{$order->id}")->assertForbidden();

        $this->admin(Role::Manager);
        $this->get('/admin/orders')->assertOk()->assertSee($order->number)->assertSee('Asha');
        $this->get("/admin/orders/{$order->id}")->assertOk()->assertSee('What to pack')->assertSee('625001')->assertSee('pay_X1234567');
    }

    public function test_order_moves_through_shipping_with_tracking(): void
    {
        $this->admin(Role::Manager);
        $order = $this->paidOrder($this->productWithStock());

        $this->patch("/admin/orders/{$order->id}", ['status' => 'packed'])->assertRedirect();
        $this->patch("/admin/orders/{$order->id}", ['status' => 'shipped', 'courier' => 'Delhivery', 'tracking_number' => 'DLV-99812'])->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::SHIPPED, $order->status);
        $this->assertSame('DLV-99812', $order->tracking_number);
        $this->assertNotNull($order->packed_at);
        $this->assertNotNull($order->shipped_at);

        // A shipped order can't be cancelled from here.
        $this->patch("/admin/orders/{$order->id}", ['status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->get($order->customerUrl())->assertOk()->assertSee('DLV-99812');
    }

    public function test_cancelling_a_paid_order_puts_stock_back(): void
    {
        $this->admin(Role::Owner);
        $product = $this->productWithStock(['M' => 2]);
        $order = $this->paidOrder($product);
        $this->assertSame(1, $product->variants->first()->fresh()->stock);

        $this->patch("/admin/orders/{$order->id}", ['status' => 'cancelled'])
            ->assertRedirect()->assertSessionHas('status', fn ($m) => str_contains($m, 'Razorpay dashboard'));

        $this->assertSame(Order::CANCELLED, $order->fresh()->status);
        $this->assertSame(2, $product->variants->first()->fresh()->stock);
        $this->assertDatabaseHas('activity_logs', ['subject_type' => Order::class, 'subject_id' => $order->id]);
    }

    public function test_private_note_and_clearing_a_warning(): void
    {
        $this->admin(Role::Owner);
        $order = $this->paidOrder($this->productWithStock());
        $order->forceFill(['attention' => 'Check the amount.'])->save();

        $this->put("/admin/orders/{$order->id}/note", ['admin_note' => 'Gift wrap please', 'clear_attention' => '1'])->assertRedirect();

        $order->refresh();
        $this->assertSame('Gift wrap please', $order->admin_note);
        $this->assertNull($order->attention);
    }
}

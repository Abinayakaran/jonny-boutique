<?php

namespace Tests\Feature\Storefront;

use App\Enums\Role;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductReviewTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->product = Product::factory()->create(['rating' => 4.4, 'rating_count' => 120]);
    }

    private function shopper(string $name = 'Priya Kumar', string $email = 'priya@example.test'): Customer
    {
        $customer = Customer::create(['name' => $name, 'email' => $email, 'phone' => '9876543210', 'password' => 'secret123']);
        $customer->forceFill(['email_verified_at' => now()])->save();

        return $customer->fresh();
    }

    private function order(Customer $customer, Product $product, string $status = Order::PAID): Order
    {
        $order = Order::create([
            'customer_name' => $customer->name, 'email' => $customer->email, 'phone' => '9876543210',
            'address_line1' => '4 Temple Street', 'city' => 'Madurai', 'state' => 'Tamil Nadu', 'pincode' => '625001',
            'subtotal' => 799, 'shipping' => 0, 'total' => 799,
        ]);
        $order->items()->create([
            'product_id' => $product->id, 'name' => $product->name, 'sku' => $product->sku, 'size' => 'M',
            'unit_price' => 799, 'quantity' => 1, 'line_total' => 799,
        ]);
        $order->forceFill([
            'customer_id' => $customer->id, 'status' => $status,
            'paid_at' => $status === Order::PENDING ? null : now(),
        ])->save();

        return $order;
    }

    private function review(array $data = []): \Illuminate\Testing\TestResponse
    {
        return $this->from($this->product->url())->post("/product/{$this->product->slug}/reviews", $data + [
            'rating' => 5, 'title' => 'Lovely fabric', 'body' => 'Fits perfectly and the colour is just like the photos.',
        ]);
    }

    public function test_the_product_page_shows_the_reviews_section_to_guests(): void
    {
        $this->get($this->product->url())->assertOk()
            ->assertSee('Customer reviews')->assertSee('No reviews yet.')->assertSee('to write a review', false);
        $this->post("/product/{$this->product->slug}/reviews", ['rating' => 5, 'body' => 'Great kurta, love it.'])->assertRedirect('/account/login');
        $this->assertDatabaseCount('product_reviews', 0);
    }

    public function test_only_shoppers_with_a_paid_order_can_review(): void
    {
        $shopper = $this->shopper();
        $this->actingAs($shopper, 'customer');

        $this->get($this->product->url())->assertSee('Only shoppers who bought this product')->assertDontSee('Post review');
        $this->review()->assertRedirect($this->product->url().'#reviews');
        $this->assertDatabaseCount('product_reviews', 0);

        // Unpaid and cancelled orders don't count; nor does buying a different product.
        $this->order($shopper, $this->product, Order::PENDING);
        $this->order($shopper, $this->product, Order::CANCELLED);
        $this->order($shopper, Product::factory()->create());
        $this->review();
        $this->assertDatabaseCount('product_reviews', 0);
    }

    public function test_a_buyer_posts_a_review_that_goes_live_and_sets_the_rating(): void
    {
        $shopper = $this->shopper();
        $order = $this->order($shopper, $this->product);
        $this->actingAs($shopper, 'customer');

        $this->get($this->product->url())->assertSee('Write a review')->assertSee('Post review');
        $this->review(['rating' => 4])->assertRedirect($this->product->url().'#reviews')->assertSessionHas('review_status');

        $review = ProductReview::sole();
        $this->assertSame('Priya K.', $review->author_name);
        $this->assertSame($order->id, $review->order_id);
        $this->assertSame('M', $review->size);

        // The old (marketplace) rating is replaced by the reviews' rating.
        $this->product->refresh();
        $this->assertSame('4.0', (string) $this->product->rating);
        $this->assertSame(1, $this->product->rating_count);

        auth('customer')->logout();
        $this->get($this->product->url())->assertOk()
            ->assertSee('Lovely fabric')->assertSee('Priya K.')->assertDontSee('Priya Kumar')
            ->assertSee('Verified buyer')->assertSee('Based on 1 review')
            ->assertSee('"aggregateRating"', false);
    }

    public function test_writing_again_updates_the_review_and_the_shopper_can_delete_it(): void
    {
        $shopper = $this->shopper();
        $this->order($shopper, $this->product);
        $this->actingAs($shopper, 'customer');

        $this->review(['rating' => 2]);
        $this->review(['rating' => 5, 'title' => 'Changed my mind']);
        $this->assertSame(5, ProductReview::sole()->rating);
        $this->assertSame('Changed my mind', ProductReview::sole()->title);
        $this->get($this->product->url())->assertSee('Edit your review')->assertSee('Update review');

        $this->delete("/product/{$this->product->slug}/reviews")->assertRedirect($this->product->url().'#reviews');
        $this->assertDatabaseCount('product_reviews', 0);
        $this->product->refresh();
        $this->assertNull($this->product->rating);
        $this->assertSame(0, $this->product->rating_count);
    }

    public function test_review_input_is_validated_and_escaped(): void
    {
        $shopper = $this->shopper();
        $this->order($shopper, $this->product);
        $this->actingAs($shopper, 'customer');

        $this->review(['rating' => 6])->assertSessionHasErrors('rating', null, 'review');
        $this->review(['body' => 'short'])->assertSessionHasErrors('body', null, 'review');
        $this->review(['rating' => null])->assertSessionHasErrors('rating', null, 'review');
        $this->assertDatabaseCount('product_reviews', 0);

        $this->review(['body' => '<script>alert(1)</script> lovely dress']);
        $this->get($this->product->url())->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_the_average_covers_every_visible_review(): void
    {
        foreach ([['Asha Raman', 'a@example.test', 5], ['Bina Das', 'b@example.test', 4], ['Chitra', 'c@example.test', 2]] as [$name, $email, $stars]) {
            $shopper = $this->shopper($name, $email);
            $this->order($shopper, $this->product);
            $this->actingAs($shopper, 'customer')->review(['rating' => $stars]);
        }

        $this->product->refresh();
        $this->assertSame('3.7', (string) $this->product->rating);
        $this->assertSame(3, $this->product->rating_count);
        $this->assertSame('Chitra', ProductReview::where('rating', 2)->value('author_name'));
    }

    public function test_staff_can_hide_show_and_delete_reviews(): void
    {
        $shopper = $this->shopper();
        $this->order($shopper, $this->product);
        $this->actingAs($shopper, 'customer')->review(['rating' => 1, 'title' => 'Rude words here']);
        $review = ProductReview::sole();

        $editor = User::factory()->role(Role::Editor)->create()->fresh();
        $this->actingAs($editor, 'web')->get('/admin/reviews')->assertOk()->assertSee('Rude words here');

        $this->patch("/admin/reviews/{$review->id}", ['hidden' => 1])->assertRedirect();
        $this->assertTrue($review->fresh()->is_hidden);
        $this->assertNull($this->product->fresh()->rating);
        $this->get('/admin/reviews?show=hidden')->assertSee('Rude words here');

        auth('web')->logout();
        auth('customer')->logout();
        $this->get($this->product->url())->assertDontSee('Rude words here');

        $this->actingAs($editor, 'web')->patch("/admin/reviews/{$review->id}", ['hidden' => 0]);
        $this->assertSame('1.0', (string) $this->product->fresh()->rating);

        $this->delete("/admin/reviews/{$review->id}")->assertRedirect();
        $this->assertDatabaseCount('product_reviews', 0);
    }

    public function test_analysts_cannot_manage_reviews(): void
    {
        $analyst = User::factory()->role(Role::Analyst)->create()->fresh();
        $this->actingAs($analyst, 'web')->get('/admin/reviews')->assertForbidden();
    }

    public function test_sample_reviews_are_labelled_kept_out_of_google_and_removable(): void
    {
        $reviewed = Product::factory()->create();
        $shopper = $this->shopper();
        $this->order($shopper, $reviewed);
        $this->actingAs($shopper, 'customer');
        $this->from($reviewed->url())->post("/product/{$reviewed->slug}/reviews", ['rating' => 4, 'body' => 'A real review from a buyer.']);
        auth('customer')->logout();

        $this->artisan('reviews:samples', ['--force' => true])->assertSuccessful();

        // Products that already had reviews are left alone; the others get 2-4 samples.
        $this->assertSame(0, $reviewed->reviews()->where('is_sample', true)->count());
        $samples = $this->product->reviews()->where('is_sample', true)->count();
        $this->assertGreaterThanOrEqual(2, $samples);
        $this->assertSame($samples, $this->product->fresh()->rating_count);

        $this->get($this->product->url())->assertOk()->assertSee('Sample review')->assertDontSee('Verified buyer')
            ->assertDontSee('"aggregateRating"', false);
        $this->get($reviewed->url())->assertSee('Verified buyer')->assertSee('"aggregateRating"', false);

        // Running again adds nothing more.
        $this->artisan('reviews:samples', ['--force' => true]);
        $this->assertSame($samples, $this->product->reviews()->count());

        $this->artisan('reviews:samples', ['--remove' => true, '--force' => true])->assertSuccessful();
        $this->assertSame(0, ProductReview::where('is_sample', true)->count());
        $this->assertSame(1, ProductReview::count());
        $this->assertNull($this->product->fresh()->rating);
        $this->assertSame('4.0', (string) $reviewed->fresh()->rating);
    }
}

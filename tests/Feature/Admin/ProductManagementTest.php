<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\MarketplaceListing;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProductManagementTest extends AdminTestCase
{
    private function payload(array $overrides = []): array
    {
        return array_replace_recursive([
            'name' => 'Floral Cotton Kurta',
            'sku' => 'jb-test-1',
            'category_id' => Category::factory()->create()->id,
            'gender' => 'women',
            'status' => 'active',
            'short_description' => 'A breezy floral kurta.',
            'description' => '<p>Soft cotton.</p><script>alert(1)</script>',
            'sizes' => ['M', 'S'],
            'offers' => [
                'amazon' => ['url' => 'https://www.amazon.in/dp/B0ABC12345', 'price' => '999', 'mrp' => '1499', 'in_stock' => '1', 'is_active' => '1', 'is_verified' => '1'],
                'flipkart' => ['url' => 'https://www.flipkart.com/kurta/p/itm123', 'price' => '949', 'in_stock' => '1', 'is_active' => '1'],
                'meesho' => ['url' => '', 'price' => ''],
            ],
        ], $overrides);
    }

    public function test_create_product_with_offers_and_sizes(): void
    {
        $this->admin(Role::Editor);

        $response = $this->post('/admin/products', $this->payload());

        $product = Product::where('sku', 'JB-TEST-1')->firstOrFail();
        $response->assertRedirect(route('admin.products.edit', $product).'#photos');

        $this->assertSame('floral-cotton-kurta', $product->slug);
        $this->assertStringNotContainsString('<script', $product->description);
        $this->assertSame(['S', 'M'], $product->variants()->orderBy('sort_order')->pluck('size')->all());
        $this->assertSame(2, $product->listings()->count());
        $this->assertEquals(949, $product->fresh()->min_price);
        $this->assertNotNull($product->published_at);
        $this->assertNotNull($product->listings()->first()->last_checked_at);
        $this->assertDatabaseHas('activity_logs', ['event' => 'created', 'subject_type' => Product::class, 'subject_id' => $product->id]);
    }

    public function test_marketplace_urls_must_be_on_the_right_host(): void
    {
        $this->admin();

        $this->post('/admin/products', $this->payload(['offers' => [
            'amazon' => ['url' => 'https://evil.example.com/amazon.in', 'price' => '999'],
            'flipkart' => ['url' => 'http://www.flipkart.com/p/itm1', 'price' => '999'],
        ]]))->assertSessionHasErrors(['offers.amazon.url', 'offers.flipkart.url']);

        $this->assertSame(0, Product::count());
    }

    public function test_active_product_requires_a_marketplace_link(): void
    {
        $this->admin();
        $data = $this->payload();
        $data['offers'] = ['amazon' => ['url' => '', 'price' => '']];

        $this->post('/admin/products', $data)->assertSessionHasErrors('status');

        $data['status'] = 'draft';
        $this->post('/admin/products', $data)->assertSessionHasNoErrors();
        $this->assertSame('draft', Product::first()->status);
    }

    public function test_price_is_required_with_a_link(): void
    {
        $this->admin();
        $this->post('/admin/products', $this->payload(['offers' => ['amazon' => ['price' => '']]]))
            ->assertSessionHasErrors('offers.amazon.price');
    }

    public function test_update_removes_cleared_offers_and_keeps_old_slug_redirecting(): void
    {
        $this->admin();
        $product = Product::factory()->withOffers()->create(['slug' => 'old-name']);
        $data = $this->payload(['name' => 'New Name', 'slug' => 'new-name', 'sku' => $product->sku, 'category_id' => $product->category_id]);
        $data['offers']['flipkart']['url'] = '';

        $this->put(route('admin.products.update', $product), $data)->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame('new-name', $product->slug);
        $this->assertEqualsCanonicalizing(['amazon'], $product->listings()->get()->map(fn ($l) => $l->marketplace->value)->all());
        $this->get('/product/old-name')->assertRedirect('/product/new-name')->assertStatus(301);

        $log = ActivityLog::where('event', 'updated')->where('subject_id', $product->id)->where('subject_type', Product::class)->firstOrFail();
        $this->assertSame(['from' => 'old-name', 'to' => 'new-name'], $log->changes['slug']);
    }

    public function test_size_specific_links_inherit_offer_price(): void
    {
        $this->admin();
        $this->post('/admin/products', $this->payload(['size_links' => ['M' => ['amazon' => 'https://www.amazon.in/dp/B0SIZEM']]]))->assertSessionHasNoErrors();

        $listing = MarketplaceListing::whereNotNull('product_variant_id')->firstOrFail();
        $this->assertSame('M', $listing->variant->size);
        $this->assertEquals(999, $listing->price);
    }

    public function test_size_link_for_unselected_size_is_rejected(): void
    {
        $this->admin();
        $this->post('/admin/products', $this->payload(['size_links' => ['XL' => ['amazon' => 'https://www.amazon.in/dp/B0SIZEXL']]]))
            ->assertSessionHasErrors('size_links.XL.amazon');
    }

    public function test_bulk_actions_skip_products_without_offers(): void
    {
        $this->admin();
        $ready = Product::factory()->draft()->withOffers(['amazon' => 500])->create();
        $empty = Product::factory()->draft()->create();

        $this->post('/admin/products/bulk', ['ids' => [$ready->id, $empty->id], 'action' => 'active'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '1 skipped'));

        $this->assertSame('active', $ready->fresh()->status);
        $this->assertSame('draft', $empty->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['event' => 'bulk_active']);

        $this->post('/admin/products/bulk', ['ids' => [$ready->id], 'action' => 'trash']);
        $this->assertSoftDeleted($ready);
        $this->get('/admin/products?status=trashed')->assertOk()->assertSee($ready->name);

        $this->post('/admin/products/bulk', ['ids' => [$ready->id], 'action' => 'restore']);
        $this->assertNotSoftDeleted($ready);
    }

    public function test_product_index_filters(): void
    {
        $this->admin();
        $a = Product::factory()->withOffers()->create(['name' => 'Alpha Kurta']);
        $b = Product::factory()->create(['name' => 'Beta Dress']);

        $this->get('/admin/products?q=Alpha')->assertOk()->assertSee('Alpha Kurta')->assertDontSee('Beta Dress');
        $this->get('/admin/products?issue=no_offers')->assertOk()->assertSee('Beta Dress')->assertDontSee('Alpha Kurta');
        $this->get('/admin/products?status=bogus')->assertSessionHasErrors('status');
    }

    public function test_photos_chosen_on_the_new_product_form_upload_with_the_product(): void
    {
        Storage::fake('public');
        $this->admin();

        $response = $this->post('/admin/products', $this->payload([
            'images' => [UploadedFile::fake()->image('front.jpg', 800, 1000), UploadedFile::fake()->image('back.png', 900, 900)],
        ]));

        $product = Product::where('sku', 'JB-TEST-1')->firstOrFail();
        $response->assertRedirect(route('admin.products.edit', $product));
        $images = $product->images()->orderBy('sort_order')->get();
        $this->assertCount(2, $images);
        Storage::disk('public')->assertExists("{$images->first()->path}-400.webp");

        // A file that is not an image is refused and nothing is created.
        $this->post('/admin/products', $this->payload(['sku' => 'JB-TEST-2', 'images' => [UploadedFile::fake()->create('notes.pdf', 20, 'application/pdf')]]))
            ->assertSessionHasErrors('images.0');
        $this->assertDatabaseMissing('products', ['sku' => 'JB-TEST-2']);
    }

    public function test_photo_upload_creates_webp_renditions_and_can_be_deleted(): void
    {
        Storage::fake('public');
        $this->admin();
        $product = Product::factory()->withOffers()->create();

        $this->post(route('admin.products.images.store', $product), [
            'images' => [UploadedFile::fake()->image('front.jpg', 800, 1000), UploadedFile::fake()->image('back.png', 900, 900)],
        ])->assertRedirect(route('admin.products.edit', $product).'#photos');

        $images = $product->images()->get();
        $this->assertCount(2, $images);
        $first = $images->first();
        $this->assertNotEmpty($first->alt);
        foreach ($first->widths as $w) {
            Storage::disk('public')->assertExists("{$first->path}-{$w}.webp");
        }

        $this->patch(route('admin.products.images.update', $product), [
            'alt' => [$first->id => 'Front view', $images[1]->id => 'Back view'],
            'primary' => $images[1]->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame($images[1]->id, $product->images()->first()->id);

        $this->delete(route('admin.products.images.destroy', [$product, $first]))->assertRedirect();
        $this->assertModelMissing($first);
        Storage::disk('public')->assertMissing("{$first->path}-{$first->widths[0]}.webp");
    }

    public function test_photo_upload_rejects_non_images_and_tiny_images(): void
    {
        Storage::fake('public');
        $this->admin();
        $product = Product::factory()->create();

        $this->post(route('admin.products.images.store', $product), ['images' => [UploadedFile::fake()->create('evil.php.jpg', 10, 'application/x-php')]])
            ->assertSessionHasErrors('images.0');
        $this->post(route('admin.products.images.store', $product), ['images' => [UploadedFile::fake()->image('tiny.jpg', 100, 100)]])
            ->assertSessionHasErrors('images.0');
        $this->assertSame(0, $product->images()->count());
    }

    public function test_image_routes_are_scoped_to_their_product(): void
    {
        Storage::fake('public');
        $this->admin();
        $a = Product::factory()->create();
        $b = Product::factory()->create();
        $image = $a->images()->create(['path' => 'products/x', 'alt' => 'x', 'width' => 800, 'height' => 1000, 'widths' => [200], 'sort_order' => 0]);

        $this->delete(route('admin.products.images.destroy', [$b, $image]))->assertNotFound();
        $this->assertModelExists($image);
    }

    public function test_forms_render(): void
    {
        $this->admin();
        $product = Product::factory()->withOffers()->create();

        $this->get('/admin/products/create')->assertOk()->assertSee('Marketplace links');
        $this->get(route('admin.products.edit', $product))->assertOk()->assertSee($product->name)->assertSee('https://www.amazon.in/dp/B0TEST'.$product->id);
    }
}

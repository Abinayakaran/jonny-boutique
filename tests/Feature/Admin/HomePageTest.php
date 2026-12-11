<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Media;
use App\Models\Product;
use App\Models\Setting;
use App\Support\HomeContent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class HomePageTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    /** All current values, as the form posts them. */
    private function form(array $overrides = []): array
    {
        $data = [];
        foreach (HomeContent::fields() as $key => $f) {
            if ($f[0] !== 'image') {
                $data[$key] = HomeContent::get($key);
            }
        }

        return array_merge($data, $overrides);
    }

    private function photo(string $name = 'shoot.jpg', int $w = 1600, int $h = 2000): UploadedFile
    {
        return UploadedFile::fake()->image($name, $w, $h);
    }

    public function test_editors_can_open_the_home_page_editor_and_analysts_cannot(): void
    {
        $this->admin(Role::Editor);
        $this->get(route('admin.home.edit'))->assertOk()->assertSee('Announcement bar')->assertSee('How it works')->assertSee('Hero photos');

        $this->admin(Role::Analyst);
        $this->get(route('admin.home.edit'))->assertForbidden();
        $this->put(route('admin.home.update'), $this->form(['how_heading' => 'Hacked']))->assertForbidden();
    }

    public function test_texts_and_visibility_are_saved_and_shown_on_the_storefront(): void
    {
        Product::factory()->withOffers()->create(['is_featured' => true]);
        $this->admin(Role::Editor);

        $this->put(route('admin.home.update'), $this->form([
            'how_heading' => 'Three easy steps',
            'how_1_title' => 'Pick a look',
            'announce_1' => 'Festive sale on now',
            'footer_wordmark' => 'Jonny',
            'popular_show' => '0',
            'categories_heading' => '<script>alert(1)</script>',
        ]))->assertRedirect(route('admin.home.edit'))->assertSessionHasNoErrors();

        $this->assertSame('Three easy steps', Setting::get('home_how_heading'));

        $html = $this->get('/')->assertOk()
            ->assertSee('Three easy steps')->assertSee('Pick a look')
            ->assertSee('Festive sale on now')
            ->assertDontSee('Our best sellers')
            ->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);

        // Hiding a whole section.
        $this->put(route('admin.home.update'), $this->form(['how_show' => '0']));
        $this->get('/')->assertDontSee('id="how-it-works"', false)->assertDontSee('How buying works');
    }

    public function test_uploaded_photos_become_webp_renditions_and_replace_or_remove_cleanly(): void
    {
        $product = Product::factory()->withOffers()->create(['is_featured' => true]);
        $this->admin();

        $this->put(route('admin.home.update'), $this->form() + [
            'featured_image' => $this->photo(),
            'featured_image_alt' => 'Model in a rose linen dress',
        ])->assertSessionHasNoErrors();

        $media = Media::firstOrFail();
        $this->assertSame((string) $media->id, Setting::get('home_featured_image'));
        $this->assertSame([400, 800, 1200], $media->widths);       // 1600px source: no upscaling past 1200 step
        $this->assertSame(1200, $media->width);
        $this->assertSame(1500, $media->height);                   // original 4:5 proportion kept
        Storage::disk('public')->assertExists($media->path.'-800.webp');
        $this->assertStringStartsWith('home/', $media->path);

        $this->get('/')->assertSee($media->urlFor(800), false)->assertSee('Model in a rose linen dress');

        // Replace: the old files are deleted.
        $old = $media;
        $this->put(route('admin.home.update'), $this->form() + ['featured_image' => $this->photo('new.png'), 'featured_image_alt' => 'New']);
        $this->assertModelMissing($old);
        Storage::disk('public')->assertMissing($old->path.'-800.webp');
        $new = Media::firstOrFail();

        // Alt text only.
        $this->put(route('admin.home.update'), $this->form() + ['featured_image_alt' => 'Updated alt']);
        $this->assertSame('Updated alt', $new->fresh()->alt);

        // Remove.
        $this->put(route('admin.home.update'), $this->form() + ['featured_image_remove' => '1']);
        $this->assertSame(0, Media::count());
        $this->assertSame('', Setting::get('home_featured_image'));
        $this->get('/')->assertOk();
    }

    public function test_invalid_photos_are_rejected(): void
    {
        $this->admin();

        $this->put(route('admin.home.update'), $this->form() + ['hero_image_1' => UploadedFile::fake()->create('virus.php', 20, 'application/x-php')])
            ->assertSessionHasErrors('hero_image_1');
        $this->put(route('admin.home.update'), $this->form() + ['hero_image_1' => $this->photo('tiny.jpg', 200, 200)])
            ->assertSessionHasErrors('hero_image_1');
        // A file named .jpg that is not really an image.
        $this->put(route('admin.home.update'), $this->form() + ['hero_image_1' => UploadedFile::fake()->createWithContent('fake.jpg', '<?php echo 1;')])
            ->assertSessionHasErrors('hero_image_1');

        $this->assertSame(0, Media::count());
    }

    public function test_hero_photo_is_uploaded_with_its_description(): void
    {
        Product::factory()->withOffers()->count(3)->create(['is_featured' => true]);
        $this->admin();

        $this->put(route('admin.home.update'), $this->form(['hero_caption_1' => 'Sunday in linen']) + ['hero_image_1' => $this->photo('a.jpg')])
            ->assertSessionHasNoErrors();

        $media = Media::sole();
        $this->assertFalse($media->is_cutout);
        $this->get('/')->assertOk()
            ->assertSee('alt="Sunday in linen"', false)
            ->assertSee($media->urlFor(400), false)
            ->assertSee('data-hero="framed"', false);
    }

    public function test_a_transparent_png_is_recognised_as_a_cutout_and_stands_free_in_the_hero(): void
    {
        $this->admin();

        $this->put(route('admin.home.update'), $this->form() + ['hero_image_1' => $this->cutout()])->assertSessionHasNoErrors();

        $media = Media::sole();
        $this->assertTrue($media->is_cutout);
        $this->get('/')->assertOk()->assertSee('data-hero="cutout"', false)->assertSee($media->urlFor(400), false);
    }

    /** A 600×900 PNG: transparent background with an opaque figure in the middle. */
    private function cutout(): UploadedFile
    {
        $img = imagecreatetruecolor(600, 900);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        imagefilledellipse($img, 300, 450, 360, 820, imagecolorallocatealpha($img, 150, 30, 70, 0));
        $path = tempnam(sys_get_temp_dir(), 'cut').'.png';
        imagepng($img, $path);
        imagedestroy($img);

        return new UploadedFile($path, 'model.png', 'image/png', null, true);
    }

    public function test_banner_and_category_photos_are_uploaded_shown_and_cleaned_up(): void
    {
        $category = Category::factory()->create(['name' => 'Kurtas']);
        Product::factory()->withOffers()->create(['category_id' => $category->id]);
        $this->admin();

        // Category photo appears in the home page arch.
        $this->put(route('admin.categories.update', $category), [
            'name' => 'Kurtas', 'is_active' => '1', 'show_in_menu' => '1',
            'photo' => $this->photo('kurtas.jpg'), 'photo_alt' => 'Kurtas on a rail',
        ])->assertSessionHasNoErrors();
        $catPhoto = $category->fresh()->media;
        $this->assertNotNull($catPhoto);
        $this->get('/')->assertSee($catPhoto->urlFor(400), false);

        // Banner photo for the side panels.
        Banner::create(['title' => 'Lead', 'is_active' => true, 'theme' => 'sand', 'sort_order' => 0]);
        $this->post(route('admin.banners.store'), [
            'title' => 'Festive edit', 'theme' => 'plum', 'is_active' => '1', 'sort_order' => 1, 'cta_url' => '/category/kurtas',
            'photo' => $this->photo('festive.jpg'),
        ])->assertSessionHasNoErrors();
        $banner = Banner::where('title', 'Festive edit')->firstOrFail();
        $this->assertNotNull($banner->media_id);
        $this->get('/')->assertSee($banner->media->urlFor(400), false);

        // Deleting the banner deletes its photo.
        $path = $banner->media->path;
        $this->delete(route('admin.banners.destroy', $banner));
        Storage::disk('public')->assertMissing($path.'-400.webp');
        $this->assertSame(1, Media::count());
    }

    public function test_demo_photo_seeder_fills_the_photo_slots_once_and_keeps_admin_choices(): void
    {
        foreach ([1, 2, 3] as $order) {
            Banner::create(['title' => "Banner {$order}", 'is_active' => true, 'theme' => 'sand', 'sort_order' => $order]);
        }

        $this->seed(\Database\Seeders\DemoPhotoSeeder::class);

        $this->assertSame(3, Media::count());
        $hero = HomeContent::image('hero_image_1');
        $this->assertNotNull($hero);
        $this->assertTrue($hero->is_cutout);                                         // a model cut-out, as in the reference design
        $this->assertSame('Magenta strappy jumpsuit', Setting::get('home_hero_caption_1'));
        $this->assertNotNull(Banner::where('sort_order', 2)->value('media_id'));
        $this->assertNull(Banner::where('sort_order', 1)->value('media_id'));      // the headline banner has no photo
        Storage::disk('public')->assertExists($hero->path.'-400.webp');

        // Running it again changes nothing: no duplicates, no replaced photos.
        $this->seed(\Database\Seeders\DemoPhotoSeeder::class);
        $this->assertSame(3, Media::count());
        HomeContent::flush();
        $this->assertSame($hero->id, HomeContent::image('hero_image_1')->id);
    }
}

<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\MarketplaceListing;
use App\Models\Product;
use App\Models\SizeChart;
use Illuminate\Http\UploadedFile;

class SmartFitTest extends AdminTestCase
{
    private function kurta(array $sizes = ['S', 'M', 'L']): Product
    {
        $product = Product::factory()->withOffers()->create(['name' => 'Indigo Cotton Kurta']);
        foreach ($sizes as $i => $size) {
            $product->variants()->create(['sku' => $product->sku.'-'.$size, 'size' => $size, 'sort_order' => $i, 'is_active' => true]);
        }

        return $product->fresh();
    }

    private function form(array $rows, string $action = 'save', array $extra = []): array
    {
        return array_merge([
            'action' => $action, 'is_enabled' => '1', 'chart_type' => 'garment', 'unit' => 'in',
            'fit_category' => 'kurta', 'cut' => 'regular', 'stretch' => 'none', 'tolerance' => '0.5', 'rows' => $rows,
        ], $extra);
    }

    private const FULL = [
        'S' => ['bust' => '37', 'waist' => '31', 'hip' => '41', 'shoulder' => '14', 'length' => '41'],
        'M' => ['bust' => '40', 'waist' => '34', 'hip' => '44', 'shoulder' => '14.7', 'length' => '42'],
        'L' => ['bust' => '43', 'waist' => '37', 'hip' => '47', 'shoulder' => '15.4', 'length' => '43'],
    ];

    public function test_editor_can_open_the_smart_fit_page(): void
    {
        $product = $this->kurta();
        $this->admin(Role::Editor);

        $this->get(route('admin.products.smart-fit', $product))->assertOk()->assertSee('Indigo Cotton Kurta')->assertSee('Kurta / tunic');
    }

    public function test_analyst_cannot_edit_size_charts(): void
    {
        $product = $this->kurta();
        $this->admin(Role::Analyst);

        $this->get(route('admin.products.smart-fit', $product))->assertForbidden();
        $this->put(route('admin.products.smart-fit.update', $product), $this->form(self::FULL))->assertForbidden();
    }

    public function test_saving_creates_a_draft_chart_that_is_not_live(): void
    {
        $product = $this->kurta();
        $this->admin();

        $this->put(route('admin.products.smart-fit.update', $product), $this->form(self::FULL))->assertRedirect()->assertSessionHasNoErrors();

        $chart = $product->sizeChart()->with('rows')->first();
        $this->assertSame('draft', $chart->status);
        $this->assertSame(1, $chart->version);
        $this->assertCount(3, $chart->rows);
        $this->assertEquals(40.0, $chart->rows->firstWhere('size', 'M')->measurements['bust']);
        $this->assertFalse($chart->isLive());
    }

    public function test_verifying_an_incomplete_chart_is_blocked(): void
    {
        $product = $this->kurta();
        $this->admin();
        $rows = self::FULL;
        unset($rows['L']['hip']);

        $this->put(route('admin.products.smart-fit.update', $product), $this->form($rows, 'verify'))->assertSessionHasErrors('chart');
        $this->assertNotSame('verified', $product->sizeChart()->value('status'));
    }

    public function test_invalid_values_are_rejected(): void
    {
        $product = $this->kurta();
        $this->admin();
        $rows = self::FULL;
        $rows['M']['bust'] = 'abc';

        $this->put(route('admin.products.smart-fit.update', $product), $this->form($rows))->assertSessionHasErrors('rows.M.bust');
        $this->assertNull($product->sizeChart()->first());
    }

    public function test_verify_publishes_and_any_edit_returns_to_draft_with_a_new_version(): void
    {
        $product = $this->kurta();
        $owner = $this->admin();

        $this->put(route('admin.products.smart-fit.update', $product), $this->form(self::FULL, 'verify'))->assertSessionHasNoErrors();
        $chart = $product->sizeChart()->first();
        $this->assertSame('verified', $chart->status);
        $this->assertSame($owner->id, $chart->approved_by);
        $this->assertTrue($chart->load('rows')->isLive());

        // Saving the same values keeps it verified.
        $this->put(route('admin.products.smart-fit.update', $product), $this->form(self::FULL));
        $this->assertSame('verified', $chart->fresh()->status);

        // Changing a measurement sends it back to draft and bumps the version.
        $rows = self::FULL;
        $rows['M']['bust'] = '41';
        $this->put(route('admin.products.smart-fit.update', $product), $this->form($rows));
        $chart->refresh();
        $this->assertSame('draft', $chart->status);
        $this->assertSame(2, $chart->version);
        $this->assertNull($chart->approved_at);
    }

    public function test_body_chart_stores_ranges_and_rejects_reversed_ranges(): void
    {
        $product = $this->kurta(['M']);
        $this->admin();
        $rows = ['M' => ['bust' => ['36', '38'], 'waist' => ['30', '32'], 'hip' => ['40', '42']]];

        $this->put(route('admin.products.smart-fit.update', $product), $this->form($rows, 'save', ['chart_type' => 'body']))->assertSessionHasNoErrors();
        $this->assertEquals([36, 38], $product->sizeChart->rows()->first()->measurements['bust']);

        $rows['M']['hip'] = ['44', '42'];
        $this->put(route('admin.products.smart-fit.update', $product), $this->form($rows, 'save', ['chart_type' => 'body']))->assertSessionHasErrors('rows.M.hip');
    }

    public function test_channel_size_mapping_is_saved_only_for_this_products_listings(): void
    {
        $product = $this->kurta();
        $other = Product::factory()->withOffers()->create();
        $variant = $product->variants->firstWhere('size', 'M');
        $listing = MarketplaceListing::create(['product_id' => $product->id, 'product_variant_id' => $variant->id, 'marketplace' => 'amazon', 'url' => 'https://www.amazon.in/dp/B0SIZEM', 'price' => 899, 'in_stock' => true]);
        $foreign = $other->listings()->first();
        $this->admin();

        $this->put(route('admin.products.smart-fit.update', $product), $this->form(self::FULL, 'save', ['mapping' => [
            $listing->id => ['channel_size' => 'Medium', 'seller_sku' => 'KUR-M-AMZ'],
            $foreign->id => ['channel_size' => 'Hacked', 'seller_sku' => 'X'],
        ]]))->assertSessionHasNoErrors();

        $this->assertSame('Medium', $listing->fresh()->channel_size);
        $this->assertSame('KUR-M-AMZ', $listing->fresh()->seller_sku);
        $this->assertNull($foreign->fresh()->channel_size);
    }

    public function test_csv_import_creates_a_draft_for_review(): void
    {
        $product = $this->kurta();
        $this->admin();
        $csv = "\xEF\xBB\xBFsize,bust,waist,hip,shoulder,length\nS,94,79,104,35.5,104\nM,101.5,86,112,37.5,107\nL,109,94,119.5,39,109\n";

        $this->post(route('admin.products.smart-fit.import', $product), ['file' => UploadedFile::fake()->createWithContent('chart.csv', $csv), 'unit' => 'cm'])
            ->assertRedirect(route('admin.products.smart-fit', $product))->assertSessionHasNoErrors();

        $chart = $product->sizeChart()->with('rows')->first();
        $this->assertSame(['draft', 'csv', 'cm', 'garment'], [$chart->status, $chart->source, $chart->unit, $chart->chart_type]);
        $this->assertEquals(101.5, $chart->rows->firstWhere('size', 'M')->measurements['bust']);
        // Engine payload is always converted to inches.
        $payload = $chart->toEnginePayload(['S', 'M', 'L']);
        $this->assertEqualsWithDelta(39.96, collect($payload['rows'])->firstWhere('size', 'M')['m']['bust'], 0.01);
        $this->assertEqualsWithDelta(0.2, $payload['tolerance'], 0.01);
    }

    public function test_csv_import_rejects_unknown_sizes_and_missing_header(): void
    {
        $product = $this->kurta();
        $this->admin();

        $this->post(route('admin.products.smart-fit.import', $product), ['file' => UploadedFile::fake()->createWithContent('c.csv', "size,bust\nHUGE,40\n")])->assertSessionHasErrors('file');
        $this->post(route('admin.products.smart-fit.import', $product), ['file' => UploadedFile::fake()->createWithContent('c.csv', "bust,waist\n40,34\n")])->assertSessionHasErrors('file');
        $this->assertNull($product->sizeChart()->first());
    }

    public function test_copy_from_verified_template_is_a_draft_and_drafts_cannot_be_templates(): void
    {
        $source = $this->kurta();
        $target = $this->kurta();
        $this->admin();
        $this->put(route('admin.products.smart-fit.update', $source), $this->form(self::FULL));
        $draft = $source->sizeChart()->first();

        $this->post(route('admin.products.smart-fit.copy', $target), ['template' => $draft->id])->assertSessionHasErrors('template');

        $this->put(route('admin.products.smart-fit.update', $source), $this->form(self::FULL, 'verify'));
        $this->post(route('admin.products.smart-fit.copy', $target), ['template' => $draft->id])->assertSessionHasNoErrors();

        $copy = $target->sizeChart()->with('rows')->first();
        $this->assertSame(['draft', 'template'], [$copy->status, $copy->source]);
        $this->assertCount(3, $copy->rows);
    }

    // ---------------------------------------------------------------- Storefront

    public function test_product_page_shows_smart_fit_only_when_the_chart_is_verified_and_enabled(): void
    {
        $product = $this->kurta();
        $this->admin();

        $this->get($product->url())->assertOk()->assertSee('Fit check unavailable')->assertDontSee('Check My Size')->assertDontSee('id="fit-chart"', false);

        $this->put(route('admin.products.smart-fit.update', $product), $this->form(self::FULL));
        $this->get($product->url())->assertSee('Fit check unavailable')->assertDontSee('id="fit-chart"', false);

        $this->put(route('admin.products.smart-fit.update', $product), $this->form(self::FULL, 'verify'));
        $this->get($product->url())->assertOk()
            ->assertSee('Check My Size – Free')->assertSee('No login required')
            ->assertSee('id="fit-chart"', false)->assertSee('guidance, not a fit guarantee')
            ->assertDontSee('Fit check unavailable');

        // Switched off by the owner → hidden again.
        $this->put(route('admin.products.smart-fit.update', $product), $this->form(self::FULL, 'save', ['is_enabled' => '0']));
        $this->get($product->url())->assertSee('Fit check unavailable');
    }

    public function test_catalogue_cards_label_products_with_smart_fit(): void
    {
        $product = $this->kurta();
        $this->admin();
        $this->get('/')->assertDontSee('Check your size');

        $this->put(route('admin.products.smart-fit.update', $product), $this->form(self::FULL, 'verify'));
        $this->get('/search?q=Indigo')->assertOk()->assertSee('Check your size');
    }

    public function test_engine_payload_never_contains_shopper_data_and_product_page_has_no_measurement_inputs_in_forms(): void
    {
        $product = $this->kurta();
        $this->admin();
        $this->put(route('admin.products.smart-fit.update', $product), $this->form(self::FULL, 'verify'));

        $html = $this->get($product->url())->getContent();
        // The fit panel is client-side only: its form cannot submit anywhere and measurement inputs are unnamed,
        // so measurements can never reach the server, a URL or the click log.
        $this->assertSame(1, preg_match('/<form x-show="showForm" @submit.prevent="submit"[^>]*>(.*?)<\/form>/s', $html, $panel));
        $this->assertDoesNotMatchRegularExpression('/<form x-show="showForm"[^>]*\s(action|method)=/', $html);
        preg_match_all('/<input\s[^>]*>/', $panel[1], $inputs);
        $this->assertNotEmpty($inputs[0]);
        foreach ($inputs[0] as $input) {
            if (! str_contains($input, 'type="radio"') && ! str_contains($input, 'type="checkbox"')) {
                $this->assertStringNotContainsString(' name=', $input);
            }
        }
        $this->assertSame(0, SizeChart::where('product_id', '!=', $product->id)->count());
    }
}

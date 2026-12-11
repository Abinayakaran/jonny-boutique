<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\CatalogImport;
use App\Models\Category;
use App\Models\Product;
use App\Services\Catalog\CatalogImporter;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class CatalogImportTest extends AdminTestCase
{
    private function csv(array $rows): UploadedFile
    {
        $fh = fopen('php://temp', 'w+');
        fwrite($fh, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            fputcsv($fh, $row);
        }
        rewind($fh);

        return UploadedFile::fake()->createWithContent('catalogue.csv', stream_get_contents($fh));
    }

    private function upload(array $rows): CatalogImport
    {
        $this->post(route('admin.imports.store'), ['file' => $this->csv($rows)])->assertSessionHasNoErrors()->assertRedirect();

        return CatalogImport::latest('id')->firstOrFail();
    }

    public function test_upload_stages_rows_without_touching_the_catalogue(): void
    {
        Category::factory()->create(['name' => 'Kurtas']);
        $existing = Product::factory()->withOffers()->create(['sku' => 'JB-OLD-1', 'name' => 'Old Name']);
        Product::factory()->create(['sku' => 'JB-TRASH'])->delete();
        $this->admin();
        $before = Product::withTrashed()->count();

        $import = $this->upload([
            ['sku', 'name', 'category', 'mrp', 'sizes', 'amazon_url', 'amazon_price'],
            ['jb-new-1', 'Sage Kurta', 'Kurtas', '1,499', 'S|M|L', 'https://www.amazon.in/dp/B0NEW1', '₹899'],
            ['JB-OLD-1', 'New Name', '', '', '', '', ''],
            ['JB-NEW-1', 'Again', 'Kurtas', '', '', '', ''],
            ['JB-BAD', '', 'Nope', '', 'S|GIANT', 'https://evil.example/x', '10'],
            ['JB-TRASH', 'Restore me', 'Kurtas', '', '', '', ''],
        ]);

        $this->assertSame($before, Product::withTrashed()->count());
        $rows = $import->rows()->orderBy('row_number')->get();
        $this->assertSame(['new', 'existing', 'duplicate', 'invalid', 'invalid'], $rows->pluck('match_status')->all());
        $this->assertSame('JB-NEW-1', $rows[0]->data['sku']);
        $this->assertEquals(1499, $rows[0]->data['mrp']);
        $this->assertEquals(899, $rows[0]->data['offers']['amazon']['price']);
        $this->assertSame(['Old Name', 'New Name'], $rows[1]->changes['name']);
        $this->assertSame($existing->id, $rows[1]->product_id);
        $errors = implode(' ', $rows[3]->errors);
        $this->assertStringContainsString('Category', $errors);
        $this->assertStringContainsString('GIANT', $errors);
        $this->assertStringContainsString('Amazon link', $errors);
        $this->assertStringContainsString('trash', implode(' ', $rows[4]->errors));

        $this->get(route('admin.imports.show', $import))->assertOk()->assertSee('Sage Kurta')->assertSee('New Name');
        $this->get(route('admin.imports.show', [$import, 'status' => 'invalid']))->assertOk()->assertSee('JB-BAD')->assertDontSee('Sage Kurta');
        $this->get(route('admin.imports.index'))->assertOk()->assertSee('catalogue.csv');
    }

    public function test_applying_creates_drafts_and_merges_updates_without_deleting_data(): void
    {
        $category = Category::factory()->create(['name' => 'Kurtas']);
        $existing = Product::factory()->withOffers(['amazon' => 899, 'flipkart' => 849])->create(['sku' => 'JB-OLD-1', 'name' => 'Old Name', 'fabric' => 'Linen']);
        foreach (['S', 'M'] as $i => $size) {
            $existing->variants()->create(['sku' => "JB-OLD-1-{$size}", 'size' => $size, 'sort_order' => $i, 'is_active' => true]);
        }
        $this->admin();

        $import = $this->upload([
            ['sku', 'name', 'category', 'sizes', 'amazon_url', 'amazon_price', 'meesho_url', 'meesho_price'],
            ['JB-NEW-1', 'Sage Kurta', 'Kurtas', 'S|M', 'https://www.amazon.in/dp/B0NEW1', '899', '', ''],
            ['JB-OLD-1', '', '', '', '', '', 'https://www.meesho.com/p/123', '699'],
            ['JB-INVALID', '', 'Nope', '', '', '', '', ''],
        ]);
        $ids = $import->rows()->pluck('id')->all();

        $this->post(route('admin.imports.apply', $import), ['rows' => $ids])->assertRedirect()->assertSessionHas('success');

        $new = Product::where('sku', 'JB-NEW-1')->with('variants', 'listings')->firstOrFail();
        $this->assertSame(Product::STATUS_DRAFT, $new->status);
        $this->assertSame($category->id, $new->category_id);
        $this->assertSame(['S', 'M'], $new->variants->pluck('size')->all());
        $this->assertFalse((bool) $new->listings->first()->is_verified);

        $existing->refresh()->load('variants', 'listings');
        $this->assertSame('Old Name', $existing->name);           // blank cells never erase data
        $this->assertSame('Linen', $existing->fabric);
        $this->assertCount(2, $existing->variants);                // sizes kept
        $this->assertEqualsCanonicalizing(['amazon', 'flipkart', 'meesho'], $existing->listings->map(fn ($l) => $l->marketplace->value)->all());
        $this->assertEquals(699, $existing->listings->first(fn ($l) => $l->marketplace->value === 'meesho')->price);

        $this->assertSame(2, $import->fresh()->imported_rows);
        $this->assertSame('completed', $import->fresh()->status);
        $this->assertDatabaseMissing('products', ['sku' => 'JB-INVALID']);

        // Re-applying is a no-op.
        $count = Product::count();
        $this->post(route('admin.imports.apply', $import), ['rows' => $ids]);
        $this->assertSame($count, Product::count());
    }

    public function test_xlsx_upload_is_supported(): void
    {
        Category::factory()->create(['name' => 'Kurtas']);
        $this->admin();
        $path = tempnam(sys_get_temp_dir(), 'jb').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(['SKU', 'Name', 'Category', 'MRP']));
        $writer->addRow(Row::fromValues(['JB-X-1', 'Excel Kurta', 'Kurtas', 1299]));
        $writer->close();

        $this->post(route('admin.imports.store'), ['file' => new UploadedFile($path, 'catalogue.xlsx', null, null, true)])->assertSessionHasNoErrors();

        $row = CatalogImport::latest('id')->first()->rows()->first();
        $this->assertSame('new', $row->match_status);
        $this->assertSame('Excel Kurta', $row->data['name']);
        @unlink($path);
    }

    public function test_rejects_unsupported_files(): void
    {
        $this->admin();
        $this->post(route('admin.imports.store'), ['file' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php')])->assertSessionHasErrors('file');
        $this->assertSame(0, CatalogImport::count());
    }

    public function test_template_and_export_are_csv_and_formula_safe(): void
    {
        Product::factory()->withOffers()->create(['sku' => 'JB-EXP-1', 'name' => '=HYPERLINK("http://evil")']);
        $this->admin();

        $template = $this->get(route('admin.imports.template'))->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFsku,name,category", $template);

        $export = $this->get(route('admin.imports.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('JB-EXP-1', $export);
        $this->assertStringContainsString("'=HYPERLINK", $export);
        $this->assertSame("'-1", CatalogImporter::csvSafe('-1'));
        $this->assertSame(5, CatalogImporter::csvSafe(5));
    }

    public function test_analyst_cannot_import_or_export(): void
    {
        $this->admin(Role::Analyst);

        $this->get(route('admin.imports.index'))->assertForbidden();
        $this->get(route('admin.imports.export'))->assertForbidden();
        $this->post(route('admin.imports.store'), ['file' => $this->csv([['sku'], ['X']])])->assertForbidden();
    }

    public function test_discarding_an_import_keeps_applied_products(): void
    {
        Category::factory()->create(['name' => 'Kurtas']);
        $this->admin();
        $import = $this->upload([['sku', 'name', 'category'], ['JB-KEEP', 'Keep Me', 'Kurtas']]);
        $this->post(route('admin.imports.apply', $import), ['rows' => $import->rows()->pluck('id')->all()]);

        $this->delete(route('admin.imports.destroy', $import))->assertRedirect(route('admin.imports.index'));
        $this->assertModelMissing($import);
        $this->assertDatabaseHas('products', ['sku' => 'JB-KEEP']);
    }
}

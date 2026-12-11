<?php

namespace App\Services\Catalog;

use App\Enums\Marketplace;
use App\Models\CatalogImport;
use App\Models\CatalogImportRow;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Audit\ActivityLogger;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Catalogue import: file/API rows → review queue → owner-approved drafts or updates.
 *
 * Nothing is written to the catalogue until the owner selects rows and applies them.
 * New products are always created as drafts. Existing products only receive the fields
 * present in the row, and the owner sees a field-by-field diff first.
 */
class CatalogImporter
{
    public const MAX_ROWS = 2000;

    /** Column => human description (also the template header order). */
    public const COLUMNS = [
        'sku' => 'Your unique product code (required)',
        'name' => 'Product name (required for new products)',
        'category' => 'Category name or slug (required for new products)',
        'gender' => 'women, men or unisex',
        'short_description' => 'One or two sentences',
        'description' => 'Full description (basic HTML allowed)',
        'fabric' => 'e.g. Cotton',
        'care' => 'e.g. Machine wash cold',
        'colour' => 'Colour name',
        'colour_hex' => 'Swatch, e.g. #6e2a35',
        'mrp' => 'MRP in ₹',
        'sizes' => 'Sizes separated by | e.g. S|M|L|XL',
        'meta_title' => 'SEO title (max 70)',
        'meta_description' => 'SEO description (max 170)',
    ];

    /** Per-marketplace offer columns, e.g. amazon_url, amazon_price… */
    public const OFFER_COLUMNS = ['url', 'price', 'mrp', 'id', 'seller_sku', 'in_stock'];

    public function __construct(private ProductWriter $writer) {}

    /** @return array<int,string> */
    public static function header(): array
    {
        $cols = array_keys(self::COLUMNS);
        foreach (Marketplace::cases() as $m) {
            foreach (self::OFFER_COLUMNS as $c) {
                $cols[] = "{$m->value}_{$c}";
            }
        }

        return $cols;
    }

    /**
     * Stage rows (from a file or an API) for review.
     *
     * @param  iterable<int,array<string,mixed>>  $records  associative rows keyed by column name
     */
    public function stage(iterable $records, string $source, ?User $user, ?string $filename = null): CatalogImport
    {
        return DB::transaction(function () use ($records, $source, $user, $filename) {
            $import = CatalogImport::create(['user_id' => $user?->id, 'source' => $source, 'filename' => $filename, 'status' => 'review']);
            $categories = Category::get(['id', 'name', 'slug']);
            $seen = [];
            $n = 0;

            foreach ($records as $line => $record) {
                if (++$n > self::MAX_ROWS) {
                    throw new RuntimeException('Files are limited to '.self::MAX_ROWS.' rows. Split the file and import in parts.');
                }

                [$data, $errors] = $this->normalise($record, $categories);
                $sku = $data['sku'] ?? null;
                $product = $sku ? Product::withTrashed()->where('sku', $sku)->first() : null;

                // Name/category are only required when the row would create a new product.
                $errors = $product
                    ? array_values(array_filter($errors, fn ($e) => ! str_starts_with($e, 'NEW:')))
                    : array_map(fn ($e) => Str::after($e, 'NEW:'), $errors);

                $status = match (true) {
                    $errors !== [] => 'invalid',
                    $sku && isset($seen[$sku]) => 'duplicate',
                    $product !== null => 'existing',
                    default => 'new',
                };
                if ($status === 'duplicate') {
                    $errors[] = "SKU {$sku} appears more than once (first on row {$seen[$sku]}). Only the first is used.";
                }
                if ($product?->trashed() && $status === 'existing') {
                    $status = 'invalid';
                    $errors[] = "SKU {$sku} belongs to a product in the trash. Restore it first.";
                }
                if ($sku && ! isset($seen[$sku])) {
                    $seen[$sku] = $line;
                }

                $import->rows()->create([
                    'row_number' => (int) $line,
                    'data' => $data,
                    'match_status' => $status,
                    'product_id' => $product?->id,
                    'errors' => $errors ?: null,
                    'changes' => $status === 'existing' ? $this->diff($product, $data) : null,
                ]);
            }

            $import->update(['total_rows' => $n]);

            return $import;
        });
    }

    /**
     * Apply the selected rows: create drafts or update existing products.
     *
     * @param  array<int,int>  $rowIds
     * @return array{created:int,updated:int,skipped:int}
     */
    public function apply(CatalogImport $import, array $rowIds): array
    {
        $result = ['created' => 0, 'updated' => 0, 'skipped' => 0];
        $rows = $import->rows()->whereIn('id', $rowIds)->get();

        foreach ($rows as $row) {
            if (! $row->isSelectable()) {
                $result['skipped']++;

                continue;
            }

            DB::transaction(function () use ($row, &$result) {
                if ($row->match_status === 'new') {
                    $product = $this->writer->save(new Product, $this->newProductData($row->data));
                    $row->forceFill(['product_id' => $product->id, 'result' => 'created', 'applied_at' => now()])->save();
                    $result['created']++;
                } else {
                    $product = Product::findOrFail($row->product_id);
                    $this->writer->save($product, $this->mergeInto($this->writer->currentData($product), $row->data));
                    $row->forceFill(['result' => 'updated', 'applied_at' => now()])->save();
                    $result['updated']++;
                }
            });
        }

        $import->update([
            'imported_rows' => $import->rows()->whereNotNull('applied_at')->count(),
            'status' => $import->rows()->whereIn('match_status', ['new', 'existing'])->whereNull('applied_at')->exists() ? 'review' : 'completed',
        ]);
        ActivityLogger::log('catalog_import_applied', $import, $result, label: "Import #{$import->id} ({$import->sourceLabel()})");

        return $result;
    }

    // ---------------------------------------------------------------- Normalisation

    /** @return array{0:array<string,mixed>,1:array<int,string>} */
    private function normalise(array $record, $categories): array
    {
        $r = collect($record)->mapWithKeys(fn ($v, $k) => [strtolower(trim((string) $k)) => is_string($v) ? trim($v) : $v])->all();
        $errors = [];
        $data = [];

        $sku = strtoupper((string) ($r['sku'] ?? ''));
        if ($sku === '') {
            $errors[] = 'SKU is required.';
        } elseif (! preg_match('/^[A-Z0-9][A-Z0-9\-_]{0,39}$/', $sku)) {
            $errors[] = "SKU “{$sku}” may only contain letters, numbers, - and _ (max 40).";
        } else {
            $data['sku'] = $sku;
        }

        foreach (['name' => 160, 'short_description' => 300, 'fabric' => 80, 'care' => 255, 'colour' => 40, 'meta_title' => 70, 'meta_description' => 170] as $field => $max) {
            $v = (string) ($r[$field] ?? '');
            if ($v === '') {
                continue;
            }
            if (mb_strlen($v) > $max) {
                $errors[] = Str::headline($field)." is longer than {$max} characters.";

                continue;
            }
            $data[$field] = $v;
        }

        if (($r['description'] ?? '') !== '') {
            $data['description'] = mb_substr((string) $r['description'], 0, 20000); // sanitised by the model on save
        }

        if (($r['category'] ?? '') !== '') {
            $needle = Str::lower($r['category']);
            $cat = $categories->first(fn ($c) => Str::lower($c->name) === $needle || $c->slug === Str::slug($needle));
            $cat ? $data['category_id'] = $cat->id : $errors[] = "Category “{$r['category']}” doesn't exist. Create it first or fix the spelling.";
        }

        if (($r['gender'] ?? '') !== '') {
            in_array(strtolower($r['gender']), ['women', 'men', 'unisex'], true)
                ? $data['gender'] = strtolower($r['gender'])
                : $errors[] = 'Gender must be women, men or unisex.';
        }

        if (($r['colour_hex'] ?? '') !== '') {
            $hex = '#'.ltrim($r['colour_hex'], '#');
            preg_match('/^#[0-9a-fA-F]{6}$/', $hex) ? $data['colour_hex'] = strtolower($hex) : $errors[] = 'Colour swatch must look like #6e2a35.';
        }

        if (($r['mrp'] ?? '') !== '') {
            $mrp = $this->money($r['mrp']);
            $mrp !== null ? $data['mrp'] = $mrp : $errors[] = 'MRP must be a number.';
        }

        if (($r['sizes'] ?? '') !== '') {
            $sizes = array_values(array_unique(array_filter(array_map(fn ($s) => strtoupper(trim($s)), preg_split('/[|,;\/]/', (string) $r['sizes'])))));
            $bad = array_diff($sizes, ProductVariant::SIZE_ORDER);
            $bad ? $errors[] = 'Unknown size(s): '.implode(', ', $bad).'.' : $data['sizes'] = $sizes;
        }

        foreach (Marketplace::cases() as $m) {
            $k = $m->value;
            $url = (string) ($r["{$k}_url"] ?? '');
            if ($url === '') {
                continue;
            }
            if (! $m->isAllowedUrl($url)) {
                $errors[] = "{$m->label()} link must be an https link on ".implode(' or ', $m->allowedHosts()).'.';

                continue;
            }
            $price = $this->money($r["{$k}_price"] ?? '');
            if ($price === null || $price < 1) {
                $errors[] = "{$m->label()} price is required with the link.";

                continue;
            }
            $stock = strtolower((string) ($r["{$k}_in_stock"] ?? ''));
            $data['offers'][$k] = array_filter([
                'url' => $url,
                'price' => $price,
                'mrp' => $this->money($r["{$k}_mrp"] ?? ''),
                'external_id' => Str::limit((string) ($r["{$k}_id"] ?? ''), 64, '') ?: null,
                'seller_sku' => Str::limit((string) ($r["{$k}_seller_sku"] ?? ''), 64, '') ?: null,
                'in_stock' => $stock === '' ? true : in_array($stock, ['1', 'yes', 'y', 'true', 'in stock', 'instock'], true),
            ], fn ($v) => $v !== null);
        }

        if (! isset($data['name'])) {
            $errors[] = 'NEW:Name is required for new products.';
        }
        if (! isset($data['category_id']) && ! collect($errors)->contains(fn ($e) => str_starts_with($e, 'Category'))) {
            $errors[] = 'NEW:Category is required for new products.';
        }

        return [$data, $errors];
    }

    private function money(mixed $value): ?float
    {
        $clean = str_replace([',', '₹', 'Rs.', 'Rs', 'INR', ' '], '', (string) $value);

        return is_numeric($clean) && $clean >= 0 && $clean <= 9999999 ? round((float) $clean, 2) : null;
    }

    // ---------------------------------------------------------------- Apply helpers

    private function newProductData(array $data): array
    {
        $data['status'] = Product::STATUS_DRAFT; // the owner publishes after reviewing photos and copy
        $data['gender'] ??= 'women';
        $data['offers'] = collect($data['offers'] ?? [])->map(fn ($o) => $o + ['is_active' => true, 'is_verified' => false])->all();

        return $data;
    }

    /** Overlay incoming fields on the current product data (offers merged per marketplace). */
    private function mergeInto(array $current, array $incoming): array
    {
        $offers = $current['offers'];
        foreach ($incoming['offers'] ?? [] as $m => $offer) {
            $offers[$m] = array_merge($offers[$m] ?? ['is_active' => true, 'is_verified' => false], $offer);
        }

        $merged = array_merge($current, Arr::except($incoming, ['offers', 'sku']));
        $merged['offers'] = $offers;
        // Size links only survive for sizes that still exist.
        $merged['size_links'] = Arr::only($current['size_links'], $merged['sizes']);

        return $merged;
    }

    /** @return array<string,array{0:mixed,1:mixed}> field => [current, incoming] */
    private function diff(Product $product, array $data): array
    {
        $current = $this->writer->currentData($product);
        $changes = [];

        foreach (Arr::except($data, ['offers', 'sku']) as $field => $value) {
            $was = $current[$field] ?? null;
            $norm = fn ($v) => is_array($v) ? implode('|', $v) : (is_numeric($v) ? (float) $v : (string) $v);
            if ($norm($was) !== $norm($value)) {
                $changes[$field] = [is_array($was) ? implode('|', $was) : (is_string($was) ? Str::limit(strip_tags($was), 80) : $was), is_array($value) ? implode('|', $value) : (is_string($value) ? Str::limit(strip_tags($value), 80) : $value)];
            }
        }

        foreach ($data['offers'] ?? [] as $m => $offer) {
            $was = $current['offers'][$m] ?? null;
            foreach (['url', 'price', 'mrp', 'in_stock', 'external_id', 'seller_sku'] as $f) {
                if (! array_key_exists($f, $offer)) {
                    continue;
                }
                $old = $was[$f] ?? null;
                if ((string) (is_bool($old) ? (int) $old : $old) !== (string) (is_bool($offer[$f]) ? (int) $offer[$f] : $offer[$f])) {
                    $changes["{$m}_{$f}"] = [$old, $offer[$f]];
                }
            }
        }

        return $changes;
    }

    // ---------------------------------------------------------------- Export

    /** @return \Generator<int,array<int,string|float|int|null>> */
    public function exportRows(): \Generator
    {
        yield self::header();

        foreach (Product::with(['category:id,name', 'variants', 'listings'])->orderBy('sku')->lazy(200) as $p) {
            $offers = $p->listings->whereNull('product_variant_id')->keyBy(fn ($l) => $l->marketplace->value);
            $row = [
                $p->sku, $p->name, $p->category?->name, $p->gender, $p->short_description, $p->description,
                $p->fabric, $p->care, $p->colour, $p->colour_hex, $p->mrp, $p->variants->pluck('size')->implode('|'),
                $p->meta_title, $p->meta_description,
            ];
            foreach (Marketplace::cases() as $m) {
                $o = $offers->get($m->value);
                array_push($row, $o?->url, $o?->price, $o?->mrp, $o?->external_id, $o?->seller_sku, $o ? ($o->in_stock ? 'yes' : 'no') : null);
            }
            yield array_map(fn ($v) => self::csvSafe($v), $row);
        }
    }

    /** Neutralise spreadsheet formula injection. */
    public static function csvSafe(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}

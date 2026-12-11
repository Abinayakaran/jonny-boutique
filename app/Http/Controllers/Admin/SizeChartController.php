<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceListing;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SizeChart;
use App\Services\Audit\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Product-specific Smart Fit chart and marketplace size mapping.
 *
 * Any change to dimensions or settings returns the chart to draft; only a verified chart is shown
 * to shoppers. Imported or copied charts always start as drafts and must be reviewed.
 */
class SizeChartController extends Controller
{
    public function edit(Product $product): View
    {
        $product->load(['variants', 'sizeChart.rows', 'sizeChart.approver:id,name', 'listings.variant']);
        $chart = $product->sizeChart ?? new SizeChart(['chart_type' => 'garment', 'unit' => 'in', 'fit_category' => $this->guessCategory($product), 'cut' => 'regular', 'stretch' => 'none', 'tolerance' => 0.5, 'status' => 'draft']);

        $sizes = $this->sizes($product, $chart);

        return view('admin.products.smart-fit', [
            'product' => $product,
            'chart' => $chart,
            'sizes' => $sizes,
            'rows' => $chart->exists ? $chart->rows->keyBy('size') : collect(),
            'mapping' => $product->listings->whereNotNull('product_variant_id')->groupBy(fn ($l) => $l->variant?->size),
            'offers' => $product->listings->whereNull('product_variant_id')->keyBy(fn ($l) => $l->marketplace->value),
            'issues' => $chart->exists ? $chart->completenessIssues() : [],
            'templates' => SizeChart::with('product:id,name')
                ->where('status', 'verified')->where('product_id', '!=', $product->id)
                ->orderByDesc('approved_at')->limit(50)->get(),
            'preview' => $chart->exists && $chart->rows->isNotEmpty() ? $chart->toEnginePayload($product->variants->pluck('size')->all()) : null,
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $chart = $product->sizeChart ?? new SizeChart(['product_id' => $product->id]);
        $data = $request->validate([
            'action' => ['required', Rule::in(['save', 'verify', 'unverify'])],
            'is_enabled' => ['boolean'],
            'chart_type' => ['required', Rule::in(['garment', 'body'])],
            'unit' => ['required', Rule::in(['in', 'cm'])],
            'fit_category' => ['required', Rule::in(array_keys(SizeChart::FIT_CATEGORIES))],
            'cut' => ['required', Rule::in(array_keys(SizeChart::CUTS))],
            'stretch' => ['required', Rule::in(array_keys(SizeChart::STRETCH))],
            'tolerance' => ['required', 'numeric', 'min:0', 'max:2'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'rows' => ['array'],
            'rows.*' => ['array'],
            'rows.*.*' => ['nullable'],
            'rows.*.*.*' => ['nullable'],
            'mapping' => ['array'],
            'mapping.*.channel_size' => ['nullable', 'string', 'max:20'],
            'mapping.*.seller_sku' => ['nullable', 'string', 'max:64'],
        ]);

        $rows = $this->parseRows((array) ($data['rows'] ?? []), $data['chart_type'], $data['unit']);
        $settings = collect($data)->only(['chart_type', 'unit', 'fit_category', 'cut', 'stretch', 'tolerance', 'notes'])->all();
        $settings['is_enabled'] = $request->boolean('is_enabled');

        DB::transaction(function () use ($chart, $product, $settings, $rows, $data, $request) {
            $before = $chart->exists ? $this->fingerprint($chart, $chart->rows()->get()->mapWithKeys(fn ($r) => [$r->size => $r->measurements])->all()) : null;
            $chart->fill($settings);
            $after = $this->fingerprint($chart, $rows);
            $contentChanged = $before !== $after;

            if ($contentChanged && $chart->exists) {
                $chart->version = $chart->version + 1;
            }
            if ($contentChanged || $data['action'] === 'unverify') {
                $chart->status = 'draft';
                $chart->approved_by = null;
                $chart->approved_at = null;
            }
            if (! $chart->exists) {
                $chart->source = 'manual';
            }
            $chart->save();

            if ($contentChanged) {
                $chart->rows()->delete();
                $order = 0;
                foreach (ProductVariant::SIZE_ORDER as $size) {
                    if (isset($rows[$size])) {
                        $chart->rows()->create(['size' => $size, 'measurements' => $rows[$size], 'sort_order' => $order++]);
                    }
                }
            }

            $this->saveMapping($product, (array) ($data['mapping'] ?? []));

            if ($data['action'] === 'verify') {
                $chart->load('rows');
                $issues = $chart->completenessIssues();
                if ($issues) {
                    throw ValidationException::withMessages(['chart' => $issues]);
                }
                $chart->forceFill(['status' => 'verified', 'approved_by' => $request->user()->id, 'approved_at' => now()])->save();
                ActivityLogger::log('size_chart_verified', $chart, ['version' => $chart->version]);
            }
        });

        $message = match ($data['action']) {
            'verify' => 'Size chart verified and published. Smart Fit is '.($settings['is_enabled'] ? 'live on the product page.' : 'ready — switch it on to show it.'),
            'unverify' => 'Size chart moved back to draft. Smart Fit is hidden until it is verified again.',
            default => $chart->status === 'verified' ? 'Saved.' : 'Saved as draft. Verify the chart to show Smart Fit to shoppers.',
        };

        return redirect()->route('admin.products.smart-fit', $product)->with('success', $message);
    }

    /** Import a chart from CSV — always as a draft for review; missing values stay empty. */
    public function import(Request $request, Product $product): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:256']]);
        $chart = $product->sizeChart ?? new SizeChart(['product_id' => $product->id, 'chart_type' => 'garment', 'unit' => 'in', 'fit_category' => $this->guessCategory($product)]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), fgetcsv($handle) ?: []);
        if (! in_array('size', $header, true)) {
            fclose($handle);

            return back()->withErrors(['file' => 'The first row must be a header with a “size” column, e.g. size,bust,waist,hip,shoulder,length.']);
        }

        $isBody = collect($header)->contains(fn ($h) => str_ends_with($h, '_min'));
        $input = [];
        $line = 1;
        while (($cells = fgetcsv($handle)) !== false && $line < 60) {
            $line++;
            if (count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }
            $row = array_combine($header, array_pad(array_slice($cells, 0, count($header)), count($header), ''));
            $size = strtoupper(trim($row['size']));
            if (! in_array($size, ProductVariant::SIZE_ORDER, true)) {
                fclose($handle);

                return back()->withErrors(['file' => "Line {$line}: unknown size “{$row['size']}”. Use ".implode(', ', ProductVariant::SIZE_ORDER).'.']);
            }
            foreach (array_keys(SizeChart::MEASURES) as $m) {
                $input[$size][$m] = $isBody ? [$row["{$m}_min"] ?? '', $row["{$m}_max"] ?? ''] : ($row[$m] ?? '');
            }
        }
        fclose($handle);

        $unit = in_array($request->input('unit'), ['in', 'cm'], true) ? $request->input('unit') : ($chart->unit ?? 'in');
        $rows = $this->parseRows($input, $isBody ? 'body' : 'garment', $unit);

        DB::transaction(function () use ($chart, $rows, $isBody, $unit) {
            $chart->fill(['chart_type' => $isBody ? 'body' : 'garment', 'unit' => $unit, 'status' => 'draft', 'source' => 'csv', 'approved_by' => null, 'approved_at' => null]);
            $chart->version = $chart->exists ? $chart->version + 1 : 1;
            $chart->save();
            $chart->rows()->delete();
            $order = 0;
            foreach (ProductVariant::SIZE_ORDER as $size) {
                if (isset($rows[$size])) {
                    $chart->rows()->create(['size' => $size, 'measurements' => $rows[$size], 'sort_order' => $order++]);
                }
            }
        });

        return redirect()->route('admin.products.smart-fit', $product)->with('success', count($rows).' sizes imported as a draft. Review every value, then verify.');
    }

    /** Reuse another product's verified chart as a starting point (draft; must be re-verified). */
    public function copy(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate(['template' => ['required', 'integer', Rule::exists('size_charts', 'id')->where('status', 'verified')]]);
        $template = SizeChart::with('rows', 'product:id,name')->findOrFail($data['template']);
        abort_if($template->product_id === $product->id, 422);

        $chart = $product->sizeChart ?? new SizeChart(['product_id' => $product->id]);
        DB::transaction(function () use ($chart, $template) {
            $chart->fill($template->only(['chart_type', 'unit', 'fit_category', 'cut', 'stretch', 'tolerance']) + ['status' => 'draft', 'source' => 'template', 'approved_by' => null, 'approved_at' => null, 'notes' => 'Copied from '.$template->product->name.' (v'.$template->version.'). Confirm the dimensions truly match before verifying.']);
            $chart->version = $chart->exists ? $chart->version + 1 : 1;
            $chart->save();
            $chart->rows()->delete();
            foreach ($template->rows as $row) {
                $chart->rows()->create($row->only(['size', 'measurements', 'sort_order']));
            }
        });

        return redirect()->route('admin.products.smart-fit', $product)->with('warning', 'Chart copied as a draft. Measure this product and confirm every value before verifying — only reuse a chart when the garment is genuinely identical.');
    }

    // ---------------------------------------------------------------- Helpers

    /**
     * Validates submitted rows. Empty cells stay empty (never inferred).
     *
     * @return array<string,array<string,float|array{0:float,1:float}>>
     */
    private function parseRows(array $input, string $type, string $unit): array
    {
        $max = $unit === 'cm' ? 200 : 80;
        $rows = [];
        $errors = [];

        foreach ($input as $size => $measures) {
            $size = strtoupper((string) $size);
            if (! in_array($size, ProductVariant::SIZE_ORDER, true)) {
                continue;
            }
            $clean = [];
            foreach (array_keys(SizeChart::MEASURES) as $m) {
                $v = $measures[$m] ?? null;
                if ($type === 'body') {
                    $lo = trim((string) ($v[0] ?? ''));
                    $hi = trim((string) ($v[1] ?? ''));
                    if ($lo === '' && $hi === '') {
                        continue;
                    }
                    if (! is_numeric($lo) || ! is_numeric($hi) || $lo <= 0 || $hi > $max || (float) $hi < (float) $lo) {
                        $errors["rows.{$size}.{$m}"] = "Size {$size} ".strtolower(SizeChart::MEASURES[$m]).': enter a valid from–to range.';

                        continue;
                    }
                    $clean[$m] = [round((float) $lo, 2), round((float) $hi, 2)];
                } else {
                    $v = trim((string) $v);
                    if ($v === '') {
                        continue;
                    }
                    if (! is_numeric($v) || $v <= 0 || $v > $max) {
                        $errors["rows.{$size}.{$m}"] = "Size {$size} ".strtolower(SizeChart::MEASURES[$m]).": enter a number between 1 and {$max} {$unit}.";

                        continue;
                    }
                    $clean[$m] = round((float) $v, 2);
                }
            }
            if ($clean) {
                $rows[$size] = $clean;
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $rows;
    }

    private function fingerprint(SizeChart $chart, array $rows): string
    {
        ksort($rows);

        return md5(json_encode([$chart->only(['chart_type', 'unit', 'fit_category', 'cut', 'stretch']), (float) $chart->tolerance, $rows]));
    }

    private function saveMapping(Product $product, array $mapping): void
    {
        foreach ($mapping as $listingId => $values) {
            $listing = MarketplaceListing::where('product_id', $product->id)->find($listingId);
            $listing?->fill([
                'channel_size' => ($values['channel_size'] ?? null) ?: null,
                'seller_sku' => ($values['seller_sku'] ?? null) ?: null,
            ])->save();
        }
    }

    /** @return array<int,string> sizes to show as chart rows (product sizes first, plus any extra chart rows) */
    private function sizes(Product $product, SizeChart $chart): array
    {
        $sizes = $product->variants->pluck('size')->all();
        if ($chart->exists) {
            $sizes = array_unique([...$sizes, ...$chart->rows->pluck('size')->all()]);
        }
        usort($sizes, fn ($a, $b) => ProductVariant::sortIndex($a) <=> ProductVariant::sortIndex($b));

        return $sizes;
    }

    private function guessCategory(Product $product): string
    {
        $name = strtolower($product->name.' '.($product->category?->name ?? ''));

        return match (true) {
            str_contains($name, 'kurta') || str_contains($name, 'anarkali') || str_contains($name, 'tunic') => 'kurta',
            str_contains($name, 'dress') || str_contains($name, 'gown') => 'dress',
            str_contains($name, 'shirt') => 'shirt',
            str_contains($name, 'palazzo') || str_contains($name, 'trouser') || str_contains($name, 'pant') || str_contains($name, 'skirt') => 'bottom',
            default => 'top',
        };
    }
}

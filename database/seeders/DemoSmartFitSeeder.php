<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\SizeChart;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Illustrative Smart Fit charts for the demo catalogue (garment dimensions in inches).
 * Real charts must be measured per product and verified in the admin before launch.
 */
class DemoSmartFitSeeder extends Seeder
{
    /** size => [bust, waist, hip, shoulder, length] */
    private const TEMPLATES = [
        'kurta' => ['XS' => [34, 28, 38, 13.3, 40], 'S' => [37, 31, 41, 14, 41], 'M' => [40, 34, 44, 14.7, 42], 'L' => [43, 37, 47, 15.4, 43], 'XL' => [46, 40, 50, 16.2, 44], 'XXL' => [49, 43, 53, 17, 45], '3XL' => [52, 46, 56, 17.8, 45]],
        'dress' => ['XS' => [33, 27, 40, 13.3, 44], 'S' => [35, 29, 42, 14, 45], 'M' => [38, 32, 45, 14.7, 46], 'L' => [41, 35, 48, 15.4, 47], 'XL' => [44, 38, 51, 16.2, 48], 'XXL' => [47, 41, 54, 17, 48]],
        'top' => ['XS' => [34, 31, null, 13.5, 24], 'S' => [36, 33, null, 14, 25], 'M' => [39, 36, null, 14.7, 26], 'L' => [42, 39, null, 15.4, 26.5], 'XL' => [45, 42, null, 16.2, 27], 'XXL' => [48, 45, null, 17, 27.5]],
        'shirt' => ['S' => [38, 36, null, 16.5, 28], 'M' => [41, 39, null, 17.5, 29], 'L' => [44, 42, null, 18.5, 30], 'XL' => [47, 45, null, 19.5, 30.5], 'XXL' => [50, 48, null, 20.5, 31]],
        'bottom' => ['XS' => [null, 26, 38, null, 38], 'S' => [null, 28, 40, null, 38.5], 'M' => [null, 30, 42, null, 39], 'L' => [null, 32, 44, null, 39.5], 'XL' => [null, 34, 46, null, 40], 'XXL' => [null, 36, 48, null, 40]],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo size charts must not be seeded in production.');
        }

        $count = 0;
        foreach (Product::with(['variants', 'category'])->get() as $product) {
            if ($product->variants->isEmpty()) {
                continue;
            }
            $category = $this->category($product);
            $template = self::TEMPLATES[$category];

            $chart = SizeChart::updateOrCreate(['product_id' => $product->id], [
                'is_enabled' => true, 'chart_type' => 'garment', 'unit' => 'in', 'fit_category' => $category,
                'cut' => 'regular', 'stretch' => str_contains(strtolower((string) $product->fabric), 'knit') ? 'medium' : 'low',
                'tolerance' => 0.5, 'status' => 'verified', 'source' => 'template', 'version' => 1,
                'notes' => 'Illustrative demo chart — replace with measurements of the actual garment before launch.',
                'approved_at' => now(),
            ]);
            $chart->rows()->delete();
            $order = 0;
            foreach ($product->variants as $variant) {
                $dims = $template[$variant->size] ?? null;
                if (! $dims) {
                    continue;
                }
                $chart->rows()->create([
                    'size' => $variant->size,
                    'measurements' => array_filter(array_combine(['bust', 'waist', 'hip', 'shoulder', 'length'], $dims), fn ($v) => $v !== null),
                    'sort_order' => $order++,
                ]);
            }
            $count++;
        }

        $this->command?->info("Seeded {$count} illustrative Smart Fit charts.");
    }

    private function category(Product $product): string
    {
        $name = strtolower($product->name.' '.$product->category?->name);

        return match (true) {
            str_contains($name, 'set') || str_contains($name, 'kurta') || str_contains($name, 'anarkali') => 'kurta',
            str_contains($name, 'dress') => 'dress',
            str_contains($name, 'shirt') && ! str_contains($name, 'top') => 'shirt',
            str_contains($name, 'palazzo') || str_contains($name, 'trouser') => 'bottom',
            default => 'top',
        };
    }
}

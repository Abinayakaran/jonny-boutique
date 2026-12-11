<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Media\ProductImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class ProductImageController extends Controller
{
    public function store(Request $request, Product $product, ProductImageService $images): RedirectResponse
    {
        $max = (int) config('admin.max_images_per_product');
        $remaining = $max - $product->images()->count();

        $request->validate([
            'images' => ['required', 'array', 'min:1', "max:{$remaining}"],
            // mimes checks the real file content, not just the extension.
            'images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('admin.max_image_kb'), 'dimensions:min_width=400,min_height=400,max_width=8000,max_height=8000'],
        ], [
            'images.max' => "A product can have up to {$max} photos ({$remaining} more allowed).",
            'images.*.dimensions' => 'Photos must be at least 400×400 pixels.',
        ]);

        $order = (int) $product->images()->max('sort_order');

        try {
            foreach ($request->file('images') as $file) {
                $images->storeFromFile($product, $file->getRealPath(), null, ++$order);
            }
        } catch (RuntimeException $e) {
            return back()->withErrors(['images' => $e->getMessage()]);
        }

        return redirect()->to(route('admin.products.edit', $product).'#photos')->with('success', 'Photos uploaded and optimised.');
    }

    /** Update alt text and order for all photos at once. */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'alt' => ['array'],
            'alt.*' => ['required', 'string', 'max:160'],
            'order' => ['array'],
            'order.*' => ['integer', 'min:0', 'max:999'],
            'primary' => ['nullable', 'integer', Rule::exists('product_images', 'id')->where('product_id', $product->id)],
        ], ['alt.*.required' => 'Every photo needs alt text (it describes the image to Google and screen readers).']);

        // Final order: chosen main photo first, then by the requested order (ties keep the current order).
        $primary = isset($data['primary']) ? (int) $data['primary'] : null;
        $ordered = $product->images->values()->sortBy(fn (ProductImage $img, $i) => [
            $img->id === $primary ? 0 : 1,
            (int) ($data['order'][$img->id] ?? $img->sort_order),
            $i,
        ])->values();

        foreach ($ordered as $position => $image) {
            $image->fill([
                'alt' => $data['alt'][$image->id] ?? $image->alt,
                'sort_order' => $position,
            ]);
            if ($image->isDirty()) {
                $image->save();
            }
        }

        return redirect()->to(route('admin.products.edit', $product).'#photos')->with('success', 'Photo details saved.');
    }

    public function destroy(Product $product, ProductImage $image, ProductImageService $images): RedirectResponse
    {
        $images->delete($image);

        return redirect()->to(route('admin.products.edit', $product).'#photos')->with('success', 'Photo deleted.');
    }
}

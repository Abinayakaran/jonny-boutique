<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\Audit\ActivityLogger;
use App\Services\Catalog\ProductWriter;
use App\Services\Media\MediaService;
use App\Services\Media\ProductImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['draft', 'active', 'archived', 'trashed'])],
            'category' => ['nullable', 'integer'],
            'issue' => ['nullable', Rule::in(['no_offers', 'no_images', 'out_of_stock', 'thin'])],
            'sort' => ['nullable', Rule::in(['updated', 'name', 'price', 'views', 'clicks'])],
        ]);

        $q = $filters['q'] ?? null;

        $products = Product::query()
            ->with(['category:id,name', 'primaryImage', 'offers:id,product_id,marketplace,price,in_stock,is_verified'])
            ->withCount('variants')
            ->when(($filters['status'] ?? null) === 'trashed', fn ($query) => $query->onlyTrashed())
            ->when(in_array($filters['status'] ?? null, ['draft', 'active', 'archived'], true), fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['category'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->when($q, fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', '%'.addcslashes($q, '%_\\').'%')
                ->orWhere('sku', 'like', '%'.addcslashes($q, '%_\\').'%')))
            ->when($filters['issue'] ?? null, function ($query, $issue) {
                $query->where('status', Product::STATUS_ACTIVE);
                match ($issue) {
                    'no_offers' => $query->doesntHave('offers'),
                    'no_images' => $query->doesntHave('images'),
                    'out_of_stock' => $query->where('in_stock', false),
                    'thin' => $query->where(fn ($w) => $w->whereNull('description')->orWhereRaw('CHAR_LENGTH(description) < 150')),
                };
            })
            ->when($filters['sort'] ?? 'updated', fn ($query, $sort) => match ($sort) {
                'name' => $query->orderBy('name'),
                'price' => $query->orderBy('min_price'),
                'views' => $query->orderByDesc('views_count'),
                'clicks' => $query->orderByDesc('clicks_count'),
                default => $query->latest('updated_at'),
            })
            ->paginate(25)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'filters' => $filters,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'counts' => Product::withTrashed()->selectRaw("
                SUM(deleted_at IS NULL) as all_count,
                SUM(status = 'active' AND deleted_at IS NULL) as active,
                SUM(status = 'draft' AND deleted_at IS NULL) as draft,
                SUM(status = 'archived' AND deleted_at IS NULL) as archived,
                SUM(deleted_at IS NOT NULL) as trashed")->first(),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', $this->formData(new Product([
            'status' => Product::STATUS_DRAFT,
            'gender' => 'women',
        ])));
    }

    public function store(ProductRequest $request, ProductWriter $writer, ProductImageService $images, MediaService $media): RedirectResponse
    {
        $product = $writer->save(new Product, $request->validated());
        if ($error = $this->saveSizeChart($request, $product, $media)) {
            return redirect()->route('admin.products.edit', $product)->withErrors(['size_chart' => $error]);
        }

        // Photos chosen on the form: converted to WebP, in the order picked (the first is the main photo).
        $uploaded = 0;
        try {
            foreach ($request->file('images', []) as $file) {
                $images->storeFromFile($product, $file->getRealPath(), null, ++$uploaded);
            }
        } catch (RuntimeException $e) {
            return redirect()->to(route('admin.products.edit', $product).'#photos')
                ->withErrors(['images' => 'The product was saved, but a photo could not be processed: '.$e->getMessage()]);
        }

        return $uploaded
            ? redirect()->route('admin.products.edit', $product)->with('success', "Product created with {$uploaded} ".Str::plural('photo', $uploaded).'.')
            : redirect()->to(route('admin.products.edit', $product).'#photos')->with('success', 'Product created. Now add photos to finish the listing.');
    }

    public function edit(Product $product): View
    {
        $product->load(['images', 'variants', 'listings.variant', 'sizeChartMedia']);

        return view('admin.products.form', $this->formData($product));
    }

    public function update(ProductRequest $request, Product $product, ProductWriter $writer, MediaService $media): RedirectResponse
    {
        $writer->save($product, $request->validated());
        if ($error = $this->saveSizeChart($request, $product, $media)) {
            return redirect()->route('admin.products.edit', $product)->withErrors(['size_chart' => $error]);
        }

        return redirect()->route('admin.products.edit', $product)->with('success', 'Product saved.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        // Soft delete: the product disappears from the storefront but analytics history is kept.
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', "“{$product->name}” moved to trash.");
    }

    /** Bulk publish / draft / archive / trash / restore. */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:200'],
            'ids.*' => ['integer'],
            'action' => ['required', Rule::in(['active', 'draft', 'archived', 'trash', 'restore', 'feature', 'unfeature'])],
        ]);

        $products = Product::withTrashed()->whereIn('id', $data['ids'])->with('offers')->get();
        $skipped = 0;

        foreach ($products as $product) {
            match ($data['action']) {
                'trash' => $product->delete(),
                'restore' => $product->restore(),
                'feature' => $product->update(['is_featured' => true]),
                'unfeature' => $product->update(['is_featured' => false]),
                'active' => $product->offers->isEmpty()
                    ? $skipped++
                    : $product->update(['status' => 'active', 'published_at' => $product->published_at ?? now()]),
                default => $product->update(['status' => $data['action']]),
            };
        }

        ActivityLogger::log('bulk_'.$data['action'], null, ['product_ids' => $products->pluck('id')->all()], label: $products->count().' products');

        $message = $products->count() - $skipped.' product(s) updated.';
        if ($skipped) {
            $message .= " {$skipped} skipped because they have no marketplace link yet.";
        }

        return back()->with('success', $message);
    }

    /** Upload, replace or remove the product's size chart picture. Returns an error message, or null. */
    private function saveSizeChart(ProductRequest $request, Product $product, MediaService $media): ?string
    {
        try {
            $id = $media->apply($request, 'size_chart', $product->sizeChartMedia, 'size-charts', $request->user());
        } catch (RuntimeException $e) {
            return 'The product was saved, but the size chart picture could not be processed: '.$e->getMessage();
        }

        if ($id !== $product->size_chart_media_id) {
            $product->forceFill(['size_chart_media_id' => $id])->save();
        }

        return null;
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::with('parent:id,name')->orderBy('name')->get(['id', 'name', 'parent_id']),
        ];
    }
}

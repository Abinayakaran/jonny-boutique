<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\Media\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount('products')->with(['parent:id,name', 'media'])->orderBy('parent_id')->orderBy('sort_order')->get();

        // Display as a tree: each root followed by its children.
        $tree = $categories->whereNull('parent_id')->flatMap(fn ($root) => collect([$root])->concat(
            $categories->where('parent_id', $root->id)->values()
        ));

        return view('admin.categories.index', ['categories' => $tree->concat($categories->diff($tree))]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category(['is_active' => true, 'show_in_menu' => true]), 'parents' => $this->parents()]);
    }

    public function store(Request $request, MediaService $media): RedirectResponse
    {
        $data = $this->validated($request);
        $data['media_id'] = $media->apply($request, 'photo', null, 'categories', $request->user());
        $data['size_chart_media_id'] = $media->apply($request, 'size_chart', null, 'size-charts', $request->user());
        Category::create($data);

        return redirect()->route('admin.categories.index')->with('success', 'Category created.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', ['category' => $category, 'parents' => $this->parents($category)]);
    }

    public function update(Request $request, Category $category, MediaService $media): RedirectResponse
    {
        $data = $this->validated($request, $category);
        $data['media_id'] = $media->apply($request, 'photo', $category->media, 'categories', $request->user());
        $data['size_chart_media_id'] = $media->apply($request, 'size_chart', $category->sizeChartMedia, 'size-charts', $request->user());
        $category->update($data);

        return redirect()->route('admin.categories.edit', $category)->with('success', 'Category saved.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->withTrashed()->exists() || $category->children()->exists()) {
            return back()->withErrors(['category' => 'Move this category’s products and sub-categories first. (Tip: hide it instead by unticking “Active”.)']);
        }

        $photo = $category->media;
        $chart = $category->sizeChartMedia;
        $category->delete();
        app(MediaService::class)->delete($photo);
        app(MediaService::class)->delete($chart);

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $request->merge(['slug' => $request->filled('slug') ? Str::slug($request->input('slug')) : null]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', Rule::unique('categories', 'slug')->ignore($category)],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id', Rule::notIn(array_filter([$category?->id]))],
            'description' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:170'],
            ...MediaService::rules('photo'),
            'size_chart' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:min_width=400'],
            'size_chart_alt' => ['nullable', 'string', 'max:160'],
            'size_chart_remove' => ['nullable', 'boolean'],
        ], MediaService::messages('photo', 'Photo') + [
            'size_chart.mimes' => 'Size chart picture: upload a JPG, PNG or WebP image.',
            'size_chart.dimensions' => 'Size chart picture: use an image at least 400 pixels wide so it stays readable.',
        ]);
        unset($data['photo'], $data['photo_alt'], $data['photo_remove'], $data['size_chart'], $data['size_chart_alt'], $data['size_chart_remove']);

        // Prevent cycles: a category can't be placed under one of its own descendants.
        if ($category && ! empty($data['parent_id']) && in_array((int) $data['parent_id'], $category->descendantIds(), true)) {
            abort(back()->withErrors(['parent_id' => 'A category can’t be moved inside its own sub-category.'])->withInput());
        }

        return [
            ...$data,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
            'show_in_menu' => $request->boolean('show_in_menu'),
            'noindex' => $request->boolean('noindex'),
        ];
    }

    private function parents(?Category $except = null)
    {
        return Category::orderBy('name')
            ->when($except, fn ($q) => $q->whereNotIn('id', $except->descendantIds()))
            ->get(['id', 'name']);
    }
}

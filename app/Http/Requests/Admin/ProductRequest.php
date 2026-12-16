<?php

namespace App\Http\Requests\Admin;

use App\Enums\Marketplace;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('catalog.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => $this->filled('slug') ? \Illuminate\Support\Str::slug($this->input('slug')) : null,
            'sku' => strtoupper(trim((string) $this->input('sku'))),
            'is_featured' => $this->boolean('is_featured'),
            'noindex' => $this->boolean('noindex'),
            'sell_online' => $this->boolean('sell_online'),
            // Same code on every colour of one style, compared case-insensitively.
            'colour_group' => $this->filled('colour_group') ? \Illuminate\Support\Str::upper(\Illuminate\Support\Str::slug($this->input('colour_group'))) : null,
            'rating_count' => $this->filled('rating_count') ? $this->input('rating_count') : 0,
        ]);
    }

    public function rules(): array
    {
        $product = $this->route('product');
        $marketplaces = array_map(fn ($m) => $m->value, Marketplace::cases());

        return [
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180', Rule::unique('products', 'slug')->ignore($product)],
            'sku' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9][A-Z0-9\-_]*$/', Rule::unique('products', 'sku')->ignore($product)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'gender' => ['required', 'in:women,men,unisex'],
            'status' => ['required', Rule::in([Product::STATUS_DRAFT, Product::STATUS_ACTIVE, Product::STATUS_ARCHIVED])],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['boolean'],
            'short_description' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:20000'],
            'colour' => ['nullable', 'string', 'max:40'],
            'colour_hex' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'fabric' => ['nullable', 'string', 'max:80'],
            'care' => ['nullable', 'string', 'max:255'],
            'mrp' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'colour_group' => ['nullable', 'string', 'max:60'],
            'rating' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'rating_count' => ['integer', 'min:0', 'max:10000000'],

            // Size chart picture (a table photo or graphic): any shape, but wide enough to read.
            'size_chart' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:min_width=400'],
            'size_chart_alt' => ['nullable', 'string', 'max:160'],
            'size_chart_remove' => ['nullable', 'boolean'],

            // Selling on this website.
            'sell_online' => ['boolean'],
            'price' => ['nullable', 'required_if:sell_online,true', 'numeric', 'min:1', 'max:9999999'],
            'stock' => ['array'],
            'stock.*' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'stock_was' => ['array'],
            'stock_was.*' => ['nullable', 'integer', 'min:0'],

            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:170'],
            'focus_keyword' => ['nullable', 'string', 'max:80'],
            'noindex' => ['boolean'],

            // Photos can be picked on the new-product form (later ones are managed on the Photos tab).
            // mimes checks the real file content, not just the extension.
            'images' => ['nullable', 'array', 'max:'.(int) config('admin.max_images_per_product')],
            'images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('admin.max_image_kb'), 'dimensions:min_width=400,min_height=400,max_width=8000,max_height=8000'],

            'sizes' => ['array'],
            'sizes.*' => ['string', Rule::in(ProductVariant::SIZE_ORDER)],

            // Product-level marketplace offers (one per marketplace).
            'offers' => ['array'],
            'offers.*' => ['array'],
            'offers.*.url' => ['nullable', 'string', 'max:1024'],
            'offers.*.external_id' => ['nullable', 'string', 'max:64'],
            'offers.*.seller_sku' => ['nullable', 'string', 'max:64'],
            'offers.*.price' => ['nullable', 'required_with:offers.*.url', 'numeric', 'min:1', 'max:9999999'],
            'offers.*.mrp' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'offers.*.in_stock' => ['nullable', 'boolean'],
            'offers.*.is_verified' => ['nullable', 'boolean'],
            'offers.*.is_active' => ['nullable', 'boolean'],
            'offers.*.mark_checked' => ['nullable', 'boolean'],

            // Optional size-specific links: size_links[M][amazon] = url
            'size_links' => ['array'],
            'size_links.*' => ['array'],
            'size_links.*.*' => ['nullable', 'string', 'max:1024'],
        ] + collect($marketplaces)->mapWithKeys(fn ($m) => ["offers.{$m}" => ['nullable', 'array']])->all();
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($this->boolean('sell_online') && empty($this->input('sizes'))) {
                $v->errors()->add('sizes', 'Tick at least one size to sell this product on the website.');
            }
            if ($this->filled('price') && $this->filled('mrp') && (float) $this->input('price') > (float) $this->input('mrp')) {
                $v->errors()->add('price', 'The website price should not be higher than the M.R.P.');
            }

            foreach ((array) $this->input('offers', []) as $key => $offer) {
                $marketplace = Marketplace::tryFrom((string) $key);
                if (! $marketplace) {
                    $v->errors()->add('offers', 'Unknown marketplace.');

                    continue;
                }
                $url = trim((string) ($offer['url'] ?? ''));
                if ($url !== '' && ! $marketplace->isAllowedUrl($url)) {
                    $v->errors()->add("offers.{$key}.url", "Enter an https link on {$marketplace->label()} (".implode(', ', $marketplace->allowedHosts()).').');
                }
            }

            foreach ((array) $this->input('size_links', []) as $size => $links) {
                foreach ((array) $links as $key => $url) {
                    $marketplace = Marketplace::tryFrom((string) $key);
                    $url = trim((string) $url);
                    if ($url !== '' && (! $marketplace || ! $marketplace->isAllowedUrl($url))) {
                        $v->errors()->add("size_links.{$size}.{$key}", "Size {$size}: enter a valid https ".($marketplace?->label() ?? 'marketplace').' link.');
                    }
                    if ($url !== '' && ! in_array($size, (array) $this->input('sizes', []), true)) {
                        $v->errors()->add("size_links.{$size}.{$key}", "Size {$size} has a link but is not selected as an available size.");
                    }
                }
            }

            if ($this->input('status') === Product::STATUS_ACTIVE) {
                $hasOffer = collect((array) $this->input('offers', []))->contains(fn ($o) => trim((string) ($o['url'] ?? '')) !== '');
                // A product sold on this website can go live without any marketplace link.
                if (! $hasOffer && ! ($this->boolean('sell_online') && $this->filled('price'))) {
                    $v->errors()->add('status', 'An active product needs a marketplace link or a website price with "Sell on this website" ticked. Save it as a draft until one is ready.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'size_chart.dimensions' => 'Size chart picture: use an image at least 400 pixels wide so it stays readable.',
            'size_chart.mimes' => 'Size chart picture: upload a JPG, PNG or WebP image.',
        ];
    }

    public function attributes(): array
    {
        return collect(Marketplace::cases())->flatMap(fn ($m) => [
            "offers.{$m->value}.url" => "{$m->label()} link",
            "offers.{$m->value}.price" => "{$m->label()} price",
            "offers.{$m->value}.mrp" => "{$m->label()} MRP",
        ])->all() + ['category_id' => 'category', 'colour_hex' => 'colour swatch', 'colour_group' => 'colour group code', 'rating_count' => 'number of ratings', 'size_chart' => 'size chart picture'];
    }
}

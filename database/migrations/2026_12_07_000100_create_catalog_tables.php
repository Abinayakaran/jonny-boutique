<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('show_in_menu')->default(true);
            // SEO
            $table->string('meta_title', 70)->nullable();
            $table->string('meta_description', 170)->nullable();
            $table->boolean('noindex')->default(false);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->string('sku', 40)->unique();
            $table->string('short_description', 300)->nullable();
            $table->longText('description')->nullable();
            $table->string('gender', 10)->default('women'); // women | men | unisex
            $table->string('fabric', 80)->nullable();
            $table->string('care', 255)->nullable();
            $table->string('colour', 40)->nullable();
            $table->string('colour_hex', 7)->nullable();
            $table->decimal('mrp', 10, 2)->nullable();
            $table->string('status', 12)->default('draft'); // draft | active | archived
            $table->boolean('is_featured')->default(false);
            $table->timestamp('published_at')->nullable();
            // Denormalised for fast "lowest price" sorting/filtering; refreshed whenever listings change.
            $table->decimal('min_price', 10, 2)->nullable();
            $table->decimal('max_price', 10, 2)->nullable();
            $table->boolean('in_stock')->default(false);
            $table->unsignedBigInteger('views_count')->default(0);
            $table->unsignedBigInteger('clicks_count')->default(0);
            // SEO
            $table->string('meta_title', 70)->nullable();
            $table->string('meta_description', 170)->nullable();
            $table->string('focus_keyword', 80)->nullable();
            $table->boolean('noindex')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index(['category_id', 'status']);
            $table->index(['status', 'min_price']);
            $table->index(['status', 'is_featured']);
            $table->fullText(['name', 'short_description', 'fabric', 'colour']);
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            // Base path without extension/width, e.g. products/12/abc  -> abc-400.webp, abc-800.webp, abc-1200.webp
            $table->string('path');
            $table->string('alt', 160);
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->json('widths');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'sort_order']);
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('sku', 60)->unique();
            $table->string('size', 12);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['product_id', 'size']);
            $table->index('size');
        });

        Schema::create('marketplace_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            // NULL = product-level listing (customer picks size on the marketplace).
            $table->foreignId('product_variant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('marketplace', 12); // amazon | flipkart | meesho
            $table->string('external_id', 64)->nullable(); // ASIN / FSN / Meesho catalog id
            $table->string('url', 1024);
            $table->decimal('price', 10, 2);
            $table->decimal('mrp', 10, 2)->nullable();
            $table->boolean('in_stock')->default(true);
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_checked_at')->nullable();
            $table->unsignedBigInteger('clicks_count')->default(0);
            // Generated key enforces "one listing per product/variant/marketplace" even when variant is NULL.
            $table->string('uniq_key', 64)->storedAs("concat(product_id, ':', ifnull(product_variant_id, 0), ':', marketplace)");
            $table->timestamps();

            $table->unique('uniq_key');
            $table->index(['product_id', 'marketplace', 'is_active']);
        });

        Schema::create('slug_redirects', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20); // product | category | page
            $table->string('old_slug', 180);
            $table->unsignedBigInteger('target_id');
            $table->timestamps();

            $table->unique(['type', 'old_slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slug_redirects');
        Schema::dropIfExists('marketplace_listings');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};

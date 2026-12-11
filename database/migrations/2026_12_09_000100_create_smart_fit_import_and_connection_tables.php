<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------------------------------------------------------------- Smart Fit
        // One product-specific chart per product (never a universal chart).
        Schema::create('size_charts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('is_enabled')->default(false);
            $table->string('chart_type', 10)->default('garment');   // garment = finished garment dimensions, body = body-size ranges
            $table->string('unit', 2)->default('in');               // in | cm (as entered)
            $table->string('fit_category', 20)->default('kurta');  // decides which measurements are required
            $table->string('cut', 10)->default('regular');          // slim | regular | relaxed
            $table->string('stretch', 10)->default('none');         // none | low | medium | high
            $table->decimal('tolerance', 4, 2)->default(0.5);       // inches of acceptable shortfall at range edges
            $table->string('status', 10)->default('draft');         // draft | verified
            $table->string('source', 20)->default('manual');        // manual | csv | template
            $table->unsignedInteger('version')->default(1);
            $table->text('notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('size_chart_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('size_chart_id')->constrained()->cascadeOnDelete();
            $table->string('size', 10);
            // Garment charts: {"bust": 40, ...}. Body charts: {"bust": [34, 36], ...}. Stored in the chart's unit.
            $table->json('measurements');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unique(['size_chart_id', 'size']);
        });

        // Channel variant mapping: the marketplace's own size label and seller SKU.
        Schema::table('marketplace_listings', function (Blueprint $table) {
            $table->string('seller_sku', 64)->nullable()->after('external_id');
            $table->string('channel_size', 20)->nullable()->after('seller_sku');
            $table->index(['marketplace', 'seller_sku']);
        });

        // ---------------------------------------------------------------- Catalogue import
        Schema::create('catalog_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 20);                 // csv | amazon | flipkart
            $table->string('filename')->nullable();
            $table->string('status', 20)->default('review'); // review | completed | failed
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('imported_rows')->default(0);
            $table->text('error')->nullable();
            $table->timestamps();
        });

        Schema::create('catalog_import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catalog_import_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->json('data');                          // normalised, validated fields
            $table->string('match_status', 20);            // new | existing | invalid | duplicate
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->json('errors')->nullable();
            $table->json('changes')->nullable();           // field => [current, incoming] for existing products
            $table->string('result', 20)->nullable();      // created | updated | skipped
            $table->timestamp('applied_at')->nullable();
            $table->index(['catalog_import_id', 'match_status']);
        });

        // ---------------------------------------------------------------- Marketplace connections
        Schema::create('marketplace_connections', function (Blueprint $table) {
            $table->id();
            $table->string('marketplace', 20)->unique();
            $table->string('status', 20)->default('not_connected'); // not_connected | connected | error | expired | manual
            $table->text('credentials')->nullable();                  // encrypted JSON; never sent to the browser
            $table->string('account_id', 100)->nullable();
            $table->json('scopes')->nullable();
            $table->timestamp('last_tested_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->foreignId('connected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('marketplace_sync_runs', function (Blueprint $table) {
            $table->id();
            $table->string('marketplace', 20);
            $table->string('type', 20);                     // test | prices | listings
            $table->string('trigger', 20)->default('manual'); // manual | schedule
            $table->string('status', 20)->default('running'); // running | success | partial | failed
            $table->unsignedInteger('checked')->default(0);
            $table->unsignedInteger('updated')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->json('details')->nullable();            // per-listing messages (no secrets)
            $table->text('error')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->index(['marketplace', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_sync_runs');
        Schema::dropIfExists('marketplace_connections');
        Schema::dropIfExists('catalog_import_rows');
        Schema::dropIfExists('catalog_imports');
        Schema::table('marketplace_listings', function (Blueprint $table) {
            $table->dropIndex(['marketplace', 'seller_sku']);
            $table->dropColumn(['seller_sku', 'channel_size']);
        });
        Schema::dropIfExists('size_chart_rows');
        Schema::dropIfExists('size_charts');
    }
};

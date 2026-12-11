<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Raw event tables for product views and outbound marketplace redirections.
 *
 * Redirections are NOT purchases: purchases happen on the marketplace and are never inferred here.
 * No raw IP addresses or personal data are stored; visitors are identified only by
 * a salted, daily-rotating hash so unique counts work without tracking people over time.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_clicks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marketplace_listing_id')->nullable()->constrained()->nullOnDelete();
            $table->string('marketplace', 12);
            $table->string('size', 12)->nullable();
            $table->decimal('price_at_click', 10, 2)->nullable();
            $table->char('visitor_hash', 64);
            $table->string('source_page', 40)->nullable(); // product | listing | home ...
            $table->string('device', 10)->nullable();       // mobile | tablet | desktop
            $table->boolean('is_bot')->default(false);
            $table->timestamp('clicked_at')->useCurrent();

            $table->index(['clicked_at', 'is_bot']);
            $table->index(['marketplace', 'clicked_at']);
            $table->index(['product_id', 'clicked_at']);
        });

        Schema::create('product_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->char('visitor_hash', 64);
            $table->string('device', 10)->nullable();
            $table->string('referrer_host', 120)->nullable();
            $table->boolean('is_bot')->default(false);
            $table->timestamp('viewed_at')->useCurrent();

            $table->index(['viewed_at', 'is_bot']);
            $table->index(['product_id', 'viewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_views');
        Schema::dropIfExists('marketplace_clicks');
    }
};

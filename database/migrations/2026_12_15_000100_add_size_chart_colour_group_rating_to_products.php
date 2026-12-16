<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Product page additions:
 * - a size chart picture per product, with a per-category fallback;
 * - colour_group: products sharing a code are the same style in other colours (swatches on the product page);
 * - rating / rating_count: average customer rating (e.g. copied from the marketplaces), used by the rating filter.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('size_chart_media_id')->nullable()->after('care')->constrained('media')->nullOnDelete();
            $table->string('colour_group', 60)->nullable()->after('colour_hex')->index();
            $table->decimal('rating', 2, 1)->nullable()->after('colour_group')->index();
            $table->unsignedInteger('rating_count')->default(0)->after('rating');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('size_chart_media_id')->nullable()->after('media_id')->constrained('media')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('size_chart_media_id');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('size_chart_media_id');
            $table->dropIndex(['colour_group']);
            $table->dropIndex(['rating']);
            $table->dropColumn(['colour_group', 'rating', 'rating_count']);
        });
    }
};

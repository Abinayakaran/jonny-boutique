<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Uploaded site photographs (home page sections, banners, category tiles), stored as responsive WebP widths.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('path', 191);                 // base path; files are {path}-{width}.webp
            $table->string('alt', 160)->nullable();
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->json('widths');
            $table->unsignedInteger('bytes')->default(0);
            $table->string('original_name', 200)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('banners', function (Blueprint $table) {
            $table->foreignId('media_id')->nullable()->after('image_path')->constrained('media')->nullOnDelete();
        });
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('media_id')->nullable()->after('image_path')->constrained('media')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('categories', fn (Blueprint $t) => $t->dropConstrainedForeignId('media_id'));
        Schema::table('banners', fn (Blueprint $t) => $t->dropConstrainedForeignId('media_id'));
        Schema::dropIfExists('media');
    }
};

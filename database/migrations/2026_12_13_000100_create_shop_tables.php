<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Own-site selling: stock per size, a stock history, orders paid through Razorpay,
 * and a log of processed Razorpay webhook events (so a retried event is applied once).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Our own selling price on this website (marketplace prices live on marketplace_listings).
            $table->decimal('price', 10, 2)->nullable()->after('mrp');
            $table->boolean('sell_online')->default(false)->after('price');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->unsignedInteger('stock')->default(0)->after('size');
            $table->index('stock');
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->string('status', 12)->default('pending'); // pending | paid | packed | shipped | delivered | cancelled | expired
            $table->string('customer_name', 120);
            $table->string('email', 160);
            $table->string('phone', 15);
            $table->string('address_line1', 200);
            $table->string('address_line2', 200)->nullable();
            $table->string('city', 80);
            $table->string('state', 60);
            $table->string('pincode', 6);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('shipping', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->string('currency', 3)->default('INR');
            $table->string('razorpay_order_id', 40)->nullable()->unique();
            $table->string('razorpay_payment_id', 40)->nullable()->unique();
            $table->string('payment_method', 30)->nullable();
            $table->boolean('stock_reserved')->default(false);
            $table->string('courier', 60)->nullable();
            $table->string('tracking_number', 60)->nullable();
            $table->text('admin_note')->nullable();
            $table->string('attention', 255)->nullable(); // set when the owner must act (e.g. paid after it expired)
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('packed_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('phone');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            // Copied at purchase time so the order stays correct if the product changes later.
            $table->string('name', 160);
            $table->string('sku', 60);
            $table->string('size', 12);
            $table->string('image', 255)->nullable();
            $table->decimal('unit_price', 10, 2);
            $table->unsignedSmallInteger('quantity');
            $table->decimal('line_total', 10, 2);
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('change');
            $table->unsignedInteger('stock_after');
            $table->string('reason', 12); // set | restock | order | release | return | damaged
            $table->string('note', 255)->nullable();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['product_variant_id', 'created_at']);
            $table->index('created_at');
        });

        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 64)->unique();
            $table->string('type', 60);
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropIndex(['stock']);
            $table->dropColumn('stock');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['price', 'sell_online']);
        });
    }
};

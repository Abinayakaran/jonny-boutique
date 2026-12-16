<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Direct UPI payments (QR scan) until Razorpay is live: the customer's UPI transaction id, checked by the owner. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('upi_reference', 30)->nullable()->unique()->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['upi_reference']);
            $table->dropColumn('upi_reference');
        });
    }
};

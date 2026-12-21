<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What each shopper did on the website (sign-ups, logins, orders, reviews…), shown to staff on the
 * admin Customers page. Separate from activity_logs, which records staff actions.
 * Existing customers get their history filled in from what is already known (accounts, orders, reviews).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('event', 40);
            $table->string('description', 255);
            $table->string('subject_type', 80)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['customer_id', 'created_at']);
            $table->index(['event', 'created_at']);
            $table->index('created_at');
        });

        $this->backfill();
    }

    private function backfill(): void
    {
        $rows = [];
        $push = function (array $row) use (&$rows) {
            $rows[] = $row + ['subject_type' => null, 'subject_id' => null, 'meta' => null, 'ip' => null, 'user_agent' => null];
            if (count($rows) >= 500) {
                DB::table('customer_activities')->insert($rows);
                $rows = [];
            }
        };

        foreach (DB::table('customers')->orderBy('id')->get(['id', 'created_at', 'email_verified_at']) as $c) {
            $push(['customer_id' => $c->id, 'event' => 'signed_up', 'description' => 'Created an account', 'created_at' => $c->created_at]);
            if ($c->email_verified_at) {
                $push(['customer_id' => $c->id, 'event' => 'email_verified', 'description' => 'Verified their email address', 'created_at' => $c->email_verified_at]);
            }
        }

        foreach (DB::table('orders')->whereNotNull('customer_id')->orderBy('id')->get(['id', 'customer_id', 'number', 'total', 'created_at', 'paid_at']) as $o) {
            $total = '₹'.number_format((float) $o->total, 2);
            $push(['customer_id' => $o->customer_id, 'event' => 'order_placed', 'description' => "Placed order {$o->number} ({$total})", 'subject_type' => 'App\\Models\\Order', 'subject_id' => $o->id, 'created_at' => $o->created_at]);
            if ($o->paid_at) {
                $push(['customer_id' => $o->customer_id, 'event' => 'order_paid', 'description' => "Paid for order {$o->number} ({$total})", 'subject_type' => 'App\\Models\\Order', 'subject_id' => $o->id, 'created_at' => $o->paid_at]);
            }
        }

        $reviews = DB::table('product_reviews')->join('products', 'products.id', '=', 'product_reviews.product_id')
            ->whereNotNull('product_reviews.customer_id')->where('product_reviews.is_sample', false)
            ->orderBy('product_reviews.id')
            ->get(['product_reviews.id', 'product_reviews.customer_id', 'product_reviews.rating', 'product_reviews.created_at', 'products.name']);
        foreach ($reviews as $r) {
            $push(['customer_id' => $r->customer_id, 'event' => 'review_posted', 'description' => "Reviewed {$r->name} ({$r->rating}★)", 'subject_type' => 'App\\Models\\ProductReview', 'subject_id' => $r->id, 'created_at' => $r->created_at]);
        }

        if ($rows) {
            DB::table('customer_activities')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_activities');
    }
};

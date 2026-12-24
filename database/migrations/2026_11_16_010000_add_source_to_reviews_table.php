<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tell real customer reviews apart from reviews typed in by staff, and mark
 * reviews from customers who actually received the product.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->string('source', 20)->default('customer')->after('user_id'); // customer | store
            $table->boolean('verified_purchase')->default(false)->after('source');
        });

        // Reviews without a customer account were added from the admin panel.
        DB::table('reviews')->whereNull('user_id')->update(['source' => 'store']);

        DB::table('reviews')->whereNotNull('user_id')->orderBy('id')->each(function ($review) {
            $bought = DB::table('orders')
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->where('orders.user_id', $review->user_id)
                ->where('orders.status', 'delivered')
                ->where('order_items.product_id', $review->product_id)
                ->exists();

            if ($bought) {
                DB::table('reviews')->where('id', $review->id)->update(['verified_purchase' => true]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn(['source', 'verified_purchase']);
        });
    }
};

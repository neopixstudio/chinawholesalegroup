<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Points are kept on the order that earned or used them, so changing the rate
 * later does not change what customers already have.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('points_earned')->nullable(); // set on delivery
            $table->unsignedInteger('points_used')->default(0);
            $table->decimal('points_discount', 12, 2)->default(0);
        });

        // Delivered orders keep the points customers have been shown for them so far.
        $perHundred = (float) (DB::table('settings')->where('key', 'points_per_100')->value('value') ?? 1);
        DB::table('orders')->where('status', 'delivered')->select(['id', 'total_price'])->chunkById(500, function ($orders) use ($perHundred) {
            foreach ($orders as $order) {
                DB::table('orders')->where('id', $order->id)->update(['points_earned' => max(0, (int) floor((float) $order->total_price / 100 * $perHundred))]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['points_earned', 'points_used', 'points_discount']));
    }
};

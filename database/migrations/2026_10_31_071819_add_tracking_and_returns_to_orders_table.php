<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('tracking_number')->nullable()->after('payment_status');
            $table->string('courier_name')->nullable()->after('tracking_number');
            $table->string('tracking_status')->nullable()->default('order_placed')->after('courier_name');
            $table->string('estimated_delivery')->nullable()->after('tracking_status');
            $table->text('tracking_notes')->nullable()->after('estimated_delivery');
            $table->string('return_status')->nullable()->default('none')->after('tracking_notes');
            $table->text('return_reason')->nullable()->after('return_status');
            $table->text('return_notes')->nullable()->after('return_reason');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'tracking_number',
                'courier_name',
                'tracking_status',
                'estimated_delivery',
                'tracking_notes',
                'return_status',
                'return_reason',
                'return_notes',
            ]);
        });
    }
};

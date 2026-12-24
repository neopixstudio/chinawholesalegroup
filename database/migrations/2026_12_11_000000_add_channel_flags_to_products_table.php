<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Channels the product shows on. Existing products appear on both sites.
            $table->boolean('is_retail')->default(true);
            $table->boolean('is_wholesale')->default(true);
            // Smallest quantity a wholesale customer may order.
            $table->unsignedInteger('wholesale_min_qty')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['is_retail', 'is_wholesale', 'wholesale_min_qty']);
        });
    }
};

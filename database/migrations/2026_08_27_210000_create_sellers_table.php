<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sellers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('store_name');
            $table->string('store_logo')->nullable();
            $table->decimal('rating_product', 3, 2)->default(4.50);
            $table->decimal('rating_level', 3, 2)->default(4.50);
            $table->decimal('rating_service', 3, 2)->default(4.00);
            $table->decimal('rating_delivery', 3, 2)->default(3.50);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('seller_id')->nullable()->after('sub_category_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['seller_id']);
            $table->dropColumn('seller_id');
        });

        Schema::dropIfExists('sellers');
    }
};

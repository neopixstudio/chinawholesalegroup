<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_seller', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['product_id', 'seller_id']);
        });

        // Migrate existing product-seller relationships
        $products = DB::table('products')->whereNotNull('seller_id')->get();
        foreach ($products as $product) {
            DB::table('product_seller')->insert([
                'product_id' => $product->id,
                'seller_id'  => $product->seller_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_seller');
    }
};

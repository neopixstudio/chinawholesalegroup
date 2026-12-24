<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('spec_table_id')->nullable()->after('hs_code_id')->constrained()->nullOnDelete();
            $table->json('spec_values')->nullable()->after('attributes'); // {spec_attribute_id: value}
        });

        Schema::create('product_product_option', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_option_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'product_option_id']);
        });

        // Chosen options travel with the line: [{option_id, name, value, price}]
        Schema::table('cart_items', function (Blueprint $table) {
            $table->json('options')->nullable()->after('variant_id');
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->json('options')->nullable()->after('product_variant_id');
        });

        // Difference hash of each image, for search by photo.
        Schema::table('product_images', function (Blueprint $table) {
            $table->string('image_hash', 16)->nullable()->after('is_primary');
            $table->string('average_color', 7)->nullable()->after('image_hash');
        });
    }

    public function down(): void
    {
        Schema::table('product_images', fn (Blueprint $table) => $table->dropColumn(['image_hash', 'average_color']));
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('options'));
        Schema::table('cart_items', fn (Blueprint $table) => $table->dropColumn('options'));
        Schema::dropIfExists('product_product_option');
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('spec_table_id');
            $table->dropColumn('spec_values');
        });
    }
};

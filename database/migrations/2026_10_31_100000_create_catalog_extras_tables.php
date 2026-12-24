<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('logo')->nullable();
            $table->string('website')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('brand_id')->nullable()->after('seller_id')->constrained()->nullOnDelete();
        });

        Schema::create('product_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('product_product_tag', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'product_tag_id']);
        });

        Schema::create('product_collections', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('product_product_collection', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_collection_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'product_collection_id']);
        });

        Schema::create('product_labels', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('color', 20)->default('#0d9488');
            $table->string('text_color', 20)->default('#ffffff');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('product_product_label', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_label_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'product_label_id']);
        });

        Schema::create('product_attributes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('display_layout')->default('dropdown'); // dropdown, swatch, text
            $table->json('values')->nullable(); // [{title, color}]
            $table->boolean('is_searchable')->default(true);
            $table->boolean('is_comparable')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_options', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('select'); // text, textarea, select, radio, checkbox
            $table->boolean('is_required')->default(false);
            $table->json('values')->nullable(); // [{label, price, price_type}]
            $table->timestamps();
        });

        Schema::create('spec_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('spec_attributes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spec_group_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type')->default('text'); // text, textarea, select, radio, checkbox
            $table->json('options')->nullable(); // [{value}]
            $table->string('default_value')->nullable();
            $table->timestamps();
        });

        Schema::create('spec_tables', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('spec_group_spec_table', function (Blueprint $table) {
            $table->foreignId('spec_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('spec_table_id')->constrained()->cascadeOnDelete();
            $table->primary(['spec_group_id', 'spec_table_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spec_group_spec_table');
        Schema::dropIfExists('spec_tables');
        Schema::dropIfExists('spec_attributes');
        Schema::dropIfExists('spec_groups');
        Schema::dropIfExists('product_options');
        Schema::dropIfExists('product_attributes');
        Schema::dropIfExists('product_product_label');
        Schema::dropIfExists('product_labels');
        Schema::dropIfExists('product_product_collection');
        Schema::dropIfExists('product_collections');
        Schema::dropIfExists('product_product_tag');
        Schema::dropIfExists('product_tags');
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['brand_id']);
            $table->dropColumn('brand_id');
        });
        Schema::dropIfExists('brands');
    }
};

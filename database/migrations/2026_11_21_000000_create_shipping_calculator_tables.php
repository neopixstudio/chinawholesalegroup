<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Shipping cost calculator: carriers, the shipping categories and content
 * types customers pick, route rates with weight slabs, and a log of quotes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_carriers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->unique();
            $table->string('logo')->nullable();
            $table->text('description')->nullable();
            $table->string('tracking_url')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shipping_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shipping_content_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            $table->boolean('is_default')->default(false);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('shipping_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipping_carrier_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('order_type', 20)->default('any');
            $table->foreignId('source_country_id')->constrained('countries')->cascadeOnDelete();
            $table->foreignId('destination_country_id')->constrained('countries')->cascadeOnDelete();
            $table->text('postal_codes')->nullable();
            $table->string('origin_hub')->nullable();
            $table->string('destination_hub')->nullable();
            $table->string('shipping_mode', 20)->default('cargo');
            $table->string('shipping_type', 20)->default('air');
            $table->foreignId('shipping_content_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('rate_basis', 20)->default('per_kg');
            $table->decimal('base_price', 12, 2)->default(0);
            $table->json('slabs')->nullable();
            $table->decimal('min_weight', 10, 3)->default(0);
            $table->decimal('max_weight', 10, 3)->nullable();
            $table->decimal('weight_step', 10, 3)->default(0);
            $table->unsignedInteger('volumetric_divisor')->default(0);
            $table->decimal('min_charge', 12, 2)->default(0);
            $table->decimal('handling_fee', 12, 2)->default(0);
            $table->decimal('surcharge_percent', 6, 2)->default(0);
            $table->unsignedSmallInteger('transit_days_min')->nullable();
            $table->unsignedSmallInteger('transit_days_max')->nullable();
            $table->string('process_title')->nullable();
            $table->text('process_description')->nullable();
            $table->json('steps')->nullable();
            $table->integer('priority')->default(0);
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Named explicitly: the generated name exceeds MySQL's 64-character limit.
            $table->index(['source_country_id', 'destination_country_id', 'is_active'], 'shipping_rates_route_index');
        });

        Schema::create('shipping_category_shipping_rate', function (Blueprint $table) {
            $table->foreignId('shipping_rate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shipping_category_id')->constrained()->cascadeOnDelete();
            $table->primary(['shipping_rate_id', 'shipping_category_id']);
        });

        Schema::create('shipping_quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('order_type', 20);
            $table->foreignId('source_country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->foreignId('destination_country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->string('postal_code', 20)->nullable();
            $table->foreignId('shipping_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('shipping_content_type_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('weight', 12, 3);
            $table->decimal('length', 10, 2)->nullable();
            $table->decimal('width', 10, 2)->nullable();
            $table->decimal('height', 10, 2)->nullable();
            $table->unsignedSmallInteger('results_count')->default(0);
            $table->decimal('lowest_total', 12, 2)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('shipping_content_types')->insert([
            ['name' => 'Regular', 'description' => 'Non Battery & Liquid', 'is_default' => true, 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Battery', 'description' => 'Contains built-in or loose batteries', 'is_default' => false, 'sort_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Liquid', 'description' => 'Liquids, gels, cosmetics', 'is_default' => false, 'sort_order' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Powder', 'description' => 'Powders and granules', 'is_default' => false, 'sort_order' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Magnet', 'description' => 'Contains magnets', 'is_default' => false, 'sort_order' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_quotes');
        Schema::dropIfExists('shipping_category_shipping_rate');
        Schema::dropIfExists('shipping_rates');
        Schema::dropIfExists('shipping_content_types');
        Schema::dropIfExists('shipping_categories');
        Schema::dropIfExists('shipping_carriers');
    }
};

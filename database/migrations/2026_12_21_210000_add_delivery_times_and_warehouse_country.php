<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouses', function (Blueprint $table) {
            // Stock in a warehouse in the store's own country is delivered locally, without air or sea freight.
            $table->foreignId('country_id')->nullable()->after('code')->constrained('countries')->nullOnDelete();
        });

        Schema::table('products', function (Blueprint $table) {
            // Override the shop-wide delivery times shown on the product page. Empty uses the shop-wide time.
            $table->string('local_delivery_time', 100)->nullable()->after('wholesale_url');
            $table->string('air_delivery_time', 100)->nullable()->after('local_delivery_time');
            $table->string('sea_delivery_time', 100)->nullable()->after('air_delivery_time');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['local_delivery_time', 'air_delivery_time', 'sea_delivery_time']);
        });

        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('country_id');
        });
    }
};

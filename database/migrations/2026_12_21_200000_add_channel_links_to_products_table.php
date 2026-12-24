<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Where the "Buy retail" button on the wholesale site goes. Only used when is_retail.
            $table->string('retail_url', 2048)->nullable()->after('is_wholesale');
            // Where the "Buy in wholesale" button on the retail site goes. Only used when is_wholesale.
            $table->string('wholesale_url', 2048)->nullable()->after('retail_url');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['retail_url', 'wholesale_url']);
        });
    }
};

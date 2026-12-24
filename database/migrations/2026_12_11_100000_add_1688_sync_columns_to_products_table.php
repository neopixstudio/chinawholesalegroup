<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Where the product came from, e.g. "1688", and its ID on that platform.
            $table->string('source', 32)->nullable();
            $table->string('external_id', 64)->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->index(['source', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['source', 'external_id']);
            $table->dropColumn(['source', 'external_id', 'synced_at']);
        });
    }
};

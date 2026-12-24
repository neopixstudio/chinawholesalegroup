<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // The tax as charged, so invoices stay right when the rate changes. Unknown for older orders.
            $table->string('tax_name')->nullable();
            $table->decimal('tax_percent', 6, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['tax_name', 'tax_percent']));
    }
};

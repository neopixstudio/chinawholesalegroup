<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Order::SHIPPING decides which shipping methods exist. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->string('shipping_method', 20)->default('air')->change());
    }

    public function down(): void
    {
        DB::table('orders')->where('shipping_method', 'local')->update(['shipping_method' => 'air']);

        Schema::table('orders', fn (Blueprint $table) => $table->enum('shipping_method', ['air', 'sea'])->default('air')->change());
    }
};

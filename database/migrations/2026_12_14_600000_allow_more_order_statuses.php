<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Order::STATUSES decides which statuses exist, so a new one needs no migration. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->string('status', 30)->default('pending')->change());
    }

    public function down(): void
    {
        foreach (['confirmed' => 'processing', 'packed' => 'processing', 'handed_to_courier' => 'shipped', 'rto' => 'cancelled'] as $new => $old) {
            DB::table('orders')->where('status', $new)->update(['status' => $old]);
        }

        Schema::table('orders', fn (Blueprint $table) => $table->enum('status', ['pending', 'processing', 'shipped', 'delivered', 'cancelled'])->default('pending')->change());
    }
};

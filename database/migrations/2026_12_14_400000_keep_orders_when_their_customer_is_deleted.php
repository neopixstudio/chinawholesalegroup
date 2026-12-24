<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Deleting a customer used to delete their orders inside the database, unseen by
 * the app, leaving the sales in the books and the stock gone. Orders carry the
 * customer's name and contact details themselves, so they can outlive the account.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropForeign(['user_id']));
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // The column stays nullable: orders whose customer is gone have nobody to point at.
        Schema::table('orders', fn (Blueprint $table) => $table->dropForeign(['user_id']));
        Schema::table('orders', fn (Blueprint $table) => $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete());
    }
};

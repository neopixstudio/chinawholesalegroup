<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->string('store_status')->default('published')->after('description'); // published, blocked
            $table->timestamp('verified_at')->nullable()->after('store_status');
        });

        // Sellers that existed before verification was introduced are trusted.
        DB::table('sellers')->update(['verified_at' => now()]);

        Schema::create('seller_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->decimal('fee', 12, 2)->default(0);
            $table->string('payment_channel')->nullable();
            $table->text('bank_info')->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('status')->default('pending'); // pending, processing, completed, rejected
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('store_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->text('message');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_messages');
        Schema::dropIfExists('seller_withdrawals');
        Schema::table('sellers', function (Blueprint $table) {
            $table->dropColumn(['store_status', 'verified_at']);
        });
    }
};

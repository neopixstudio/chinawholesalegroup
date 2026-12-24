<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Seller self-service, affiliates, and the earnings both are paid from. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->decimal('commission_rate', 5, 2)->nullable()->after('description');
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('payout_method', 50)->nullable();
            $table->text('payout_details')->nullable();
            $table->boolean('is_active')->default(true);
        });

        Schema::table('products', function (Blueprint $table) {
            // Null for products the store made itself; sellers' products go through review.
            $table->string('review_status', 20)->nullable()->index();
            $table->string('review_note', 1000)->nullable();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('seller_id')->nullable()->constrained()->nullOnDelete();
            $table->string('fulfilment_status', 20)->default('new');
            $table->string('fulfilment_tracking', 120)->nullable();
            $table->string('fulfilment_note', 500)->nullable();
            $table->timestamp('dispatched_at')->nullable();
        });

        Schema::create('affiliates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('phone', 30)->nullable();
            $table->string('code', 20)->unique();
            $table->string('website')->nullable();
            $table->string('promo_method', 500)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->string('payout_method', 50)->nullable();
            $table->text('payout_details')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('affiliate_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('affiliate_clicks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->cascadeOnDelete();
            $table->string('landing_url', 500)->nullable();
            $table->string('referer', 500)->nullable();
            $table->string('ip_hash', 64);
            $table->timestamp('created_at')->nullable();
            $table->index(['affiliate_id', 'created_at']);
        });

        Schema::create('seller_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('gross', 12, 2);
            $table->decimal('rate', 5, 2);
            $table->decimal('commission', 12, 2);
            $table->decimal('net', 12, 2);
            $table->string('status', 20)->default('pending');
            $table->timestamp('available_at')->nullable();
            $table->timestamps();
            $table->index(['seller_id', 'status']);
        });

        Schema::create('affiliate_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('base', 12, 2);
            $table->decimal('rate', 5, 2);
            $table->decimal('amount', 12, 2);
            $table->string('status', 20)->default('pending');
            $table->timestamp('available_at')->nullable();
            $table->timestamps();
            $table->index(['affiliate_id', 'status']);
        });

        Schema::create('affiliate_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('affiliate_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->decimal('fee', 12, 2)->default(0);
            $table->string('payment_channel')->nullable();
            $table->text('bank_info')->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        if (DB::table('accounts')->where('code', '5300')->doesntExist()) {
            DB::table('accounts')->insert([
                'code' => '5300', 'name' => 'Affiliate Commissions', 'type' => 'expense',
                'description' => 'Commissions paid to affiliates for referred orders',
                'is_system' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('accounts')->where('code', '5300')->delete();
        Schema::dropIfExists('affiliate_payouts');
        Schema::dropIfExists('affiliate_commissions');
        Schema::dropIfExists('seller_earnings');
        Schema::dropIfExists('affiliate_clicks');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('affiliate_id');
        });
        Schema::dropIfExists('affiliates');
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('seller_id');
            $table->dropColumn(['fulfilment_status', 'fulfilment_tracking', 'fulfilment_note', 'dispatched_at']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['review_status']);
            $table->dropColumn(['review_status', 'review_note']);
        });
        Schema::table('sellers', function (Blueprint $table) {
            $table->dropColumn(['commission_rate', 'phone', 'payout_method', 'payout_details', 'is_active']);
        });
    }
};

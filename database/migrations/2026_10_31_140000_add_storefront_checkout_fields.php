<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('emergency_phone', 30)->nullable()->after('phone');
            $table->string('district')->nullable()->after('emergency_phone');
            $table->string('city')->nullable()->after('district');
            $table->text('address')->nullable()->after('city');
            $table->string('avatar')->nullable()->after('address');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('subtotal', 12, 2)->default(0)->after('payment_method');
            $table->decimal('offer_discount', 12, 2)->default(0)->after('subtotal');
            $table->string('coupon_code')->nullable()->after('offer_discount');
            $table->decimal('coupon_discount', 12, 2)->default(0)->after('coupon_code');
            $table->decimal('tax_total', 12, 2)->default(0)->after('coupon_discount');
            $table->boolean('tax_included')->default(true)->after('tax_total');
            $table->decimal('delivery_fee', 12, 2)->default(0)->after('tax_included');
            $table->boolean('free_shipping')->default(false)->after('delivery_fee');
            $table->decimal('amount_paid', 12, 2)->nullable()->after('pay_on_delivery_amount');
            $table->string('emergency_phone', 30)->nullable()->after('customer_phone');
            $table->string('district')->nullable()->after('shipping_address');
            $table->string('city')->nullable()->after('district');
            $table->text('notes')->nullable()->after('city');
        });

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->string('type')->default('contact')->after('order_id'); // contact, support, complaint
            $table->string('status')->default('open')->after('is_read'); // open, resolved
            $table->text('reply')->nullable()->after('status');
            $table->timestamp('replied_at')->nullable()->after('reply');
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('sender'); // customer, admin
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->decimal('weight', 8, 3)->nullable()->after('cost_price'); // kg
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('weight'));
        Schema::dropIfExists('chat_messages');
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['order_id']);
            $table->dropColumn(['user_id', 'order_id', 'type', 'status', 'reply', 'replied_at']);
        });
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn([
            'subtotal', 'offer_discount', 'coupon_code', 'coupon_discount', 'tax_total', 'tax_included', 'delivery_fee',
            'free_shipping', 'amount_paid', 'emergency_phone', 'district', 'city', 'notes',
        ]));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['phone', 'emergency_phone', 'district', 'city', 'address', 'avatar']));
    }
};

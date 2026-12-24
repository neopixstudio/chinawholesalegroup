<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phone (SMS code) and Google sign-in: accounts may now exist without an
 * email address or a password.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
            // Verified mobile used to sign in, normalised to 8801XXXXXXXXX. Separate from the
            // free-text "phone" contact field, which is not unique.
            $table->string('login_phone', 20)->nullable()->unique()->after('email');
            $table->timestamp('phone_verified_at')->nullable()->after('login_phone');
            $table->string('google_id')->nullable()->unique()->after('phone_verified_at');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('customer_email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['login_phone']);
            $table->dropUnique(['google_id']);
            $table->dropColumn(['login_phone', 'phone_verified_at', 'google_id']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Orders staff enter for customers who order by Facebook, WhatsApp or phone. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('source', 20)->default('website');
            $table->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->decimal('manual_discount', 12, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['source', 'manual_discount']);
        });
    }
};

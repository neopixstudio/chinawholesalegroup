<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Path on the private disk: receipts are only served to staff with access to accounting.
        Schema::table('expenses', fn (Blueprint $table) => $table->string('receipt')->nullable()->after('reference'));
    }

    public function down(): void
    {
        Schema::table('expenses', fn (Blueprint $table) => $table->dropColumn('receipt'));
    }
};

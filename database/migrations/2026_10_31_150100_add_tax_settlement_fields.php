<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tax_payments', function (Blueprint $table) {
            // Input VAT credit set off against output VAT in the same return.
            $table->decimal('credit_used', 14, 2)->default(0)->after('amount');
        });

        if (DB::table('accounts')->where('code', '6970')->doesntExist()) {
            DB::table('accounts')->insert([
                'code' => '6970', 'name' => 'Income Tax Expense', 'type' => 'expense', 'description' => 'Corporate income tax',
                'is_system' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('tax_payments', fn (Blueprint $table) => $table->dropColumn('credit_used'));
        DB::table('accounts')->where('code', '6970')->delete();
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Orders created before currencies existed were in BDT. */
    public function up(): void
    {
        DB::table('purchase_orders')->where('total_base', 0)->update(['total_base' => DB::raw('total * exchange_rate')]);
    }

    public function down(): void {}
};

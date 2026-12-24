<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Blank IDs (such as cash on delivery) become null, which a unique index allows any number of times.
        DB::table('payments')->whereNotNull('transaction_id')->update(['transaction_id' => DB::raw("NULLIF(TRIM(transaction_id), '')")]);

        // Which of two duplicates is real is for a person to decide, so stop and name them.
        $duplicates = DB::table('payments')->whereNotNull('transaction_id')
            ->selectRaw('payment_channel, LOWER(transaction_id) as trx, COUNT(*) as uses')
            ->groupByRaw('payment_channel, LOWER(transaction_id)')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException('Some transaction IDs are recorded more than once. Correct or delete the extra entries under Payments → Transactions, then migrate again: '
                . $duplicates->map(fn ($row) => "{$row->payment_channel} {$row->trx} ({$row->uses}x)")->implode(', '));
        }

        Schema::table('payments', fn (Blueprint $table) => $table->unique(['payment_channel', 'transaction_id']));
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropUnique(['payment_channel', 'transaction_id']));
    }
};

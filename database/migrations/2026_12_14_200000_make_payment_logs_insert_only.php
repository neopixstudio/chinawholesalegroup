<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Payment logs are an audit trail, so the database itself refuses to change or
 * delete them. On SQLite, altering this table later rebuilds it and loses the
 * triggers: such a migration has to create them again.
 *
 * MySQL with binary logging refuses triggers from ordinary users (error 1419).
 * An administrator has to run this once before migrating, and can set it back to 0 after:
 * SET GLOBAL log_bin_trust_function_creators = 1;
 * MySQL keeps the steps done before a failure, so every step here can run twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        // The foreign key blanked payment_id when a transaction was deleted. Logs now keep the ID.
        if (collect(Schema::getForeignKeys('payment_logs'))->contains(fn ($key) => $key['columns'] === ['payment_id'])) {
            Schema::table('payment_logs', function (Blueprint $table) {
                $table->dropForeign(['payment_id']);
            });
        }

        foreach (['update', 'delete'] as $event) {
            $name = "payment_logs_no_{$event}";
            $message = 'Payment logs cannot be changed or deleted.';

            DB::unprepared("DROP TRIGGER IF EXISTS {$name}");
            DB::unprepared(match ($driver = DB::connection()->getDriverName()) {
                'sqlite' => "CREATE TRIGGER {$name} BEFORE {$event} ON payment_logs BEGIN SELECT RAISE(ABORT, '{$message}'); END",
                'mysql', 'mariadb' => "CREATE TRIGGER {$name} BEFORE {$event} ON payment_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$message}'",
                default => throw new RuntimeException("Add insert-only triggers for {$driver} before running this migration."),
            });
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS payment_logs_no_update');
        DB::unprepared('DROP TRIGGER IF EXISTS payment_logs_no_delete');

        DB::table('payment_logs')->whereNotIn('payment_id', DB::table('payments')->select('id'))->update(['payment_id' => null]);
        Schema::table('payment_logs', function (Blueprint $table) {
            $table->foreign('payment_id')->references('id')->on('payments')->nullOnDelete();
        });
    }
};

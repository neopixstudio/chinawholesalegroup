<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Which shop's chat assistant was asked: this one, or the retail shop app, which writes to the same table. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chatbot_messages', function (Blueprint $table) {
            $table->string('shop', 20)->default('wholesale')->index()->after('conversation_id');
        });
    }

    public function down(): void
    {
        Schema::table('chatbot_messages', function (Blueprint $table) {
            $table->dropIndex(['shop']);
            $table->dropColumn('shop');
        });
    }
};

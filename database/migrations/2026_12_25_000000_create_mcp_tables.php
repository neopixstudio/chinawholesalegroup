<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The Claude connector (MCP): its on/off switch, each admin's own link, and a log of what Claude changed. */
return new class extends Migration
{
    public function up(): void
    {
        // Single row (id 1). Off until an admin switches it on.
        Schema::create('mcp_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->timestamps();
        });

        Schema::create('mcp_admin_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('secret_key'); // encrypted with APP_KEY, to show the link again
            $table->string('key_hash', 64)->unique(); // sha256, to find the admin of a link
            $table->timestamp('key_generated_at')->nullable();
            $table->timestamps();
        });

        // No foreign key: the log outlives the admin's account.
        Schema::create('mcp_change_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tool');
            $table->string('model');
            $table->string('record_id')->nullable();
            $table->string('action');
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['model', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_change_logs');
        Schema::dropIfExists('mcp_admin_keys');
        Schema::dropIfExists('mcp_settings');
    }
};

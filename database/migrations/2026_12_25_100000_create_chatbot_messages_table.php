<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The storefront chat assistant's conversations, one row per question and its answer (App\Models\ChatbotMessage). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_messages', function (Blueprint $table) {
            $table->id();
            $table->uuid('conversation_id')->index();      // same for all messages of one chat
            $table->text('question')->nullable();          // null: an image without text
            $table->boolean('has_image')->default(false);  // the image itself is not stored
            $table->mediumText('answer')->nullable();
            $table->string('status', 20)->index();
            $table->string('language', 20)->nullable();    // guessed from the question
            $table->string('page', 500)->nullable();       // path of the page the chat was opened on
            $table->string('provider', 50)->nullable();
            $table->string('model', 100)->nullable();
            $table->json('tools')->nullable();             // what the assistant looked up: [{name, arguments}]
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->text('error')->nullable();             // why models failed, also when a later one answered
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_messages');
    }
};

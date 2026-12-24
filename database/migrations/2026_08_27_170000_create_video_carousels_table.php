<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_carousels', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('youtube_url');   // YouTube embed URL or watch URL
            $table->string('thumbnail')->nullable(); // custom thumbnail; falls back to YouTube auto
            $table->unsignedSmallInteger('order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_carousels');
    }
};

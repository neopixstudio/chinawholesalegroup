<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_image_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->text('primary_url')->nullable();
            $table->text('gallery_url')->nullable();
            $table->string('status', 20)->default('pending'); // pending, processing, done, partial, failed
            $table->unsignedInteger('images_added')->default(0);
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_image_imports');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Empty means the text is made from the product name when the photo is shown. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_images', fn (Blueprint $table) => $table->string('alt_text')->nullable());
    }

    public function down(): void
    {
        Schema::table('product_images', fn (Blueprint $table) => $table->dropColumn('alt_text'));
    }
};

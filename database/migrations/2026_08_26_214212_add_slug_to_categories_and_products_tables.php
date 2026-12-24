<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Add slug to categories
        Schema::table('categories', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('name');
        });

        // Backfill existing category slugs
        DB::table('categories')->get()->each(function ($row) {
            DB::table('categories')->where('id', $row->id)->update([
                'slug' => Str::slug($row->name) . '-' . $row->id
            ]);
        });

        // Add slug to sub_categories
        Schema::table('sub_categories', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('name');
        });

        // Backfill existing sub-category slugs
        DB::table('sub_categories')->get()->each(function ($row) {
            DB::table('sub_categories')->where('id', $row->id)->update([
                'slug' => Str::slug($row->name) . '-' . $row->id
            ]);
        });

        // Add slug to products
        Schema::table('products', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('title');
        });

        // Backfill existing product slugs
        DB::table('products')->get()->each(function ($row) {
            DB::table('products')->where('id', $row->id)->update([
                'slug' => Str::slug($row->title) . '-' . $row->id
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('slug');
        });
        Schema::table('sub_categories', function (Blueprint $table) {
            $table->dropColumn('slug');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('slug');
        });
    }
};

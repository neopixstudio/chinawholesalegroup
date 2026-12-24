<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sub_categories', function (Blueprint $table) {
            $table->unsignedInteger('order')->default(0)->after('name');
        });

        // Initialize order for existing records grouped by category
        $categoryIds = \Illuminate\Support\Facades\DB::table('sub_categories')
            ->distinct()
            ->pluck('category_id');

        foreach ($categoryIds as $catId) {
            $subCategories = \Illuminate\Support\Facades\DB::table('sub_categories')
                ->where('category_id', $catId)
                ->orderBy('id')
                ->get();

            foreach ($subCategories as $index => $sub) {
                \Illuminate\Support\Facades\DB::table('sub_categories')
                    ->where('id', $sub->id)
                    ->update(['order' => $index + 1]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sub_categories', function (Blueprint $table) {
            $table->dropColumn('order');
        });
    }
};

<?php

use App\Models\Seller;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Public URLs address stores by slug and notifications by a random key, never by database id. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('store_name');
        });
        Schema::table('notifications', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->unique()->after('id');
        });

        DB::table('sellers')->orderBy('id')->get(['id', 'name', 'store_name'])->each(function ($seller) {
            DB::table('sellers')->where('id', $seller->id)->update(['slug' => Seller::generateUniqueSlug($seller->store_name ?: $seller->name, $seller->id)]);
        });
        DB::table('notifications')->whereNull('uuid')->orderBy('id')->pluck('id')->each(function ($id) {
            DB::table('notifications')->where('id', $id)->update(['uuid' => (string) Str::uuid()]);
        });
    }

    public function down(): void
    {
        Schema::table('notifications', fn (Blueprint $table) => $table->dropColumn('uuid'));
        Schema::table('sellers', fn (Blueprint $table) => $table->dropColumn('slug'));
    }
};

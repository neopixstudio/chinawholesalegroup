<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Seed default settings
        $defaults = [
            'site_name'          => 'ChinaShoppingBD',
            'site_tagline'       => 'Your gateway to China\'s marketplace',
            'contact_address'    => 'Dhaka Trade Center, 12th Floor, Karwan Bazar, Dhaka 1215',
            'contact_phone'      => '+880 1234 567 890',
            'contact_email'      => 'support@chinashoppingbd.com',
            'facebook_url'       => 'https://facebook.com/chinashoppingbd',
            'youtube_url'        => '',
            'instagram_url'      => '',
            'tiktok_url'         => '',
            'whatsapp_number'    => '',
        ];

        foreach ($defaults as $key => $value) {
            DB::table('settings')->insert([
                'key'        => $key,
                'value'      => $value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Company documents (director NIDs, tax certificates, bank papers) used to be
 * stored on the public disk, reachable by anyone with the link. Move them to
 * the private disk; the admin download route serves them from there.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->move('public', 'local');
    }

    public function down(): void
    {
        $this->move('local', 'public');
    }

    private function move(string $from, string $to): void
    {
        // Filtered in PHP: LIKE escapes differ between SQLite and MySQL.
        $paths = DB::table('settings')->where('key', 'like', 'company%file')->where('value', '!=', '')->pluck('value', 'key')
            ->filter(fn ($path, $key) => str_starts_with($key, 'company_') && str_ends_with($key, '_file'));

        foreach ($paths as $path) {
            if (! Storage::disk($from)->exists($path) || Storage::disk($to)->exists($path)) {
                continue;
            }
            Storage::disk($to)->writeStream($path, Storage::disk($from)->readStream($path));
            Storage::disk($from)->delete($path);
        }
    }
};

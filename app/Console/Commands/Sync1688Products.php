<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Services\Alibaba\ProductSyncService;
use Illuminate\Console\Command;
use Throwable;

class Sync1688Products extends Command
{
    protected $signature = '1688:sync
        {ids* : 1688 product IDs}
        {--category= : Local category id for the imported products}';

    protected $description = 'Import or refresh products from 1688.com';

    public function handle(ProductSyncService $sync): int
    {
        $categoryId = $this->option('category') ?: Category::query()->value('id');

        if (! $categoryId) {
            $this->error('Create a category first, then pass --category=<id>.');

            return self::FAILURE;
        }

        $failed = 0;

        foreach ($this->argument('ids') as $id) {
            try {
                $result = $sync->sync($id, (int) $categoryId);
                $this->info(($result['created'] ? 'Created' : 'Updated').": {$result['product']->title} (#{$result['product']->id})");
            } catch (Throwable $e) {
                $failed++;
                $this->error("{$id}: {$e->getMessage()}");
            }
        }

        return $failed === count($this->argument('ids')) ? self::FAILURE : self::SUCCESS;
    }
}

<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('inventory:reconcile', function () {
    $fixed = \App\Inventory\Reconcile::openingBalances();
    $this->info($fixed ? "Booked opening stock for {$fixed} items." : 'Warehouse stock already matches product stock.');
})->purpose('Give stock that bypassed the warehouses an opening balance in the default warehouse');

Artisan::command('products:fingerprint-images', function () {
    $count = 0;
    \App\Models\ProductImage::whereNull('image_hash')->each(function ($image) use (&$count) {
        if ($image->fillFingerprint()) {
            $image->save();
            $count++;
        }
    });
    $this->info("Indexed {$count} product images for search by photo.");
})->purpose('Fingerprint product images that search by photo has not indexed yet');

Artisan::command('products:compress-images {--dry-run : Only report what would be saved}', function () {
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    $target = \App\Support\ImageOptimizer::targetBytes();
    $this->info('Compressing product photos to ' . ($target / 1024) . ' KB or less' . ($this->option('dry-run') ? ' (dry run)' : '') . '…');

    $before = $after = $changed = $skipped = 0;
    \App\Models\ProductImage::where('image_path', 'not like', 'http%')->chunkById(50, function ($images) use ($disk, $target, &$before, &$after, &$changed, &$skipped) {
        foreach ($images as $image) {
            if (! $disk->exists($image->image_path)) {
                $skipped++;
                continue;
            }
            $bytes = $disk->get($image->image_path);
            $before += strlen($bytes);

            $isWebp = str_ends_with(strtolower($image->image_path), '.webp');
            $out = strlen($bytes) > $target || ! $isWebp ? \App\Support\ImageOptimizer::toWebp($bytes) : null;
            if ($out === null || strlen($out) >= strlen($bytes)) {
                $after += strlen($bytes);
                continue;
            }

            $after += strlen($out);
            $changed++;
            if ($this->option('dry-run')) {
                continue;
            }

            // New file name so browsers and CDNs don't keep serving the old copy.
            $old = $image->image_path;
            $new = preg_replace('/(__[A-Za-z0-9]{8})?\.[A-Za-z0-9]+$/', '', $old) . '__' . \Illuminate\Support\Str::random(8) . '.webp';
            $disk->put($new, $out);
            $image->image_path = $new;
            $image->fillFingerprint();
            $image->saveQuietly();
            $disk->delete($old);
        }
    });

    $kb = fn ($b) => number_format($b / 1024) . ' KB';
    $this->info("{$changed} photo(s) " . ($this->option('dry-run') ? 'would be ' : '') . "compressed: {$kb($before)} → {$kb($after)}" . ($before ? ' (' . round(100 - $after / $before * 100) . '% smaller)' : '') . '.');
    if ($skipped) {
        $this->warn("{$skipped} photo(s) skipped: file missing.");
    }
})->purpose('Recompress existing product photos to the size set in Admin → Settings → Images & photo search');

Artisan::command('products:embed-images {--fresh : Re-index every image, e.g. after changing the model}', function () {
    if (! \App\Support\ImageEmbedding::enabled()) {
        $this->error('Switch on AI search and add the Voyage API key in Admin → Settings → Images & photo search first.');

        return 1;
    }

    $query = \App\Models\ProductImage::with('product.category')->where('image_path', 'not like', 'http%');
    if (! $this->option('fresh')) {
        $query->where(fn ($q) => $q->whereNull('embedding')->orWhere('embedding_model', '!=', \App\Support\ImageEmbedding::model()));
    }

    $total = (clone $query)->count();
    $this->info("Indexing {$total} product image(s) for AI similar-product search…");
    $done = 0;
    $bar = $this->output->createProgressBar($total);
    $query->chunkById(20, function ($images) use (&$done, $bar) {
        try {
            $done += \App\Models\ProductImage::embed($images);
        } catch (\Throwable $e) {
            $this->newLine();
            $this->warn('Batch skipped: ' . $e->getMessage());
        }
        $bar->advance($images->count());
    });
    $bar->finish();
    $this->newLine();
    $this->info("Indexed {$done} image(s).");
})->purpose('Index product photos for AI "find similar products" in search by photo (set up in Admin → Settings → Images & photo search)');

// Process queued jobs (e.g. Google Drive image downloads from the product importer)
// on servers without a dedicated queue worker. Needs the standard Laravel cron:
// * * * * * cd /path/to/site && php artisan schedule:run >> /dev/null 2>&1
\Illuminate\Support\Facades\Schedule::command('queue:work --stop-when-empty --max-time=55 --tries=2')
    ->everyMinute()
    ->withoutOverlapping(10)
    ->runInBackground();

Artisan::command('products:optimize-images {--dry-run : Only report what would change}', function () {
    if (! \App\Support\ImageOptimizer::supported()) {
        $this->error('This server\'s PHP (GD) cannot write WebP images. Enable GD with WebP support first.');

        return 1;
    }

    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    $dry = (bool) $this->option('dry-run');
    $converted = 0;
    $skipped = 0;
    $before = 0;
    $after = 0;

    \App\Models\ProductImage::query()
        ->where('image_path', 'not like', 'http%')
        ->where('image_path', 'not like', '%.webp')
        ->orderBy('id')
        ->chunkById(100, function ($images) use ($disk, $dry, &$converted, &$skipped, &$before, &$after) {
            foreach ($images as $image) {
                if (! $disk->exists($image->image_path)) {
                    $skipped++;
                    continue;
                }

                $bytes = $disk->get($image->image_path);
                $webp = \App\Support\ImageOptimizer::toWebp($bytes);
                if ($webp === null || strlen($webp) >= strlen($bytes)) {
                    $skipped++;
                    continue;
                }

                $before += strlen($bytes);
                $after += strlen($webp);
                $converted++;

                if ($dry) {
                    continue;
                }

                $newPath = preg_replace('/\.[A-Za-z0-9]+$/', '', $image->image_path) . '.webp';
                if ($disk->exists($newPath)) {
                    $newPath = preg_replace('/\.webp$/', '-' . \Illuminate\Support\Str::random(6) . '.webp', $newPath);
                }

                $disk->put($newPath, $webp);
                $old = $image->image_path;
                $image->forceFill(['image_path' => $newPath])->saveQuietly();
                $disk->delete($old);
            }
        });

    $mb = fn ($b) => number_format($b / 1048576, 1) . ' MB';
    $this->info(($dry ? '[dry run] Would convert' : 'Converted') . " {$converted} images: {$mb($before)} → {$mb($after)}" . ($before ? ' (' . round(100 - $after / $before * 100) . '% smaller)' : '') . ". Skipped {$skipped}.");
})->purpose('Resize product images and convert them to WebP for faster pages');

// Replace product "sold" numbers with the real count from non-cancelled orders.
Artisan::command('products:recount-sold', function () {
    $ids = \App\Models\Product::pluck('id')->all();
    \App\Models\Product::query()->update(['sold' => 0]);
    \App\Models\Product::refreshSoldFor($ids);
    $this->info('Recounted sold units for ' . count($ids) . ' products from real orders.');
})->purpose('Recount product sold numbers from real orders');

Artisan::command('products:purge-trash', function () {
    $this->info('Permanently deleted ' . \App\Models\Product::purgeTrash() . ' product(s) from Trash.');
})->purpose('Permanently delete products that have been in Trash for ' . \App\Models\Product::TRASH_DAYS . ' days and were never ordered');

\Illuminate\Support\Facades\Schedule::command('products:purge-trash')->daily();

Artisan::command('accounting:reverse-orphans {--apply : Post the reversals instead of only listing them}', function () {
    $orphans = \App\Models\JournalEntry::withoutOrder()->orderBy('id')->get()->groupBy('reference_id');
    $found = 0;

    foreach ($orphans as $orderId => $entries) {
        // Only the ID of the order is left, which is all the books and stock ledger refer to.
        $order = (new \App\Models\Order)->forceFill(['id' => $orderId]);
        $sale = $entries->firstWhere('source', 'sale')?->description ?? "order #{$orderId}";

        \Illuminate\Support\Facades\DB::beginTransaction();
        $amount = \App\Accounting\Ledger::reverse($order, "Reversed, order no longer exists: {$sale}");
        $units = $amount > 0 ? \App\Inventory\Fulfilment::restockMissingOrder($order) : 0;
        $this->option('apply') ? \Illuminate\Support\Facades\DB::commit() : \Illuminate\Support\Facades\DB::rollBack();

        if ($amount > 0) {
            $found++;
            $this->line("{$entries->pluck('number')->implode(', ')}: {$sale}, " . number_format($amount, 2) . " to reverse, {$units} unit(s) to return to stock");
        }
    }

    $this->info(match (true) {
        $found === 0 => 'Every order entry in the books has its order, or is already reversed.',
        $this->option('apply') => "Reversed the entries of {$found} missing order(s).",
        default => "{$found} missing order(s) found. Nothing was changed; run again with --apply to reverse them.",
    });
})->purpose('Reverse journal entries whose order no longer exists');

Artisan::command('accounting:post-missing-costs {--apply : Post the entries instead of only counting them}', function () {
    \Illuminate\Support\Facades\DB::beginTransaction();
    $posted = 0;
    \App\Models\Product::withTrashed()->eachById(function ($product) use (&$posted) {
        $posted += \App\Inventory\Costing::catchUpProduct($product);
    });
    $missing = \App\Inventory\Costing::uncostedSales()->with('product:id,title')->get();
    $this->option('apply') ? \Illuminate\Support\Facades\DB::commit() : \Illuminate\Support\Facades\DB::rollBack();

    $this->info($this->option('apply')
        ? "Posted the cost of {$posted} order line(s)."
        : "{$posted} order line(s) can be costed now. Nothing was changed; run again with --apply to post them.");
    if ($missing->isNotEmpty()) {
        $this->warn("{$missing->count()} order line(s) still have no cost. Enter a cost price for: " . $missing->map(fn ($line) => $line->product?->title)->filter()->unique()->implode(', '));
    }
})->purpose('Post the cost of sale for orders placed before their products had a cost price');

Artisan::command('accounting:misplaced-losses {--apply : Move the listed losses to Inventory Write-offs instead of only listing them}', function () {
    $losses = \App\Inventory\Costing::misplacedLosses();
    if ($losses->isEmpty()) {
        $this->info('Every damaged, lost or expired item with a cost price is in Inventory Write-offs.');

        return;
    }

    $this->table(['Date', 'Adjustment', 'Reason', 'Items', 'Loss (BDT)'], $losses->map(fn ($loss) => [
        $loss['adjustment']->date->toDateString(),
        $loss['adjustment']->number,
        $loss['adjustment']->reason,
        collect($loss['adjustment']->items)->map(fn ($line) => \App\Inventory\StockItem::label($line['item']) . ' ' . $line['quantity'])->implode(', '),
        number_format($loss['amount'], 2),
    ])->all());

    if ($this->option('apply')) {
        \Illuminate\Support\Facades\DB::transaction(fn () => $losses->each(fn ($loss) => \App\Inventory\Costing::moveToWriteOffs($loss['adjustment'], $loss['amount'])));
    }
    $total = number_format($losses->sum('amount'), 2);
    $this->info($this->option('apply')
        ? "Moved {$losses->count()} loss(es), {$total} in total, from Owner's Equity to Inventory Write-offs."
        : "{$losses->count()} loss(es), {$total} in total, are in Owner's Equity. Nothing was changed; run again with --apply to move them to Inventory Write-offs.");
})->purpose("List damaged, lost or expired stock booked against owner's equity instead of write-offs");

// Only lists: what to do about each order is for the shop to decide.
Artisan::command('orders:list-unposted', function () {
    $type = (new \App\Models\Order)->getMorphClass();
    $since = \App\Models\Warehouse::min('created_at');
    $older = \App\Models\Order::where('created_at', '<', $since)->count();
    $rows = [];
    $units = $amount = 0;

    \App\Models\Order::where('created_at', '>=', $since)->with('items')->chunkById(200, function ($orders) use ($type, &$rows, &$units, &$amount) {
        $out = \App\Models\StockMovement::where('reference_type', $type)->whereIn('reference_id', $orders->pluck('id'))
            ->groupBy('reference_id')->selectRaw('reference_id, -sum(quantity) as units')->pluck('units', 'reference_id');
        $sales = \Illuminate\Support\Facades\DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_entries.reference_type', $type)->whereIn('journal_entries.reference_id', $orders->pluck('id'))
            ->where('journal_entries.source', 'sale')
            ->where('journal_lines.account_id', \App\Models\Account::idFor(\App\Models\Account::RECEIVABLE))
            ->groupBy('journal_entries.reference_id')
            ->selectRaw('journal_entries.reference_id as order_id, sum(debit) - sum(credit) as total')->pluck('total', 'order_id');

        foreach ($orders as $order) {
            // A cancelled or returned order should have nothing left out of stock or in sales.
            $extraUnits = ($order->isVoid() ? 0 : (int) $order->items->sum('quantity')) - (int) ($out[$order->id] ?? 0);
            $missing = round(($order->isVoid() ? 0 : (float) $order->total_price) - (float) ($sales[$order->id] ?? 0), 2);
            if ($extraUnits !== 0 || abs($missing) >= 0.01) {
                $rows[] = [$order->order_number, $order->created_at->format('Y-m-d'), $order->status, number_format((float) $order->total_price, 2), number_format($order->collectedAmount(), 2), $extraUnits, number_format($missing, 2)];
                $units += $extraUnits;
                $amount += $missing;
            }
        }
    });

    if ($rows) {
        $this->table(['Order', 'Date', 'Status', 'Total', 'Paid', 'Units stock is too high by', 'Sales missing from accounts'], $rows);
    }
    $this->info($rows
        ? count($rows) . " order(s) do not match stock or the accounts: stock is too high by {$units} unit(s), and " . number_format($amount, 2) . ' of sales is missing. Nothing was changed.'
        : 'Every order matches stock and the accounts.');
    if ($older) {
        $this->line("{$older} older order(s) were left out: they were placed before stock and accounts were tracked.");
    }
})->purpose('List orders that never left stock or were never posted to the accounts, such as older retail site orders');

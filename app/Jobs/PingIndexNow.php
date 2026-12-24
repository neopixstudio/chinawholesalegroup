<?php

namespace App\Jobs;

use App\Support\IndexNow;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class PingIndexNow implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;

    /** @param string[] $urls */
    public function __construct(public array $urls)
    {
    }

    public function handle(): void
    {
        IndexNow::submit($this->urls);
    }
}

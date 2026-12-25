<?php

namespace App\Console\Commands;

use App\Mcp\McpKey;
use App\Models\Admin;
use Illuminate\Console\Command;

class McpKeyCommand extends Command
{
    protected $signature = 'mcp:key {email : E-mail of the admin the link is for} {--rotate : Replace their existing key (the old link stops working)}';

    protected $description = "Make an admin's own secret link for connecting Claude to this shop (also in Admin → Settings → Claude)";

    public function handle(McpKey $mcpKey): int
    {
        $admin = Admin::query()->where('email', $this->argument('email'))->first();
        if ($admin === null || ! McpKey::allowed($admin)) {
            $this->error('No active full admin has this e-mail address.');

            return self::FAILURE;
        }
        if ($mcpKey->row($admin) && ! $this->option('rotate')) {
            $this->error('This admin already has a link. Use --rotate to replace it (the old link stops working).');

            return self::FAILURE;
        }

        $mcpKey->regenerate($admin);

        $this->info("Claude link of {$admin->name}:");
        $this->line((string) $mcpKey->link($admin));
        $this->line('Paste it into Claude → Settings → Connectors → Add custom connector. Treat it like a password.');
        if (! $mcpKey->enabled()) {
            $this->warn('The connector is switched off. Switch it on in Admin → Settings → Claude for the link to work.');
        }

        return self::SUCCESS;
    }
}

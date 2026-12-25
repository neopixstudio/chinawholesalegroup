<?php

namespace App\Mcp;

use App\Models\McpChangeLog;

/** Records every change Claude makes through MCP. */
class ChangeLogger
{
    public function __construct(private ModelRegistry $registry) {}

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function log(string $tool, string $model, int|string|null $recordId, string $action, ?array $before, ?array $after): void
    {
        McpChangeLog::create([
            'tool' => $tool,
            'model' => $model,
            'record_id' => $recordId === null ? null : (string) $recordId,
            'action' => $action,
            'before' => $before === null ? null : $this->registry->strip($before),
            'after' => $after === null ? null : $this->registry->strip($after),
            'admin_id' => auth('admin')->id(),
            'ip' => request()->ip(),
        ]);
    }
}

<?php

namespace App\Mcp\Tools;

use App\Mcp\ModelRegistry;
use App\Models\McpChangeLog;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('recent_changes')]
#[Description('Show the most recent changes made through this connector (create / update / delete), newest first, with old and new values.')]
#[IsReadOnly]
class RecentChanges extends ShopTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'limit' => $schema->integer()->description('1–100, default 20.'),
            'model' => $schema->string()->description('Only changes to this model.'),
        ];
    }

    protected function run(Request $request, ModelRegistry $registry): array
    {
        $limit = max(1, min(100, (int) $request->get('limit', 20)));

        return McpChangeLog::query()
            ->when($request->get('model'), fn ($query, $model) => $query->where('model', $model))
            ->latest('id')
            ->limit($limit)
            ->get(['id', 'tool', 'model', 'record_id', 'action', 'before', 'after', 'admin_id', 'created_at'])
            ->toArray();
    }
}

<?php

namespace App\Mcp\Tools;

use App\Mcp\McpException;
use App\Mcp\ModelRegistry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_record')]
#[Description('Get one record by id, optionally with related records (relation names come from list_models). Lists of related records are capped at 50; <relation>_count gives the full number — use search_records for more.')]
#[IsReadOnly]
class GetRecord extends ShopTool
{
    private const RELATED_LIMIT = 50;

    public function schema(JsonSchema $schema): array
    {
        return [
            'model' => $schema->string()->description('Model name from list_models.')->required(),
            'id' => $schema->integer()->description('Record id.')->required(),
            'with' => $schema->array()->items($schema->string())->description('Relations to include, e.g. ["variants", "images", "tags"].'),
        ];
    }

    protected function run(Request $request, ModelRegistry $registry): array
    {
        $name = $this->modelArg($request);
        $with = array_map('strval', (array) $request->get('with', []));
        $allowed = $registry->relations($name);

        foreach ($with as $relation) {
            if (! in_array($relation, $allowed, true)) {
                throw new McpException("Unknown relation \"{$relation}\" on {$name}. Available: ".(implode(', ', $allowed) ?: 'none').'.');
            }
        }

        $record = $this->findRecord($registry, $name, $this->idArg($request), withTrashed: true);

        foreach ($with as $relation) {
            if ($registry->isToManyRelation($record, $relation)) {
                $record->load([$relation => fn ($query) => $query->limit(self::RELATED_LIMIT)]);
                $record->loadCount($relation);
            } else {
                $record->load($relation);
            }
        }

        $data = $registry->serialize($record);
        if (self::hasTrash($record::class)) {
            $data['in_trash'] = $record->getAttribute('deleted_at') !== null;
        }

        return $data;
    }
}

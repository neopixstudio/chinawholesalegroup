<?php

namespace App\Mcp\Tools;

use App\Mcp\AttributeChecker;
use App\Mcp\ChangeLogger;
use App\Mcp\ModelRegistry;
use App\Mcp\ShopRules;
use App\Mcp\SiteCache;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('update_record')]
#[Description('Change columns of one record on a "write" model of the live site. Only the columns you pass are changed. Returns the old and new values of what changed.')]
#[IsIdempotent]
class UpdateRecord extends ShopTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'model' => $schema->string()->description('Model name from list_models.')->required(),
            'id' => $schema->integer()->description('Record id.')->required(),
            'attributes' => $schema->object()->description('Column => new value pairs.')->required(),
        ];
    }

    protected function run(Request $request, ModelRegistry $registry): array
    {
        $name = $this->modelArg($request);
        $registry->assertCan($name, 'update');

        $record = $this->findRecord($registry, $name, $this->idArg($request));
        $attributes = app(AttributeChecker::class)->check($name, $record, $this->attributesArg($request));

        return DB::transaction(function () use ($record, $attributes, $registry, $name) {
            $before = $registry->serialize($record);
            $rules = app(ShopRules::class);
            $rules->fill($name, $record, $attributes);
            $record->save();
            $rules->saved($record);
            $after = $registry->serialize($record->fresh() ?? $record);

            $changed = array_keys(array_filter($after, fn ($value, $key) => ($before[$key] ?? null) !== $value, ARRAY_FILTER_USE_BOTH));
            $diff = ['before' => Arr::only($before, $changed), 'after' => Arr::only($after, $changed)];

            app(ChangeLogger::class)->log('update_record', $name, $record->getKey(), 'update', $diff['before'], $diff['after']);
            app(SiteCache::class)->changed($name);

            return $diff;
        });
    }
}

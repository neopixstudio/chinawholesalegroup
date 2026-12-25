<?php

namespace App\Mcp\Tools;

use App\Mcp\AttributeChecker;
use App\Mcp\ChangeLogger;
use App\Mcp\McpException;
use App\Mcp\ModelRegistry;
use App\Mcp\ShopRules;
use App\Mcp\SiteCache;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('create_record')]
#[Description('Create one record on a model of the live shop that allows "create". Pass column => value pairs in attributes (see list_models for columns and types). Returns the created record.')]
class CreateRecord extends ShopTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'model' => $schema->string()->description('Model name from list_models, e.g. "product".')->required(),
            'attributes' => $schema->object()->description('Column => value pairs for the new record.')->required(),
        ];
    }

    protected function run(Request $request, ModelRegistry $registry): array
    {
        $name = $this->modelArg($request);
        $registry->assertCan($name, 'create');

        $class = $registry->resolve($name)['class'];
        $record = new $class;
        $attributes = app(AttributeChecker::class)->check($name, $record, $this->attributesArg($request));

        return DB::transaction(function () use ($record, $attributes, $registry, $name) {
            $rules = app(ShopRules::class);
            $rules->fill($name, $record, $attributes);

            // The model may still fill in a slug or an order number itself when it is saved.
            $missing = array_keys(array_filter(
                $registry->columns($name),
                fn ($column, $key) => $column['required'] && ! in_array($key, ['slug', 'uuid'], true) && $record->getAttribute($key) === null,
                ARRAY_FILTER_USE_BOTH,
            ));
            if ($missing !== []) {
                throw new McpException('Missing required columns: '.implode(', ', $missing).'. Nothing was created.');
            }

            $record->save();
            $rules->saved($record);
            $created = $registry->serialize($record->fresh() ?? $record);

            app(ChangeLogger::class)->log('create_record', $name, $record->getKey(), 'create', null, $created);
            app(SiteCache::class)->changed($name);

            return ['created' => $created];
        });
    }
}

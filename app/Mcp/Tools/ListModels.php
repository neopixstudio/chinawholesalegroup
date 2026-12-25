<?php

namespace App\Mcp\Tools;

use App\Mcp\ModelRegistry;
use App\Mcp\SettingKeys;
use App\Mcp\ShopRules;
use App\Models\Setting;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_models')]
#[Description('Without arguments: every model (table) of the shop and what you can do with it ([] = read-only). With "models": the columns, the columns you can set and their fixed choices, the relations and notes of those models. Call it for a model before you search or change it.')]
#[IsReadOnly]
class ListModels extends ShopTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'models' => $schema->array()->items($schema->string())->description('Models to describe in full, e.g. ["product", "product_variant"].'),
        ];
    }

    protected function run(Request $request, ModelRegistry $registry): array
    {
        $names = array_map('strval', (array) $request->get('models', []));
        if ($names === []) {
            return array_map(fn ($name) => $registry->abilities($name), array_combine($all = array_keys($registry->all()), $all));
        }

        $models = [];
        foreach ($names as $name) {
            $models[$name] = array_filter([
                'can' => $registry->abilities($name),
                'columns' => array_map(fn ($column) => $column['type'].($column['nullable'] ? '' : ', not null'), $registry->columns($name)),
                'can_set' => $registry->writableColumns($name),
                'choices' => app(ShopRules::class)->choices($name) ?: null,
                'relations' => $registry->relations($name),
                'note' => $registry->option($name, 'note'),
                'keys' => $registry->resolve($name)['class'] === Setting::class ? array_keys(app(SettingKeys::class)->writable()) : null,
            ], fn ($value) => $value !== null);
        }

        return $models;
    }
}

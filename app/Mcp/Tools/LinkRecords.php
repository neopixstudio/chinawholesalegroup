<?php

namespace App\Mcp\Tools;

use App\Mcp\ChangeLogger;
use App\Mcp\McpException;
use App\Mcp\ModelRegistry;
use App\Mcp\SiteCache;
use App\Models\FlashSale;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('link_records')]
#[Description('Set the links between records that live in a separate link table: a product\'s tags, labels, collections, options or sellers, a flash sale\'s products, a specification table\'s groups. "attach" adds links, "detach" removes them, "sync" makes the list exactly the ids given (an empty list removes all). Relation names come from list_models. For a flash sale\'s products also pass values with the sale price. Returns the linked ids before and after.')]
class LinkRecords extends ShopTool
{
    private const MAX_IDS = 500;

    public function schema(JsonSchema $schema): array
    {
        return [
            'model' => $schema->string()->description('Model name from list_models, e.g. "product".')->required(),
            'id' => $schema->integer()->description('Id of the record whose links change.')->required(),
            'relation' => $schema->string()->description('Relation name from list_models, e.g. "tags".')->required(),
            'action' => $schema->string()->enum(['attach', 'detach', 'sync'])->required(),
            'ids' => $schema->array()->items($schema->integer())->description('Ids of the related records.')->required(),
            'values' => $schema->object()->description('Only for flash_sale products: {"price": 990, "quantity": 20}, used for all ids in this call. Link products with different prices in separate calls (attach). An already linked product gets the new values.'),
        ];
    }

    protected function run(Request $request, ModelRegistry $registry): array
    {
        $name = $this->modelArg($request);
        $registry->assertCan($name, 'update');

        $relationName = (string) $request->get('relation', '');
        if (! in_array($relationName, $registry->relations($name), true)) {
            throw new McpException("Unknown relation \"{$relationName}\" on {$name}. Available: ".(implode(', ', $registry->relations($name)) ?: 'none').'.');
        }

        $record = $this->findRecord($registry, $name, $this->idArg($request));
        $relation = $record->{$relationName}();
        if (! $relation instanceof BelongsToMany) {
            throw new McpException("\"{$relationName}\" is not a link table, so it cannot be set here. Change the column on the record itself with update_record instead.");
        }

        $action = (string) $request->get('action', '');
        if (! in_array($action, ['attach', 'detach', 'sync'], true)) {
            throw new McpException('action must be "attach", "detach" or "sync".');
        }

        $ids = $this->ids($request);
        $related = $relation->getRelated();
        $found = $related->newQuery()->whereKey($ids)->pluck($related->getKeyName())->map(fn ($id) => (int) $id)->all();
        if ($missing = array_values(array_diff($ids, $found))) {
            throw new McpException('No '.class_basename($related).' with id '.implode(', ', $missing).'. Nothing was changed.');
        }

        $values = $this->pivotValues($request, $record, $relation, $action);

        return DB::transaction(function () use ($record, $relation, $relationName, $action, $ids, $values, $name) {
            $current = fn () => $relation->newPivotStatement()
                ->where($relation->getForeignPivotKeyName(), $record->getKey())
                ->pluck($relation->getRelatedPivotKeyName())->map(fn ($id) => (int) $id)->sort()->values()->all();

            $before = $current();
            match ($action) {
                'attach' => $relation->syncWithoutDetaching(array_fill_keys($ids, $values)),
                'detach' => $relation->detach($ids),
                'sync' => $relation->sync(array_fill_keys($ids, $values)),
            };
            $after = $current();

            app(ChangeLogger::class)->log('link_records', $name, $record->getKey(), 'link', [$relationName => $before], [$relationName => $after] + ($values ? ['ids' => $ids, 'values' => $values] : []));
            app(SiteCache::class)->changed($name);

            return ['relation' => $relationName, 'before' => $before, 'after' => $after];
        });
    }

    /**
     * Only a flash sale's products carry values of their own.
     *
     * @param  BelongsToMany<Model, Model>  $relation
     * @return array<string, mixed>
     */
    private function pivotValues(Request $request, Model $record, BelongsToMany $relation, string $action): array
    {
        $isFlashSale = in_array(FlashSale::class, [$record::class, $relation->getRelated()::class], true);
        if (! $isFlashSale || $action === 'detach' || $request->get('ids') === []) {
            return [];
        }

        return Validator::make((array) $request->get('values', []), [
            'price' => ['required', 'numeric', 'min:0'],
            'quantity' => ['integer', 'min:0'],
        ])->validate();
    }

    /** @return list<int> */
    private function ids(Request $request): array
    {
        $ids = $request->get('ids');
        if (! is_array($ids) || count($ids) > self::MAX_IDS) {
            throw new McpException('ids must be a list of record ids (at most '.self::MAX_IDS.').');
        }

        $clean = [];
        foreach ($ids as $id) {
            $int = filter_var($id, FILTER_VALIDATE_INT);
            if ($int === false) {
                throw new McpException('ids must contain whole numbers only.');
            }
            $clean[] = $int;
        }

        return array_values(array_unique($clean));
    }
}

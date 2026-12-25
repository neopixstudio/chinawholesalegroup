<?php

namespace App\Mcp\Tools;

use App\Mcp\McpException;
use App\Mcp\ModelRegistry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('search_records')]
#[Description('Search one model\'s records with optional filters, sorting and paging. Returns total, page, per_page and data. Use list_models for column names.')]
#[IsReadOnly]
class SearchRecords extends ShopTool
{
    public const OPERATORS = ['=', '!=', '>', '>=', '<', '<=', 'like', 'null', 'not_null'];

    public function schema(JsonSchema $schema): array
    {
        return [
            'model' => $schema->string()->description('Model name from list_models, e.g. "product".')->required(),
            'filters' => $schema->array()->items($schema->object([
                'column' => $schema->string()->required(),
                'operator' => $schema->string()->enum(self::OPERATORS)->required(),
                'value' => $schema->string()->description('Not needed for null / not_null. Use % wildcards with like.'),
            ]))->description('All filters must match (AND).'),
            'sort' => $schema->string()->description('Column to sort by. Default: id.'),
            'direction' => $schema->string()->enum(['asc', 'desc'])->description('Default: desc.'),
            'per_page' => $schema->integer()->description('1–100, default 25.'),
            'page' => $schema->integer()->description('Default 1.'),
            'trashed' => $schema->string()->enum(['without', 'with', 'only'])->description('Records in the trash (deleted, can be restored): "without" (default) leaves them out, "only" lists just the trash, "with" includes them. Only for models with a trash.'),
        ];
    }

    protected function run(Request $request, ModelRegistry $registry): array
    {
        $name = $this->modelArg($request);
        $class = $registry->resolve($name)['class'];
        $columns = $registry->columns($name);
        $trashed = (string) $request->get('trashed', 'without');
        $query = match ($trashed) {
            'without', '' => $class::query(),
            'with' => $this->trashModel($registry, $name)::query()->withoutGlobalScope(SoftDeletingScope::class),
            'only' => $this->trashModel($registry, $name)::query()->withoutGlobalScope(SoftDeletingScope::class)->whereNotNull('deleted_at'),
            default => throw new McpException('trashed must be "without", "with" or "only".'),
        };
        $registry->restrict($query, $name);

        foreach ((array) $request->get('filters', []) as $filter) {
            $column = (string) ($filter['column'] ?? '');
            $operator = (string) ($filter['operator'] ?? '=');
            $value = $filter['value'] ?? null;

            $this->assertColumn($column, $columns, $name);

            if (! in_array($operator, self::OPERATORS, true)) {
                throw new McpException("Unknown operator \"{$operator}\". Use one of: ".implode(', ', self::OPERATORS).'.');
            }

            if (! in_array($operator, ['null', 'not_null'], true) && ! is_scalar($value)) {
                throw new McpException("The filter on \"{$column}\" with operator {$operator} needs a value.");
            }

            match ($operator) {
                'null' => $query->whereNull($column),
                'not_null' => $query->whereNotNull($column),
                default => $query->where($column, $operator, $value),
            };
        }

        $sort = (string) $request->get('sort', 'id');
        $this->assertColumn($sort, $columns, $name);
        $direction = $request->get('direction') === 'asc' ? 'asc' : 'desc';

        $perPage = max(1, min(100, (int) $request->get('per_page', 25)));
        $page = max(1, min(1_000_000, (int) $request->get('page', 1)));

        $paginator = $query->orderBy($sort, $direction)->paginate($perPage, ['*'], 'page', $page);

        return [
            'total' => $paginator->total(),
            'page' => $paginator->currentPage(),
            'per_page' => $perPage,
            'last_page' => $paginator->lastPage(),
            'data' => $paginator->getCollection()->map(fn ($record) => $registry->serialize($record))->all(),
        ];
    }

    /** @param array<string, mixed> $columns */
    private function assertColumn(string $column, array $columns, string $model): void
    {
        if (! array_key_exists($column, $columns)) {
            throw new McpException("Unknown column \"{$column}\" on {$model}. Call list_models to see its columns.");
        }
    }
}

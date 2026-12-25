<?php

namespace App\Mcp;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * Which models Claude can reach through MCP, what it may do with them (config/mcp.php), and how
 * their data is shown. Secrets are never returned or accepted.
 */
class ModelRegistry
{
    /** Columns that are never shown or written: credentials, sign-in ids, bank details and ID numbers. */
    private const HIDDEN_PATTERN = '/password|secret|recovery_codes|api_key|(^|_)token$|^bank_|^payout_details$|^national_id$|^(google|facebook)_id$|^login_phone$|^ip_(address|hash)$|^embedding/i';

    private const PROTECTED_COLUMNS = ['id', 'uuid', 'created_at', 'updated_at', 'deleted_at'];

    private const RELATION_CALL = '/return\s+\$this\s*->\s*(hasOne|hasMany|belongsTo|belongsToMany|morphTo|morphOne|morphMany|morphToMany|morphedByMany|hasManyThrough|hasOneThrough)\s*\(/';

    /** @var array<string, array{class: class-string<Model>, table: string, write: bool, options: array<string, mixed>}>|null */
    private ?array $models = null;

    /** @return array<string, array{class: class-string<Model>, table: string, write: bool, options: array<string, mixed>}> */
    public function all(): array
    {
        if ($this->models === null) {
            $this->models = [];
            foreach (config('mcp.models', []) as $class => $access) {
                if (! is_string($class) || ! is_subclass_of($class, Model::class)) {
                    continue;
                }
                $this->models[Str::snake(class_basename($class))] = [
                    'class' => $class,
                    'table' => (new $class)->getTable(),
                    'write' => is_array($access),
                    'options' => is_array($access) ? $access : [],
                ];
            }
            ksort($this->models);
        }

        return $this->models;
    }

    /** @return array{class: class-string<Model>, table: string, write: bool, options: array<string, mixed>} */
    public function resolve(string $name): array
    {
        return $this->all()[$name]
            ?? throw new McpException("Unknown model \"{$name}\". Call list_models to see the available models.");
    }

    public function option(string $name, string $option, mixed $default = null): mixed
    {
        return $this->resolve($name)['options'][$option] ?? $default;
    }

    /**
     * What Claude may do: update, and create / delete unless switched off. Empty for read-only models.
     *
     * @return list<string>
     */
    public function abilities(string $name): array
    {
        return $this->resolve($name)['write']
            ? array_values(array_filter(['create', 'update', 'delete'], fn ($ability) => $this->option($name, $ability, true)))
            : [];
    }

    public function assertCan(string $name, string $ability): void
    {
        $abilities = $this->abilities($name);
        if ($abilities === []) {
            throw new McpException("\"{$name}\" is read-only here. It has to be changed in the admin panel.");
        }
        if (! in_array($ability, $abilities, true)) {
            throw new McpException("\"{$name}\" records cannot be {$ability}d through Claude, only: ".implode(', ', $abilities).'.');
        }
    }

    public function isHiddenColumn(string $column): bool
    {
        return (bool) preg_match(self::HIDDEN_PATTERN, $column);
    }

    /** @return array<string, array{type: string, nullable: bool, required: bool}> the columns Claude can see */
    public function columns(string $name): array
    {
        $model = $this->resolve($name);
        $hiddenByModel = (new $model['class'])->getHidden();
        $columns = [];

        foreach (Schema::getColumns($model['table']) as $column) {
            if ($this->isHiddenColumn($column['name']) || in_array($column['name'], $hiddenByModel, true)) {
                continue;
            }
            $columns[$column['name']] = [
                'type' => $column['type'],
                'nullable' => (bool) $column['nullable'],
                'required' => ! $column['nullable'] && $column['default'] === null && ! $column['auto_increment'],
            ];
        }

        return $columns;
    }

    /** @return list<string> */
    public function writableColumns(string $name): array
    {
        if (! $this->resolve($name)['write']) {
            return [];
        }
        $columns = array_diff(array_keys($this->columns($name)), self::PROTECTED_COLUMNS, $this->option($name, 'locked', []));

        return array_values(array_intersect($columns, $this->option($name, 'columns', $columns)));
    }

    /**
     * Leaves out records Claude must never see. Every lookup and search goes through this.
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    public function restrict(Builder $query, string $name): Builder
    {
        if ($this->resolve($name)['class'] === Setting::class) {
            SettingKeys::hideFrom($query);
        }

        return $query;
    }

    /** @return array<string, mixed> the model and any loaded relations, without secrets */
    public function serialize(Model $model): array
    {
        return $this->strip($model->toArray());
    }

    /**
     * Removes secret-looking keys from a nested array.
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public function strip(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isHiddenColumn($key)) {
                unset($data[$key]);
            } elseif (is_array($value)) {
                $data[$key] = $this->strip($value);
            }
        }

        return $data;
    }

    /**
     * Relations of the model that lead to another registered model. Methods are
     * first recognised as relations by reading their code; only those are then
     * called on an empty model (which builds the relation without querying) to
     * learn the related model.
     *
     * @return list<string>
     */
    public function relations(string $name): array
    {
        $class = $this->resolve($name)['class'];
        $registered = array_column($this->all(), 'class');
        $reflection = new ReflectionClass($class);
        $relations = [];

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isStatic() || $method->getNumberOfRequiredParameters() > 0 || $this->isFrameworkClass($method->getDeclaringClass()->getName())) {
                continue;
            }

            if (! $this->isRelationMethod($method)) {
                continue;
            }

            try {
                $relation = (new $class)->{$method->getName()}();
            } catch (\Throwable) {
                continue;
            }

            if ($relation instanceof Relation && in_array(get_class($relation->getRelated()), $registered, true)) {
                $relations[] = $method->getName();
            }
        }

        sort($relations);

        return $relations;
    }

    /** Whether a relation returns many records (and so must be capped when loaded). */
    public function isToManyRelation(Model $record, string $relation): bool
    {
        $relation = $record->{$relation}();

        return ! ($relation instanceof BelongsTo
            || $relation instanceof HasOne
            || $relation instanceof MorphOne
            || $relation instanceof HasOneThrough);
    }

    /** Methods of Laravel's own classes are never the shop's relations. */
    private function isFrameworkClass(string $class): bool
    {
        return str_starts_with($class, 'Illuminate\\') || str_starts_with($class, 'Laravel\\');
    }

    private function isRelationMethod(ReflectionMethod $method): bool
    {
        $type = $method->getReturnType();

        if ($type instanceof ReflectionNamedType && ! $type->isBuiltin()) {
            return is_a($type->getName(), Relation::class, true);
        }

        $file = $method->getFileName();
        if (! $file || ! $method->getStartLine()) {
            return false;
        }

        $source = implode('', array_slice(file($file) ?: [], $method->getStartLine() - 1, (int) $method->getEndLine() - $method->getStartLine() + 1));

        return (bool) preg_match(self::RELATION_CALL, $source);
    }
}

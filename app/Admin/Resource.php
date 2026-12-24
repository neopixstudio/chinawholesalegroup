<?php

namespace App\Admin;

use App\Models\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Describes one admin module backed by an Eloquent model: its form, list,
 * filters and row actions. ResourceController and the admin/resource/Index
 * page turn this description into a working list + create/edit screen.
 */
abstract class Resource
{
    /** URI below /admin, e.g. "product-tags" or "marketplace/stores". */
    public static string $uri;

    /** Route name prefix; defaults to the uri with dots. Must be a valid JS identifier per segment (Wayfinder). */
    public static ?string $routeName = null;

    /** @var class-string<Model> */
    public static string $model;

    public static string $title;

    public static string $singular;

    public static string $subtitle = '';

    /** Columns matched by the search box. */
    public static array $search = ['name'];

    /** When set, an empty "slug" is generated from this attribute. */
    public static ?string $slugFrom = null;

    public static bool $canCreate = true;

    public static bool $canEdit = true;

    public static bool $canDelete = true;

    /** @return Field[] */
    abstract public function fields(): array;

    /** @return Column[] */
    abstract public function columns(): array;

    /** Filters, as name => [label, [value => label]] for a select or [label, 'date'] for a date. */
    public function filters(): array
    {
        return [];
    }

    /** Row actions, as name => [label, confirm message|null]. */
    public function actions(): array
    {
        return [];
    }

    /** Whether this record can be edited; e.g. documents lock once processed. */
    public function editable(Model $model): bool
    {
        return static::$canEdit;
    }

    public function deletable(Model $model): bool
    {
        return static::$canDelete;
    }

    /** Which of the row actions apply to this record. */
    public function actionsFor(Model $model): array
    {
        return array_keys($this->actions());
    }

    public function runAction(string $action, Model $model): string
    {
        abort(404);
    }

    public function query(): Builder
    {
        return static::$model::query()->latest('id');
    }

    public function applyFilter(Builder $query, string $name, string $value): void
    {
        $query->where($name, $value);
    }

    /** Extra rules that need the record being edited, such as unique checks. */
    public function rules(?Model $model): array
    {
        return [];
    }

    public function fill(Model $model, array $data, Request $request): void
    {
        foreach ($this->fields() as $field) {
            if ($field->type === 'multiselect') {
                continue;
            }
            if ($field->type === 'image') {
                // An upload, or a path picked from the media library (sent in the JSON data).
                if ($request->hasFile($field->name)) {
                    $model->{$field->name} = Media::storeUpload($request->file($field->name), Str::slug(static::$title))->path;
                } elseif (array_key_exists($field->name, $data)) {
                    $model->{$field->name} = $data[$field->name] ?: null;
                }
                continue;
            }
            if ($field->type === 'file') {
                // Only sent when changed: a new upload, or null to remove the current one.
                if (array_key_exists($field->name, $data)) {
                    $model->{$field->name} = $data[$field->name]?->store(Str::slug(static::$title), 'local');
                }
                continue;
            }
            if (array_key_exists($field->name, $data)) {
                $model->{$field->name} = $data[$field->name] === '' ? null : $data[$field->name];
            }
        }

        if (static::$slugFrom && blank($model->slug)) {
            $model->slug = $this->uniqueSlug($model);
        }
    }

    /** Runs after the record is saved; syncs relation fields by default. */
    public function afterSave(Model $model, array $data): void
    {
        foreach ($this->fields() as $field) {
            if ($field->type !== 'multiselect' || !array_key_exists($field->name, $data)) {
                continue;
            }

            $relation = $model->{$field->relation}();
            $ids = array_map('intval', $data[$field->name] ?? []);

            // Trashed records aren't offered in the form; keep their links for when they are restored.
            $related = $relation->getRelated();
            if (method_exists($related, 'trashed')) {
                $ids = [...$ids, ...$model->{$field->relation}()->onlyTrashed()->pluck($related->getQualifiedKeyName())->all()];
            }

            if (method_exists($relation, 'sync')) {
                $relation->sync($ids);
            } else {
                // HasMany: point the chosen records at this model and release the rest.
                $foreignKey = $relation->getForeignKeyName();
                $related->newQuery()->where($foreignKey, $model->getKey())->whereNotIn('id', $ids)->update([$foreignKey => null]);
                $related->newQuery()->whereIn('id', $ids)->update([$foreignKey => $model->getKey()]);
            }
        }
    }

    /** The values the edit form starts with. */
    public function formValues(Model $model): array
    {
        $values = [];

        foreach ($this->fields() as $field) {
            $value = match ($field->type) {
                'multiselect' => $model->{$field->relation}()->pluck($model->{$field->relation}()->getRelated()->getQualifiedKeyName())->all(),
                'image' => $model->{$field->name},
                'file' => $model->{$field->name . '_url'},
                default => $model->{$field->name},
            };

            if ($value instanceof \DateTimeInterface) {
                $value = $value->format($field->type === 'date' ? 'Y-m-d' : 'Y-m-d\TH:i');
            }

            $values[$field->name] = $value ?? $field->default;
        }

        return $values;
    }

    protected function uniqueSlug(Model $model): string
    {
        $base = Str::slug($model->{static::$slugFrom}) ?: Str::random(6);
        $slug = $base;
        $count = 1;

        while (static::$model::where('slug', $slug)->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))->exists()) {
            $slug = $base . '-' . $count++;
        }

        return $slug;
    }

    public function schema(): array
    {
        return [
            'uri' => static::$uri,
            'title' => static::$title,
            'singular' => static::$singular,
            'subtitle' => static::$subtitle,
            'fields' => collect($this->fields())->map->toArray()->values(),
            'columns' => collect($this->columns())->map->toArray()->values(),
            'filters' => collect($this->filters())->map(fn ($filter, $name) => [
                'name' => $name,
                'label' => $filter[0],
                'type' => $filter[1] === 'date' ? 'date' : 'select',
                'options' => $filter[1] === 'date' ? [] : collect($filter[1])->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            ])->values(),
            'actions' => collect($this->actions())->map(fn ($action, $name) => [
                'name' => $name,
                'label' => $action[0],
                'confirm' => $action[1] ?? null,
            ])->values(),
            'canCreate' => static::$canCreate,
            'canEdit' => static::$canEdit,
            'canDelete' => static::$canDelete,
        ];
    }
}

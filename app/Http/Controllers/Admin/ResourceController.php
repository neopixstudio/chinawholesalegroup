<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RunsBulkActions;
use App\Admin\Resource;
use App\Admin\ResourceRegistry;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

/**
 * Serves every module registered in ResourceRegistry.
 */
class ResourceController extends Controller
{
    use RunsBulkActions;

    public function index(Request $request)
    {
        $resource = $this->resource($request);

        if (!$request->ajax() || $request->header('X-Inertia')) {
            return Inertia::render('admin/resource/Index', ['schema' => $resource->schema()]);
        }

        $query = $resource->query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($resource, $request) {
                foreach ($resource::$search as $column) {
                    $q->orWhere($column, 'like', '%' . $request->search . '%');
                }
            });
        }

        foreach (array_keys($resource->filters()) as $filter) {
            if ($request->filled($filter)) {
                $resource->applyFilter($query, $filter, $request->input($filter));
            }
        }

        $page = $query->paginate(15)->withQueryString();
        $page->setCollection($page->getCollection()->map(fn (Model $model) => $this->row($resource, $model)));

        return response()->json(['rows' => $page]);
    }

    public function store(Request $request)
    {
        $resource = $this->resource($request);
        abort_unless($resource::$canCreate, 403);

        $model = new ($resource::$model);
        $this->save($request, $resource, $model);

        return response()->json(['message' => $resource::$singular . ' created successfully.']);
    }

    public function update(Request $request, int $id)
    {
        $resource = $this->resource($request);
        abort_unless($resource::$canEdit, 403);

        $model = $resource->query()->findOrFail($id);
        abort_unless($resource->editable($model), 403);
        $this->save($request, $resource, $model);

        return response()->json(['message' => $resource::$singular . ' updated successfully.']);
    }

    public function destroy(Request $request, int $id)
    {
        $resource = $this->resource($request);
        abort_unless($resource::$canDelete, 403);

        $model = $resource->query()->findOrFail($id);
        abort_unless($resource->deletable($model), 403);
        try {
            $model->delete();
        } catch (QueryException) {
            return response()->json(['message' => 'This ' . strtolower($resource::$singular) . ' is still in use and cannot be deleted.'], 422);
        }

        return response()->json(['message' => $resource::$singular . ' deleted successfully.']);
    }

    public function action(Request $request, int $id, string $action)
    {
        $resource = $this->resource($request);
        $model = $resource->query()->findOrFail($id);
        abort_unless(in_array($action, $resource->actionsFor($model)), 404);

        return response()->json(['message' => $resource->runAction($action, $model)]);
    }

    /** Deletes the ticked rows or runs a row action on them, wherever that is allowed for the record. */
    public function bulk(Request $request)
    {
        $resource = $this->resource($request);

        $actions = $resource::$canDelete
            ? ['delete' => ['deleted', fn (Model $model) => $resource->deletable($model) ? $model->delete() : 'Cannot be deleted.']]
            : [];
        foreach ($resource->actions() as $name => $action) {
            $actions[$name] = ['done ('.$action[0].')', function (Model $model) use ($resource, $name, $action) {
                if (! in_array($name, $resource->actionsFor($model), true)) {
                    return "\"{$action[0]}\" does not apply.";
                }
                $resource->runAction($name, $model);
            }];
        }
        abort_unless($actions, 403);

        return $this->runBulk($request, fn ($ids) => $resource->query()->findMany($ids), $actions, strtolower($resource::$singular), strtolower($resource::$title));
    }

    /** The resource URI is attached to each route as a default (see routes/web.php). */
    private function resource(Request $request): Resource
    {
        return ResourceRegistry::find($request->route()->defaults['resource']);
    }

    /**
     * The form is posted as multipart data: a JSON "data" payload plus any
     * image files, so arrays and uploads can travel in the same request.
     */
    private function save(Request $request, Resource $resource, Model $model): void
    {
        $data = json_decode($request->input('data', '{}'), true) ?: [];
        $data = array_map(fn ($value) => $value === '' ? null : $value, $data);

        $rules = [];
        foreach ($resource->fields() as $field) {
            $rules += $field->validationRules();
        }
        $rules = array_merge($rules, $resource->rules($model->exists ? $model : null));

        $data = Validator::make($data + $request->allFiles(), $rules)->validate();

        DB::transaction(function () use ($resource, $model, $data, $request) {
            $resource->fill($model, $data, $request);
            $model->save();
            $resource->afterSave($model, $data);
        });
    }

    private function row(Resource $resource, Model $model): array
    {
        $cells = [];
        foreach ($resource->columns() as $column) {
            $cells[$column->name] = $column->resolve($model);
        }

        return [
            'id' => $model->getKey(),
            'cells' => $cells,
            'form' => $resource->editable($model) ? $resource->formValues($model) : null,
            'deletable' => $resource->deletable($model),
            'actions' => $resource->actionsFor($model),
        ];
    }
}

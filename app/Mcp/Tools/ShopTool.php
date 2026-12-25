<?php

namespace App\Mcp\Tools;

use App\Mcp\McpException;
use App\Mcp\ModelRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

/**
 * Shared plumbing for the shop tools: JSON output, and turning a bad request
 * into an error Claude can read instead of a server error.
 */
abstract class ShopTool extends Tool
{
    /** @return array<mixed> */
    abstract protected function run(Request $request, ModelRegistry $registry): array;

    public function handle(Request $request, ModelRegistry $registry): Response
    {
        try {
            $data = $this->run($request, $registry);
        } catch (McpException $e) {
            return Response::error($e->getMessage());
        } catch (ValidationException $e) {
            return Response::error(implode(' ', $e->validator->errors()->all()));
        } catch (InvalidArgumentException $e) {
            return Response::error('Invalid request: '.$e->getMessage());
        } catch (UniqueConstraintViolationException) {
            return Response::error('A record with one of these values already exists, and it must be unique. Nothing was saved.');
        } catch (QueryException $e) {
            report($e);

            return Response::error('The database refused the change. Nothing was saved. Check the values against list_models, or ask the site admin to look at the error log.');
        }

        return Response::text(json_encode($data, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /** The "model" argument, which must be a model name. */
    protected function modelArg(Request $request): string
    {
        $model = $request->get('model');

        if (! is_string($model) || $model === '') {
            throw new McpException('model must be a model name (text), e.g. "product". Call list_models to see them.');
        }

        return $model;
    }

    /** @return array<string, mixed> the "attributes" argument */
    protected function attributesArg(Request $request): array
    {
        $attributes = $request->get('attributes');
        if (is_string($attributes)) {
            $attributes = json_decode($attributes, true); // some clients send an object as JSON text
        }
        if (! is_array($attributes)) {
            throw new McpException('attributes must be an object of column => value pairs.');
        }

        return $attributes;
    }

    /** The "id" argument, which must be one whole number. */
    protected function idArg(Request $request): int
    {
        $id = filter_var($request->get('id'), FILTER_VALIDATE_INT);

        if ($id === false) {
            throw new McpException('id must be one whole number (a single record id).');
        }

        return $id;
    }

    protected function findRecord(ModelRegistry $registry, string $model, int $id, bool $withTrashed = false): Model
    {
        $class = $registry->resolve($model)['class'];
        $query = $class::query();
        if ($withTrashed) {
            $query->withoutGlobalScope(SoftDeletingScope::class);
        }

        return $registry->restrict($query, $model)->find($id)
            ?? throw new McpException("Record not found: {$model} #{$id}.");
    }

    /** @param class-string<Model> $class */
    protected static function hasTrash(string $class): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($class), true);
    }

    /** @return class-string<Model> */
    protected function trashModel(ModelRegistry $registry, string $model): string
    {
        $class = $registry->resolve($model)['class'];
        if (! self::hasTrash($class)) {
            throw new McpException("{$model} has no trash: its records are deleted straight away.");
        }

        return $class;
    }
}

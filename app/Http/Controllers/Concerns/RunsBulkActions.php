<?php

namespace App\Http\Controllers\Concerns;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Runs one action on the records ticked in a table (see components/bulk/BulkBar.vue).
 * Each record is handled on its own: one that cannot be changed is skipped with a
 * reason, and the others still go through.
 */
trait RunsBulkActions
{
    /**
     * @param  Closure(list<int>): Collection  $find  loads the chosen records; ones it leaves out are reported as missing
     * @param  array<string, array{0: string, 1: Closure, 2?: array}>  $actions  name => [past tense, handler, rules for "value"].
     *                                                                           The handler gets the record and the value, and returns
     *                                                                           a reason to skip the record, or nothing when done.
     */
    protected function runBulk(Request $request, Closure $find, array $actions, string $singular, ?string $plural = null): JsonResponse
    {
        $input = $request->validate([
            'action' => ['required', 'string', Rule::in(array_keys($actions))],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'distinct'],
        ]);
        [$past, $handler] = $actions[$input['action']];
        $value = isset($actions[$input['action']][2])
            ? $request->validate(['value' => $actions[$input['action']][2]])['value'] ?? null
            : null;

        $ids = array_map('intval', $input['ids']);
        $records = $find($ids);
        $done = 0;
        $skipped = array_fill(0, count($ids) - $records->count(), 'No longer available.');

        foreach ($records as $record) {
            try {
                $reason = DB::transaction(fn () => $handler($record, $value));
            } catch (ValidationException $e) {
                $reason = collect($e->errors())->flatten()->first();
            } catch (QueryException) {
                $reason = 'Still in use.';
            } catch (HttpExceptionInterface $e) {
                $reason = $e->getMessage() ?: 'Not allowed.';
            } catch (Throwable $e) {
                report($e);
                $reason = 'Something went wrong.';
            }

            is_string($reason) ? $skipped[] = $reason : $done++;
        }

        $plural ??= $singular.'s';
        $message = $done.' '.($done === 1 ? $singular : $plural).' '.$past.'.';
        if ($skipped) {
            $message .= ' '.count($skipped).' skipped: '.implode(' ', array_slice(array_unique($skipped), 0, 3));
        }

        return response()->json(['message' => $message, 'done' => $done, 'skipped' => count($skipped)]);
    }
}

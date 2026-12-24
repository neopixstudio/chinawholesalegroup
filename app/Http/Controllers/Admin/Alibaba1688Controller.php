<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\Alibaba\Client1688;
use App\Services\Alibaba\ProductSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Pulls products from a 1688.com account into the catalogue.
 * The buyer's account is the one that granted the access token.
 */
class Alibaba1688Controller extends Controller
{
    /** Category choices and whether the API keys are filled in. */
    public function options(Client1688 $client): JsonResponse
    {
        return response()->json([
            'configured' => $client->configured(),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** Syncs a list of 1688 product IDs, one or many per request. */
    public function sync(Request $request, ProductSyncService $sync): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'string', 'max:4000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
        ]);

        $ids = collect(preg_split('/[\s,;]+/', trim($validated['ids'])))
            ->filter(fn ($id) => preg_match('/^\d{4,20}$/', (string) $id) === 1)
            ->unique()
            ->take(50)
            ->values();

        if ($ids->isEmpty()) {
            return response()->json([
                'message' => 'Add at least one numeric 1688 product ID.',
                'synced' => [],
                'errors' => [],
            ], 422);
        }

        $synced = [];
        $errors = [];

        foreach ($ids as $id) {
            try {
                $result = $sync->sync($id, (int) $validated['category_id']);
                $synced[] = [
                    'id' => (string) $id,
                    'title' => $result['product']->title,
                    'slug' => $result['product']->slug,
                    'created' => $result['created'],
                ];
            } catch (Throwable $e) {
                $errors[] = ['id' => (string) $id, 'message' => $e->getMessage()];
            }
        }

        return response()->json([
            'message' => count($synced).' synced, '.count($errors).' failed.',
            'synced' => $synced,
            'errors' => $errors,
        ], $synced ? 200 : 422);
    }
}

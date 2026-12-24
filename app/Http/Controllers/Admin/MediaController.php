<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/** The shared image library behind every admin image field. */
class MediaController extends Controller
{
    public function page(): Response
    {
        return Inertia::render('admin/media/Index');
    }

    public function index(Request $request): JsonResponse
    {
        $query = Media::query()->latest('id');

        if ($search = trim((string) $request->query('search'))) {
            $query->where('name', 'like', "%{$search}%");
        }

        return response()->json($query->paginate(40)->withQueryString());
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['image', 'max:10240'],
        ], [
            'files.*.image' => 'Only image files can be uploaded.',
            'files.*.max' => 'Each image must be 10 MB or smaller.',
        ]);

        $media = collect($request->file('files'))->map(fn ($file) => Media::storeUpload($file));

        return response()->json(['message' => 'Uploaded.', 'media' => $media->values()]);
    }

    public function destroy(Media $medium): JsonResponse
    {
        Storage::disk('public')->delete($medium->path);
        $medium->delete();

        return response()->json(['message' => 'Image deleted.']);
    }
}

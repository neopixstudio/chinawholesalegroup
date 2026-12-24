<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VideoCarousel;
use Illuminate\Http\Request;
use App\Rules\MediaImage;
use App\Support\MediaInput;
use Inertia\Inertia;

class VideoCarouselController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax() && !$request->header('X-Inertia')) {
            return response()->json([
                'videos' => VideoCarousel::orderBy('order')->get()
            ]);
        }

        return Inertia::render('admin/videos/Index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'youtube_url' => 'required|string|max:500',
            'order'       => 'nullable|integer',
            'is_active'   => 'boolean',
            'thumbnail'   => ['nullable', new MediaImage(2048)],
        ]);

        $data = $request->only(['title', 'youtube_url', 'order', 'is_active']);

        $data['thumbnail'] = MediaInput::resolve($request, 'thumbnail', 'video_thumbnails') ?: null;

        VideoCarousel::create($data);

        return back()->with('success', 'Video added successfully.');
    }

    public function update(Request $request, VideoCarousel $video)
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'youtube_url' => 'required|string|max:500',
            'order'       => 'nullable|integer',
            'is_active'   => 'boolean',
            'thumbnail'   => ['nullable', new MediaImage(2048)],
        ]);

        $data = $request->only(['title', 'youtube_url', 'order', 'is_active']);

        $path = MediaInput::resolve($request, 'thumbnail', 'video_thumbnails');
        if ($path !== false) {
            $data['thumbnail'] = $path;
        }

        $video->update($data);

        return back()->with('success', 'Video updated successfully.');
    }

    public function destroy(VideoCarousel $video)
    {
        // The image stays in the media library.
        $video->delete();

        return back()->with('success', 'Video deleted successfully.');
    }
}

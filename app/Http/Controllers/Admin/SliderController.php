<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Slider;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Rules\MediaImage;
use App\Support\MediaInput;

class SliderController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax() && !$request->header('X-Inertia')) {
            $sliders = Slider::orderBy('order')->get();
            return response()->json(['sliders' => $sliders]);
        }
        
        return Inertia::render('admin/sliders/Index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'link_text' => 'nullable|string|max:50',
            'link_url' => 'nullable|string|max:255',
            'order' => 'nullable|integer',
            'is_active' => 'boolean',
            'image' => ['nullable', new MediaImage(2048)]
        ]);

        $data = $validated;
        $data['image'] = MediaInput::resolve($request, 'image', 'sliders') ?: null;

        Slider::create($data);

        return redirect()->back()->with('success', 'Slider created successfully.');
    }

    public function update(Request $request, Slider $slider)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'link_text' => 'nullable|string|max:50',
            'link_url' => 'nullable|string|max:255',
            'order' => 'nullable|integer',
            'is_active' => 'boolean',
            'image' => ['nullable', new MediaImage(2048)]
        ]);

        $data = $validated;
        $image = MediaInput::resolve($request, 'image', 'sliders');
        if ($image === false) {
            unset($data['image']);
        } else {
            $data['image'] = $image;
        }

        $slider->update($data);

        return redirect()->back()->with('success', 'Slider updated successfully.');
    }

    public function destroy(Slider $slider)
    {
        // The image stays in the media library.
        $slider->delete();

        return redirect()->back()->with('success', 'Slider deleted successfully.');
    }
}

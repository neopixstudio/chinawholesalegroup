<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RunsBulkActions;
use App\Http\Controllers\Controller;
use App\Models\Partner;
use Illuminate\Http\Request;
use App\Rules\MediaImage;
use App\Support\MediaInput;
use Inertia\Inertia;

class PartnerController extends Controller
{
    use RunsBulkActions;

    public function index(Request $request)
    {
        if ($request->ajax() && !$request->header('X-Inertia')) {
            return response()->json([
                'partners' => Partner::orderBy('order')->get()
            ]);
        }

        return Inertia::render('admin/partners/Index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'      => 'required|string|max:255',
            'link_url'  => 'nullable|string|max:500',
            'order'     => 'nullable|integer',
            'is_active' => 'boolean',
            'logo'      => ['nullable', new MediaImage(2048)],
        ]);

        $data = $request->only(['name', 'link_url', 'order', 'is_active']);

        $data['logo'] = MediaInput::resolve($request, 'logo', 'partners') ?: null;

        Partner::create($data);

        return back()->with('success', 'Partner added successfully.');
    }

    public function update(Request $request, Partner $partner)
    {
        $request->validate([
            'name'      => 'required|string|max:255',
            'link_url'  => 'nullable|string|max:500',
            'order'     => 'nullable|integer',
            'is_active' => 'boolean',
            'logo'      => ['nullable', new MediaImage(2048)],
        ]);

        $data = $request->only(['name', 'link_url', 'order', 'is_active']);

        $path = MediaInput::resolve($request, 'logo', 'partners');
        if ($path !== false) {
            $data['logo'] = $path;
        }

        $partner->update($data);

        return back()->with('success', 'Partner updated successfully.');
    }

    public function destroy(Partner $partner)
    {
        // The image stays in the media library.
        $partner->delete();

        return back()->with('success', 'Partner deleted successfully.');
    }

    /** Bulk action on the rows ticked in the list. */
    public function bulk(Request $request)
    {
        return $this->runBulk($request, fn ($ids) => Partner::findMany($ids), [
            'activate' => ['activated', fn (Partner $record) => $record->update(['is_active' => true])],
            'deactivate' => ['deactivated', fn (Partner $record) => $record->update(['is_active' => false])],
            'delete' => ['deleted', fn (Partner $record) => $record->delete()],
        ], 'partner');
    }
}

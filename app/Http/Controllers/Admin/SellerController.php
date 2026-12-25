<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\RunsBulkActions;
use App\Http\Controllers\Controller;
use App\Models\Seller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class SellerController extends Controller
{
    use RunsBulkActions;

    public function index(Request $request)
    {
        if ($request->ajax() && !$request->header('X-Inertia')) {
            $query = Seller::query();

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('store_name', 'like', "%{$search}%");
                });
            }

            $sellers = $query->latest()->paginate(15);
            return response()->json(['sellers' => $sellers]);
        }

        return Inertia::render('admin/sellers/Index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'email'           => 'required|email|unique:sellers,email|max:255',
            'password'        => ['required', 'string', 'max:255', \Illuminate\Validation\Rules\Password::defaults()],
            'store_name'      => 'required|string|max:255',
            'store_logo'      => 'nullable|string|max:500',
            'rating_product'  => 'nullable|numeric|min:0|max:5',
            'rating_level'    => 'nullable|numeric|min:0|max:5',
            'rating_service'  => 'nullable|numeric|min:0|max:5',
            'rating_delivery' => 'nullable|numeric|min:0|max:5',
            'description'     => 'nullable|string|max:1000',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'is_active'       => 'nullable|boolean',
        ]);
        if (($validated['is_active'] ?? null) === null) {
            unset($validated['is_active']);
        }

        $validated['password'] = Hash::make($validated['password']);
        $validated['rating_product'] = $validated['rating_product'] ?? 4.5;
        $validated['rating_level'] = $validated['rating_level'] ?? 4.5;
        $validated['rating_service'] = $validated['rating_service'] ?? 4.0;
        $validated['rating_delivery'] = $validated['rating_delivery'] ?? 3.5;

        Seller::create($validated);

        return back()->with('success', 'Seller account created successfully.');
    }

    public function update(Request $request, Seller $seller)
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'email'           => 'required|email|unique:sellers,email,' . $seller->id . '|max:255',
            'password'        => ['nullable', 'string', 'max:255', \Illuminate\Validation\Rules\Password::defaults()],
            'store_name'      => 'required|string|max:255',
            'store_logo'      => 'nullable|string|max:500',
            'rating_product'  => 'required|numeric|min:0|max:5',
            'rating_level'    => 'required|numeric|min:0|max:5',
            'rating_service'  => 'required|numeric|min:0|max:5',
            'rating_delivery' => 'required|numeric|min:0|max:5',
            'description'     => 'nullable|string|max:1000',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'is_active'       => 'nullable|boolean',
        ]);
        if (($validated['is_active'] ?? null) === null) {
            unset($validated['is_active']);
        }

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $seller->update($validated);

        return back()->with('success', 'Seller account updated successfully.');
    }

    public function destroy(Seller $seller)
    {
        $seller->delete();
        return back()->with('success', 'Seller account deleted successfully.');
    }

    /** Bulk action on the rows ticked in the list. */
    public function bulk(Request $request)
    {
        return $this->runBulk($request, fn ($ids) => Seller::findMany($ids), [
            'activate' => ['activated', fn (Seller $record) => $record->update(['is_active' => true])],
            'deactivate' => ['deactivated', fn (Seller $record) => $record->update(['is_active' => false])],
            'delete' => ['deleted', fn (Seller $record) => $record->delete()],
        ], 'seller');
    }
}

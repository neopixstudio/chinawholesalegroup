<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\SubCategory;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax() && !$request->header('X-Inertia')) {
            $categories = Category::with('subCategories')->get();
            return response()->json(['categories' => $categories]);
        }

        return Inertia::render('admin/categories/Index');
    }

    public function storeCategory(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:255',
        ]);

        Category::create([
            'name' => $request->name,
            'icon' => $request->icon,
        ]);

        return redirect()->back()->with('status', 'Category created successfully.');
    }

    public function storeSubCategory(Request $request)
    {
        $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
        ]);

        SubCategory::create([
            'category_id' => $request->category_id,
            'name' => $request->name,
        ]);

        return redirect()->back()->with('status', 'SubCategory created successfully.');
    }

    public function destroyCategory(Category $category)
    {
        // Products cascade with their category, so a category in use is never deleted.
        if (($count = $category->products()->withTrashed()->count()) > 0) {
            return back()->withErrors(['category' => "{$category->name} still has {$count} " . str('product')->plural($count) . ' (including any in Trash). Move them to another category first.']);
        }

        $category->delete();
        return redirect()->back()->with('status', 'Category deleted successfully.');
    }

    public function destroySubCategory(SubCategory $subCategory)
    {
        $subCategory->delete();
        return redirect()->back()->with('status', 'SubCategory deleted successfully.');
    }

    public function reorderSubCategories(Request $request)
    {
        $request->validate([
            'items' => 'nullable|array',
            'items.*.id' => 'required_with:items|exists:sub_categories,id',
            'items.*.order' => 'required_with:items|integer',
            'ordered_ids' => 'nullable|array',
            'ordered_ids.*' => 'exists:sub_categories,id',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
            if ($request->filled('ordered_ids')) {
                foreach ($request->ordered_ids as $index => $id) {
                    SubCategory::where('id', $id)->update(['order' => $index + 1]);
                }
            } elseif ($request->filled('items')) {
                foreach ($request->items as $item) {
                    SubCategory::where('id', $item['id'])->update(['order' => $item['order']]);
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Subcategories reordered successfully.',
        ]);
    }
}

<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller {
    public function index(Request $request) {
        $categories = Category::where('outlet_id', $request->user()->outlet_id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
        return response()->json(['data' => $categories]);
    }

    public function store(Request $request) {
        $request->validate(['name' => 'required|string|max:100']);
        $category = Category::create(array_merge(
            $request->only(['name', 'icon', 'sort_order']),
            ['outlet_id' => $request->user()->outlet_id]
        ));
        return response()->json(['data' => $category], 201);
    }

    public function update(Request $request, $id) {
        $category = Category::where('outlet_id', $request->user()->outlet_id)->findOrFail($id);
        $category->update($request->only(['name', 'icon', 'sort_order', 'is_active']));
        return response()->json(['data' => $category]);
    }
}

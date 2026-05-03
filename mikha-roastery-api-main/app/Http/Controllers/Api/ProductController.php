<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Stock;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class ProductController extends Controller {
    public function index(Request $request) {
        $outletId = $request->user()->outlet_id;
        $query = Product::with(['category', 'variants', 'addons', 'stock'])
            ->where('outlet_id', $outletId);
        if ($request->category_id) $query->where('category_id', $request->category_id);
        if ($request->search) $query->where('name', 'ilike', '%' . $request->search . '%');
        if ($request->has('is_active')) {
            $isActive = filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN);
            $query->where('is_active', $isActive);
        }
        return response()->json(['data' => $query->orderBy('name')->get()]);
    }

    public function store(Request $request) {
        $request->validate([
            'name' => 'required|string|max:150',
            'base_price' => 'required|numeric|min:0',
            'category_id' => 'required|uuid',
        ]);
        $outletId = $request->user()->outlet_id;
        $product = Product::create(array_merge($request->only([
            'category_id', 'name', 'description', 'base_price',
            'image_emoji', 'sku', 'track_stock'
        ]), ['outlet_id' => $outletId, 'is_active' => true]));

        if ($product->track_stock) {
            Stock::create([
                'outlet_id' => $outletId,
                'product_id' => $product->id,
                'quantity' => 0,
                'unit' => $request->unit ?? 'pcs',
                'low_stock_threshold' => $request->low_stock_threshold ?? 5,
            ]);
        }

        AuditLog::create([
            'outlet_id' => $outletId,
            'user_id' => $request->user()->id,
            'action' => 'product_created',
            'entity_type' => 'product',
            'entity_id' => $product->id,
            'new_value' => $product->toArray(),
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['data' => $product->load(['variants', 'addons', 'stock'])], 201);
    }

    public function show(Request $request, $id) {
        $product = Product::with(['category', 'variants', 'addons', 'stock'])
            ->where('outlet_id', $request->user()->outlet_id)
            ->findOrFail($id);
        return response()->json(['data' => $product]);
    }

    public function update(Request $request, $id) {
        $outletId = $request->user()->outlet_id;
        $product = Product::where('outlet_id', $outletId)->findOrFail($id);
        $oldPrice = $product->base_price;
        $product->update($request->only([
            'category_id', 'name', 'description', 'base_price',
            'image_emoji', 'sku', 'track_stock', 'is_active'
        ]));

        $action = $oldPrice != $product->base_price ? 'product_price_changed' : 'product_updated';
        AuditLog::create([
            'outlet_id' => $outletId,
            'user_id' => $request->user()->id,
            'action' => $action,
            'entity_type' => 'product',
            'entity_id' => $product->id,
            'old_value' => ['base_price' => $oldPrice],
            'new_value' => $product->toArray(),
            'ip_address' => $request->ip(),
        ]);
        return response()->json(['data' => $product->load(['variants', 'addons', 'stock'])]);
    }

    public function toggle(Request $request, $id) {
        $product = Product::where('outlet_id', $request->user()->outlet_id)->findOrFail($id);
        $product->update(['is_active' => !$product->is_active]);
        return response()->json(['data' => $product, 'is_active' => $product->is_active]);
    }
}

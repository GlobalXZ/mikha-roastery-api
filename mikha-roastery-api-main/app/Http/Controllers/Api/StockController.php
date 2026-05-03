<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class StockController extends Controller {
    public function index(Request $request) {
        $stocks = Stock::with('product')
            ->whereHas('product', fn($q) => $q->where('outlet_id', $request->user()->outlet_id))
            ->get();
        return response()->json(['data' => $stocks]);
    }

    public function update(Request $request, $id) {
        $request->validate([
            'quantity_change' => 'required|numeric',
            'movement_type' => 'required|in:restock,adjustment,waste',
            'notes' => 'nullable|string',
        ]);

        $stock = Stock::whereHas('product', fn($q) => $q->where('outlet_id', $request->user()->outlet_id))
            ->where('product_id', $id)
            ->firstOrFail();

        $change = $request->movement_type === 'waste'
            ? -abs($request->quantity_change)
            : $request->quantity_change;

        $before = $stock->quantity;
        $after = max(0, $before + $change);

        $stock->update(['quantity' => $after]);

        StockMovement::create([
            'outlet_id' => $request->user()->outlet_id,
            'product_id' => $id,
            'user_id' => $request->user()->id,
            'movement_type' => $request->movement_type,
            'quantity_before' => $before,
            'quantity_change' => $change,
            'quantity_after' => $after,
            'notes' => $request->notes,
        ]);

        AuditLog::create([
            'outlet_id' => $request->user()->outlet_id,
            'user_id' => $request->user()->id,
            'action' => 'stock_adjusted',
            'entity_type' => 'stock',
            'entity_id' => $stock->id,
            'old_value' => ['quantity' => $before],
            'new_value' => ['quantity' => $after],
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['data' => $stock->fresh('product')]);
    }

    public function movements(Request $request) {
        $movements = StockMovement::with('product', 'user')
            ->where('outlet_id', $request->user()->outlet_id)
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();
        return response()->json(['data' => $movements]);
    }

    public function lowStock(Request $request) {
        $stocks = Stock::with('product')
            ->whereHas('product', fn($q) => $q->where('outlet_id', $request->user()->outlet_id)->where('is_active', true))
            ->whereColumn('quantity', '<=', 'low_stock_threshold')
            ->get();
        return response()->json(['data' => $stocks]);
    }
}

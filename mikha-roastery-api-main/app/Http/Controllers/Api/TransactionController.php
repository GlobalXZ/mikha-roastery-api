<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller {
    public function index(Request $request) {
        $query = Transaction::with(['items', 'user'])
            ->where('outlet_id', $request->user()->outlet_id);
        if ($request->date) $query->whereDate('created_at', $request->date);
        if ($request->status) $query->where('status', $request->status);
        return response()->json(['data' => $query->orderByDesc('created_at')->limit(100)->get()]);
    }

    public function store(Request $request) {
        $request->validate([
            'items' => 'required|array|min:1',
            'payment_method' => 'required|in:cash,qris,transfer',
            'total' => 'required|numeric|min:0',
        ]);

        $outletId = $request->user()->outlet_id;

        DB::beginTransaction();
        try {
            $orderNumber = 'MR-' . date('Ymd') . '-' . strtoupper(Str::random(4));

            $transaction = Transaction::create([
                'outlet_id' => $outletId,
                'shift_id' => $request->shift_id,
                'user_id' => $request->user()->id,
                'order_number' => $orderNumber,
                'order_type' => $request->order_type ?? 'dine_in',
                'table_number' => $request->table_number,
                'status' => 'completed',
                'subtotal' => $request->subtotal ?? $request->total,
                'discount_amount' => $request->discount_amount ?? 0,
                'total' => $request->total,
                'payment_method' => $request->payment_method,
                'amount_paid' => $request->amount_paid,
                'change_amount' => $request->change_amount ?? 0,
                'customer_email' => $request->customer_email,
                'notes' => $request->notes,
                'is_synced' => true,
            ]);

            foreach ($request->items as $item) {
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'variant_id' => $item['variant_id'] ?? null,
                    'variant_name' => $item['variant_name'] ?? null,
                    'unit_price' => $item['unit_price'],
                    'quantity' => $item['quantity'],
                    'subtotal' => $item['subtotal'],
                    'addons' => $item['addons'] ?? [],
                ]);

                // Kurangi stok
                $stock = Stock::where('outlet_id', $outletId)
                    ->where('product_id', $item['product_id'])
                    ->first();
                if ($stock) {
                    $before = $stock->quantity;
                    $after = max(0, $before - $item['quantity']);
                    $stock->update(['quantity' => $after]);
                    StockMovement::create([
                        'outlet_id' => $outletId,
                        'product_id' => $item['product_id'],
                        'user_id' => $request->user()->id,
                        'transaction_id' => $transaction->id,
                        'movement_type' => 'sale',
                        'quantity_before' => $before,
                        'quantity_change' => -$item['quantity'],
                        'quantity_after' => $after,
                    ]);
                }
            }

            DB::commit();
            return response()->json(['data' => $transaction->load('items')], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Gagal membuat transaksi: ' . $e->getMessage()], 500);
        }
    }

    public function void(Request $request, $id) {
        $request->validate(['void_reason' => 'required|string']);
        $transaction = Transaction::where('outlet_id', $request->user()->outlet_id)
            ->where('status', 'completed')
            ->findOrFail($id);

        DB::beginTransaction();
        try {
            $transaction->update([
                'status' => 'voided',
                'voided_by' => $request->user()->id,
                'void_reason' => $request->void_reason,
                'voided_at' => now(),
            ]);

            // Kembalikan stok
            foreach ($transaction->items as $item) {
                $stock = Stock::where('outlet_id', $transaction->outlet_id)
                    ->where('product_id', $item->product_id)->first();
                if ($stock) {
                    $before = $stock->quantity;
                    $after = $before + $item->quantity;
                    $stock->update(['quantity' => $after]);
                    StockMovement::create([
                        'outlet_id' => $transaction->outlet_id,
                        'product_id' => $item->product_id,
                        'user_id' => $request->user()->id,
                        'transaction_id' => $transaction->id,
                        'movement_type' => 'void_return',
                        'quantity_before' => $before,
                        'quantity_change' => $item->quantity,
                        'quantity_after' => $after,
                    ]);
                }
            }

            AuditLog::create([
                'outlet_id' => $transaction->outlet_id,
                'user_id' => $request->user()->id,
                'action' => 'transaction_voided',
                'entity_type' => 'transaction',
                'entity_id' => $transaction->id,
                'new_value' => ['void_reason' => $request->void_reason],
                'ip_address' => $request->ip(),
            ]);

            DB::commit();
            return response()->json(['data' => $transaction->fresh()]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Gagal void transaksi'], 500);
        }
    }
}

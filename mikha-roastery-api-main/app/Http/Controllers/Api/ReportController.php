<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller {
    public function daily(Request $request) {
        $outletId = $request->user()->outlet_id;
        $date = $request->date ?? today()->toDateString();

        $transactions = Transaction::where('outlet_id', $outletId)
            ->whereDate('created_at', $date)
            ->where('status', 'completed')
            ->get();

        return response()->json(['data' => [
            'date' => $date,
            'total_revenue' => $transactions->sum('total'),
            'total_transactions' => $transactions->count(),
            'avg_order' => $transactions->count() > 0 ? $transactions->avg('total') : 0,
            'cash_revenue' => $transactions->where('payment_method', 'cash')->sum('total'),
            'qris_revenue' => $transactions->where('payment_method', 'qris')->sum('total'),
            'transfer_revenue' => $transactions->where('payment_method', 'transfer')->sum('total'),
        ]]);
    }

    public function weekly(Request $request) {
        $outletId = $request->user()->outlet_id;
        $data = DB::select("
            SELECT DATE(created_at) as date,
                   COUNT(*) as total_transactions,
                   SUM(total) as total_revenue
            FROM transactions
            WHERE outlet_id = ? AND status = 'completed'
              AND created_at >= NOW() - INTERVAL '7 days'
            GROUP BY DATE(created_at)
            ORDER BY date ASC
        ", [$outletId]);
        return response()->json(['data' => $data]);
    }

    public function topProducts(Request $request) {
        $outletId = $request->user()->outlet_id;
        $days = $request->days ?? 7;
        $data = DB::select("
            SELECT ti.product_name, ti.product_id,
                   SUM(ti.quantity) as total_qty,
                   SUM(ti.subtotal) as total_revenue
            FROM transaction_items ti
            JOIN transactions t ON ti.transaction_id = t.id
            WHERE t.outlet_id = ? AND t.status = 'completed'
              AND t.created_at >= NOW() - INTERVAL '" . intval($days) . " days'
            GROUP BY ti.product_id, ti.product_name
            ORDER BY total_revenue DESC
            LIMIT 10
        ", [$outletId]);
        return response()->json(['data' => $data]);
    }
}

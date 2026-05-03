<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Models\Transaction;
use Illuminate\Http\Request;

class ShiftController extends Controller {
    public function open(Request $request) {
        $request->validate(['opening_cash' => 'required|numeric|min:0']);
        $existing = Shift::where('outlet_id', $request->user()->outlet_id)
            ->where('status', 'open')->first();
        if ($existing) return response()->json(['message' => 'Shift sudah terbuka'], 400);
        $shift = Shift::create([
            'outlet_id' => $request->user()->outlet_id,
            'opened_by' => $request->user()->id,
            'status' => 'open',
            'opening_cash' => $request->opening_cash,
            'opened_at' => now(),
        ]);
        return response()->json(['data' => $shift], 201);
    }

    public function close(Request $request, $id) {
        $request->validate(['closing_cash' => 'required|numeric|min:0']);
        $shift = Shift::where('outlet_id', $request->user()->outlet_id)
            ->where('status', 'open')->findOrFail($id);
        $cashTransactions = Transaction::where('shift_id', $shift->id)
            ->where('status', 'completed')->where('payment_method', 'cash')->sum('total');
        $expected = $shift->opening_cash + $cashTransactions;
        $shift->update([
            'status' => 'closed',
            'closed_by' => $request->user()->id,
            'closing_cash' => $request->closing_cash,
            'expected_cash' => $expected,
            'cash_difference' => $request->closing_cash - $expected,
            'notes' => $request->notes,
            'closed_at' => now(),
        ]);
        return response()->json(['data' => $shift]);
    }

    public function current(Request $request) {
        $shift = Shift::where('outlet_id', $request->user()->outlet_id)
            ->where('status', 'open')->with('openedBy')->first();
        return response()->json(['data' => $shift]);
    }
}

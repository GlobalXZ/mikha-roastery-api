<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Exports\FullReportExport;
use App\Exports\DailySalesExport;
use App\Exports\StockExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;

class ExportController extends Controller
{
    public function fullReport(Request $request)
    {
        $outletId = $request->user()->outlet_id;
        $startDate = $request->start_date ?? now()->startOfMonth()->toDateString();
        $endDate = $request->end_date ?? now()->toDateString();
        $filename = 'laporan-mikha-roastery-' . $startDate . '-sd-' . $endDate . '.xlsx';

        return Excel::download(
            new FullReportExport($outletId, $startDate, $endDate),
            $filename
        );
    }

    public function transactions(Request $request)
    {
        $outletId = $request->user()->outlet_id;
        $startDate = $request->start_date ?? now()->toDateString();
        $endDate = $request->end_date ?? now()->toDateString();
        $filename = 'transaksi-' . $startDate . '.xlsx';

        return Excel::download(
            new DailySalesExport($outletId, $startDate, $endDate),
            $filename
        );
    }

    public function stock(Request $request)
    {
        $outletId = $request->user()->outlet_id;
        $filename = 'stok-mikha-roastery-' . now()->format('Y-m-d') . '.xlsx';

        return Excel::download(
            new StockExport($outletId),
            $filename
        );
    }
}

<?php

/**
 * MIKHA ROASTERY — Excel Export Setup Script
 * Jalankan dari folder mikha-roastery-api:
 * php setup-excel.php
 */

function writeFile($path, $content) {
    $dir = dirname($path);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    file_put_contents($path, $content);
    echo "✓ $path\n";
}

// ============================================================
// DAILY SALES EXPORT
// ============================================================
writeFile('app/Exports/DailySalesExport.php', '<?php
namespace App\Exports;
use App\Models\Transaction;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class DailySalesExport implements FromCollection, WithHeadings, WithTitle, WithStyles, ShouldAutoSize
{
    protected string $outletId;
    protected string $startDate;
    protected string $endDate;

    public function __construct(string $outletId, string $startDate, string $endDate)
    {
        $this->outletId = $outletId;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    public function collection()
    {
        return Transaction::with([\'items\', \'user\'])
            ->where(\'outlet_id\', $this->outletId)
            ->whereBetween(\'created_at\', [$this->startDate . \' 00:00:00\', $this->endDate . \' 23:59:59\'])
            ->where(\'status\', \'completed\')
            ->orderBy(\'created_at\')
            ->get()
            ->map(fn($t) => [
                \'Nomor Order\'      => $t->order_number,
                \'Tanggal\'          => $t->created_at->format(\'d/m/Y H:i\'),
                \'Tipe Order\'       => ucfirst(str_replace(\'_\', \' \', $t->order_type)),
                \'Kasir\'            => $t->user->name ?? \'-\',
                \'Item\'             => $t->items->map(fn($i) => $i->product_name . \' x\' . $i->quantity)->join(\', \'),
                \'Subtotal\'         => (float) $t->subtotal,
                \'Diskon\'           => (float) $t->discount_amount,
                \'Total\'            => (float) $t->total,
                \'Metode Bayar\'     => strtoupper($t->payment_method),
                \'Bayar\'            => (float) ($t->amount_paid ?? $t->total),
                \'Kembalian\'        => (float) $t->change_amount,
            ]);
    }

    public function headings(): array
    {
        return [
            \'Nomor Order\',
            \'Tanggal\',
            \'Tipe Order\',
            \'Kasir\',
            \'Item\',
            \'Subtotal (Rp)\',
            \'Diskon (Rp)\',
            \'Total (Rp)\',
            \'Metode Bayar\',
            \'Dibayar (Rp)\',
            \'Kembalian (Rp)\',
        ];
    }

    public function title(): string
    {
        return \'Transaksi\';
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                \'font\' => [\'bold\' => true, \'color\' => [\'rgb\' => \'FAF8F5\']],
                \'fill\' => [\'fillType\' => Fill::FILL_SOLID, \'startColor\' => [\'rgb\' => \'3D2B1F\']],
                \'alignment\' => [\'horizontal\' => Alignment::HORIZONTAL_CENTER],
            ],
        ];
    }
}
');

// ============================================================
// PRODUCT SALES EXPORT
// ============================================================
writeFile('app/Exports/ProductSalesExport.php', '<?php
namespace App\Exports;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class ProductSalesExport implements FromCollection, WithHeadings, WithTitle, WithStyles, ShouldAutoSize
{
    protected string $outletId;
    protected string $startDate;
    protected string $endDate;

    public function __construct(string $outletId, string $startDate, string $endDate)
    {
        $this->outletId = $outletId;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    public function collection()
    {
        $data = DB::select("
            SELECT
                ti.product_name AS \'Nama Produk\',
                SUM(ti.quantity) AS \'Total Terjual\',
                AVG(ti.unit_price) AS \'Harga Rata-rata\',
                SUM(ti.subtotal) AS \'Total Revenue\'
            FROM transaction_items ti
            JOIN transactions t ON ti.transaction_id = t.id
            WHERE t.outlet_id = ?
              AND t.status = \'completed\'
              AND DATE(t.created_at) BETWEEN ? AND ?
            GROUP BY ti.product_name
            ORDER BY SUM(ti.subtotal) DESC
        ", [$this->outletId, $this->startDate, $this->endDate]);

        return collect($data)->map(fn($p) => [
            \'Nama Produk\'     => $p->{"Nama Produk"},
            \'Total Terjual\'   => (int) $p->{"Total Terjual"},
            \'Harga Rata-rata\' => round((float) $p->{"Harga Rata-rata"}),
            \'Total Revenue\'   => (float) $p->{"Total Revenue"},
        ]);
    }

    public function headings(): array
    {
        return [\'Nama Produk\', \'Total Terjual (pcs)\', \'Harga Rata-rata (Rp)\', \'Total Revenue (Rp)\'];
    }

    public function title(): string { return \'Per Produk\'; }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                \'font\' => [\'bold\' => true, \'color\' => [\'rgb\' => \'FAF8F5\']],
                \'fill\' => [\'fillType\' => Fill::FILL_SOLID, \'startColor\' => [\'rgb\' => \'3D2B1F\']],
                \'alignment\' => [\'horizontal\' => Alignment::HORIZONTAL_CENTER],
            ],
        ];
    }
}
');

// ============================================================
// STOCK EXPORT
// ============================================================
writeFile('app/Exports/StockExport.php', '<?php
namespace App\Exports;
use App\Models\Stock;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class StockExport implements FromCollection, WithHeadings, WithTitle, WithStyles, ShouldAutoSize
{
    protected string $outletId;

    public function __construct(string $outletId)
    {
        $this->outletId = $outletId;
    }

    public function collection()
    {
        return Stock::with(\'product.category\')
            ->where(\'outlet_id\', $this->outletId)
            ->get()
            ->map(fn($s) => [
                \'Nama Produk\'  => $s->product->name ?? \'-\',
                \'Kategori\'     => $s->product->category->name ?? \'-\',
                \'Stok\'         => (float) $s->quantity,
                \'Satuan\'       => $s->unit,
                \'Threshold\'    => (float) $s->low_stock_threshold,
                \'Status\'       => $s->quantity <= $s->low_stock_threshold ? \'Menipis\' : \'Aman\',
                \'Update\'       => $s->updated_at->format(\'d/m/Y H:i\'),
            ]);
    }

    public function headings(): array
    {
        return [\'Nama Produk\', \'Kategori\', \'Stok\', \'Satuan\', \'Threshold\', \'Status\', \'Terakhir Update\'];
    }

    public function title(): string { return \'Stok\'; }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                \'font\' => [\'bold\' => true, \'color\' => [\'rgb\' => \'FAF8F5\']],
                \'fill\' => [\'fillType\' => Fill::FILL_SOLID, \'startColor\' => [\'rgb\' => \'3D2B1F\']],
            ],
        ];
    }
}
');

// ============================================================
// MULTI-SHEET FULL REPORT EXPORT
// ============================================================
writeFile('app/Exports/FullReportExport.php', '<?php
namespace App\Exports;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class FullReportExport implements WithMultipleSheets
{
    use Exportable;

    protected string $outletId;
    protected string $startDate;
    protected string $endDate;

    public function __construct(string $outletId, string $startDate, string $endDate)
    {
        $this->outletId = $outletId;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    public function sheets(): array
    {
        return [
            new DailySalesExport($this->outletId, $this->startDate, $this->endDate),
            new ProductSalesExport($this->outletId, $this->startDate, $this->endDate),
            new StockExport($this->outletId),
        ];
    }
}
');

// ============================================================
// EXPORT CONTROLLER
// ============================================================
writeFile('app/Http/Controllers/Api/ExportController.php', '<?php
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
        $filename = \'laporan-mikha-roastery-\' . $startDate . \'-sd-\' . $endDate . \'.xlsx\';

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
        $filename = \'transaksi-\' . $startDate . \'.xlsx\';

        return Excel::download(
            new DailySalesExport($outletId, $startDate, $endDate),
            $filename
        );
    }

    public function stock(Request $request)
    {
        $outletId = $request->user()->outlet_id;
        $filename = \'stok-mikha-roastery-\' . now()->format(\'Y-m-d\') . \'.xlsx\';

        return Excel::download(
            new StockExport($outletId),
            $filename
        );
    }
}
');

// ============================================================
// UPDATE ROUTES
// ============================================================
$apiRoutes = file_get_contents('routes/api.php');
if (strpos($apiRoutes, 'ExportController') === false) {
    $apiRoutes = str_replace(
        "use App\Http\Controllers\Api\NotificationController;",
        "use App\Http\Controllers\Api\NotificationController;\nuse App\Http\Controllers\Api\ExportController;",
        $apiRoutes
    );
    $apiRoutes = str_replace(
        "    Route::post('notifications/test', [NotificationController::class, 'testEmail']);",
        "    Route::post('notifications/test', [NotificationController::class, 'testEmail']);\n\n    // Excel Export\n    Route::get('export/full-report', [ExportController::class, 'fullReport']);\n    Route::get('export/transactions', [ExportController::class, 'transactions']);\n    Route::get('export/stock', [ExportController::class, 'stock']);",
        $apiRoutes
    );
    file_put_contents('routes/api.php', $apiRoutes);
    echo "✓ routes/api.php (export routes ditambahkan)\n";
}

echo "\n✅ Excel export setup selesai!\n";
echo "Test di browser:\n";
echo "GET http://127.0.0.1:8000/api/export/full-report\n";

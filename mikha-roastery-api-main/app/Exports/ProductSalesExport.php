<?php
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
                ti.product_name,
                SUM(ti.quantity) AS total_terjual,
                AVG(ti.unit_price) AS harga_rata,
                SUM(ti.subtotal) AS total_revenue
            FROM transaction_items ti
            JOIN transactions t ON ti.transaction_id = t.id
            WHERE t.outlet_id = ?
              AND t.status = 'completed'
              AND DATE(t.created_at) BETWEEN ? AND ?
            GROUP BY ti.product_name
            ORDER BY SUM(ti.subtotal) DESC
        ", [$this->outletId, $this->startDate, $this->endDate]);

        return collect($data)->map(fn($p) => [
            'Nama Produk'     => $p->product_name,
            'Total Terjual'   => (int) $p->total_terjual,
            'Harga Rata-rata' => round((float) $p->harga_rata),
            'Total Revenue'   => (float) $p->total_revenue,
        ]);
    }

    public function headings(): array
    {
        return ['Nama Produk', 'Total Terjual (pcs)', 'Harga Rata-rata (Rp)', 'Total Revenue (Rp)'];
    }

    public function title(): string { return 'Per Produk'; }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FAF8F5']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '3D2B1F']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
        ];
    }
}

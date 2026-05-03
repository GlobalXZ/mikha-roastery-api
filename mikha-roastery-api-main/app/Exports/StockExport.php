<?php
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
        return Stock::with('product.category')
            ->where('outlet_id', $this->outletId)
            ->get()
            ->map(fn($s) => [
                'Nama Produk'  => $s->product->name ?? '-',
                'Kategori'     => $s->product->category->name ?? '-',
                'Stok'         => (float) $s->quantity,
                'Satuan'       => $s->unit,
                'Threshold'    => (float) $s->low_stock_threshold,
                'Status'       => $s->quantity <= $s->low_stock_threshold ? 'Menipis' : 'Aman',
                'Update'       => $s->updated_at->format('d/m/Y H:i'),
            ]);
    }

    public function headings(): array
    {
        return ['Nama Produk', 'Kategori', 'Stok', 'Satuan', 'Threshold', 'Status', 'Terakhir Update'];
    }

    public function title(): string { return 'Stok'; }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FAF8F5']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '3D2B1F']],
            ],
        ];
    }
}

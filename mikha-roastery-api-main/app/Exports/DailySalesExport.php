<?php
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
        return Transaction::with(['items', 'user'])
            ->where('outlet_id', $this->outletId)
            ->whereBetween('created_at', [$this->startDate . ' 00:00:00', $this->endDate . ' 23:59:59'])
            ->where('status', 'completed')
            ->orderBy('created_at')
            ->get()
            ->map(fn($t) => [
                'Nomor Order'      => $t->order_number,
                'Tanggal'          => $t->created_at->format('d/m/Y H:i'),
                'Tipe Order'       => ucfirst(str_replace('_', ' ', $t->order_type)),
                'Kasir'            => $t->user->name ?? '-',
                'Item'             => $t->items->map(fn($i) => $i->product_name . ' x' . $i->quantity)->join(', '),
                'Subtotal'         => (float) $t->subtotal,
                'Diskon'           => (float) $t->discount_amount,
                'Total'            => (float) $t->total,
                'Metode Bayar'     => strtoupper($t->payment_method),
                'Bayar'            => (float) ($t->amount_paid ?? $t->total),
                'Kembalian'        => (float) $t->change_amount,
            ]);
    }

    public function headings(): array
    {
        return [
            'Nomor Order',
            'Tanggal',
            'Tipe Order',
            'Kasir',
            'Item',
            'Subtotal (Rp)',
            'Diskon (Rp)',
            'Total (Rp)',
            'Metode Bayar',
            'Dibayar (Rp)',
            'Kembalian (Rp)',
        ];
    }

    public function title(): string
    {
        return 'Transaksi';
    }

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

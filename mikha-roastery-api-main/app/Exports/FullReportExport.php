<?php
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

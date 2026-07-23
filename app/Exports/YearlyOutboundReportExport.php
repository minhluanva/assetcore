<?php

namespace App\Exports;

use App\Models\WarehouseOutbound;
use App\Models\Assignment;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Illuminate\Support\Carbon;

class YearlyOutboundReportExport implements WithMultipleSheets
{
    protected string $year;
    protected array $consumablesData;
    protected array $assetsData;

    public function __construct(string $year, array $consumablesData, array $assetsData)
    {
        $this->year = $year;
        $this->consumablesData = $consumablesData;
        $this->assetsData = $assetsData;
    }

    public function sheets(): array
    {
        $sheets = [];

        // Create sheet for Consumables
        $sheets[] = new YearlyConsumablesSheet($this->year, $this->consumablesData);
        
        // Create sheet for Assets
        $sheets[] = new YearlyAssetsSheet($this->year, $this->assetsData);

        return $sheets;
    }
}

class YearlyConsumablesSheet implements \Maatwebsite\Excel\Concerns\FromArray, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithTitle, \Maatwebsite\Excel\Concerns\WithStyles, \Maatwebsite\Excel\Concerns\WithColumnWidths
{
    protected string $year;
    protected array $data;

    public function __construct(string $year, array $data)
    {
        $this->year = $year;
        $this->data = $data;
    }

    public function array(): array
    {
        $exportData = [];
        $yearTotalQty = 0;
        $yearTotalCost = 0;

        foreach ($this->data as $monthData) {
            $exportData[] = ['THÁNG ' . $monthData['month']];
            $exportData[] = ['Loại Thiết Bị', 'Mã Model', 'Số Lượng', 'Tổng Giá Trị (₫)'];
            
            foreach ($monthData['items'] as $item) {
                $exportData[] = [
                    $item['type'],
                    $item['model'],
                    $item['quantity'],
                    $item['cost']
                ];
            }
            
            $exportData[] = ['Tổng Tháng ' . $monthData['month'], '', $monthData['total_quantity'], $monthData['total_cost']];
            $exportData[] = [];
            
            $yearTotalQty += $monthData['total_quantity'];
            $yearTotalCost += $monthData['total_cost'];
        }

        $exportData[] = ['TỔNG KẾT NĂM ' . $this->year, '', $yearTotalQty, $yearTotalCost];

        return $exportData;
    }

    public function headings(): array
    {
        return [
            ['BÁO CÁO XUẤT KHO CONSUMABLES NĂM ' . $this->year],
            ['Ngày xuất: ' . now()->format('d/m/Y H:i')],
            []
        ];
    }

    public function title(): string
    {
        return 'Consumables';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 30,
            'B' => 25,
            'C' => 15,
            'D' => 20,
        ];
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();
        
        $sheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4']
            ],
            'font' => ['color' => ['rgb' => 'FFFFFF']]
        ]);

        $sheet->mergeCells('A1:D1');
        $sheet->getStyle('C:D')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
    }
}

class YearlyAssetsSheet implements \Maatwebsite\Excel\Concerns\FromArray, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithTitle, \Maatwebsite\Excel\Concerns\WithStyles, \Maatwebsite\Excel\Concerns\WithColumnWidths
{
    protected string $year;
    protected array $data;

    public function __construct(string $year, array $data)
    {
        $this->year = $year;
        $this->data = $data;
    }

    public function array(): array
    {
        $exportData = [];
        $yearTotalAssets = 0;

        foreach ($this->data as $monthData) {
            $exportData[] = ['THÁNG ' . $monthData['month']];
            $exportData[] = ['Loại Asset', 'Brand', 'Model', 'Số Lượng'];
            
            foreach ($monthData['items'] as $item) {
                $exportData[] = [
                    ucfirst($item['type']),
                    $item['brand'],
                    $item['model'],
                    $item['count']
                ];
            }
            
            $exportData[] = ['Tổng Tháng ' . $monthData['month'], '', '', $monthData['total_count']];
            $exportData[] = [];
            
            $yearTotalAssets += $monthData['total_count'];
        }

        $exportData[] = ['TỔNG KẾT NĂM ' . $this->year, '', '', $yearTotalAssets];

        return $exportData;
    }

    public function headings(): array
    {
        return [
            ['BÁO CÁO XUẤT KHO ASSETS NĂM ' . $this->year],
            ['Ngày xuất: ' . now()->format('d/m/Y H:i')],
            []
        ];
    }

    public function title(): string
    {
        return 'Assets';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 20,
            'B' => 25,
            'C' => 25,
            'D' => 15,
        ];
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();
        
        $sheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '70AD47']
            ],
            'font' => ['color' => ['rgb' => 'FFFFFF']]
        ]);

        $sheet->mergeCells('A1:D1');
        $sheet->getStyle('D')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
    }
}


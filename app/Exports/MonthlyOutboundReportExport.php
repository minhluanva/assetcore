<?php

namespace App\Exports;

use App\Models\WarehouseOutbound;
use App\Models\Assignment;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Illuminate\Support\Carbon;

class MonthlyOutboundReportExport implements FromArray, WithHeadings, WithTitle, WithStyles, WithColumnWidths
{
    protected string $month;
    protected array $consumablesData;
    protected array $assetsData;

    public function __construct(string $month, array $consumablesData, array $assetsData)
    {
        $this->month = $month;
        $this->consumablesData = $consumablesData;
        $this->assetsData = $assetsData;
    }

    public function array(): array
    {
        $data = [];

        // Consumables section
        if (!empty($this->consumablesData)) {
            $data[] = ['CONSUMABLES MANAGEMENT'];
            $data[] = ['Loại Thiết Bị', 'Mã Model', 'Tổng Số Lượng', 'Tổng Giá Trị (₫)'];
            
            $totalQty = 0;
            $totalCost = 0;
            foreach ($this->consumablesData as $item) {
                $data[] = [
                    $item['type'],
                    $item['model'],
                    $item['total_quantity'],
                    $item['total_cost']
                ];
                $totalQty += $item['total_quantity'];
                $totalCost += $item['total_cost'];
            }
            $data[] = ['TỔNG CỘNG', '', $totalQty, $totalCost];
            $data[] = []; // Empty row
        }

        // Assets section
        if (!empty($this->assetsData)) {
            $data[] = ['MANAGE ASSETS'];
            $data[] = ['Loại Asset', 'Brand', 'Model', 'Số Lượng'];
            
            $totalAssets = 0;
            foreach ($this->assetsData as $item) {
                $data[] = [
                    ucfirst($item['type']),
                    $item['brand'],
                    $item['model'],
                    $item['total_count']
                ];
                $totalAssets += $item['total_count'];
            }
            $data[] = ['TỔNG CỘNG', '', '', $totalAssets];
        }

        return $data;
    }

    public function headings(): array
    {
        return [
            ['BÁO CÁO XUẤT KHO THÁNG ' . $this->month],
            ['Ngày xuất: ' . now()->format('d/m/Y H:i')],
            []
        ];
    }

    public function title(): string
    {
        return 'Tháng ' . $this->month;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 25,
            'B' => 25,
            'C' => 20,
            'D' => 20,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();
        
        // Style header
        $sheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4']
            ],
            'font' => ['color' => ['rgb' => 'FFFFFF']]
        ]);

        $sheet->mergeCells('A1:D1');

        // Find section headers and style them
        foreach ($sheet->getRowIterator() as $row) {
            $cellValue = $sheet->getCell('A' . $row->getRowIndex())->getValue();
            if (in_array($cellValue, ['CONSUMABLES MANAGEMENT', 'MANAGE ASSETS'])) {
                $sheet->getStyle('A' . $row->getRowIndex() . ':D' . $row->getRowIndex())->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'D9E1F2']
                    ]
                ]);
            }
            
            // Style total rows
            if (strpos($cellValue ?? '', 'TỔNG CỘNG') !== false) {
                $sheet->getStyle('A' . $row->getRowIndex() . ':D' . $row->getRowIndex())->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FFE699']
                    ]
                ]);
            }
        }

        // Style column headers
        $sheet->getStyle('A3:D3')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E7E6E6']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                ],
            ],
        ]);

        // Add borders to all data cells
        $sheet->getStyle('A3:D' . $lastRow)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                ],
            ],
        ]);

        // Right align numbers
        $sheet->getStyle('C:D')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }
}


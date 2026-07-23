<?php

namespace App\Services\Excel;

use App\Models\Material;
use App\Models\WarehouseInbound;
use App\Models\WarehouseOutbound;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialStockTemplateExport
{
    protected Spreadsheet $spreadsheet;
    protected Worksheet $sheet;
    protected Collection $materials;

    // Map placeholder → giá trị data
    protected array $colMap = []; // ['{{prev_stock}}' => 'E', ...]

    public function __construct(protected string $month)
    {
        // Lấy tất cả materials có nhập trong các tháng tính đến tháng hiện tại
        $inboundMaterialIds = WarehouseInbound::whereIn(
            'warehouse_month',
            $this->getAllMonthsUpTo($this->month)
        )->pluck('material_id')->unique();

        $this->materials = Material::whereIn('id', $inboundMaterialIds)
            ->orderBy('material_code')
            ->get();
    }

    protected function templatePath(): string
    {
        return storage_path('app/templates/bao_cao_ton_kho.xlsx');
    }

    /**
     * Lấy tất cả tháng từ đầu năm đến tháng hiện tại
     * VD: '03/2026' → ['01/2026', '02/2026', '03/2026']
     */
    protected function getAllMonthsUpTo(string $month): array
    {
        [$m, $y] = explode('/', $month);
        $months = [];
        for ($i = 1; $i <= (int)$m; $i++) {
            $months[] = str_pad($i, 2, '0', STR_PAD_LEFT) . '/' . $y;
        }
        return $months;
    }

    /**
     * Lấy các tháng trước tháng hiện tại
     * VD: '03/2026' → ['01/2026', '02/2026']
     */
    protected function getPrevMonths(string $month): array
    {
        [$m, $y] = explode('/', $month);
        $months = [];
        for ($i = 1; $i < (int)$m; $i++) {
            $months[] = str_pad($i, 2, '0', STR_PAD_LEFT) . '/' . $y;
        }
        return $months;
    }

    public function process(): static
    {
        $this->spreadsheet = IOFactory::load($this->templatePath());
        $this->sheet = $this->spreadsheet->getActiveSheet();

        $this->replacePlaceholders();
        $this->buildColMap();
        $this->fillRows();

        return $this;
    }

    /**
     * Bước 1: Replace placeholder header đơn lẻ
     */
    protected function replacePlaceholders(): void
    {
        $data = [
            'report_month' => $this->month,
        ];

        foreach ($this->sheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $value = $cell->getValue();
                if (!is_string($value) || !str_contains($value, '{{')) continue;

                // Bỏ qua placeholder dòng data và tổng
                if (str_contains($value, '{{start_data}}')   ||
                    str_contains($value, '{{material_')      ||
                    str_contains($value, '{{unit}}')         ||
                    str_contains($value, '{{prev_stock}}')   ||
                    str_contains($value, '{{inbound_qty}}')  ||
                    str_contains($value, '{{outbound_qty}}') ||
                    str_contains($value, '{{total_stock}}')  ||
                    str_contains($value, '{{actual_stock}}') ||
                    str_contains($value, '{{sum_')
                ) continue;

                foreach ($data as $key => $val) {
                    $value = str_replace('{{' . $key . '}}', $val ?? '', $value);
                }
                $cell->setValue($value);
            }
        }
    }

    /**
     * Bước 2: Build map placeholder → tên cột
     * Quét dòng data → lưu vị trí từng placeholder
     */
    protected function buildColMap(): void
    {
        $dataRowIndex = $this->findRowContaining('{{start_data}}');
        if (!$dataRowIndex) return;

        $placeholders = [
            '{{start_data}}',
            '{{material_name}}',
            '{{material_code}}',
            '{{unit}}',
            '{{prev_stock}}',
            '{{inbound_qty}}',
            '{{outbound_qty}}',
            '{{total_stock}}',
            '{{actual_stock}}',
        ];

        foreach ($placeholders as $placeholder) {
            $col = $this->findColContaining($placeholder, $dataRowIndex);
            if ($col) {
                $this->colMap[$placeholder] = $col;
            }
        }

        // Tìm placeholder dòng TỔNG
        $totalRowIndex = $this->findRowContaining('{{sum_prev_stock}}');
        if ($totalRowIndex) {
            $sumPlaceholders = [
                '{{sum_prev_stock}}',
                '{{sum_inbound_qty}}',
                '{{sum_outbound_qty}}',
                '{{sum_total_stock}}',
            ];
            foreach ($sumPlaceholders as $placeholder) {
                $col = $this->findColContaining($placeholder, $totalRowIndex);
                if ($col) {
                    $this->colMap[$placeholder] = $col;
                }
            }
        }
    }

    /**
     * Bước 3: Clone dòng và fill data
     */
    protected function fillRows(): void
    {
        $dataRowIndex  = $this->findRowContaining('{{start_data}}');
        $totalRowIndex = $this->findRowContaining('{{sum_prev_stock}}');

        if (!$dataRowIndex || !$totalRowIndex) return;

        $totalMaterials = $this->materials->count();
        $prevMonths     = $this->getPrevMonths($this->month);

        $sumPrevStock   = 0;
        $sumInboundQty  = 0;
        $sumOutboundQty = 0;
        $sumTotalStock  = 0;

        foreach ($this->materials as $index => $material) {
            $currentRow = $dataRowIndex + $index;

            if ($index > 0) {
                $this->sheet->insertNewRowBefore($currentRow);
                $this->copyRowStyle($dataRowIndex, $currentRow);
            }

            // Tính tồn tháng trước
            $prevInbound  = WarehouseInbound::where('material_id', $material->id)
                ->whereIn('warehouse_month', $prevMonths)
                ->sum('quantity');
            $prevOutbound = WarehouseOutbound::active()
                ->where('material_id', $material->id)
                ->whereIn('outbound_month', $prevMonths)
                ->sum('quantity');
            $prevStock    = $prevInbound - $prevOutbound;

            // Tính nhập tháng này
            $inboundQty = WarehouseInbound::where('material_id', $material->id)
                ->where('warehouse_month', $this->month)
                ->sum('quantity');

            // Tính xuất tháng này
            $outboundQty = WarehouseOutbound::active()
                ->where('material_id', $material->id)
                ->where('outbound_month', $this->month)
                ->sum('quantity');

            // Tính tồn kho = tồn trước + nhập - xuất
            $totalStock = $prevStock + $inboundQty - $outboundQty;

            // Fill vào ô theo placeholder
            $this->fillCell($currentRow, '{{start_data}}',    $index + 1);
            $this->fillCell($currentRow, '{{material_name}}', $material->material_name ?? '');
            $this->fillCell($currentRow, '{{material_code}}', $material->material_code ?? '');
            $this->fillCell($currentRow, '{{unit}}',          $material->unit ?? '');
            $this->fillInt($currentRow,  '{{prev_stock}}',    $prevStock);
            $this->fillInt($currentRow,  '{{inbound_qty}}',   $inboundQty);
            $this->fillInt($currentRow,  '{{outbound_qty}}',  $outboundQty);
            $this->fillInt($currentRow,  '{{total_stock}}',   $totalStock);
            $this->fillCell($currentRow, '{{actual_stock}}',  ''); // Tự nhập

            // Cộng tổng
            $sumPrevStock   += $prevStock;
            $sumInboundQty  += $inboundQty;
            $sumOutboundQty += $outboundQty;
            $sumTotalStock  += $totalStock;
        }

        // Fill dòng TỔNG
        $totalRow = $dataRowIndex + $totalMaterials;
        $this->fillInt($totalRow, '{{sum_prev_stock}}',   $sumPrevStock);
        $this->fillInt($totalRow, '{{sum_inbound_qty}}',  $sumInboundQty);
        $this->fillInt($totalRow, '{{sum_outbound_qty}}', $sumOutboundQty);
        $this->fillInt($totalRow, '{{sum_total_stock}}',  $sumTotalStock);
    }

    /**
     * Fill cell theo placeholder
     */
    protected function fillCell(int $row, string $placeholder, mixed $value): void
    {
        $col = $this->colMap[$placeholder] ?? null;
        if (!$col) return;
        $this->sheet->getCell($col . $row)->setValue($value);
    }

    /**
     * Fill số nguyên theo placeholder
     */
    protected function fillInt(int $row, string $placeholder, mixed $value): void
    {
        $col = $this->colMap[$placeholder] ?? null;
        if (!$col) return;
        $cell = $this->sheet->getCell($col . $row);
        $cell->setValue($value > 0 ? (int)$value : '-');
        $this->sheet->getStyle($col . $row)
            ->getNumberFormat()
            ->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_NUMBER);
    }

    /**
     * Tìm dòng chứa placeholder
     */
    protected function findRowContaining(string $placeholder): ?int
    {
        foreach ($this->sheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                if (is_string($cell->getValue()) && str_contains($cell->getValue(), $placeholder)) {
                    return $row->getRowIndex();
                }
            }
        }
        return null;
    }

    /**
     * Tìm cột chứa placeholder trong 1 dòng cụ thể
     */
    protected function findColContaining(string $placeholder, int $rowIndex): ?string
    {
        foreach ($this->sheet->getRowIterator($rowIndex, $rowIndex) as $row) {
            foreach ($row->getCellIterator() as $cell) {
                if (is_string($cell->getValue()) && str_contains($cell->getValue(), $placeholder)) {
                    return $cell->getColumn();
                }
            }
        }
        return null;
    }

    protected function copyRowStyle(int $fromRow, int $toRow): void
    {
        foreach ($this->sheet->getColumnIterator() as $column) {
            $colIndex = $column->getColumnIndex();
            $fromCell = $this->sheet->getCell($colIndex . $fromRow);
            $toCell   = $this->sheet->getCell($colIndex . $toRow);
            $toCell->setValue($fromCell->getValue());
            $toCell->setXfIndex($fromCell->getXfIndex());
        }
        $this->sheet->getRowDimension($toRow)
            ->setRowHeight($this->sheet->getRowDimension($fromRow)->getRowHeight());
    }

    public function download(string $filename): StreamedResponse
    {
        $this->process();

        $writer = IOFactory::createWriter($this->spreadsheet, 'Xlsx');

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
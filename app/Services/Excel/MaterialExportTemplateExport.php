<?php

namespace App\Services\Excel;

use App\Models\WarehouseOutbound;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialExportTemplateExport
{
    protected Spreadsheet $spreadsheet;
    protected Worksheet $sheet;
    protected Collection $outbounds;
    protected Collection $receipts;
    protected Collection $materials;

    // Tọa độ cột cố định (index số, không dùng chữ cái)
    const COL_STT = 1; // A
    const COL_MATERIAL_CODE = 2; // B
    const COL_MATERIAL_NAME = 3; // C
    const COL_UNIT = 4; // D
    const COL_RECEIPT_START = 5; // E ← bắt đầu cột động

    /**
     * @param string $month  The outbound month (MM/YYYY)
     * @param array|null $selectedGroups  Optional list of group criteria to filter.
     *   Each group: ['peripheral_type_id' => X, 'material_id' => Y, 'user_id' => Z, 'outbound_month' => '04/2026']
     *   If null, exports ALL records for the month.
     */
    public function __construct(protected string $month, protected ?array $selectedGroups = null)
    {
        $query = WarehouseOutbound::active()
            ->with(['material'])
            ->where('outbound_month', $this->month)
            ->orderBy('outbound_date')
            ->orderBy('warehouse_outbound');

        // If specific groups selected, filter to only those groups
        if ($this->selectedGroups !== null && count($this->selectedGroups) > 0) {
            $query->where(function ($q) {
                foreach ($this->selectedGroups as $group) {
                    $q->orWhere(function ($sub) use ($group) {
                        $sub->where('peripheral_type_id', $group['peripheral_type_id'])
                            ->where('user_id', $group['user_id'])
                            ->where('outbound_month', $group['outbound_month'])
                            ->where('status', 'active'); // ✅ thêm vào đây
                        if (!empty($group['material_id'])) {
                            $sub->where('material_id', $group['material_id']);
                        } else {
                            $sub->whereNull('material_id');
                        }
                    });
                }
            });
        }

        $this->outbounds = $query->get();

        $this->receipts = $this->outbounds
            ->unique('warehouse_outbound')
            ->values();

        $this->materials = $this->outbounds
            ->unique(fn($r) => $r->material_id . '_' . $r->department)
            ->values();
    }

    protected function templatePath(): string
    {
        return storage_path('app/templates/bang_ke_xuat_kho.xlsx');
    }

    public function process(): static
    {
        $this->spreadsheet = IOFactory::load($this->templatePath());
        $this->sheet = $this->spreadsheet->getActiveSheet();

        $this->replacePlaceholders();
        $this->buildMatrix();

        return $this;
    }

    /**
     * Helper: lấy chữ cái cột từ index số
     */
    protected function col(int $index): string
    {
        return Coordinate::stringFromColumnIndex($index);
    }

    /**
     * Helper: fill cell theo index số
     */
    protected function fillByIndex(int $row, int $colIndex, mixed $value): void
    {
        $this->sheet->getCell($this->col($colIndex) . $row)->setValue($value);
    }

    /**
     * Bước 1: Replace placeholder đơn lẻ ở header
     */
    protected function replacePlaceholders(): void
    {
        $data = [
            'month' => 'THÁNG ' . $this->month,
            'reason' => 'Xuất cho sản xuất',
            'warehouse' => 'Matsuya R&D Việt Nam',
        ];

        foreach ($this->sheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $value = $cell->getValue();
                if (!is_string($value) || !str_contains($value, '{{'))
                    continue;

                // Bỏ qua placeholder động
                if (
                    str_contains($value, '{{col_receipt}}') ||
                    str_contains($value, '{{col_date}}') ||
                    str_contains($value, '{{col_qty}}') ||
                    str_contains($value, '{{total_col}}') ||
                    str_contains($value, '{{total_qty}}') ||
                    str_contains($value, '{{grand_total}}') ||
                    str_contains($value, '{{row_data}}') ||
                    str_contains($value, '{{material_code}}') ||
                    str_contains($value, '{{material_name}}') ||
                    str_contains($value, '{{unit}}') ||
                    str_contains($value, '{{department}}')
                )
                    continue;

                foreach ($data as $key => $val) {
                    $value = str_replace('{{' . $key . '}}', $val ?? '', $value);
                }
                $cell->setValue($value);
            }
        }
    }

    /**
     * Bước 2: Build ma trận 2 chiều
     */
    protected function buildMatrix(): void
    {
        $headerRowIndex = $this->findRowContaining('{{col_receipt}}');
        $dateRowIndex = $this->findRowContaining('{{col_date}}');
        $dataRowIndex = $this->findRowContaining('{{row_data}}');
        $totalRowIndex = $this->findRowContaining('{{total_col}}');

        if (!$headerRowIndex || !$dataRowIndex || !$totalRowIndex)
            return;

        $totalMaterials = $this->materials->count();
        $totalReceipts = $this->receipts->count();

        // --- Clone cột ngang theo phiếu xuất ---
        $receiptStartCol = self::COL_RECEIPT_START;

        for ($i = 0; $i < $totalReceipts; $i++) {
            $currentColIndex = $receiptStartCol + $i;
            $currentCol = $this->col($currentColIndex);

            if ($i > 0) {
                $this->sheet->insertNewColumnBefore($currentCol);
                $this->copyColumnStyle($this->col($receiptStartCol), $currentCol);
            }

            $receipt = $this->receipts[$i];

            // Fill mã phiếu và ngày
            $this->sheet->getCell($currentCol . $headerRowIndex)
                ->setValue($receipt->warehouse_outbound);
            $this->sheet->getCell($currentCol . $dateRowIndex)
                ->setValue((int) $receipt->outbound_date?->format('d'));
        }

        // Cột TOTAL và BỘ PHẬN (tự động dịch phải sau khi insert cột)
        $totalColIndex = $receiptStartCol + $totalReceipts;
        $deptColIndex = $totalColIndex + 1;

        // --- Clone dòng dọc theo mặt hàng + bộ phận ---
        for ($i = 0; $i < $totalMaterials; $i++) {
            $currentRow = $dataRowIndex + $i;
            $record = $this->materials[$i];

            if ($i > 0) {
                $this->sheet->insertNewRowBefore($currentRow);
                $this->copyRowStyle($dataRowIndex, $currentRow);
            }

            $material = $record->material;
            $department = $record->department;

            // Fill thông tin mặt hàng
            $this->fillByIndex($currentRow, self::COL_STT, $i + 1);
            $this->fillByIndex($currentRow, self::COL_MATERIAL_CODE, $material?->material_code ?? '');
            $this->fillByIndex($currentRow, self::COL_MATERIAL_NAME, $material?->material_name ?? '');
            $this->fillByIndex($currentRow, self::COL_UNIT, $material?->unit ?? '');

            // Fill số lượng từng phiếu
            $rowTotal = 0;
            for ($j = 0; $j < $totalReceipts; $j++) {
                $receipt = $this->receipts[$j];
                $colIndex = $receiptStartCol + $j;

                $qty = $this->outbounds
                    ->where('warehouse_outbound', $receipt->warehouse_outbound)
                    ->where('material_id', $record->material_id)
                    ->where('department', $department)
                    ->sum('quantity');

                $this->fillByIndex($currentRow, $colIndex, $qty > 0 ? (int) $qty : '');
                $rowTotal += $qty;
            }

            // Fill TOTAL và BỘ PHẬN
            $this->fillByIndex($currentRow, $totalColIndex, (int) $rowTotal);
            $this->fillByIndex($currentRow, $deptColIndex, $department);
        }

        // --- Dòng TỔNG ---
        $totalRow = $dataRowIndex + $totalMaterials;

        for ($j = 0; $j < $totalReceipts; $j++) {
            $receipt = $this->receipts[$j];
            $colIndex = $receiptStartCol + $j;

            $colTotal = $this->outbounds
                ->where('warehouse_outbound', $receipt->warehouse_outbound)
                ->sum('quantity');

            $this->fillByIndex($totalRow, $colIndex, (int) $colTotal);
        }

        $grandTotal = $this->outbounds->sum('quantity');
        $this->fillByIndex($totalRow, $totalColIndex, (int) $grandTotal);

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

    protected function copyColumnStyle(string $fromCol, string $toCol): void
    {
        $maxRow = $this->sheet->getHighestRow();
        for ($row = 1; $row <= $maxRow; $row++) {
            $fromCell = $this->sheet->getCell($fromCol . $row);
            $toCell = $this->sheet->getCell($toCol . $row);
            $toCell->setValue($fromCell->getValue());
            $toCell->setXfIndex($fromCell->getXfIndex());
        }
        $this->sheet->getColumnDimension($toCol)
            ->setWidth($this->sheet->getColumnDimension($fromCol)->getWidth());
    }

    protected function copyRowStyle(int $fromRow, int $toRow): void
    {
        foreach ($this->sheet->getColumnIterator() as $column) {
            $colIndex = $column->getColumnIndex();
            $fromCell = $this->sheet->getCell($colIndex . $fromRow);
            $toCell = $this->sheet->getCell($colIndex . $toRow);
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
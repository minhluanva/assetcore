<?php

namespace App\Services\Excel;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

abstract class ExcelTemplateProcessor
{
    protected Spreadsheet $spreadsheet;
    protected Worksheet $sheet;

    /**
     * Path đến file template Excel
     */
    abstract protected function templatePath(): string;

    /**
     * Data đơn lẻ để replace {{placeholder}}
     */
    abstract protected function placeholders(): array;

    /**
     * Danh sách rows để clone từ {{start_data}}
     */
    abstract protected function rows(): array;

    /**
     * Load template và xử lý toàn bộ
     */
    public function process(): static
    {
        $this->spreadsheet = IOFactory::load($this->templatePath());
        $this->sheet = $this->spreadsheet->getActiveSheet();

        $this->replacePlaceholders();
        $this->fillRows();

        return $this;
    }

    /**
     * Bước 1: Quét toàn sheet, tìm {{placeholder}} và replace giá trị đơn
     */
    protected function replacePlaceholders(): void
    {
        $data = $this->placeholders();

        foreach ($this->sheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $value = $cell->getValue();
                if (is_string($value) && str_contains($value, '{{')) {
                    // Bỏ qua {{start_data}} — xử lý riêng ở bước 2
                    if (str_contains($value, '{{start_data}}')) continue;

                    foreach ($data as $key => $val) {
                        $value = str_replace('{{' . $key . '}}', $val ?? '', $value);
                    }
                    $cell->setValue($value);
                }
            }
        }
    }

    /**
     * Bước 2: Tìm dòng chứa {{start_data}}, clone N lần, fill data vào từng dòng
     */
    protected function fillRows(): void
    {
        $startRow = $this->findStartDataRow();
        if ($startRow === null) return;

        $rows = $this->rows();
        $totalRows = count($rows);

        if ($totalRows === 0) {
            $this->sheet->removeRow($startRow);
            return;
        }

        // Clone dòng {{start_data}} xuống (N-1) lần để có đủ N dòng
        for ($i = 1; $i < $totalRows; $i++) {
            $this->sheet->insertNewRowBefore($startRow + $i);
            $this->copyRowStyle($startRow, $startRow + $i);
        }

        // Fill data vào từng dòng
        foreach ($rows as $index => $rowData) {
            $this->fillRow($startRow + $index, $index + 1, $rowData);
        }
    }

    /**
     * Fill data vào 1 dòng cụ thể
     */
    protected function fillRow(int $rowNumber, int $no, array $rowData): void
    {
        foreach ($this->sheet->getColumnIterator() as $column) {
            $cell = $this->sheet->getCell($column->getColumnIndex() . $rowNumber);
            $value = $cell->getValue();

            if (!is_string($value)) continue;

            if (str_contains($value, '{{start_data}}')) {
                // Ô chứa {{start_data}} → replace bằng số thứ tự
                $cell->setValue($no);
            } elseif (str_contains($value, '{{')) {
                // Các ô placeholder khác trong dòng
                foreach ($rowData as $key => $val) {
                    $value = str_replace('{{' . $key . '}}', $val ?? '', $value);
                }
                $cell->setValue($value);
            }
            // Các ô cứng (IS, Vũ Đình Đạo...) → không đụng vào
        }
    }

    /**
     * Tìm số dòng chứa {{start_data}}
     */
    protected function findStartDataRow(): ?int
    {
        foreach ($this->sheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                if (is_string($cell->getValue()) && str_contains($cell->getValue(), '{{start_data}}')) {
                    return $row->getRowIndex();
                }
            }
        }
        return null;
    }

    /**
     * Copy style từ dòng gốc sang dòng clone (giữ border, font, alignment, height)
     */
    protected function copyRowStyle(int $fromRow, int $toRow): void
    {
        foreach ($this->sheet->getColumnIterator() as $column) {
            $colIndex = $column->getColumnIndex();
            $fromCell = $this->sheet->getCell($colIndex . $fromRow);
            $toCell   = $this->sheet->getCell($colIndex . $toRow);

            $toCell->setValue($fromCell->getValue());
            $toCell->setXfIndex($fromCell->getXfIndex());
        }

        // Copy row height
        $fromHeight = $this->sheet->getRowDimension($fromRow)->getRowHeight();
        $this->sheet->getRowDimension($toRow)->setRowHeight($fromHeight);
    }

    /**
     * Xuất file download về trình duyệt
     */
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
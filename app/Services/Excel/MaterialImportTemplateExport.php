<?php

namespace App\Services\Excel;

use App\Models\WarehouseInbound;
use Illuminate\Support\Collection;

class MaterialImportTemplateExport extends ExcelTemplateProcessor
{
    protected Collection $records;


    public function __construct(Collection $records)  // ← nhận Collection thay vì $month
    {
        $this->records = $records;  // ← dùng luôn, không query nữa
    }
    


    /**
     * Path đến file template Excel
     */
    protected function templatePath(): string
    {
        return storage_path('app/templates/phieu_nhap_kho.xlsx');
    }

    /**
     * Các placeholder đơn lẻ (header của phiếu)
     */
    protected function placeholders(): array
    {
        $first = $this->records->first();

        return [
            'date_export'      => $this->formatDate($first?->warehouse_date),
            'receipt_number'   => $first?->receipt_number ?? '',
            'vendor'           => optional($first?->vendor)->name ?? '',
            'invoice_code'     => $first?->invoice_code ?? '',
            'total_quantity'   => $this->records->sum('quantity'),
        ];
    }

    /**
     * Danh sách rows để fill vào {{start_data}}
     */
    protected function rows(): array
    {
        return $this->records->map(function ($record) {
            return [
                'material_code' => optional($record->material)->material_code ?? '',
                'material_name' => optional($record->material)->material_name ?? '',
                'unit'          => $record->unit ?? '',
                'quantity'      => $record->quantity ?? 0,
                'notes'         => $record->notes ?? '',
            ];
        })->toArray();
    }

    /**
     * Format ngày sang tiếng Việt
     * VD: "Ngày 10 tháng 2 năm 2026"
     */
    protected function formatDate($date): string
    {
        if (!$date) return '';

        $d = \Carbon\Carbon::parse($date);
        return "Ngày {$d->day} tháng {$d->month} năm {$d->year}";
    }
}
<?php

namespace App\Exports;

use App\Models\WarehouseInbound;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class WarehouseInboundMonthlyExport implements FromCollection, WithHeadings, WithMapping
{
    protected string $month;

    public function __construct(string $month)
    {
        $this->month = $month;
    }

    public function collection()
    {
        return WarehouseInbound::with(['peripheralType', 'material', 'vendor'])
            ->where('warehouse_month', $this->month)
            ->orderBy('warehouse_date')
            ->orderBy('id')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Warehouse Month',
            'Warehouse Date',
            'Invoice Code',
            'Receipt Number',
            'Peripheral Type',
            'Material Code',
            'Material Name',
            'Quantity',
            'Unit',
            'Total Amount',
            'Unit Price (Avg)',
            'Total (VAT 8%)',
            'Vendor',
            'Notes',
        ];
    }

    public function map($record): array
    {
        $unitPrice = $record->quantity > 0 ? $record->total_price / $record->quantity : 0;
        $totalWithVat = $record->total_price * 1.08;

        return [
            $record->warehouse_month,
            optional($record->warehouse_date)->format('d/m/Y'),
            $record->invoice_code,
            $record->receipt_number,
            optional($record->peripheralType)->peripherals_type,
            optional($record->material)->material_code,
            optional($record->material)->material_name,
            $record->quantity,
            $record->unit,
            $record->total_price,
            $unitPrice,
            $totalWithVat,
            optional($record->vendor)->name,
            $record->notes,
        ];
    }
}


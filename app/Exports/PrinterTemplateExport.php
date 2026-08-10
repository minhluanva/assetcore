<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PrinterTemplateExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles
{
    public function array(): array
    {
        return [
            [
                'TS0313',
                '',
                'Active',
                'Máy in nhãn mã vạch SATO (Model: CL4NX) 305dpi_HD0004079',
                'Carseat',
                'Company',
                '',
            ],
            [
                '',
                '192.168.12.7',
                'Active',
                'Máy in Canon (Serial: MF445DW)_HD0000127',
                'Airbag',
                'Company',
                '',
            ],
            [
                '',
                'USB',
                'Active',
                'Máy in Canon 2900',
                'Carseat',
                'Company',
                '',
            ],
            [
                '',
                '192.168.14.11',
                'Active',
                'Máy in Ricoh MP C4504ex',
                'HeadOffice',
                'Rent',
                '',
            ],
        ];
    }

    public function headings(): array
    {
        return [
            'Asset code',
            'Connection',
            'Status',
            'Name',
            'Location',
            'Owner',
            'Notes',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1E40AF'], // Royal Blue
                ],
            ],
        ];
    }
}

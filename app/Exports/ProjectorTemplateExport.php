<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProjectorTemplateExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles
{
    public function array(): array
    {
        return [
            [
                '20161102-03',
                'Active',
                'Máy chiếu Sony VPL-DX270_HD0000443',
                'Big room',
                'Company',
                '',
            ],
            [
                'CCDC5151',
                'Active',
                'Máy chiếu sony VPL-DX147_HD0027606',
                'Big room',
                'Company',
                '',
            ],
            [
                'TS0407',
                'Active',
                'Máy chiếu Sony VLP-CH370+màn chiếu điện 180inch_HD0004874',
                'Guest room',
                'Company',
                '',
            ],
        ];
    }

    public function headings(): array
    {
        return [
            'Asset code',
            'Status',
            'Name',
            'Location',
            'Condition',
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

<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CameraTemplateExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles
{
    public function array(): array
    {
        return [
            [
                'CH1',
                'Camera 01',
                'HQ',
                '192.168.14.10',
                '14',
                'CH1.jpg',
                'Active',
                'Ghi chú (Tùy chọn)',
            ],
            [
                'CH3',
                'Camera 03',
                'Carseat',
                '192.168.14.11',
                '14',
                'CH3.png',
                'Active',
                '',
            ],
            [
                'CH19',
                'IP Camera19',
                'Office',
                '192.168.14.50',
                '14',
                '',
                'Active',
                '',
            ],
        ];
    }

    public function headings(): array
    {
        return [
            'Channel',
            'Camera Name',
            'Area',
            'IP',
            'VLAN_ID',
            'Image',
            'Status',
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
                    'startColor' => ['rgb' => '1E40AF'],
                ],
            ],
        ];
    }
}

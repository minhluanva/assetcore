<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class WifiAccessPointTemplateExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles
{
    public function array(): array
    {
        return [
            [
                'Guest room',
                '192.168.19.151',
                '19',
                'f4:92:bf:c0:e6:f5',
                'Office',
                'Pro',
                'Ghi chú (Tùy chọn)',
            ],
            [
                'Product01',
                '192.168.19.155',
                '20',
                '18:e8:29:a0:09:66',
                'Carseat',
                'LR',
                '',
            ],
            [
                'Office-Production',
                '192.168.19.152',
                '19',
                'f4:92:bf:c0:dd:dd',
                'Office',
                'Pro',
                '',
            ],
        ];
    }

    public function headings(): array
    {
        return [
            'Name',
            'IP',
            'VLAN_ID',
            'Mac',
            'Area',
            'Type',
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

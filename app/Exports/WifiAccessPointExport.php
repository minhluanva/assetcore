<?php

namespace App\Exports;

use App\Models\NetworkInfrastructure;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class WifiAccessPointExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected ?Collection $records;

    public function __construct(?Collection $records = null)
    {
        $this->records = $records;
    }

    public function collection()
    {
        if ($this->records && $this->records->isNotEmpty()) {
            $this->records->loadMissing('location');
            return $this->records;
        }

        return NetworkInfrastructure::wifi()->with('location')->orderBy('name')->get();
    }

    public function headings(): array
    {
        return [
            'No.',
            'Factory',
            'Name',
            'IP',
            'VLAN_ID',
            'Mac',
            'Area',
            'Type',
            'Status',
            'Notes',
        ];
    }

    public function map($record): array
    {
        static $index = 0;
        $index++;

        return [
            $index,
            $record->location?->name ?? 'Unassigned',
            $record->name ?? 'N/A',
            $record->ip_address ?? 'N/A',
            $record->vlan_id ?? 'N/A',
            $record->mac_address ?? 'N/A',
            $record->area ?? 'N/A',
            $record->ap_type ?? 'N/A',
            ucfirst($record->status ?? 'N/A'),
            $record->notes ?? '',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E2E8F0'],
                ],
            ],
        ];
    }
}

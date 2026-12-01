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

class CameraExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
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

        return NetworkInfrastructure::camera()->with('location')->orderBy('name')->get();
    }

    public function headings(): array
    {
        return [
            'No.',
            'Factory',
            'Channel',
            'Camera Name',
            'Area',
            'IP',
            'VLAN_ID',
            'MAC',
            'Image',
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
            $record->channel ?? '',
            $record->name ?? 'N/A',
            $record->area ?? 'N/A',
            $record->ip_address ?? 'N/A',
            $record->vlan_id ?? '',
            $record->mac_address ?? '',
            $record->image ? basename($record->image) : '',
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

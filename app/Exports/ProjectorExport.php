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

class ProjectorExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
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

        return NetworkInfrastructure::projector()->with('location')->orderBy('id', 'asc')->get();
    }

    public function headings(): array
    {
        return [
            'No.1',
            'Factory',
            'Asset code',
            'Status',
            'Name',
            'Location',
            'Condition',
        ];
    }

    public function map($record): array
    {
        static $index = 0;
        $index++;

        $owner = match(strtolower($record->owner ?? 'company')) {
            'rent' => 'Rent',
            default => 'Company',
        };

        return [
            $index,
            $record->location?->name ?? 'Unassigned',
            $record->asset_code ?: 'N/A',
            ucfirst($record->status ?? 'active'),
            $record->name ?? 'N/A',
            $record->area ?? 'N/A',
            $owner,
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

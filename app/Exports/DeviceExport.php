<?php

namespace App\Exports;

use App\Models\Device;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DeviceExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected ?Collection $records;

    public function __construct(?Collection $records = null)
    {
        $this->records = $records;
    }

    public function collection()
    {
        if ($this->records && $this->records->isNotEmpty()) {
            return $this->records->loadMissing(['deviceType', 'rack.location']);
        }

        return Device::with(['deviceType', 'rack.location'])->get();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Device Name',
            'Device Type',
            'Location',
            'Rack',
            'Brand',
            'Model',
            'Serial Number',
            'Management IP',
            'Service IP',
            'U Position',
            'U Size',
            'Status',
            'Warranty Expiration',
            'Notes',
        ];
    }

    public function map($device): array
    {
        return [
            $device->id,
            $device->device_name ?? 'N/A',
            $device->deviceType->name ?? 'N/A',
            $device->rack && $device->rack->location ? $device->rack->location->name : 'N/A',
            $device->rack->name ?? 'Unracked',
            $device->brand ?? 'N/A',
            $device->model ?? 'N/A',
            $device->serial_number ?? 'N/A',
            $device->management_ip ?? 'N/A',
            $device->service_ip ?? 'N/A',
            $device->u_position ?? 'N/A',
            $device->u_size ?? 'N/A',
            ucfirst($device->status ?? 'N/A'),
            $device->warranty_expiration ? \Carbon\Carbon::parse($device->warranty_expiration)->format('d/m/Y') : 'N/A',
            $device->notes ?? '',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E2E8F0']
                ]
            ]
        ];
    }
}

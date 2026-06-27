<?php

namespace App\Exports;

use App\Models\Asset;
use App\Models\HardwareSoftware;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Facades\Log;

class AssetReportExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    public function collection()
    {
        try {
            $assets = Asset::with([
                'model.brand',
                'hardware',
                'software',
                'peripherals',
                'assetStatus',
                'assignments.user',
                'assignments.status'
            ])->get();

            // Create separate rows for each assignment
            $rows = collect();

            foreach ($assets as $asset) {
                if ($asset->assignments->isEmpty()) {
                    // Asset with no assignments - create one row with empty assignment data
                    $rows->push((object) [
                        'asset' => $asset,
                        'assignment' => null
                    ]);
                } else {
                    // Asset with assignments - create one row per assignment
                    foreach ($asset->assignments as $assignment) {
                        $rows->push((object) [
                            'asset' => $asset,
                            'assignment' => $assignment
                        ]);
                    }
                }
            }

            return $rows;
        } catch (\Exception $e) {
            Log::error('Error in AssetReportExport collection: ' . $e->getMessage());
            return collect([]);
        }
    }

    public function headings(): array
    {
        return [
            // Asset Information
            'Asset ID',
            'IS Code',
            'Asset Code',
            'Asset Type',
            'Asset Name',
            'Specifications',
            'Asset Status',

            // Assignment Information (single assignment per row)
            'Assigned Employee ID',
            'Assigned Employee Name',
            'Department',
            'Assignment Status',
            'Assignment Start Date',
            'Assignment End Date'
        ];
    }

    public function map($row): array
    {
        try {
            $asset = $row->asset;
            $assignment = $row->assignment;

            // Get asset name
            $assetName = 'N/A';
            if ($asset->model && $asset->model->brand) {
                if ($asset->asset_type === 'software') {
                    $assetName = $asset->model->brand->name ?? 'N/A';
                } else {
                    $assetName = ($asset->model->brand->name ?? '') . ' ' . ($asset->model->name ?? '');
                }
            }

            // Get specifications & IS code based on type
            $isCode = 'N/A';
            $specifications = 'N/A';
            
            if ($asset->hardware) {
                $isCode = $asset->hardware->IS_Code ?? 'N/A';
                $specifications = $asset->hardware->specifications ?? 'N/A';
            } elseif ($asset->software) {
                $specifications = 'Version: ' . ($asset->software->version ?? 'N/A');
            } elseif ($asset->peripherals) {
                $specifications = $asset->peripherals->specifications ?? 'N/A';
            }

            // Get assignment data
            $user = $assignment ? $assignment->user : null;

            return [
                // Asset Basic Information
                $asset->id,
                $isCode,
                $asset->Asset_Code ?? 'N/A',
                $asset->asset_type ?? 'N/A',
                trim($assetName) ?: 'N/A',
                $specifications,
                $asset->assetStatus ? $asset->assetStatus->asset_status : 'N/A',

                // Assignment Information
                $user ? $user->manv : 'N/A',
                $user ? $user->name : 'N/A',
                $user ? $user->department : 'N/A',
                $assignment && $assignment->status ? $assignment->status->assignment_status : 'N/A',
                $assignment && $assignment->start_date ? \Carbon\Carbon::parse($assignment->start_date)->toDateString() : 'N/A',
                $assignment && $assignment->end_date ? \Carbon\Carbon::parse($assignment->end_date)->toDateString() : 'N/A',
            ];

        } catch (\Exception $e) {
            Log::error('Error mapping row: ' . $e->getMessage());
            return $this->getEmptyRow();
        }
    }

    private function getEmptyRow()
    {
        return array_fill(0, 13, 'N/A');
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

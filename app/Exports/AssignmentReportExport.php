<?php

namespace App\Exports;

use App\Models\Assignment;
use App\Models\HardwareSoftware;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Facades\Log;

class AssignmentReportExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    public function collection()
    {
        try {
            $activeStatusId = \App\Models\AssignmentStatus::findByEnglishName('Active')?->id;
            $activeCond = $activeStatusId
                ? "(assignment_status = {$activeStatusId} OR end_date IS NULL)"
                : "end_date IS NULL";

            $subQuery = \Illuminate\Support\Facades\DB::table('assignments')
                ->selectRaw("
                    SUBSTRING_INDEX(
                        GROUP_CONCAT(
                            id ORDER BY 
                                (CASE WHEN {$activeCond} AND employee_id IS NOT NULL AND employee_id != '' THEN 1 ELSE 0 END) DESC, 
                                id DESC
                        ), ',', 1git 
                    ) as id
                ")
                ->groupBy('asset_id');

            return Assignment::with([
                'user',
                'asset.model.brand',
                'asset.hardware',
                'asset.software',
                'asset.peripherals',
                'asset.assetStatus',
                'status'
            ])
            ->whereIn('id', $subQuery)
            ->get();
        } catch (\Exception $e) {
            Log::error('Error in AssignmentReportExport collection: ' . $e->getMessage());
            return collect([]);
        }
    }

    public function headings(): array
    {
        return [
            // Employee Information
            'Employee ID',
            'Employee Name',
            'Department',

            // Asset Information
            'IS Code',
            'Asset Code',
            'Asset Type',
            'Asset Name',
            'Specifications',
            
            // Status & Dates
            'Asset Status',
            'Assignment Status',
            'Receive Date',
            'Return Date',
            
            // Remarks
            'Remarks',
        ];
    }

    public function map($assignment): array
    {
        try {
            $asset = $assignment->asset;
            $user = $assignment->user;

            if (!$asset) {
                Log::warning('Assignment ' . $assignment->id . ' has no asset');
                return $this->getEmptyRow();
            }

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

            return [
                $user ? $user->manv : 'N/A',
                $user ? $user->name : 'N/A',
                $user ? $user->department : 'N/A',

                $isCode,
                $asset->Asset_Code ?? 'N/A',
                $asset->asset_type ?? 'N/A',
                trim($assetName) ?: 'N/A',
                $specifications,

                $asset->assetStatus ? $asset->assetStatus->asset_status : 'N/A',
                $assignment->status ? $assignment->status->assignment_status : 'N/A',
                $assignment->start_date ? \Carbon\Carbon::parse($assignment->start_date)->toDateString() : 'N/A',
                $assignment->end_date ? \Carbon\Carbon::parse($assignment->end_date)->toDateString() : 'N/A',
                
                $assignment->remarks ?? 'N/A',
            ];
        } catch (\Exception $e) {
            Log::error('Error mapping assignment ' . ($assignment->id ?? 'unknown') . ': ' . $e->getMessage());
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

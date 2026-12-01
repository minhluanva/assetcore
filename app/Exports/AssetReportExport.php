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
                'factory',
                'model.brand',
                'hardware.hardwareType',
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
            'Factory / Location',
            'IS Code',
            'Asset Code',
            'Asset Type',
            'Sub Type',
            'Asset Name',
            'Specifications',
            'RAM',
            'Storage',
            'Antivirus',
            'OS',
            'BitLocker Status',
            'BitLocker Key ID',
            'BitLocker Recovery Key',
            'BitLocker Reason',
            'Asset Status',

            // Assignment Information (single assignment per row)
            'Assigned Employee ID',
            'Assigned Employee Name',
            'Department',
            'Area / Position',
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
            $ramStr = 'N/A';
            $storageStr = 'N/A';
            $installedSoftwareStr = 'N/A';
            $osStr = 'N/A';
            $bitlockerStatus = 'N/A';
            $bitlockerKeyId = 'N/A';
            $bitlockerRecoveryKey = 'N/A';
            $bitlockerReason = 'N/A';

            if ($asset->hardware) {
                $isCode = $asset->hardware->IS_Code ?? 'N/A';
                $specifications = $asset->hardware->specifications ?? 'N/A';
                $osStr = $asset->hardware->os ?? 'N/A';
                $resolvedBl = $asset->hardware->resolveEffectiveBitlockerDisplay($asset->asset_status);
                $bitlockerStatus = $resolvedBl['label'] ?? 'N/A';
                $bitlockerExport = $asset->hardware->formatBitlockerForExport();
                $bitlockerKeyId = $bitlockerExport['key_ids'];
                $bitlockerRecoveryKey = $bitlockerExport['recovery_keys'];
                $bitlockerReason = $resolvedBl['reason'] ?? 'N/A';

                if (!empty($asset->hardware->ram)) {
                    $ramVal = trim($asset->hardware->ram);
                    $ramStr = is_numeric($ramVal) ? "{$ramVal}GB" : $ramVal;
                }

                $ssd = $asset->hardware->storage_type;
                $hdd = $asset->hardware->storage_capacity;

                $formatUnit = function ($val) {
                    if ($val === null || $val === '') return null;
                    $val = trim($val);
                    if (is_numeric($val)) {
                        $num = (float)$val;
                        if ($num >= 1000) {
                            $tb = round($num / 1000, 2);
                            $tbStr = (string)(intval($tb) == $tb ? intval($tb) : $tb);
                            return "{$tbStr}TB";
                        }
                        if ($num < 32) {
                            $numStr = (string)(intval($num) == $num ? intval($num) : $num);
                            return "{$numStr}TB";
                        }
                        $numStr = (string)(intval($num) == $num ? intval($num) : $num);
                        return "{$numStr}GB";
                    }
                    return $val;
                };

                $storageParts = [];
                if ($ssd) {
                    $storageParts[] = "SSD: " . $formatUnit($ssd);
                }
                if ($hdd) {
                    $storageParts[] = "HDD: " . $formatUnit($hdd);
                }
                if (!empty($storageParts)) {
                    $storageStr = implode(' | ', $storageParts);
                }

                $softwareList = $asset->hardware->installedSoftwareRecords;
                if ($softwareList && $softwareList->isNotEmpty()) {
                    $softwareStr = $softwareList->map(function ($sw) {
                        $name = $sw->software_name;
                        if (!$name)
                            return null;
                        if ($sw->version) {
                            $name .= " (" . $sw->version . ")";
                        }
                        return $name;
                    })->filter()->implode(', ');

                    if (!empty($softwareStr)) {
                        $installedSoftwareStr = $softwareStr;
                    }
                }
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
                $asset->factory?->name ?? 'Unassigned',
                $isCode,
                $asset->Asset_Code ?? 'N/A',
                $asset->asset_type ?? 'N/A',
                $asset->hardware?->hardwareType?->hardware_type ?? 'N/A',
                trim($assetName) ?: 'N/A',
                $specifications,
                $ramStr,
                $storageStr,
                $installedSoftwareStr,
                $osStr,
                $bitlockerStatus,
                $bitlockerKeyId,
                $bitlockerRecoveryKey,
                $bitlockerReason,
                $asset->assetStatus ? $asset->assetStatus->asset_status : 'N/A',

                // Assignment Information
                $user ? $user->manv : 'N/A',
                $user ? $user->name : ($assignment?->display_holder ?? 'N/A'),
                $assignment?->assigned_department ?: ($user?->department ?: ($asset->department ?: 'N/A')),
                $assignment?->assigned_location ?: ($asset->area ?: 'N/A'),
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
        return array_fill(0, count($this->headings()), 'N/A');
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

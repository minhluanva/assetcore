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
    protected $records;

    public function __construct($records = null)
    {
        $this->records = $records;
    }

    public function collection()
    {
        try {
            if ($this->records !== null) {
                if ($this->records instanceof \Illuminate\Support\Collection || $this->records instanceof \Illuminate\Database\Eloquent\Collection) {
                    $this->records->loadMissing([
                        'user',
                        'asset.model.brand',
                        'asset.hardware.installedSoftwareRecords',
                        'asset.software',
                        'asset.peripherals',
                        'asset.assetStatus',
                        'status'
                    ]);
                    return $this->records;
                }

                if ($this->records instanceof \Illuminate\Database\Eloquent\Builder) {
                    return $this->records->with([
                        'user',
                        'asset.model.brand',
                        'asset.hardware.installedSoftwareRecords',
                        'asset.software',
                        'asset.peripherals',
                        'asset.assetStatus',
                        'status'
                    ])->get();
                }
            }

            $activeStatusId = \App\Models\AssignmentStatus::findByEnglishName('Active')?->id;
            $activeCond = $activeStatusId
                ? "(assignment_status = {$activeStatusId} OR end_date IS NULL)"
                : "end_date IS NULL";

            $subQuery = \Illuminate\Support\Facades\DB::table('assignments')
                ->selectRaw("
                    COALESCE(
                        MAX(CASE WHEN {$activeCond} AND employee_id IS NOT NULL AND employee_id != '' THEN id END),
                        MAX(id)
                    ) as id
                ")
                ->groupBy('asset_id');

            return Assignment::with([
                'user',
                'asset.model.brand',
                'asset.hardware.installedSoftwareRecords',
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
            'Specifications',
            'RAM',
            'Storage',
            'Antivirus',
            'OS',
            'BitLocker Status',
            'BitLocker Key ID',
            'BitLocker Recovery Key',
            'BitLocker Reason',
            // Status & Dates
            'Asset Status',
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

            if (!$asset && !empty($assignment->asset_id)) {
                $asset = \App\Models\Asset::with(['hardware.installedSoftwareRecords', 'software', 'peripherals', 'assetStatus'])->find($assignment->asset_id);
            }

            if (!$asset) {
                Log::warning('Assignment ' . ($assignment->id ?? 'virtual') . ' has no asset');
                return $this->getEmptyRow();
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
                $bitlockerStatus = match ($asset->hardware->bitlocker_status) {
                    'enabled' => 'Enabled',
                    'disabled' => 'Disabled',
                    default => $asset->hardware->bitlocker_status ?? 'N/A',
                };
                $bitlockerKeyId = $asset->hardware->bitlocker_key_id ?? 'N/A';
                $bitlockerRecoveryKey = $asset->hardware->bitlocker_recovery_key ?? 'N/A';
                $bitlockerReason = $asset->hardware->bitlocker_reason ?? 'N/A';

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

            return [
                $user ? $user->manv : 'N/A',
                $user ? $user->name : 'N/A',
                $user ? $user->department : 'N/A',

                $isCode,
                $asset->Asset_Code ?? 'N/A',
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
        return array_fill(0, 14, 'N/A');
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

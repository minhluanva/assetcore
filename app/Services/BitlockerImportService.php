<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetAuditLog;
use App\Models\Hardware;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class BitlockerImportService
{
    /**
     * Import BitLocker keys from an uploaded CSV or XLSX file.
     * Supports multiple rows per asset (one row per encrypted drive C:, D:, E:...).
     *
     * Expected headers (flexible matching):
     * - IS_Code / IS Code / Serial
     * - Asset_Code / Asset Code
     * - Drive / Ổ đĩa (default C:)
     * - Key_ID / BitLocker Key ID
     * - Recovery_Key / BitLocker Recovery Key
     * - Status / BitLocker Status (enabled / disabled / not_applicable)
     * - Reason / BitLocker Reason
     *
     * @return array{updated: int, skipped: int, not_found: string[], errors: string[]}
     */
    public function importFile(string $absolutePath): array
    {
        $spreadsheet = IOFactory::load($absolutePath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        if (count($rows) < 2) {
            return [
                'updated' => 0,
                'skipped' => 0,
                'not_found' => [],
                'errors' => [__('The uploaded file contains no data rows.')],
            ];
        }

        $headerRow = array_map(fn ($h) => $this->normalizeHeader((string) $h), $rows[0]);
        $colMap = $this->mapColumns($headerRow);

        if ($colMap['is_code'] === null && $colMap['asset_code'] === null) {
            return [
                'updated' => 0,
                'skipped' => 0,
                'not_found' => [],
                'errors' => [__('File must contain an IS_Code or Asset_Code column.')],
            ];
        }

        // Group rows by hardware asset_id
        $grouped = [];
        $notFound = [];
        $skipped = 0;

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $isCode = $colMap['is_code'] !== null ? trim((string) ($row[$colMap['is_code']] ?? '')) : '';
            $assetCode = $colMap['asset_code'] !== null ? trim((string) ($row[$colMap['asset_code']] ?? '')) : '';

            if ($isCode === '' && $assetCode === '') {
                $skipped++;
                continue;
            }

            $hardware = $this->findHardware($isCode, $assetCode);
            if (!$hardware) {
                $notFound[] = $isCode ?: $assetCode;
                continue;
            }

            $drive = $colMap['drive'] !== null
                ? Hardware::normalizeDriveLabel((string) ($row[$colMap['drive']] ?? 'C:'))
                : 'C:';
            $keyId = $colMap['key_id'] !== null ? trim((string) ($row[$colMap['key_id']] ?? '')) : '';
            $recoveryKey = $colMap['recovery_key'] !== null ? trim((string) ($row[$colMap['recovery_key']] ?? '')) : '';
            $rawStatus = $colMap['status'] !== null ? strtolower(trim((string) ($row[$colMap['status']] ?? ''))) : '';
            $reason = $colMap['reason'] !== null ? trim((string) ($row[$colMap['reason']] ?? '')) : '';

            $status = $this->normalizeStatus($rawStatus, $recoveryKey, $keyId);

            if (!isset($grouped[$hardware->asset_id])) {
                $grouped[$hardware->asset_id] = [
                    'hardware' => $hardware,
                    'status' => $status,
                    'reason' => $reason !== '' ? $reason : null,
                    'drives' => [],
                ];
            }

            if ($status === 'enabled') {
                $grouped[$hardware->asset_id]['status'] = 'enabled';
                $grouped[$hardware->asset_id]['reason'] = null;
            } elseif ($reason !== '' && empty($grouped[$hardware->asset_id]['reason'])) {
                $grouped[$hardware->asset_id]['reason'] = $reason;
            }

            if ($keyId !== '' || $recoveryKey !== '') {
                $grouped[$hardware->asset_id]['drives'][strtoupper($drive)] = [
                    'drive' => $drive,
                    'key_id' => $keyId !== '' ? $keyId : null,
                    'recovery_key' => $recoveryKey !== '' ? $recoveryKey : null,
                ];
            }
        }

        $updated = 0;

        DB::transaction(function () use ($grouped, &$updated) {
            foreach ($grouped as $assetId => $entry) {
                /** @var Hardware $hardware */
                $hardware = $entry['hardware'];

                // Merge with existing drives (updating matching drive letters, preserving others)
                $mergedDrives = [];
                foreach ($hardware->getNormalizedBitlockerDrives() as $existingDrive) {
                    $dKey = strtoupper($existingDrive['drive'] ?? 'C:');
                    $mergedDrives[$dKey] = $existingDrive;
                }
                foreach ($entry['drives'] as $dKey => $newDrive) {
                    $mergedDrives[$dKey] = $newDrive;
                }

                $driveList = array_values($mergedDrives);
                $status = $entry['status'] ?? ($hardware->bitlocker_status ?: (!empty($driveList) ? 'enabled' : 'disabled'));
                $reason = $status === 'enabled' ? null : ($entry['reason'] ?? $hardware->bitlocker_reason);

                $attrs = Hardware::extractBitlockerAttributes([
                    'bitlocker_status' => $status,
                    'bitlocker_reason' => $reason,
                    'bitlocker_drives' => $driveList,
                ], $hardware, true);

                $oldSummary = [
                    'status' => $hardware->bitlocker_status,
                    'drives' => $hardware->getBitlockerDrivesSummary(),
                    'reason' => $hardware->bitlocker_reason,
                ];

                $hardware->update($attrs);
                $updated++;

                $newDrivesSummary = implode(', ', array_map(fn ($d) => $d['drive'], $driveList));
                AssetAuditLog::record(
                    'bitlocker_imported',
                    __('Imported BitLocker (:status, drives: :drives)', [
                        'status' => $status,
                        'drives' => $newDrivesSummary ?: 'N/A',
                    ]),
                    (int) $assetId,
                    $oldSummary,
                    [
                        'status' => $status,
                        'drives' => $newDrivesSummary ?: null,
                        'reason' => $reason,
                    ]
                );
            }
        });

        return [
            'updated' => $updated,
            'skipped' => $skipped,
            'not_found' => array_values(array_unique($notFound)),
            'errors' => [],
        ];
    }

    protected function findHardware(string $isCode, string $assetCode): ?Hardware
    {
        if ($isCode !== '') {
            $hw = Hardware::where('IS_Code', $isCode)->first();
            if ($hw) {
                return $hw;
            }
        }

        if ($assetCode !== '') {
            $asset = Asset::where('Asset_Code', $assetCode)->with('hardware')->first();
            if ($asset?->hardware) {
                return $asset->hardware;
            }
            $hw = Hardware::where('Asset_Code', $assetCode)->first();
            if ($hw) {
                return $hw;
            }
        }

        return null;
    }

    protected function normalizeHeader(string $header): string
    {
        $h = strtolower(trim($header));
        $h = preg_replace('/[^a-z0-9]+/', '_', $h);
        return trim((string) $h, '_');
    }

    protected function mapColumns(array $headers): array
    {
        $find = function (array $candidates) use ($headers): ?int {
            foreach ($headers as $idx => $name) {
                if (in_array($name, $candidates, true)) {
                    return $idx;
                }
            }
            return null;
        };

        return [
            'is_code' => $find(['is_code', 'iscode', 'serial', 'serial_number']),
            'asset_code' => $find(['asset_code', 'assetcode']),
            'drive' => $find(['drive', 'drive_letter', 'volume', 'mount_point']),
            'key_id' => $find(['key_id', 'bitlocker_key_id', 'identifier', 'protector_id']),
            'recovery_key' => $find(['recovery_key', 'bitlocker_recovery_key', 'recovery_password', 'key']),
            'status' => $find(['status', 'bitlocker_status']),
            'reason' => $find(['reason', 'bitlocker_reason', 'note', 'notes']),
        ];
    }

    protected function normalizeStatus(string $rawStatus, string $recoveryKey, string $keyId): ?string
    {
        if (in_array($rawStatus, ['enabled', 'on', 'active', 'yes', '1', 'da bat', 'đã bật'], true)) {
            return 'enabled';
        }
        if (in_array($rawStatus, ['disabled', 'off', 'no', '0', 'chua bat', 'chưa bật'], true)) {
            return 'disabled';
        }
        if (in_array($rawStatus, ['not_applicable', 'na', 'n/a', 'exempt', 'khong can cai', 'không cần cài'], true)) {
            return 'not_applicable';
        }

        if ($recoveryKey !== '' || $keyId !== '') {
            return 'enabled';
        }

        return null;
    }

    public static function getCsvTemplateContent(): string
    {
        $bom = "\xEF\xBB\xBF";
        $lines = [
            'IS_Code,Asset_Code,Drive,Key_ID,Recovery_Key,Status,Reason',
            'DES2308151,20210402,C:,{1A2B3C4D-5E6F-7A8B-9C0D-1E2F3A4B5C6D},111111-222222-333333-444444-555555-666666-777777-888888,enabled,',
            'DES2308151,20210402,D:,{2B3C4D5E-6F7A-8B9C-0D1E-2F3A4B5C6D7E},222222-333333-444444-555555-666666-777777-888888-999999,enabled,',
            'DES2308152,20210403,,,,disabled,Không hỗ trợ TPM 2.0',
        ];

        return $bom . implode("\r\n", $lines) . "\r\n";
    }

    public static function getPowerShellCollectorScript(): string
    {
        return <<<'PS1'
<#
.SYNOPSIS
    Thu thap thong tin BitLocker (tat ca o dia C:, D:, E:...) de import vao AssetCore.
.NOTES
    Chay PowerShell voi quyen Administrator (Run as Administrator).
    File ket qua se duoc luu/noi tiep vao bitlocker_export.csv cung thu muc.
#>

param(
    [string]$IsCode = "",
    [string]$AssetCode = "",
    [string]$OutputCsv = "$PSScriptRoot\bitlocker_export.csv"
)

if (-not $OutputCsv -or $OutputCsv -eq "\bitlocker_export.csv") {
    $OutputCsv = ".\bitlocker_export.csv"
}

if ([string]::IsNullOrWhiteSpace($IsCode)) {
    $IsCode = Read-Host "Nhap IS_Code (de trong se dung ten may: $env:COMPUTERNAME)"
    if ([string]::IsNullOrWhiteSpace($IsCode)) { $IsCode = $env:COMPUTERNAME }
}

if ([string]::IsNullOrWhiteSpace($AssetCode)) {
    $AssetCode = Read-Host "Nhap Asset_Code (co the bo trong neu da nhap IS_Code)"
}

$rows = @()

try {
    $volumes = Get-BitLockerVolume -ErrorAction Stop
    foreach ($vol in $volumes) {
        $drive = $vol.MountPoint
        $protectors = $vol.KeyProtector | Where-Object { $_.KeyProtectorType -eq 'RecoveryPassword' }

        if ($protectors) {
            foreach ($p in $protectors) {
                $rows += [PSCustomObject]@{
                    IS_Code      = $IsCode
                    Asset_Code   = $AssetCode
                    Drive        = $drive
                    Key_ID       = $p.KeyProtectorId
                    Recovery_Key = $p.RecoveryPassword
                    Status       = "enabled"
                    Reason       = ""
                }
            }
        }
    }

    if ($rows.Count -eq 0) {
        $rows += [PSCustomObject]@{
            IS_Code      = $IsCode
            Asset_Code   = $AssetCode
            Drive        = ""
            Key_ID       = ""
            Recovery_Key = ""
            Status       = "disabled"
            Reason       = "Chua kich hoat BitLocker"
        }
    }
} catch {
    Write-Warning "Khong the doc BitLocker (hay chay bang quyen Administrator): $_"
    exit 1
}

$append = Test-Path $OutputCsv
$rows | Export-Csv -Path $OutputCsv -NoTypeInformation -Encoding UTF8 -Append:$append
Write-Host "Da xuat $($rows.Count) dong BitLocker vao: $OutputCsv" -ForegroundColor Green
PS1;
    }
}

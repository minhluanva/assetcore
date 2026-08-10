<?php

namespace App\Imports;

use App\Models\NetworkInfrastructure;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;

class PrinterImport implements ToModel, WithHeadingRow, WithValidation, SkipsEmptyRows
{
    /**
     * Map Excel row to model.
     *
     * Supports Excel headers:
     *   Asset code / asset_code / Asset Code
     *   Connection / connection / IP / ip
     *   Status / status
     *   Name / name
     *   Location / location / Area / area
     *   Owner / owner / Condition / condition
     *   Notes / notes
     */
    public function model(array $row)
    {
        $assetCode = $row['asset_code'] ?? $row['asset_code_1'] ?? $row['Asset code'] ?? $row['Asset Code'] ?? $row['asset_code'] ?? null;
        $connection = $row['connection'] ?? $row['Connection'] ?? $row['ip'] ?? $row['IP'] ?? $row['ip_address'] ?? null;
        $status     = $row['status'] ?? $row['Status'] ?? 'active';
        $name       = $row['name'] ?? $row['Name'] ?? null;
        $location   = $row['location'] ?? $row['Location'] ?? $row['area'] ?? $row['Area'] ?? null;
        $owner      = $row['owner'] ?? $row['Owner'] ?? $row['condition'] ?? $row['Condition'] ?? 'company';
        $notes      = $row['notes'] ?? $row['Notes'] ?? null;

        // Clean values
        $assetCode  = $assetCode && strtolower(trim((string)$assetCode)) !== 'n/a' ? trim((string)$assetCode) : null;
        $connection = $connection && strtolower(trim((string)$connection)) !== 'n/a' ? trim((string)$connection) : null;
        $name       = $name ? trim((string)$name) : null;
        $location   = $location ? trim((string)$location) : null;
        $owner      = strtolower(trim((string)($owner ?? 'company')));

        if (empty($name) && empty($assetCode) && empty($connection)) {
            return null;
        }

        if (empty($name)) {
            if ($assetCode) {
                $name = 'Máy in ' . $assetCode;
            } elseif ($connection) {
                $name = 'Máy in IP ' . $connection;
            } else {
                $name = 'Máy in (Chưa đặt tên)';
            }
        }

        // Normalize status
        $normalizedStatus = strtolower(trim((string)$status));
        if (!in_array($normalizedStatus, ['active', 'inactive', 'maintenance'])) {
            $normalizedStatus = 'active';
        }

        // Normalize owner
        $normalizedOwner = str_contains($owner, 'rent') || str_contains($owner, 'thuê') ? 'rent' : 'company';

        // Extract IP address if connection contains valid IP
        $ipAddress = null;
        if ($connection && filter_var($connection, FILTER_VALIDATE_IP)) {
            $ipAddress = $connection;
        }

        // Upsert by name + category or asset_code
        if ($assetCode) {
            $existing = NetworkInfrastructure::printer()
                ->where('asset_code', $assetCode)
                ->first();

            if ($existing) {
                $existing->update([
                    'name'       => $name,
                    'connection' => $connection,
                    'ip_address' => $ipAddress ?: $existing->ip_address,
                    'status'     => $normalizedStatus,
                    'area'       => $location,
                    'owner'      => $normalizedOwner,
                    'notes'      => $notes ?: $existing->notes,
                ]);
                return $existing;
            }
        }

        return NetworkInfrastructure::updateOrCreate(
            [
                'category' => 'printer',
                'name'     => $name,
            ],
            [
                'asset_code' => $assetCode,
                'connection' => $connection,
                'ip_address' => $ipAddress,
                'status'     => $normalizedStatus,
                'area'       => $location,
                'owner'      => $normalizedOwner,
                'notes'      => $notes,
            ]
        );
    }

    public function rules(): array
    {
        return [
            '*.name'  => ['nullable', 'max:255'],
            '*.Name'  => ['nullable', 'max:255'],
        ];
    }
}

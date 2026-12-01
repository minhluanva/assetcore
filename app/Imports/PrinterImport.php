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
        $assetCode  = $row['asset_code'] ?? $row['asset_code_1'] ?? $row['Asset code'] ?? $row['Asset Code'] ?? null;
        $connection = $row['connection'] ?? $row['Connection'] ?? $row['ip'] ?? $row['IP'] ?? $row['ip_address'] ?? null;
        $status     = $row['status'] ?? $row['Status'] ?? 'active';
        $name       = $row['name'] ?? $row['Name'] ?? null;
        $location   = $row['location'] ?? $row['Location'] ?? $row['area'] ?? $row['Area'] ?? null;
        $factory    = $row['factory'] ?? $row['Factory'] ?? null;
        $locationId = \App\Filament\Support\InfrastructureFactoryHelper::resolveLocationIdByName($factory);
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

        $dataToSave = [
            'category'    => 'printer',
            'location_id' => $locationId,
            'name'        => $name,
            'asset_code'  => $assetCode,
            'connection'  => $connection,
            'ip_address'  => $ipAddress,
            'status'      => $normalizedStatus,
            'area'        => $location,
            'owner'       => $normalizedOwner,
            'notes'       => $notes,
        ];

        // 1. Match by Asset Code (if available)
        if ($assetCode) {
            $existing = NetworkInfrastructure::printer()
                ->where('asset_code', $assetCode)
                ->first();

            if ($existing) {
                $existing->update($dataToSave);
                return $existing;
            }
        }

        // 2. Match by IP address / Connection IP (if available)
        if ($ipAddress) {
            $existing = NetworkInfrastructure::printer()
                ->where(function ($q) use ($ipAddress) {
                    $q->where('ip_address', $ipAddress)
                      ->orWhere('connection', $ipAddress);
                })
                ->first();

            if ($existing) {
                $existing->update($dataToSave);
                return $existing;
            }
        }

        // 3. Match by Name + Location (Area) if location is specified
        if ($name && $location) {
            $existing = NetworkInfrastructure::printer()
                ->where('name', $name)
                ->where('area', $location)
                ->first();

            if ($existing) {
                $existing->update($dataToSave);
                return $existing;
            }
        }

        // 4. Fallback: Create new record for distinct printers (allowing duplicate names across different locations)
        return NetworkInfrastructure::create($dataToSave);
    }

    public function rules(): array
    {
        return [
            '*.name'  => ['nullable', 'max:255'],
            '*.Name'  => ['nullable', 'max:255'],
        ];
    }
}

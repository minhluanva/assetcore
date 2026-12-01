<?php

namespace App\Imports;

use App\Models\NetworkInfrastructure;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;

class ProjectorImport implements ToModel, WithHeadingRow, WithValidation, SkipsEmptyRows
{
    /**
     * Map Excel row to model for Projectors.
     */
    public function model(array $row)
    {
        $assetCode = $row['asset_code'] ?? $row['Asset code'] ?? $row['Asset Code'] ?? null;
        $status     = $row['status'] ?? $row['Status'] ?? 'active';
        $name       = $row['name'] ?? $row['Name'] ?? null;
        $location   = $row['location'] ?? $row['Location'] ?? $row['area'] ?? $row['Area'] ?? null;
        $factory    = $row['factory'] ?? $row['Factory'] ?? null;
        $locationId = \App\Filament\Support\InfrastructureFactoryHelper::resolveLocationIdByName($factory);
        $owner      = $row['condition'] ?? $row['Condition'] ?? $row['owner'] ?? $row['Owner'] ?? 'company';
        $notes      = $row['notes'] ?? $row['Notes'] ?? null;

        // Clean values
        $assetCode  = $assetCode && strtolower(trim((string)$assetCode)) !== 'n/a' ? trim((string)$assetCode) : null;
        $name       = $name ? trim((string)$name) : null;
        $location   = $location ? trim((string)$location) : null;
        $owner      = strtolower(trim((string)($owner ?? 'company')));

        if (empty($name) && empty($assetCode)) {
            return null;
        }

        if (empty($name)) {
            $name = 'Máy chiếu ' . ($assetCode ?: '(Chưa đặt tên)');
        }

        // Normalize status
        $normalizedStatus = strtolower(trim((string)$status));
        if (!in_array($normalizedStatus, ['active', 'inactive', 'maintenance'])) {
            $normalizedStatus = 'active';
        }

        // Normalize owner
        $normalizedOwner = str_contains($owner, 'rent') || str_contains($owner, 'thuê') ? 'rent' : 'company';

        $dataToSave = [
            'category'    => 'projector',
            'location_id' => $locationId,
            'name'        => $name,
            'asset_code'  => $assetCode,
            'status'      => $normalizedStatus,
            'area'        => $location,
            'owner'       => $normalizedOwner,
            'notes'       => $notes,
        ];

        // 1. Match by Asset Code (if available)
        if ($assetCode) {
            $existing = NetworkInfrastructure::projector()
                ->where('asset_code', $assetCode)
                ->first();

            if ($existing) {
                $existing->update($dataToSave);
                return $existing;
            }
        }

        // 2. Match by Name + Location (Area)
        if ($name && $location) {
            $existing = NetworkInfrastructure::projector()
                ->where('name', $name)
                ->where('area', $location)
                ->first();

            if ($existing) {
                $existing->update($dataToSave);
                return $existing;
            }
        }

        // 3. Fallback: Create new record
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

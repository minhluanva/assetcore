<?php

namespace App\Imports;

use App\Models\NetworkInfrastructure;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;

class WifiAccessPointImport implements ToModel, WithHeadingRow, WithValidation, SkipsEmptyRows
{
    /**
     * Map Excel row to model.
     *
     * Supports both English and original Excel headers:
     *   Name / name
     *   IP / ip / ip_address
     *   Mac / mac / mac_address
     *   Area / area
     *   Type / type / ap_type
     */
    public function model(array $row)
    {
        $name = $row['name'] ?? $row['Name'] ?? null;
        $ip   = $row['ip'] ?? $row['IP'] ?? $row['ip_address'] ?? null;
        $vlan = $row['vlan'] ?? $row['vlan_id'] ?? $row['VLAN'] ?? $row['VLAN_ID'] ?? $row['Vlan'] ?? null;
        $mac  = $row['mac'] ?? $row['Mac'] ?? $row['mac_address'] ?? null;
        $area = $row['area'] ?? $row['Area'] ?? null;
        $type = $row['type'] ?? $row['Type'] ?? $row['ap_type'] ?? null;
        $factory = $row['factory'] ?? $row['Factory'] ?? $row['factory_location'] ?? null;
        $locationId = \App\Filament\Support\InfrastructureFactoryHelper::resolveLocationIdByName($factory);

        if (empty($name) && empty($ip) && empty($mac) && empty($area)) {
            return null;
        }

        if (empty($name)) {
            if (!empty($ip)) {
                $name = 'AP ' . trim((string) $ip);
            } elseif (!empty($mac)) {
                $name = 'AP ' . trim((string) $mac);
            } else {
                $name = 'WiFi Access Point (Chưa đặt tên)';
            }
        }

        // Normalize MAC address
        if ($mac) {
            $mac = strtolower(trim($mac));
        }

        // Normalize IP
        if ($ip) {
            $ip = trim($ip);
        }

        $vlanId = $vlan ? trim((string) $vlan) : null;

        // Upsert by MAC address (if available) or create new
        if ($mac) {
            return NetworkInfrastructure::updateOrCreate(
                ['mac_address' => $mac],
                [
                    'category'    => 'wifi',
                    'location_id' => $locationId,
                    'name'        => trim($name),
                    'ip_address'  => $ip,
                    'vlan_id'     => $vlanId,
                    'area'        => $area ? trim($area) : null,
                    'ap_type'     => $type ? trim($type) : null,
                    'status'      => 'active',
                ]
            );
        }

        return new NetworkInfrastructure([
            'category'    => 'wifi',
            'location_id' => $locationId,
            'name'        => trim($name),
            'ip_address'  => $ip,
            'vlan_id'     => $vlanId,
            'mac_address' => $mac,
            'area'        => $area ? trim($area) : null,
            'ap_type'     => $type ? trim($type) : null,
            'status'      => 'active',
        ]);
    }

    public function rules(): array
    {
        return [
            // At least name is required in each row
            '*.name'  => ['nullable', 'max:255'],
            '*.Name'  => ['nullable', 'max:255'],
        ];
    }
}

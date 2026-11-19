<?php

namespace App\Services;

use App\Models\NetworkInfrastructure;

class IpamService
{
    /**
     * Get all active VLAN IDs and their estimated Subnet Prefixes (e.g. ['14' => '192.168.14.'])
     */
    public static function getVlanSubnetMap(?string $category = null): array
    {
        $query = NetworkInfrastructure::whereNotNull('ip_address')
            ->where('ip_address', '!=', '');

        if ($category) {
            $query->where('category', $category);
        }

        $records = $query->select('vlan_id', 'ip_address')->get();

        $vlanMap = [];

        foreach ($records as $record) {
            $vlan = $record->vlan_id ?: 'Default';
            if (!isset($vlanMap[$vlan])) {
                $prefix = static::extractSubnetPrefix($record->ip_address);
                if ($prefix) {
                    $vlanMap[$vlan] = $prefix;
                }
            }
        }

        // Add standard defaults if empty
        if (empty($vlanMap)) {
            $vlanMap = [
                '14' => '192.168.14.',
                '19' => '192.168.19.',
                '20' => '192.168.20.',
            ];
        }

        return $vlanMap;
    }

    /**
     * Extract IP prefix up to 3rd octet (e.g. "192.168.14.10" -> "192.168.14.")
     */
    public static function extractSubnetPrefix(?string $ip): ?string
    {
        if (empty($ip)) {
            return null;
        }

        $parts = explode('.', trim($ip));
        if (count($parts) === 4) {
            return $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.';
        }

        return null;
    }

    /**
     * Get next free IP for a given VLAN ID or Prefix (prioritizing .10 to .254)
     */
    public static function getNextAvailableIpForVlan(?string $vlanId, ?string $category = null): ?string
    {
        $prefix = null;

        if ($vlanId) {
            $q = NetworkInfrastructure::where('vlan_id', $vlanId)
                ->whereNotNull('ip_address')
                ->where('ip_address', '!=', '');

            if ($category) {
                $q->where('category', $category);
            }

            $record = $q->first();

            if ($record) {
                $prefix = static::extractSubnetPrefix($record->ip_address);
            }
        }

        // Fallback: search for common prefix or use 192.168.VLAN.
        if (!$prefix) {
            if ($vlanId && is_numeric($vlanId)) {
                $prefix = '192.168.' . $vlanId . '.';
            } else {
                $q = NetworkInfrastructure::whereNotNull('ip_address');
                if ($category) {
                    $q->where('category', $category);
                }
                $firstIp = $q->first()?->ip_address;
                $prefix = static::extractSubnetPrefix($firstIp) ?: '192.168.14.';
            }
        }

        $query = NetworkInfrastructure::whereNotNull('ip_address')
            ->where('ip_address', 'like', $prefix . '%');

        if ($category) {
            $query->where('category', $category);
        }

        $usedIps = $query->pluck('ip_address')
            ->map(fn($ip) => strtolower(trim($ip)))
            ->toArray();

        // 1. Primary Scan: from .10 to .254 (reserving .1 to .9 for gateways/switches)
        for ($i = 10; $i <= 254; $i++) {
            $candidate = $prefix . $i;
            if (!in_array(strtolower($candidate), $usedIps)) {
                return $candidate;
            }
        }

        // 2. Secondary Fallback: from .1 to .9 if .10 to .254 are all full
        for ($i = 1; $i <= 9; $i++) {
            $candidate = $prefix . $i;
            if (!in_array(strtolower($candidate), $usedIps)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Get complete report of Used and Available IPs for a Subnet Prefix
     */
    public static function getSubnetReport(string $prefix, ?string $category = null): array
    {
        $prefix = rtrim($prefix, '.') . '.';

        $query = NetworkInfrastructure::where('ip_address', 'like', $prefix . '%');
        if ($category) {
            $query->where('category', $category);
        }

        $usedRecords = $query->get()
            ->keyBy(fn($item) => strtolower(trim($item->ip_address)));

        $usedCount = count($usedRecords);
        $availableList = [];
        $usedList = [];

        // Prioritize scanning from .10 to .254 first
        for ($i = 10; $i <= 254; $i++) {
            $ip = $prefix . $i;
            $ipLower = strtolower($ip);

            if (isset($usedRecords[$ipLower])) {
                $rec = $usedRecords[$ipLower];
                $usedList[] = [
                    'ip'       => $ip,
                    'name'     => $rec->name,
                    'category' => $rec->category,
                    'area'     => $rec->area,
                    'status'   => $rec->status,
                ];
            } else {
                $availableList[] = $ip;
            }
        }

        // Include .1 to .9 at the end of available list
        for ($i = 1; $i <= 9; $i++) {
            $ip = $prefix . $i;
            $ipLower = strtolower($ip);

            if (isset($usedRecords[$ipLower])) {
                $rec = $usedRecords[$ipLower];
                $usedList[] = [
                    'ip'       => $ip,
                    'name'     => $rec->name,
                    'category' => $rec->category,
                    'area'     => $rec->area,
                    'status'   => $rec->status,
                ];
            } else {
                $availableList[] = $ip . ' (Reserved .1-.9)';
            }
        }

        return [
            'prefix'         => $prefix,
            'total'          => 254,
            'used_count'     => $usedCount,
            'free_count'     => 254 - $usedCount,
            'next_free'      => $availableList[0] ?? null,
            'available_ips'  => $availableList,
            'used_ips'       => $usedList,
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Hardware extends Model
{
    use HasFactory;

    protected $primaryKey = 'asset_id'; // Specify the primary key if it's not the default 'id'

    protected $fillable = [
        'asset_id',
        'hardware_type',
        'IS_Code',
        'Asset_Code',
        'specifications',
        'cpu',
        'ram',
        'storage_type',
        'storage_capacity',
        'gpu',
        'os',
        'manufacturer',
        'warranty_expiration',
        'mac_address',
        'accessories',
        'remarks',
        'bitlocker_status',
        'bitlocker_key_id',
        'bitlocker_recovery_key',
        'bitlocker_drives',
        'bitlocker_reason',
    ];

    protected $casts = [
        'bitlocker_recovery_key' => 'encrypted',
        'bitlocker_drives' => 'encrypted:array',
    ];

    public static function canUserViewBitlockerKey(?User $user = null): bool
    {
        $user ??= auth()->user();

        if (!$user) {
            return false;
        }

        return $user->can('viewBitlockerKey', self::class)
            || $user->hasRole('super_admin')
            || $user->hasRole('Admin');
    }

    public static function normalizeDriveLabel(?string $drive): string
    {
        $drive = trim((string) $drive);

        if ($drive === '') {
            return 'C:';
        }

        if (preg_match('/^[A-Za-z]:?$/', $drive)) {
            return strtoupper(rtrim($drive, ':')) . ':';
        }

        return $drive;
    }

    /**
     * Return normalized list of BitLocker drives:
     * [['drive' => 'C:', 'key_id' => '...', 'recovery_key' => '...'], ...]
     */
    public function getNormalizedBitlockerDrives(): array
    {
        $drives = [];

        try {
            $rawDrives = $this->bitlocker_drives;
            if (is_array($rawDrives) && !empty($rawDrives)) {
                foreach ($rawDrives as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $keyId = isset($item['key_id']) ? trim((string) $item['key_id']) : null;
                    $recoveryKey = isset($item['recovery_key']) ? trim((string) $item['recovery_key']) : null;
                    $drive = self::normalizeDriveLabel($item['drive'] ?? 'C:');

                    if (($keyId === null || $keyId === '') && ($recoveryKey === null || $recoveryKey === '')) {
                        continue;
                    }

                    $drives[] = [
                        'drive' => $drive,
                        'key_id' => $keyId !== '' ? $keyId : null,
                        'recovery_key' => $recoveryKey !== '' ? $recoveryKey : null,
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Fallback to legacy single-key columns if encrypted array cannot be read
        }

        if (!empty($drives)) {
            return $drives;
        }

        $legacyKeyId = isset($this->bitlocker_key_id) ? trim((string) $this->bitlocker_key_id) : null;
        $legacyRecoveryKey = null;
        try {
            $legacyRecoveryKey = isset($this->bitlocker_recovery_key) ? trim((string) $this->bitlocker_recovery_key) : null;
        } catch (\Throwable $e) {
            $legacyRecoveryKey = null;
        }

        if (($legacyKeyId !== null && $legacyKeyId !== '') || ($legacyRecoveryKey !== null && $legacyRecoveryKey !== '')) {
            return [[
                'drive' => 'C:',
                'key_id' => $legacyKeyId !== '' ? $legacyKeyId : null,
                'recovery_key' => $legacyRecoveryKey !== '' ? $legacyRecoveryKey : null,
            ]];
        }

        return [];
    }

    public function getBitlockerDrivesSummary(): ?string
    {
        $drives = $this->getNormalizedBitlockerDrives();
        if (empty($drives)) {
            return null;
        }

        $labels = array_values(array_unique(array_map(
            fn (array $item) => $item['drive'] ?? 'C:',
            $drives
        )));

        return implode(', ', $labels);
    }

    public function formatBitlockerKeysForDisplay(bool $canView): ?string
    {
        $drives = $this->getNormalizedBitlockerDrives();
        if (empty($drives)) {
            return null;
        }

        $lines = [];
        foreach ($drives as $item) {
            $drive = $item['drive'] ?? 'C:';
            $key = $item['recovery_key'] ?? null;
            if (empty($key)) {
                continue;
            }
            $lines[] = $canView
                ? "{$drive} {$key}"
                : "{$drive} ••••-••••-••••-••••";
        }

        if (empty($lines)) {
            return null;
        }

        return implode("\n", $lines);
    }

    /**
     * Format Key IDs and Recovery Keys for spreadsheet export.
     *
     * @return array{key_ids: string, recovery_keys: string}
     */
    public function formatBitlockerForExport(): array
    {
        $drives = $this->getNormalizedBitlockerDrives();
        if (empty($drives)) {
            return [
                'key_ids' => 'N/A',
                'recovery_keys' => 'N/A',
            ];
        }

        $keyIds = [];
        $recoveryKeys = [];

        foreach ($drives as $item) {
            $drive = $item['drive'] ?? 'C:';
            if (!empty($item['key_id'])) {
                $keyIds[] = "{$drive} {$item['key_id']}";
            }
            if (!empty($item['recovery_key'])) {
                $recoveryKeys[] = "{$drive} {$item['recovery_key']}";
            }
        }

        return [
            'key_ids' => !empty($keyIds) ? implode(' | ', $keyIds) : 'N/A',
            'recovery_keys' => !empty($recoveryKeys) ? implode(' | ', $recoveryKeys) : 'N/A',
        ];
    }

    /**
     * Extract and normalize BitLocker attributes from Filament form data for create/update.
     */
    public static function extractBitlockerAttributes(array $data, ?self $existing = null, bool $canManageKeys = true): array
    {
        $status = array_key_exists('bitlocker_status', $data)
            ? $data['bitlocker_status']
            : ($existing?->bitlocker_status ?? null);

        $reason = array_key_exists('bitlocker_reason', $data)
            ? $data['bitlocker_reason']
            : ($existing?->bitlocker_reason ?? null);

        if ($status === 'enabled') {
            $reason = null;
        }

        $existingDrives = $existing ? $existing->getNormalizedBitlockerDrives() : [];
        $existingByDrive = [];
        foreach ($existingDrives as $idx => $item) {
            $existingByDrive[strtoupper($item['drive'] ?? '')] = $item;
            $existingByDrive['_idx_' . $idx] = $item;
        }

        $hasDrivesInput = array_key_exists('bitlocker_drives', $data);
        $drives = [];

        if ($hasDrivesInput) {
            $idx = 0;
            foreach ((array) ($data['bitlocker_drives'] ?? []) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $drive = self::normalizeDriveLabel($row['drive'] ?? 'C:');
                $keyId = isset($row['key_id']) ? trim((string) $row['key_id']) : '';

                if ($canManageKeys && array_key_exists('recovery_key', $row)) {
                    $recoveryKey = trim((string) ($row['recovery_key'] ?? ''));
                } else {
                    $prev = $existingByDrive[strtoupper($drive)] ?? $existingByDrive['_idx_' . $idx] ?? null;
                    $recoveryKey = trim((string) ($prev['recovery_key'] ?? ''));
                }

                $idx++;

                if ($keyId === '' && $recoveryKey === '') {
                    continue;
                }

                $drives[] = [
                    'drive' => $drive,
                    'key_id' => $keyId !== '' ? $keyId : null,
                    'recovery_key' => $recoveryKey !== '' ? $recoveryKey : null,
                ];
            }
        } elseif (array_key_exists('bitlocker_key_id', $data) || array_key_exists('bitlocker_recovery_key', $data)) {
            $keyId = trim((string) ($data['bitlocker_key_id'] ?? $existing?->bitlocker_key_id ?? ''));
            $recoveryKey = $canManageKeys && array_key_exists('bitlocker_recovery_key', $data)
                ? trim((string) ($data['bitlocker_recovery_key'] ?? ''))
                : trim((string) ($existing?->bitlocker_recovery_key ?? ''));

            if ($keyId !== '' || $recoveryKey !== '') {
                $drives[] = [
                    'drive' => 'C:',
                    'key_id' => $keyId !== '' ? $keyId : null,
                    'recovery_key' => $recoveryKey !== '' ? $recoveryKey : null,
                ];
            }
        } else {
            // Repeater was hidden (e.g. status = disabled): preserve existing drives safely
            $drives = $existingDrives;
        }

        $firstDrive = $drives[0] ?? null;

        return [
            'bitlocker_status' => $status,
            'bitlocker_reason' => $reason,
            'bitlocker_drives' => !empty($drives) ? $drives : null,
            'bitlocker_key_id' => $firstDrive['key_id'] ?? null,
            'bitlocker_recovery_key' => $firstDrive['recovery_key'] ?? null,
        ];
    }

    /**
     * Parse Windows BitLocker recovery key .txt or manage-bde output.
     *
     * @return array{drive: ?string, key_id: ?string, recovery_key: ?string}
     */
    public static function parseBitlockerRawText(string $rawText): array
    {
        $drive = null;
        $keyId = null;
        $recoveryKey = null;

        if (preg_match('/(?:Volume|Drive|Ổ\s*đĩa)\s+([A-Za-z]):/iu', $rawText, $m)) {
            $drive = strtoupper($m[1]) . ':';
        }

        if (preg_match('/\{?([0-9A-Fa-f]{8}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{12})\}?/', $rawText, $m)) {
            $keyId = '{' . strtoupper($m[1]) . '}';
        }

        if (preg_match('/\b(\d{6}(?:-\d{6}){7})\b/', $rawText, $m)) {
            $recoveryKey = $m[1];
        }

        return [
            'drive' => $drive,
            'key_id' => $keyId,
            'recovery_key' => $recoveryKey,
        ];
    }

    protected static ?array $computerTypeGroupsCache = null;

    /**
     * Get hardware_type IDs for Laptop and Desktop computers.
     *
     * @return array{laptop: int[], desktop: int[], computers: int[]}
     */
    public static function getComputerHardwareTypeGroups(): array
    {
        if (static::$computerTypeGroupsCache !== null) {
            return static::$computerTypeGroupsCache;
        }

        return static::$computerTypeGroupsCache = \Illuminate\Support\Facades\Cache::remember(
            'hardware.computer_type_groups',
            600,
            function () {
                $types = HardwareType::query()->get(['id', 'hardware_type', 'category']);

                $laptopIds = [];
                $desktopIds = [];
                $otherComputerIds = [];

                foreach ($types as $type) {
                    $name = strtolower(trim((string) $type->hardware_type));
                    $cat = $type->category ?? null;

                    if ($type->id === 1 || str_contains($name, 'laptop')) {
                        $laptopIds[] = (int) $type->id;
                    } elseif ($type->id === 2 || str_contains($name, 'desktop') || $name === 'pc') {
                        $desktopIds[] = (int) $type->id;
                    } elseif ($cat === HardwareType::CATEGORY_COMPUTER) {
                        $otherComputerIds[] = (int) $type->id;
                    }
                }

                $laptopIds = array_values(array_unique($laptopIds ?: [1]));
                $desktopIds = array_values(array_unique($desktopIds ?: [2]));

                return [
                    'laptop' => $laptopIds,
                    'desktop' => $desktopIds,
                    'computers' => array_values(array_unique(array_merge($laptopIds, $desktopIds, $otherComputerIds))),
                ];
            }
        );
    }

    public function getCategoryAttribute(): ?string
    {
        if ($this->hardwareType) {
            return $this->hardwareType->category;
        }

        return null;
    }

    public function isComputer(): bool
    {
        return in_array((int) $this->hardware_type, self::getComputerHardwareTypeGroups()['computers'], true);
    }

    public function isMonitor(): bool
    {
        return in_array((int) $this->hardware_type, HardwareType::getTypeIdsByCategory(HardwareType::CATEGORY_MONITOR), true);
    }

    public function isTool(): bool
    {
        return in_array((int) $this->hardware_type, HardwareType::getTypeIdsByCategory(HardwareType::CATEGORY_TOOL), true);
    }

    /**
     * Resolve effective BitLocker status, badge color, label, and reason for display/export.
     * Automatically marks computers in excluded Asset Statuses (e.g. Disposing) as "Not Required"
     * with the asset status as the reason so viewers know why BitLocker is not installed.
     *
     * @return array{status: ?string, label: string, color: string, reason: ?string, drives_summary: ?string, is_computer: bool}
     */
    public function resolveEffectiveBitlockerDisplay(?int $assetStatusId = null, ?string $assetStatusName = null): array
    {
        static $computerIds = null;
        static $excludedMap = null;

        if ($computerIds === null) {
            $computerIds = self::getComputerHardwareTypeGroups()['computers'];
        }
        if ($excludedMap === null) {
            $excludedMap = AssetStatus::getBitlockerExcludedStatusMap();
        }

        $isComputer = in_array((int) $this->hardware_type, $computerIds, true);
        $rawStatus = $this->bitlocker_status;
        $rawReason = filled($this->bitlocker_reason) ? trim((string) $this->bitlocker_reason) : null;

        if ($rawStatus === 'enabled') {
            return [
                'status' => 'enabled',
                'label' => __('Enabled'),
                'color' => 'success',
                'reason' => null,
                'drives_summary' => $this->getBitlockerDrivesSummary(),
                'is_computer' => $isComputer,
            ];
        }

        $assetStatusId ??= ($this->relationLoaded('asset') ? $this->asset?->asset_status : null);

        // If this is a computer in an excluded asset status (e.g. Disposing)
        if ($isComputer && $assetStatusId !== null && isset($excludedMap[(int) $assetStatusId])) {
            $statusLabel = __($assetStatusName ?: $excludedMap[(int) $assetStatusId]);
            $reason = $rawReason ?: (__('Status') . ': ' . $statusLabel);

            return [
                'status' => 'not_applicable',
                'label' => __('Not Required'),
                'color' => 'gray',
                'reason' => $reason,
                'drives_summary' => null,
                'is_computer' => true,
            ];
        }

        if ($rawStatus === 'not_applicable') {
            return [
                'status' => 'not_applicable',
                'label' => __('Not Required'),
                'color' => 'gray',
                'reason' => $rawReason,
                'drives_summary' => null,
                'is_computer' => $isComputer,
            ];
        }

        if ($rawStatus === 'disabled') {
            return [
                'status' => 'disabled',
                'label' => __('Disabled'),
                'color' => $rawReason ? 'warning' : 'danger',
                'reason' => $rawReason,
                'drives_summary' => null,
                'is_computer' => $isComputer,
            ];
        }

        return [
            'status' => null,
            'label' => __('N/A'),
            'color' => 'secondary',
            'reason' => $rawReason,
            'drives_summary' => null,
            'is_computer' => $isComputer,
        ];
    }

    /**
     * Aggregate BitLocker coverage statistics across Laptop and Desktop computers.
     */
    public static function getBitlockerCoverageStats(?string $department = null, ?int $factoryId = null): array
    {
        $groups = self::getComputerHardwareTypeGroups();
        $computerIds = $groups['computers'];
        $requiredStatusIds = AssetStatus::getBitlockerRequiredStatusIds();
        $excludedStatusMap = AssetStatus::getBitlockerExcludedStatusMap();
        $excludedStatusNames = array_values($excludedStatusMap);

        $applyDeptFilter = function ($q) use ($department, $factoryId) {
            if ($factoryId !== null && $factoryId > 0) {
                $q->where('assets.factory_id', $factoryId);
            }
            if ($department !== null && $department !== '' && $department !== 'all') {
                $q->whereExists(function ($sub) use ($department) {
                    $sub->selectRaw('1')
                        ->from('assignments')
                        ->leftJoin('users', 'users.manv', '=', 'assignments.employee_id')
                        ->whereColumn('assignments.asset_id', 'assets.id')
                        ->whereNull('assignments.end_date')
                        ->where(function ($d) use ($department) {
                            $d->where('users.department', $department)
                                ->orWhere('assignments.assigned_department', $department);
                        });
                });
            }
        };

        $query = \Illuminate\Support\Facades\DB::table('hardware')
            ->join('assets', 'assets.id', '=', 'hardware.asset_id')
            ->where('assets.asset_type', 'hardware')
            ->whereIn('hardware.hardware_type', $computerIds);

        if (!empty($requiredStatusIds)) {
            $query->whereIn('assets.asset_status', $requiredStatusIds);
        } else {
            $query->whereRaw('1 = 0');
        }
        $applyDeptFilter($query);

        $rows = $query
            ->selectRaw('hardware.hardware_type, hardware.bitlocker_status, COUNT(*) as total')
            ->groupBy('hardware.hardware_type', 'hardware.bitlocker_status')
            ->get();

        $initBucket = fn (array $typeIds) => [
            'type_ids' => $typeIds,
            'total' => 0,
            'enabled' => 0,
            'disabled' => 0,
            'not_applicable' => 0,
            'unset' => 0,
            'not_enabled' => 0,
            'pending' => 0,
            'cannot_install' => 0,
            'exempt_by_status' => 0,
            'grand_total' => 0,
            'pct' => 0.0,
        ];

        $laptop = $initBucket($groups['laptop']);
        $desktop = $initBucket($groups['desktop']);

        foreach ($rows as $row) {
            $typeId = (int) $row->hardware_type;
            $status = $row->bitlocker_status;
            $count = (int) $row->total;

            if (in_array($typeId, $groups['laptop'], true)) {
                $target = &$laptop;
            } elseif (in_array($typeId, $groups['desktop'], true)) {
                $target = &$desktop;
            } else {
                continue;
            }

            $target['total'] += $count;
            if ($status === 'enabled') {
                $target['enabled'] += $count;
            } elseif ($status === 'not_applicable') {
                $target['not_applicable'] += $count;
            } elseif ($status === 'disabled') {
                $target['disabled'] += $count;
            } else {
                $target['unset'] += $count;
            }
            unset($target);
        }

        foreach ([&$laptop, &$desktop] as &$bucket) {
            $bucket['not_enabled'] = $bucket['disabled'] + $bucket['not_applicable'] + $bucket['unset'];
            $bucket['pct'] = $bucket['total'] > 0
                ? round(($bucket['enabled'] / $bucket['total']) * 100, 1)
                : 0.0;
        }
        unset($bucket);

        // Breakdown of reasons why BitLocker is not installed (both excluded asset statuses & explicit bitlocker_reason)
        $reasonsBreakdown = [];
        $exemptByStatusTotal = 0;
        $exemptByStatusLaptop = 0;
        $exemptByStatusDesktop = 0;

        if (!empty($excludedStatusMap)) {
            $excludedRows = \Illuminate\Support\Facades\DB::table('hardware')
                ->join('assets', 'assets.id', '=', 'hardware.asset_id')
                ->where('assets.asset_type', 'hardware')
                ->whereIn('hardware.hardware_type', $computerIds)
                ->whereIn('assets.asset_status', array_keys($excludedStatusMap))
                ->where(function ($q) {
                    $q->whereNull('hardware.bitlocker_status')
                        ->orWhere('hardware.bitlocker_status', '!=', 'enabled');
                });
            $applyDeptFilter($excludedRows);

            $excludedCounts = $excludedRows
                ->selectRaw('assets.asset_status, hardware.hardware_type, COUNT(*) as total')
                ->groupBy('assets.asset_status', 'hardware.hardware_type')
                ->get();

            $byExcludedStatus = [];
            foreach ($excludedCounts as $er) {
                $sid = (int) $er->asset_status;
                $tid = (int) $er->hardware_type;
                $cnt = (int) $er->total;
                $sName = __($excludedStatusMap[$sid] ?? 'Unknown');
                $key = __('Status') . ': ' . $sName;

                if (!isset($byExcludedStatus[$key])) {
                    $byExcludedStatus[$key] = ['reason' => $key, 'total' => 0, 'laptop' => 0, 'desktop' => 0, 'type' => 'status', 'status_id' => $sid];
                }
                $byExcludedStatus[$key]['total'] += $cnt;
                $exemptByStatusTotal += $cnt;
                if (in_array($tid, $groups['laptop'], true)) {
                    $byExcludedStatus[$key]['laptop'] += $cnt;
                    $exemptByStatusLaptop += $cnt;
                } else {
                    $byExcludedStatus[$key]['desktop'] += $cnt;
                    $exemptByStatusDesktop += $cnt;
                }
            }
            foreach ($byExcludedStatus as $item) {
                $reasonsBreakdown[] = $item;
            }
        }

        // Explicit bitlocker_reason on required-status computers
        $reasonQuery = \Illuminate\Support\Facades\DB::table('hardware')
            ->join('assets', 'assets.id', '=', 'hardware.asset_id')
            ->where('assets.asset_type', 'hardware')
            ->whereIn('hardware.hardware_type', $computerIds)
            ->whereNotNull('hardware.bitlocker_reason')
            ->where('hardware.bitlocker_reason', '!=', '')
            ->where(function ($q) {
                $q->whereNull('hardware.bitlocker_status')
                    ->orWhere('hardware.bitlocker_status', '!=', 'enabled');
            });
        if (!empty($requiredStatusIds)) {
            $reasonQuery->whereIn('assets.asset_status', $requiredStatusIds);
        }
        $applyDeptFilter($reasonQuery);

        $explicitReasonRows = $reasonQuery
            ->selectRaw('hardware.bitlocker_reason, hardware.hardware_type, COUNT(*) as total')
            ->groupBy('hardware.bitlocker_reason', 'hardware.hardware_type')
            ->get();

        $byExplicitReason = [];
        $withReasonTotal = 0;
        foreach ($explicitReasonRows as $rr) {
            $rText = trim((string) $rr->bitlocker_reason);
            $tid = (int) $rr->hardware_type;
            $cnt = (int) $rr->total;
            if (!isset($byExplicitReason[$rText])) {
                $byExplicitReason[$rText] = ['reason' => $rText, 'total' => 0, 'laptop' => 0, 'desktop' => 0, 'type' => 'reason'];
            }
            $byExplicitReason[$rText]['total'] += $cnt;
            $withReasonTotal += $cnt;
            if (in_array($tid, $groups['laptop'], true)) {
                $byExplicitReason[$rText]['laptop'] += $cnt;
            } else {
                $byExplicitReason[$rText]['desktop'] += $cnt;
            }
        }
        foreach ($byExplicitReason as $item) {
            $reasonsBreakdown[] = $item;
        }

        $laptop['pending'] = $laptop['disabled'] + $laptop['unset'];
        $laptop['cannot_install'] = $laptop['not_applicable'] + $exemptByStatusLaptop;
        $laptop['exempt_by_status'] = $exemptByStatusLaptop;
        $laptop['grand_total'] = $laptop['enabled'] + $laptop['pending'] + $laptop['cannot_install'];
        $laptopInstallable = $laptop['enabled'] + $laptop['pending'];
        $laptop['pct'] = $laptopInstallable > 0
            ? round(($laptop['enabled'] / $laptopInstallable) * 100, 1)
            : 0.0;

        $desktop['pending'] = $desktop['disabled'] + $desktop['unset'];
        $desktop['cannot_install'] = $desktop['not_applicable'] + $exemptByStatusDesktop;
        $desktop['exempt_by_status'] = $exemptByStatusDesktop;
        $desktop['grand_total'] = $desktop['enabled'] + $desktop['pending'] + $desktop['cannot_install'];
        $desktopInstallable = $desktop['enabled'] + $desktop['pending'];
        $desktop['pct'] = $desktopInstallable > 0
            ? round(($desktop['enabled'] / $desktopInstallable) * 100, 1)
            : 0.0;

        $totalComputers = $laptop['total'] + $desktop['total'];
        $enabledTotal = $laptop['enabled'] + $desktop['enabled'];
        $disabledTotal = $laptop['disabled'] + $desktop['disabled'];
        $notApplicableTotal = $laptop['not_applicable'] + $desktop['not_applicable'];
        $unsetTotal = $laptop['unset'] + $desktop['unset'];
        $notEnabledTotal = $disabledTotal + $notApplicableTotal + $unsetTotal;
        $pendingTotal = $laptop['pending'] + $desktop['pending'];
        $cannotInstallTotal = $laptop['cannot_install'] + $desktop['cannot_install'];
        $grandTotal = $laptop['grand_total'] + $desktop['grand_total'];
        $installableTotal = $enabledTotal + $pendingTotal;

        return [
            'total_computers' => $totalComputers,
            'enabled_total' => $enabledTotal,
            'disabled_total' => $disabledTotal,
            'not_applicable_total' => $notApplicableTotal,
            'unset_total' => $unsetTotal,
            'not_enabled_total' => $notEnabledTotal,
            'pending_total' => $pendingTotal,
            'cannot_install_total' => $cannotInstallTotal,
            'grand_total' => $grandTotal,
            'with_reason_total' => $withReasonTotal,
            'exempt_by_status_total' => $exemptByStatusTotal,
            'exempt_by_status_laptop' => $exemptByStatusLaptop,
            'exempt_by_status_desktop' => $exemptByStatusDesktop,
            'reasons_breakdown' => $reasonsBreakdown,
            'coverage_pct' => $installableTotal > 0
                ? round(($enabledTotal / $installableTotal) * 100, 1)
                : 0.0,
            'laptop' => $laptop,
            'desktop' => $desktop,
            'required_status_ids' => $requiredStatusIds,
            'excluded_status_names' => $excludedStatusNames,
        ];
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class, 'asset_id', 'id');
    }

    public function software()
    {
        return $this->belongsToMany(
            Software::class,
            'hardware_software',
            'hardware_asset_id',
            'software_asset_id'
        );
    }

    public function installedSoftwareRecords()
    {
        return $this->hasMany(HardwareSoftware::class, 'hardware_asset_id', 'asset_id');
    }

    public function hardwareType()
    {
        return $this->belongsTo(HardwareType::class, 'hardware_type', 'id');
    }

    // Override the getRouteKeyName method
    public function getRouteKeyName()
    {
        return 'asset_id';
    }
}

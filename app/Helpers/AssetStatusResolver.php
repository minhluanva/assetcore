<?php

namespace App\Helpers;

use App\Models\Asset;
use App\Models\AssetStatus;
use App\Models\Assignment;
use Illuminate\Support\Facades\Log;

class AssetStatusResolver
{
    /**
     * Statuses controlled manually — auto-sync will not override these.
     */
    public static function manualStatusNames(): array
    {
        return [
            'Disposing',
            'Lost',
            'Stolen',
            'Maintenance',
            'Under Repair',
            'In Transfer',
        ];
    }

    /**
     * Resolve operational asset status from Asset_Code + current assignment.
     *
     * Priority:
     * 1. No Asset_Code → Pending
     * 2. Has Asset_Code, no assigned user → Inactive
     * 3. Has Asset_Code + assigned user → Active
     */
    public static function resolveStatusId(Asset $asset): ?int
    {
        if (! filled($asset->Asset_Code)) {
            return AssetStatus::findByEnglishName('Pending')?->id;
        }

        if (! static::hasAssignedUser($asset)) {
            return AssetStatus::findByEnglishName('Inactive')?->id;
        }

        return AssetStatus::findByEnglishName('Active')?->id;
    }

    public static function hasAssignedUser(Asset $asset): bool
    {
        return Assignment::query()
            ->where('asset_id', $asset->id)
            ->whereNull('end_date')
            ->where(function ($q) {
                $q->where(function ($emp) {
                    $emp->whereNotNull('employee_id')->where('employee_id', '!=', '');
                })->orWhere(function ($dept) {
                    $dept->whereNotNull('assigned_department')->where('assigned_department', '!=', '');
                })->orWhere(function ($loc) {
                    $loc->whereNotNull('assigned_location')->where('assigned_location', '!=', '');
                });
            })
            ->exists();
    }

    public static function isManualStatus(Asset $asset): bool
    {
        $name = static::getStatusEnglishName($asset);

        return $name !== null && in_array($name, static::manualStatusNames(), true);
    }

    public static function getStatusEnglishName(Asset $asset): ?string
    {
        $status = $asset->relationLoaded('assetStatus')
            ? $asset->assetStatus
            : AssetStatus::find($asset->asset_status);

        if (! $status) {
            return null;
        }

        $value = $status->asset_status;

        return is_array($value)
            ? ($value['en'] ?? reset($value) ?: null)
            : $value;
    }

    /**
     * Apply resolved status to the asset unless it is under manual control.
     */
    public static function sync(Asset $asset, bool $force = false): void
    {
        try {
            $asset->refresh();

            if (! $force && static::isManualStatus($asset)) {
                return;
            }

            $newStatusId = static::resolveStatusId($asset);

            if ($newStatusId === null) {
                return;
            }

            if ((int) $asset->asset_status === (int) $newStatusId) {
                return;
            }

            $asset->update(['asset_status' => $newStatusId]);

            Log::info('AssetStatusResolver synced asset status', [
                'asset_id' => $asset->id,
                'asset_code' => $asset->Asset_Code,
                'new_status_id' => $newStatusId,
            ]);
        } catch (\Exception $e) {
            Log::error('AssetStatusResolver sync failed: ' . $e->getMessage(), [
                'asset_id' => $asset->id,
            ]);
        }
    }
}

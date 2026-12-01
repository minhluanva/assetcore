<?php

namespace App\Observers;

use App\Helpers\AssetStatusResolver;
use App\Models\Asset;
use App\Models\AssetStatus;

class AssetObserver
{
    public function creating(Asset $asset): void
    {
        if (empty($asset->asset_status)) {
            $asset->asset_status = AssetStatus::findByEnglishName('Pending')?->id ?? 2;
        }
    }

    public function saved(Asset $asset): void
    {
        if ($asset->wasChanged('Asset_Code')) {
            AssetStatusResolver::sync($asset->fresh());
        }

        static::flushCaches();
    }

    public function deleted(Asset $asset): void
    {
        static::flushCaches();
    }

    public static function flushCaches(): void
    {
        \Illuminate\Support\Facades\Cache::forget('sidebar_department_counts_v3');
        \Illuminate\Support\Facades\Cache::forget('sidebar_total_assignments_count');
        \Illuminate\Support\Facades\Cache::forget('sidebar_category_counts_v1');
        \Illuminate\Support\Facades\Cache::forget('sidebar_category_counts_v2');
        \Illuminate\Support\Facades\Cache::forget('sidebar_category_counts_v3');
        \Illuminate\Support\Facades\Cache::forget('assignment_tabs.type_counts');
        \Illuminate\Support\Facades\Cache::forget('admin_overview_stats_data');
        \Illuminate\Support\Facades\Cache::forget('filter_department_options');
        \Illuminate\Support\Facades\Cache::forget('filter_hardware_type_options');
    }

    public function deleting(Asset $asset): void
    {
        \App\Models\AssetAuditLog::record(
            'asset_deleted',
            __('Deleted asset :code', ['code' => $asset->Asset_Code ?: ('#' . $asset->id)]),
            (int) $asset->id,
            [
                'asset_type' => $asset->asset_type,
                'Asset_Code' => $asset->Asset_Code,
                'IS_Code' => $asset->hardware?->IS_Code,
            ]
        );
    }
}

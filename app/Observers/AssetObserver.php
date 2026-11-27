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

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
}

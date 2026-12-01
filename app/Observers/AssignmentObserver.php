<?php

namespace App\Observers;

use App\Helpers\AssetStatusResolver;
use App\Models\Asset;
use App\Models\Assignment;

class AssignmentObserver
{
    public function created(Assignment $assignment): void
    {
        $this->syncAssetStatus($assignment);
        AssetObserver::flushCaches();
    }

    public function updated(Assignment $assignment): void
    {
        $this->syncAssetStatus($assignment);
        AssetObserver::flushCaches();
    }

    public function deleted(Assignment $assignment): void
    {
        if ($asset = Asset::find($assignment->asset_id)) {
            AssetStatusResolver::sync($asset);
        }
        AssetObserver::flushCaches();
    }

    protected function syncAssetStatus(Assignment $assignment): void
    {
        if ($asset = $assignment->asset) {
            AssetStatusResolver::sync($asset);
        }
    }
}

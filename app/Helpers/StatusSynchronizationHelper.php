<?php

namespace App\Helpers;

use App\Helpers\AssetStatusResolver;
use App\Models\Asset;
use App\Models\AssetStatus;
use App\Models\Assignment;
use App\Models\AssignmentStatus;
use Illuminate\Support\Facades\Log;

class StatusSynchronizationHelper
{
    /**
     * Map Asset Status to Assignment Status based on English names
     */
    public static function findOrCreateAssignmentStatusByAssetStatus($assetStatusId)
    {
        try {
            $assetStatus = AssetStatus::find($assetStatusId);
            if (!$assetStatus) {
                return 1; // Default to Active
            }

            // Get English name from translatable field or raw
            $name = is_array($assetStatus->asset_status)
                ? ($assetStatus->asset_status['en'] ?? 'Active')
                : $assetStatus->asset_status;
            $assignmentStatus = AssignmentStatus::where('assignment_status', $name)->first();

            return $assignmentStatus ? $assignmentStatus->id : 1;
        } catch (\Exception $e) {
            Log::error("Error in findOrCreateAssignmentStatusByAssetStatus: " . $e->getMessage());
            return 1;
        }
    }

    /**
     * Sync Asset status based on the status of its current assignment
     */
    public static function syncAssetStatusFromAssignment(Assignment $assignment)
    {
        try {
            $asset = $assignment->asset;
            if (! $asset) {
                return;
            }

            AssetStatusResolver::sync($asset);
        } catch (\Exception $e) {
            Log::error("Error in syncAssetStatusFromAssignment: " . $e->getMessage());
        }
    }

    /**
     * Sync current active assignment status based on asset status change
     */
    public static function syncAssignmentStatusFromAsset($assetId, $assetStatusId)
    {
        try {
            $asset = Asset::find($assetId);
            $assetStatus = AssetStatus::find($assetStatusId);

            if (!$asset || !$assetStatus)
                return;

            // Get English name
            $name = is_array($assetStatus->asset_status)
                ? ($assetStatus->asset_status['en'] ?? 'Active')
                : $assetStatus->asset_status;

            // Find current active assignment (no end_date)
            $assignment = Assignment::where('asset_id', $assetId)
                ->whereNull('end_date')
                ->latest()
                ->first();

            $assignmentStatus = AssignmentStatus::where('assignment_status', $name)->first();

            if ($assignment && $assignmentStatus) {
                $assignment->update(['assignment_status' => $assignmentStatus->id]);
                Log::info("Synced assignment ID: {$assignment->id} status to {$name} from asset {$asset->Asset_Code}.");
            }
        } catch (\Exception $e) {
            Log::error("Error in syncAssignmentStatusFromAsset: " . $e->getMessage());
        }
    }
}

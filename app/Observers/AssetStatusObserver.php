<?php

namespace App\Observers;

use App\Models\AssetStatus;

class AssetStatusObserver
{
    /**
     * Xóa cache khi một AssetStatus được tạo mới hoặc cập nhật.
     */
    public function saved(AssetStatus $status): void
    {
        AssetStatus::clearNameCache();
    }

    /**
     * Xóa cache khi một AssetStatus bị xóa.
     */
    public function deleted(AssetStatus $status): void
    {
        AssetStatus::clearNameCache();
    }
}
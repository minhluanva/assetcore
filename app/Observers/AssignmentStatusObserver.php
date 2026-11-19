<?php

namespace App\Observers;

use App\Models\AssignmentStatus;

class AssignmentStatusObserver
{
    /**
     * Xóa cache khi một AssignmentStatus được tạo mới hoặc cập nhật.
     * Đảm bảo findByEnglishNameCached() luôn trả về giá trị mới nhất sau khi sửa tên status.
     */
    public function saved(AssignmentStatus $status): void
    {
        AssignmentStatus::clearNameCache();
    }

    /**
     * Xóa cache khi một AssignmentStatus bị xóa.
     */
    public function deleted(AssignmentStatus $status): void
    {
        AssignmentStatus::clearNameCache();
    }
}

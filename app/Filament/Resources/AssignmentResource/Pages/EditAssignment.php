<?php

namespace App\Filament\Resources\AssignmentResource\Pages;

use App\Filament\Resources\AssignmentResource;
use App\Helpers\StatusSynchronizationHelper;
use Filament\Actions;
use App\Models\Asset;
use App\Models\AssignmentStatus;
use Filament\Forms\Form;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\Section;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Log;

class EditAssignment extends \App\Filament\Resources\AssetResource\Pages\EditAsset
{
    protected static string $resource = AssignmentResource::class;

    // Tập trung xử lý lưu Status ngay tại trang EditAssignment
    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model
    {
        // Gọi logic lưu của EditAsset để lưu đầy đủ mọi trường thông tin máy
        // Logic mới trong EditAsset.php đã tự động xử lý đóng assignment cũ nếu đổi người,
        // giúp giữ lại lịch sử giao (transfer history).
        $record = parent::handleRecordUpdate($record, $data);

        return $record;
    }

    protected function resolveRecord($key): \Illuminate\Database\Eloquent\Model
    {
        if (str_starts_with($key, 'asset_')) {
            return \App\Models\Asset::findOrFail(str_replace('asset_', '', $key));
        }

        $assignment = \App\Models\Assignment::findOrFail($key);
        return $assignment->asset;
    }

    protected function getRedirectUrl(): string
    {
        $indexUrl = static::getResource()::getUrl('index');
        $indexPath = parse_url($indexUrl, PHP_URL_PATH) ?? $indexUrl;

        if (filled($this->previousUrl) && str_contains($this->previousUrl, $indexPath)) {
            return $this->previousUrl;
        }

        return $indexUrl;
    }

    public function getRelationManagers(): array
    {
        return [
            \App\Filament\Resources\AssetResource\RelationManagers\AssignmentsRelationManager::class,
            \App\Filament\Resources\AssetResource\RelationManagers\HandoversRelationManager::class,
        ];
    }
}

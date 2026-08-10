<?php


// ============================================
// app/Filament/App/Resources/WarehouseInboundResource/Pages/CreateWarehouseInbound.php
namespace App\Filament\Resources\WarehouseInboundResource\Pages;

use App\Filament\Resources\WarehouseInboundResource;
use App\Services\WarehouseService;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;

class CreateWarehouseInbound extends CreateRecord
{
    protected static string $resource = WarehouseInboundResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data;
    }

    protected function afterCreate(): void
    {
        // Cập nhật tồn kho
        $warehouseService = new WarehouseService();
        $warehouseService->updateStockQuantity($this->record->peripheral_type_id);

        Notification::make()
            ->success()
            ->title('Nhập Kho Thành Công')
            ->body("Đã nhập {$this->record->quantity} sản phẩm vào kho")
            ->send();
    }
}
<?php

// ============================================
// app/Filament/App/Resources/WarehouseInboundResource/Pages/EditWarehouseInbound.php
namespace App\Filament\Resources\WarehouseInboundResource\Pages;

use App\Filament\Resources\WarehouseInboundResource;
use App\Services\WarehouseService;
use Filament\Pages\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditWarehouseInbound extends EditRecord
{
    protected static string $resource = WarehouseInboundResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        // Cập nhật tồn kho
        $warehouseService = new WarehouseService();
        $warehouseService->updateStockQuantity($this->record->peripheral_type_id);

        Notification::make()
            ->success()
            ->title(__('Updated Successfully'))
            ->send();
    }
}


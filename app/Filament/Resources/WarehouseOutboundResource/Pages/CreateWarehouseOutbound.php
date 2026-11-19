<?php

// app/Filament/App/Resources/WarehouseOutboundResource/Pages/CreateWarehouseOutbound.php
namespace App\Filament\Resources\WarehouseOutboundResource\Pages;

use App\Filament\Resources\WarehouseOutboundResource;
use App\Models\WarehouseOutbound;
use App\Services\WarehouseService;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use Exception;

class CreateWarehouseOutbound extends CreateRecord
{
    protected static string $resource = WarehouseOutboundResource::class;

    /** Chỉ chuẩn bị dữ liệu (mã phiếu). Không tạo record ở đây để tránh tạo 2 lần. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['warehouse_outbound'])) {
            $data['warehouse_outbound'] = WarehouseOutboundResource::generateOutboundCode($data['outbound_date'] ?? null);
        }
        return $data;
    }

    /**
     * Chỉ tạo 1 record duy nhất qua service. Không dùng CreateRecord::create() mặc định.
     */
    protected function handleRecordCreation(array $data): WarehouseOutbound
    {
        try {
            $warehouseService = new WarehouseService();

            $distributedRecords = $warehouseService->assignToUserWithAverage(
                peripheral_type_id: $data['peripheral_type_id'],
                material_id: $data['material_id'] ?? null,
                warehouse_outbound: $data['warehouse_outbound'],
                quantity: $data['quantity'],
                user_id: $data['user_id'],
                outbound_month: $data['outbound_month'],
                notes: $data['notes'] ?? null,
                outbound_date: $data['outbound_date'] ?? null
            );

            $user = \App\Models\User::find($data['user_id']);
            $userName = $user ? $user->name : 'N/A';

            Notification::make()
                ->success()
                ->title(__('Outbound created'))
                ->body(__("Issued :quantity item(s) to :name.", ['quantity' => $data['quantity'], 'name' => $userName]))
                ->send();

            return $distributedRecords[0];
        } catch (Exception $e) {
            Notification::make()
                ->danger()
                ->title(__('Outbound failed'))
                ->body($e->getMessage())
                ->send();

            throw $e;
        }
    }
}


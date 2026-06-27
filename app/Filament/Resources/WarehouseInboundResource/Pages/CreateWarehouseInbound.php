<?php


// ============================================
// app/Filament/App/Resources/WarehouseInboundResource/Pages/CreateWarehouseInbound.php
namespace App\Filament\Resources\WarehouseInboundResource\Pages;

use App\Filament\Resources\WarehouseInboundResource;
use App\Models\Material;
use App\Models\WarehouseInbound;
use App\Services\WarehouseService;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;

class CreateWarehouseInbound extends CreateRecord
{
    protected static string $resource = WarehouseInboundResource::class;
    /**
     * @var array<int, int>
     */
    protected array $createdPeripheralTypeIds = [];

    protected function handleRecordCreation(array $data): Model
    {
        if (empty($data['receipt_number'])) {
            $data['receipt_number'] = WarehouseInboundResource::generateReceiptNumber($data['warehouse_date'] ?? null);
        }

        $items = $data['items'] ?? null;
        if (! is_array($items) || count($items) === 0) {
            return WarehouseInbound::create($data);
        }

        $base = [
            'invoice_code'    => $data['invoice_code'] ?? null,
            'receipt_number'  => $data['receipt_number'] ?? null,
            'vendor_id'       => $data['vendor_id'] ?? null,
            'warehouse_month' => $data['warehouse_month'] ?? null,
            'warehouse_date'  => $data['warehouse_date'] ?? null,
        ];

        $first = null;
        $typeIds = [];

        foreach ($items as $item) {
            $material = isset($item['material_id'])
                ? Material::find($item['material_id'])
                : null;

            $payload = array_merge($base, [
                'peripheral_type_id' => $item['peripheral_type_id'] ?? null,
                'material_id'        => $item['material_id'] ?? null,
                'unit'               => $material?->unit ?? ($item['unit'] ?? null),
                'quantity'           => $item['quantity'] ?? 0,
                'total_price'        => $item['total_price'] ?? 0,
                'notes'              => $item['notes'] ?? null,
            ]);

            $created = WarehouseInbound::create($payload);
            $first ??= $created;

            if (! empty($payload['peripheral_type_id'])) {
                $typeIds[] = (int) $payload['peripheral_type_id'];
            }
        }

        $this->createdPeripheralTypeIds = array_values(array_unique($typeIds));

        return $first ?? WarehouseInbound::create($base);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['receipt_number'])) {
            $data['receipt_number'] = WarehouseInboundResource::generateReceiptNumber($data['warehouse_date'] ?? null);
        }
        return $data;
    }

    protected function afterCreate(): void
    {
        // Cập nhật tồn kho
        $warehouseService = new WarehouseService();
        $typeIds = $this->createdPeripheralTypeIds;
        if (empty($typeIds) && ! empty($this->record?->peripheral_type_id)) {
            $typeIds = [(int) $this->record->peripheral_type_id];
        }

        foreach ($typeIds as $typeId) {
            $warehouseService->updateStockQuantity($typeId);
        }

        Notification::make()
            ->success()
            ->title(__('Warehouse Inbound Successful'))
            ->body(__('Multiple materials have been added to the warehouse.'))
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return WarehouseInboundResource::getUrl('index');
    }
}


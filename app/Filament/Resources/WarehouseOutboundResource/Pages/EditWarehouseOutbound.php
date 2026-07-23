<?php

namespace App\Filament\Resources\WarehouseOutboundResource\Pages;

use App\Filament\Resources\WarehouseOutboundResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditWarehouseOutbound extends EditRecord
{
    protected static string $resource = WarehouseOutboundResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}

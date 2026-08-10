<?php


// ============================================
// app/Filament/App/Resources/WarehouseInboundResource/Pages/ListWarehouseInbounds.php
namespace App\Filament\App\Resources\WarehouseInboundResource\Pages;

use App\Filament\App\Resources\WarehouseInboundResource;
use Filament\Pages\Actions;
use Filament\Resources\Pages\ListRecords;

class ListWarehouseInbounds extends ListRecords
{
    protected static string $resource = WarehouseInboundResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Nhập Kho Mới'),
        ];
    }
}
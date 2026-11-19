<?php

namespace App\Filament\Resources\DeviceLocationResource\Pages;

use App\Filament\Resources\DeviceLocationResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDeviceLocations extends ListRecords
{
    protected static string $resource = DeviceLocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}

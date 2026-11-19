<?php

namespace App\Filament\Resources\WifiAccessPointResource\Pages;

use App\Filament\Resources\WifiAccessPointResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWifiAccessPoint extends CreateRecord
{
    protected static string $resource = WifiAccessPointResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['category'] = 'wifi';
        return $data;
    }
}

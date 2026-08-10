<?php

namespace App\Filament\Resources\WifiAccessPointResource\Pages;

use App\Filament\Resources\WifiAccessPointResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditWifiAccessPoint extends EditRecord
{
    protected static string $resource = WifiAccessPointResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}

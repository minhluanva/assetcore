<?php

namespace App\Filament\Resources\SupplyRequestResource\Pages;

use App\Filament\Resources\SupplyRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageSupplyRequests extends ManageRecords
{
    protected static string $resource = SupplyRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Create action removed to enforce user-side requests only
        ];
    }
}
